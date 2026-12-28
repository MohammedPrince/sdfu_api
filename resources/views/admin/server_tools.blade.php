@extends('admin.layouts.app')

@section('title', 'Server Tools')

@section('page-title', 'Server Tools')

@section('page-description', 'Caches, migrations, maintenance mode, database backups and logs')

@section('content')

    @php
        $result = session('tool_result');
        $pending = $overview['pending_migrations'];
    @endphp

    <div class="manage-page server-tools">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($result)
            <div class="tool-result {{ $result['success'] ? 'is-ok' : 'is-failed' }}" role="status">
                <div class="tool-result-head">
                    <strong>{{ $result['success'] ? 'Finished' : 'Failed' }}</strong>
                    <code>{{ $result['command'] }}</code>
                    <span>{{ $result['seconds'] }}s</span>
                </div>
                <pre>{{ $result['output'] }}</pre>
            </div>
        @endif

        @if ($overview['maintenance'])
            <div class="alert alert-danger">
                <strong>The site is in maintenance mode.</strong>
                Students and other admins see a 503 page; this browser can still use the panel.
                @if ($maintenanceSecret)
                    To get in from another browser, open
                    <code>{{ url($maintenanceSecret) }}</code>
                @endif
            </div>
        @endif

        <div class="admin-tabs" role="tablist" aria-label="Server tools" data-tool-tabs>
            <button type="button" class="admin-tab" role="tab" id="tab-overview" aria-controls="panel-overview"
                data-tab="overview" aria-selected="true">Overview</button>
            <button type="button" class="admin-tab" role="tab" id="tab-maintenance" aria-controls="panel-maintenance"
                data-tab="maintenance" aria-selected="false" tabindex="-1">
                Cache &amp; migrate
                @if (count($pending))
                    <span class="tool-tab-count">{{ count($pending) }}</span>
                @endif
            </button>
            <button type="button" class="admin-tab" role="tab" id="tab-backups" aria-controls="panel-backups"
                data-tab="backups" aria-selected="false" tabindex="-1">Backups</button>
            <button type="button" class="admin-tab" role="tab" id="tab-logs" aria-controls="panel-logs"
                data-tab="logs" aria-selected="false" tabindex="-1">Logs</button>
        </div>


        {{-- ===================================================== OVERVIEW --}}
        <div class="admin-tab-panel" role="tabpanel" id="panel-overview" aria-labelledby="tab-overview"
            data-tab-panel="overview">

            <div class="tool-grid">

                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h3>Application</h3>
                            <p>Runtime and configuration.</p>
                        </div>
                    </div>
                    <dl class="tool-facts">
                        @foreach ($overview['app'] as $label => $value)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>
                                    @if ($label === 'Debug mode' && $value === 'On' && $overview['app']['Environment'] === 'production')
                                        <span class="status-badge inactive">On in production</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                        @foreach ($overview['drivers'] as $label => $value)
                            <div>
                                <dt>{{ $label }} driver</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h3>Databases</h3>
                            <p>Live connection check.</p>
                        </div>
                    </div>
                    <ul class="tool-list">
                        @foreach ($overview['databases'] as $db)
                            <li>
                                <div>
                                    <strong>{{ $db['label'] }}</strong>
                                    <span>{{ $db['database'] }}</span>
                                </div>
                                @if ($db['ok'])
                                    <span class="status-badge active">Connected · {{ $db['ms'] }} ms</span>
                                @else
                                    <span class="status-badge inactive" title="{{ $db['error'] }}">Failed</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h3>Status</h3>
                            <p>Caches, migrations and disk.</p>
                        </div>
                    </div>
                    <ul class="tool-list">
                        <li>
                            <strong>Maintenance mode</strong>
                            @if ($overview['maintenance'])
                                <span class="status-badge inactive">Down</span>
                            @else
                                <span class="status-badge active">Live</span>
                            @endif
                        </li>
                        <li>
                            <strong>Pending migrations</strong>
                            @if (count($pending))
                                <span class="status-badge suspended">{{ count($pending) }} pending</span>
                            @else
                                <span class="status-badge active">Up to date</span>
                            @endif
                        </li>
                        @foreach ($overview['cached'] as $label => $isCached)
                            <li>
                                <strong>{{ $label }} cache</strong>
                                <span class="tool-muted">{{ $isCached ? 'Cached' : 'Not cached' }}</span>
                            </li>
                        @endforeach
                        @if ($overview['disk'])
                            <li class="tool-disk">
                                <div>
                                    <strong>Disk</strong>
                                    <span>{{ $overview['disk']['free'] }} free of {{ $overview['disk']['total'] }}</span>
                                </div>
                                <div class="tool-meter" role="meter" aria-valuemin="0" aria-valuemax="100"
                                    aria-valuenow="{{ $overview['disk']['used_percent'] }}"
                                    aria-label="Disk used {{ $overview['disk']['used_percent'] }}%">
                                    <span class="{{ $overview['disk']['used_percent'] >= 90 ? 'is-high' : '' }}"
                                        style="width: {{ $overview['disk']['used_percent'] }}%"></span>
                                </div>
                            </li>
                        @endif
                    </ul>
                </div>

            </div>
        </div>


        {{-- ===================================================== CACHE & MIGRATE --}}
        <div class="admin-tab-panel" role="tabpanel" id="panel-maintenance" aria-labelledby="tab-maintenance"
            data-tab-panel="maintenance" hidden>

            <div class="tool-grid tool-grid-2">

                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h3>Cache &amp; artisan</h3>
                            <p>After a deploy, run <strong>Clear all caches</strong>.</p>
                        </div>
                    </div>

                    <ul class="tool-list tool-actions">
                        @foreach ($commands as $key => $command)
                            <li>
                                <div>
                                    <strong>{{ $command['label'] }}</strong>
                                    <span>{{ $command['hint'] }}</span>
                                </div>
                                <form method="POST" action="{{ route('admin.server-tools.run') }}" data-busy-form>
                                    @csrf
                                    <input type="hidden" name="command" value="{{ $key }}">
                                    <button type="submit" class="btn btn-sm {{ $key === 'optimize-clear' ? 'btn-primary' : 'btn-light' }}">
                                        Run
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="tool-stack">

                    <div class="admin-card">
                        <div class="admin-card-header">
                            <div>
                                <h3>Database migrations</h3>
                                <p>Runs <code>php artisan migrate --force</code> on the application database.</p>
                            </div>
                        </div>

                        @if (count($pending))
                            <p class="tool-muted">{{ count($pending) }} migration(s) will run:</p>
                            <ul class="tool-code-list">
                                @foreach ($pending as $migration)
                                    <li><code>{{ $migration }}</code></li>
                                @endforeach
                            </ul>

                            <form method="POST" action="{{ route('admin.server-tools.migrate') }}" class="tool-confirm-form"
                                data-busy-form>
                                @csrf
                                <label for="migrate_confirm">Make a backup first. Type <strong>MIGRATE</strong> to confirm</label>
                                <div class="tool-inline">
                                    <input id="migrate_confirm" name="confirm" class="form-control" autocomplete="off"
                                        pattern="MIGRATE" required>
                                    <button type="submit" class="btn btn-danger">Run migrations</button>
                                </div>
                            </form>
                        @else
                            <p class="tool-muted">Nothing to migrate: the database is up to date.</p>
                        @endif
                    </div>

                    <div class="admin-card">
                        <div class="admin-card-header">
                            <div>
                                <h3>Maintenance mode</h3>
                                <p>
                                    Shows a 503 "be right back" page to students (the app API too) and every
                                    other admin. You keep access from this browser.
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.server-tools.maintenance') }}" data-busy-form
                            onsubmit="return confirm(@js($overview['maintenance'] ? 'Bring the site back online?' : 'Put the whole site in maintenance mode? Students cannot use the app until you bring it back.'));">
                            @csrf
                            @if ($overview['maintenance'])
                                <input type="hidden" name="mode" value="up">
                                <button type="submit" class="btn btn-success">Bring site back online</button>
                            @else
                                <input type="hidden" name="mode" value="down">
                                <button type="submit" class="btn btn-warning">Enable maintenance mode</button>
                            @endif
                        </form>
                    </div>

                </div>
            </div>
        </div>


        {{-- ===================================================== BACKUPS --}}
        <div class="admin-tab-panel" role="tabpanel" id="panel-backups" aria-labelledby="tab-backups"
            data-tab-panel="backups" hidden>

            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h3>Database backups</h3>
                        <p>
                            Gzipped SQL dumps saved in <code>storage/app/private/backups</code> (not reachable from
                            the web). Cache, session and job rows are skipped. Download them and keep a copy off
                            the server.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.server-tools.backup') }}" class="tool-inline tool-backup-form"
                    data-busy-form>
                    @csrf
                    <select name="target" class="form-control" aria-label="What to back up">
                        @foreach ($backupTargets as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary">Create backup</button>
                </form>

                <div class="table-responsive">
                    <table class="settings-table">
                        <thead>
                            <tr>
                                <th>File</th>
                                <th>Contents</th>
                                <th>Size</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($backups as $backup)
                                <tr>
                                    <td><code>{{ $backup['name'] }}</code></td>
                                    <td>{{ $backup['target'] }}</td>
                                    <td>{{ $backup['size'] }}</td>
                                    <td>{{ $backup['created'] }}</td>
                                    <td>
                                        <div class="tool-row-actions">
                                            <a href="{{ route('admin.server-tools.backup.download', $backup['name']) }}"
                                                class="btn btn-sm btn-primary">Download</a>
                                            <form method="POST"
                                                action="{{ route('admin.server-tools.backup.delete', $backup['name']) }}"
                                                onsubmit="return confirm('Delete this backup permanently?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="tool-muted">No backups yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        {{-- ===================================================== LOGS --}}
        <div class="admin-tab-panel" role="tabpanel" id="panel-logs" aria-labelledby="tab-logs"
            data-tab-panel="logs" hidden>

            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h3>Application logs</h3>
                        <p>Newest lines at the bottom. Files in <code>storage/logs</code>.</p>
                    </div>
                </div>

                @if (count($logs))
                    <form method="GET" action="{{ route('admin.server-tools') }}" class="tool-inline">
                        <input type="hidden" name="tab" value="logs">
                        <select name="log" class="form-control" aria-label="Log file">
                            @foreach ($logs as $log)
                                <option value="{{ $log['name'] }}" @selected($log['name'] === $logName)>
                                    {{ $log['name'] }} ({{ $log['size'] }}, {{ $log['modified'] }})
                                </option>
                            @endforeach
                        </select>
                        <select name="lines" class="form-control" aria-label="Lines to show">
                            @foreach ([100, 300, 1000] as $count)
                                <option value="{{ $count }}" @selected($count === $logLines)>Last {{ $count }} lines</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-light">Show</button>

                        @if ($logName)
                            <a href="{{ route('admin.server-tools.log.download', $logName) }}" class="btn btn-light">Download</a>
                        @endif
                    </form>

                    @if ($logName)
                        <pre class="tool-log" data-log-view tabindex="0" aria-label="Log contents">{{ $logTail !== '' ? $logTail : '(empty)' }}</pre>

                        <form method="POST" action="{{ route('admin.server-tools.log.clear', $logName) }}"
                            onsubmit="return confirm('Empty {{ $logName }}? Download it first if you need it.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Clear this log</button>
                        </form>
                    @endif
                @else
                    <p class="tool-muted">No log files.</p>
                @endif
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                /* Tabs (?tab= from a redirect wins over the remembered tab) */
                const tabList = document.querySelector('[data-tool-tabs]');
                const tabs = Array.from(tabList.querySelectorAll('[data-tab]'));
                const panels = Array.from(document.querySelectorAll('[data-tab-panel]'));
                const storageKey = 'admin.server-tools.tab';

                function activate(name, focusTab) {
                    if (!tabs.some(tab => tab.dataset.tab === name)) {
                        name = tabs[0].dataset.tab;
                    }
                    tabs.forEach(function (tab) {
                        const selected = tab.dataset.tab === name;
                        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                        tab.tabIndex = selected ? 0 : -1;
                        if (selected && focusTab) {
                            tab.focus();
                        }
                    });
                    panels.forEach(panel => { panel.hidden = panel.dataset.tabPanel !== name; });
                    try { sessionStorage.setItem(storageKey, name); } catch (error) { /* not remembered */ }

                    if (name === 'logs') {
                        const log = document.querySelector('[data-log-view]');
                        if (log) {
                            log.scrollTop = log.scrollHeight;
                        }
                    }
                }

                tabs.forEach(function (tab, index) {
                    tab.addEventListener('click', () => activate(tab.dataset.tab, false));
                    tab.addEventListener('keydown', function (event) {
                        let next = null;
                        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
                        if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
                        if (event.key === 'Home') next = 0;
                        if (event.key === 'End') next = tabs.length - 1;
                        if (next !== null) {
                            event.preventDefault();
                            activate(tabs[next].dataset.tab, true);
                        }
                    });
                });

                let initial = new URLSearchParams(window.location.search).get('tab');
                if (!initial) {
                    try { initial = sessionStorage.getItem(storageKey); } catch (error) { initial = null; }
                }
                activate(initial || 'overview', false);

                /* One click per action: disable buttons while the request runs */
                document.querySelectorAll('[data-busy-form]').forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (event.defaultPrevented) {
                            return;
                        }
                        document.querySelectorAll('[data-busy-form] button').forEach(button => { button.disabled = true; });
                        const button = form.querySelector('button[type="submit"]');
                        if (button) {
                            button.textContent = 'Working...';
                        }
                    });
                });
            });
        </script>
    @endpush

@endsection
