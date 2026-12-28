<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Admin "Server Tools": whitelisted artisan commands, database backups and log files.
 * Nothing here runs user-supplied commands, paths or SQL.
 */
class ServerToolsService
{
    /**
     * Artisan commands that can be run from the panel, with their fixed arguments.
     */
    public const COMMANDS = [
        'optimize-clear' => ['command' => 'optimize:clear', 'args' => [], 'label' => 'Clear all caches', 'hint' => 'Config, routes, views, events and the application cache.'],
        'cache-clear' => ['command' => 'cache:clear', 'args' => [], 'label' => 'Clear application cache', 'hint' => 'Cached data only (batches, majors, menus...).'],
        'config-clear' => ['command' => 'config:clear', 'args' => [], 'label' => 'Clear config cache', 'hint' => 'Needed after editing .env.'],
        'route-clear' => ['command' => 'route:clear', 'args' => [], 'label' => 'Clear route cache', 'hint' => 'Needed after deploying new routes.'],
        'view-clear' => ['command' => 'view:clear', 'args' => [], 'label' => 'Clear compiled views', 'hint' => 'Needed after deploying Blade changes.'],
        'event-clear' => ['command' => 'event:clear', 'args' => [], 'label' => 'Clear event cache', 'hint' => 'Cached event listeners.'],
        'optimize' => ['command' => 'optimize', 'args' => [], 'label' => 'Optimize (cache everything)', 'hint' => 'Caches config, routes, views and events for speed. Run Clear all caches first after a deploy.'],
        'storage-link' => ['command' => 'storage:link', 'args' => [], 'label' => 'Create storage link', 'hint' => 'public/storage -> storage/app/public.'],
        'queue-restart' => ['command' => 'queue:restart', 'args' => [], 'label' => 'Restart queue workers', 'hint' => 'Workers finish their current job, then reload new code.'],
    ];

    /** Tables whose rows are not worth backing up (structure is kept). */
    private const SKIP_DATA_TABLES = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'];

    public const BACKUP_TARGETS = [
        'app' => 'Application database (all tables)',
        'moodle_users' => 'Moodle users table (mdl_user)',
    ];

    private const BACKUP_PATTERN = '/^backup-(app|moodle_users)-\d{4}-\d{2}-\d{2}_\d{6}\.sql\.gz$/';

    /* ------------------------------------------------------------------ */
    /* Overview                                                            */
    /* ------------------------------------------------------------------ */

    public function overview(): array
    {
        $diskFree = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());

