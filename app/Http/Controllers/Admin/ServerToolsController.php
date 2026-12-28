<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServerToolsService;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Server tools for the super administrator: cache, migrations, maintenance
 * mode, database backups and logs. Routes use the admin.permissions middleware.
 */
class ServerToolsController extends Controller
{
    public function __construct(private ServerToolsService $tools)
    {
    }

    public function index(Request $request)
    {
        $logs = $this->tools->logs();
        $logName = $request->query('log', $logs[0]['name'] ?? null);
        $logPath = $logName ? $this->tools->logPath($logName) : null;
        $logLines = (int) $request->query('lines', 300);
        $logLines = in_array($logLines, [100, 300, 1000], true) ? $logLines : 300;

        return view('admin.server_tools', [
            'overview' => $this->tools->overview(),
            'commands' => ServerToolsService::COMMANDS,
            'backupTargets' => ServerToolsService::BACKUP_TARGETS,
            'backups' => $this->tools->backups(),
            'logs' => $logs,
            'logName' => $logPath ? $logName : null,
            'logLines' => $logLines,
            'logTail' => $logPath ? $this->tools->tail($logPath, $logLines) : null,
            'maintenanceSecret' => $this->tools->maintenanceSecret(),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'command' => ['required', Rule::in(array_keys(ServerToolsService::COMMANDS))],
        ]);

        $result = $this->tools->runCommand($validated['command']);

        return $this->finish($request, 'maintenance', $validated['command'], $result);
    }

    public function migrate(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm' => ['required', 'in:MIGRATE'],
        ], [
            'confirm.in' => 'Type MIGRATE to confirm.',
        ]);

        $result = $this->tools->migrate();

        return $this->finish($request, 'maintenance', 'migrate', $result);
    }

    public function maintenance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:down,up'],
        ]);

        if ($validated['mode'] === 'up') {
            return $this->finish($request, 'maintenance', 'up', $this->tools->up());
        }

        $result = $this->tools->down();
        $secret = $result['secret'];
        unset($result['secret']);

        $response = $this->finish($request, 'maintenance', 'down', $result);

        // Keep this browser inside the site while everyone else sees the maintenance page
        return $result['success']
            ? $response->withCookie(MaintenanceModeBypassCookie::create($secret))
            : $response;
    }

    public function backup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', Rule::in(array_keys(ServerToolsService::BACKUP_TARGETS))],
        ]);

        try {
            $backup = $this->tools->backup($validated['target']);
        } catch (Throwable $e) {
            Log::error('Server tools backup failed', ['admin_id' => $request->user()->id, 'error' => $e->getMessage()]);

            return redirect()->route('admin.server-tools', ['tab' => 'backups'])
                ->with('error', 'Backup failed: ' . mb_strimwidth($e->getMessage(), 0, 300, '...'));
        }

        Log::info('Server tools backup created', ['admin_id' => $request->user()->id] + $backup);

        return redirect()->route('admin.server-tools', ['tab' => 'backups'])
            ->with('success', "Backup {$backup['file']} created: {$backup['tables']} table(s), "
                . number_format($backup['rows']) . " rows, {$backup['size']} in {$backup['seconds']}s.");
    }

    public function downloadBackup(Request $request, string $file): BinaryFileResponse
    {
        $path = $this->tools->backupPath($file) ?? abort(404);

        Log::info('Server tools backup downloaded', ['admin_id' => $request->user()->id, 'file' => $file]);

        return response()->download($path, $file, ['Content-Type' => 'application/gzip']);
    }

    public function deleteBackup(Request $request, string $file): RedirectResponse
    {
        $path = $this->tools->backupPath($file) ?? abort(404);

        unlink($path);

        Log::info('Server tools backup deleted', ['admin_id' => $request->user()->id, 'file' => $file]);

        return redirect()->route('admin.server-tools', ['tab' => 'backups'])
            ->with('success', "Backup $file deleted.");
    }

    public function downloadLog(Request $request, string $file): BinaryFileResponse
    {
        $path = $this->tools->logPath($file) ?? abort(404);

        return response()->download($path, $file, ['Content-Type' => 'text/plain']);
    }

    public function clearLog(Request $request, string $file): RedirectResponse
    {
        $path = $this->tools->logPath($file) ?? abort(404);

        file_put_contents($path, '');

        Log::info('Server tools log cleared', ['admin_id' => $request->user()->id, 'file' => $file]);

        return redirect()->route('admin.server-tools', ['tab' => 'logs', 'log' => $file])
            ->with('success', "$file cleared.");
    }

    private function finish(Request $request, string $tab, string $action, array $result): RedirectResponse
    {
        Log::info('Server tools: ' . $result['command'], [
            'admin_id' => $request->user()->id,
            'action' => $action,
            'success' => $result['success'],
            'seconds' => $result['seconds'],
        ]);

        return redirect()->route('admin.server-tools', ['tab' => $tab])->with('tool_result', $result);
    }
}