        return [
            'app' => [
                'Environment' => app()->environment(),
                'Debug mode' => config('app.debug') ? 'On' : 'Off',
                'URL' => config('app.url'),
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION . ' (' . PHP_SAPI . ')',
                'Timezone' => config('app.timezone'),
                'Server time' => now()->format('d M Y h:i:s A'),
                'Git commit' => $this->gitCommit() ?? 'Unknown',
            ],
            'drivers' => [
                'Cache' => config('cache.default'),
                'Session' => config('session.driver'),
                'Queue' => config('queue.default'),
                'Log' => config('logging.default'),
            ],
            'cached' => [
                'Config' => app()->configurationIsCached(),
                'Routes' => app()->routesAreCached(),
                'Events' => app()->eventsAreCached(),
            ],
            'disk' => $diskFree !== false && $diskTotal ? [
                'free' => $this->formatBytes($diskFree),
                'total' => $this->formatBytes($diskTotal),
                'used_percent' => round(100 - ($diskFree / $diskTotal * 100)),
            ] : null,
            'databases' => $this->databaseStatus(),
            'maintenance' => app()->isDownForMaintenance(),
            'pending_migrations' => $this->pendingMigrations(),
        ];
    }

    /**
     * Pings every configured MySQL connection (short timeout per connection).
     */
    public function databaseStatus(): array
    {
        $names = [
            'mysql' => 'Application',
            'mysql_moodle' => 'Moodle',
            'mysql_sis' => 'SIS',
            'mysql_fib' => 'FIB',
            'mysql_ott' => 'OTT',
        ];

        $result = [];

        foreach ($names as $connection => $label) {
            if (!config("database.connections.$connection")) {
                continue;
            }

            // A dead external server must not hang the page: 3s connect timeout
            if ($connection !== config('database.default')) {
                config(["database.connections.$connection.options" => (config("database.connections.$connection.options") ?? []) + [PDO::ATTR_TIMEOUT => 3]]);
                DB::purge($connection);
            }

            $start = microtime(true);

            try {
                DB::connection($connection)->select('SELECT 1');
                $result[] = [
                    'label' => $label,
                    'database' => config("database.connections.$connection.database"),
                    'ok' => true,
                    'ms' => (int) round((microtime(true) - $start) * 1000),
                ];
            } catch (Throwable $e) {
                $result[] = [
                    'label' => $label,
                    'database' => config("database.connections.$connection.database"),
                    'ok' => false,
                    'error' => $this->shortError($e),
                ];
            }
        }

        return $result;
    }

    /**
     * Migration files that have not been run yet.
     *
     * @return string[]
     */
    public function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');

            if (!$migrator->repositoryExists()) {
                return ['(migrations table missing)'];
            }

            $files = $migrator->getMigrationFiles([database_path('migrations')]);
            $ran = $migrator->getRepository()->getRan();

            return array_values(array_diff(array_keys($files), $ran));
        } catch (Throwable $e) {
            return [];
        }
    }

    /* ------------------------------------------------------------------ */
    /* Artisan                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Runs one whitelisted command and returns its exit code and output.
     */
    public function runCommand(string $key): array
    {
        $definition = self::COMMANDS[$key] ?? throw new RuntimeException('Unknown command.');

        return $this->artisan($definition['command'], $definition['args']);
    }

    public function migrate(): array
    {
        return $this->artisan('migrate', ['--force' => true]);
    }

    /**
     * Puts the site in maintenance mode. Returns the secret that bypasses it.
     */
    public function down(): array
    {
        $secret = bin2hex(random_bytes(16));

        $result = $this->artisan('down', ['--secret' => $secret, '--retry' => 60]);
        $result['secret'] = $secret;

        return $result;
    }

    public function up(): array
    {
        return $this->artisan('up');
    }

    public function maintenanceSecret(): ?string
    {
        if (!app()->isDownForMaintenance()) {
            return null;
        }

        try {
            return app()->maintenanceMode()->data()['secret'] ?? null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function artisan(string $command, array $args = []): array
    {
        @set_time_limit(300);

        $start = microtime(true);

        try {
            $code = Artisan::call($command, $args);
            $output = trim(Artisan::output());
        } catch (Throwable $e) {
            $code = 1;
            $output = $this->shortError($e);
        }

        return [
            'command' => 'php artisan ' . $command . $this->describeArgs($args),
            'success' => $code === 0,
            'code' => $code,
            'output' => $this->stripAnsi($output) ?: 'Done (no output).',
            'seconds' => round(microtime(true) - $start, 2),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Backups                                                             */
    /* ------------------------------------------------------------------ */

    public function backupDirectory(): string
    {
        $dir = storage_path('app/private/backups');

        File::ensureDirectoryExists($dir, 0750);

        // Never served by the web server, but keep a guard file anyway
        if (!File::exists($dir . '/.htaccess')) {
            File::put($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    /**
     * Writes a gzipped SQL dump. Uses only PHP + PDO, so it works where
     * exec()/mysqldump are disabled.
     */
    public function backup(string $target): array
    {
        if (!isset(self::BACKUP_TARGETS[$target])) {
            throw new RuntimeException('Unknown backup target.');
        }

        @set_time_limit(900);
        @ini_set('memory_limit', '512M');

        $start = microtime(true);

        [$connectionName, $tables] = match ($target) {
            'app' => ['mysql', $this->baseTables('mysql')],
            'moodle_users' => ['mysql_moodle', [DB::connection('mysql_moodle')->getTablePrefix() . 'user']],
        };

        $connection = DB::connection($connectionName);
        $pdo = $connection->getPdo();

        $file = 'backup-' . $target . '-' . now()->format('Y-m-d_His') . '.sql.gz';
        $path = $this->backupDirectory() . DIRECTORY_SEPARATOR . $file;
        $partial = $path . '.part';

        $gz = gzopen($partial, 'wb6');

        if ($gz === false) {
            throw new RuntimeException('Cannot write the backup file.');
        }

        $rows = 0;
        $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);

        try {
            gzwrite($gz, "-- Student Desk backup: " . self::BACKUP_TARGETS[$target] . "\n"
                . "-- Database: " . $connection->getDatabaseName() . "\n"
                . "-- Created: " . now()->toDateTimeString() . "\n\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

            foreach ($tables as $table) {
                $quoted = '`' . str_replace('`', '``', $table) . '`';
                $create = (array) $connection->selectOne('SHOW CREATE TABLE ' . $quoted);

                gzwrite($gz, "-- Table $quoted\nDROP TABLE IF EXISTS $quoted;\n" . end($create) . ";\n\n");

                if (in_array($table, self::SKIP_DATA_TABLES, true)) {
                    continue;
                }

                // Stream rows instead of loading the whole table into memory
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                $statement = $pdo->query('SELECT * FROM ' . $quoted);

                $batch = [];
                $columns = null;

                while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                    $columns ??= '(' . implode(', ', array_map(fn ($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row))) . ')';

                    $batch[] = '(' . implode(', ', array_map(
                        fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value),
                        $row
                    )) . ')';

                    $rows++;

                    if (count($batch) === 200) {
                        gzwrite($gz, "INSERT INTO $quoted $columns VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if ($batch) {
                    gzwrite($gz, "INSERT INTO $quoted $columns VALUES\n" . implode(",\n", $batch) . ";\n");
                }

                $statement->closeCursor();
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);

                gzwrite($gz, "\n");
            }

            gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
            gzclose($gz);
            $gz = null;

            rename($partial, $path);
        } catch (Throwable $e) {
            if ($gz) {
                gzclose($gz);
            }
            @unlink($partial);

            throw $e;
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
        }

        return [
            'file' => $file,
            'tables' => count($tables),
            'rows' => $rows,
            'size' => $this->formatBytes(filesize($path)),
            'seconds' => round(microtime(true) - $start, 2),
        ];
    }

    public function backups(): array
    {
        $dir = $this->backupDirectory();

        return collect(File::files($dir))
            ->filter(fn ($file) => preg_match(self::BACKUP_PATTERN, $file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'target' => self::BACKUP_TARGETS[explode('-', $file->getFilename())[1]] ?? '',
                'size' => $this->formatBytes($file->getSize()),
                'created' => date('d M Y h:i A', $file->getMTime()),
            ])
            ->values()
            ->all();
    }

    /**
     * Absolute path of a backup, or null when the name is not one of ours.
     */
    public function backupPath(string $name): ?string
    {
        if (!preg_match(self::BACKUP_PATTERN, $name)) {
            return null;
        }

        $path = $this->backupDirectory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    private function baseTables(string $connection): array
    {
        return collect(DB::connection($connection)->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($row) => array_values((array) $row)[0])
            ->all();
    }

    /* ------------------------------------------------------------------ */
    /* Logs                                                                */
    /* ------------------------------------------------------------------ */

    public function logs(): array
    {
        $dir = storage_path('logs');

        if (!is_dir($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($file) => preg_match('/^[A-Za-z0-9._-]+\.log$/', $file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'size' => $this->formatBytes($file->getSize()),
                'modified' => date('d M Y h:i A', $file->getMTime()),
            ])
            ->values()
            ->all();
    }

    public function logPath(string $name): ?string
    {
        if (!preg_match('/^[A-Za-z0-9._-]+\.log$/', $name) || str_contains($name, '..')) {
            return null;
        }

        $path = storage_path('logs' . DIRECTORY_SEPARATOR . $name);

        return is_file($path) ? $path : null;
    }

    /**
     * The last $lines lines of a log, read from the end so big files stay cheap.
     */
    public function tail(string $path, int $lines = 300): string
    {
        $handle = fopen($path, 'rb');

        if (!$handle) {
            return '';
        }

        $size = filesize($path);
        $chunk = 65536;
        $position = $size;
        $data = '';

        while ($position > 0 && substr_count($data, "\n") <= $lines) {
            $read = min($chunk, $position);
            $position -= $read;
            fseek($handle, $position);
            $data = fread($handle, $read) . $data;

            if (strlen($data) > 4 * 1024 * 1024) {
                break; // never hold more than ~4 MB
            }
        }

        fclose($handle);

        return implode("\n", array_slice(explode("\n", rtrim($data)), -$lines));
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                             */
    /* ------------------------------------------------------------------ */

    private function gitCommit(): ?string
    {
        $head = base_path('.git/HEAD');

        if (!is_file($head)) {
            return null;
        }

        $ref = trim((string) file_get_contents($head));

        if (!str_starts_with($ref, 'ref: ')) {
            return substr($ref, 0, 7);
        }

        $refName = substr($ref, 5);
        $branch = basename($refName);
        $refFile = base_path('.git/' . $refName);

        if (is_file($refFile)) {
            return $branch . ' @ ' . substr(trim((string) file_get_contents($refFile)), 0, 7);
        }

        // Packed refs (after git gc)
        $packed = base_path('.git/packed-refs');

        if (is_file($packed) && preg_match('/^([0-9a-f]{40}) ' . preg_quote($refName, '/') . '$/m', (string) file_get_contents($packed), $m)) {
            return $branch . ' @ ' . substr($m[1], 0, 7);
        }

        return $branch;
    }

    public function formatBytes(float|int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, $i ? 1 : 0) . ' ' . $units[$i];
    }

    private function describeArgs(array $args): string
    {
        $parts = [];

        foreach ($args as $name => $value) {
            if ($name === '--secret') {
                $parts[] = '--secret=***';
            } elseif ($value === true) {
                $parts[] = $name;
            } else {
                $parts[] = $name . '=' . $value;
            }
        }

        return $parts ? ' ' . implode(' ', $parts) : '';
    }

    private function stripAnsi(string $text): string
    {
        return preg_replace('/\e\[[0-9;]*m/', '', $text);
    }

    private function shortError(Throwable $e): string
    {
        return mb_strimwidth($e->getMessage(), 0, 300, '...');
    }
}
