@extends('admin.layouts.app')

@section('title', 'Reports')

@section('page-title', 'Reports')

@section('page-description')
    Future University Student Desk reports and system statistics
@endsection


@section('content')

    @php
        // Share of a total as a 0–100 percentage (safe for empty totals)
        $percent = fn($part, $total) => $total > 0 ? round(($part / $total) * 100) : 0;

        $appTotal = (int) $report['application']['total'];
        $deviceTotal = (int) $report['devices']['total'];
        $notificationTotal = (int) $report['notifications']['total'];

        $services = [
            ['label' => 'Student Desk', 'active' => (int) $report['application']['active']],
            ['label' => 'Semester Result', 'active' => (int) $report['application']['result_active']],
            ['label' => 'Timetable', 'active' => (int) $report['application']['timetable_active']],
            ['label' => 'Registration Fees', 'active' => (int) $report['application']['fee_active']],
        ];

        $hasFilters = collect($filters)->filter(fn($value) => $value !== null && $value !== '')->isNotEmpty();
    @endphp

    <div class="reports-page rpt">

        {{-- ========================================================= --}}
        {{-- Filters --}}
        {{-- ========================================================= --}}

        <section class="admin-card rpt-filters">

            <div class="admin-card-header rpt-card-header">

                <div>
                    <h3>Report filters</h3>
                    <p>Filter student and application statistics by academic information and date.</p>
                </div>

                @if ($hasFilters)
                    <span class="rpt-chip">Filtered</span>
                @endif

            </div>


            <form method="GET" action="{{ route('admin.reports') }}" class="rpt-filter-form">

                <div class="rpt-filter-grid">

                    <div class="form-group">
                        <label for="faculty_code">Faculty</label>

                        <select name="faculty_code" id="faculty_code" class="form-control">
                            <option value="">All Faculties</option>

                            @foreach ($faculties as $faculty)
                                <option value="{{ $faculty->faculty_code }}" @selected(($filters['faculty_code'] ?? '') === $faculty->faculty_code)>
                                    {{ $faculty->faculty_desc_e }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                    <div class="form-group">
                        <label for="major_code">Major</label>

                        <select name="major_code" id="major_code" class="form-control">
                            <option value="">All Majors</option>

                            @foreach ($majors as $major)
                                <option value="{{ $major->major_code }}" @selected(($filters['major_code'] ?? '') === $major->major_code)>
                                    {{ $major->major_desc_e }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                    <div class="form-group">
                        <label for="batch">Batch</label>

                        <select name="batch" id="batch" class="form-control">
                            <option value="">All Batches</option>

                            @foreach ($batches as $batch)
                                @php $batchValue = $batch->DISCIT ?? ($batch->batch ?? ''); @endphp
                                <option value="{{ $batchValue }}" @selected(($filters['batch'] ?? '') === $batchValue)>
                                    {{ $batchValue }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                    <div class="form-group">
                        <label for="semester">Semester</label>

                        <select name="semester" id="semester" class="form-control">
                            <option value="">All Semesters</option>

                            @for ($semester = 1; $semester <= 10; $semester++)
                                <option value="{{ $semester }}" @selected((string) ($filters['semester'] ?? '') === (string) $semester)>
                                    {{ $semester }}
                                </option>
                            @endfor
                        </select>
                    </div>


                    <div class="form-group">
                        <label for="date_from">From</label>
                        <input type="date" name="date_from" id="date_from" class="form-control"
                            value="{{ $filters['date_from'] ?? '' }}">
                    </div>


                    <div class="form-group">
                        <label for="date_to">To</label>
                        <input type="date" name="date_to" id="date_to" class="form-control"
                            value="{{ $filters['date_to'] ?? '' }}">
                    </div>

                </div>


                <div class="rpt-filter-actions">

                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19V5M4 19h17M7 15l4-4 3 2 6-6" />
                        </svg>
                        Generate report
                    </button>

                    <a href="{{ route('admin.reports') }}" class="btn btn-light">Clear</a>

                    <button type="button" onclick="window.print()" class="btn btn-light rpt-print">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2" />
                            <path d="M6 14h12v7H6z" />
                        </svg>
                        Print
                    </button>

                </div>

            </form>

        </section>


        {{-- ========================================================= --}}
        {{-- Key numbers --}}
        {{-- ========================================================= --}}

        <div class="rpt-stats">

            <div class="rpt-stat is-highlight">
                <span>Students</span>
                <strong>{{ number_format($report['students']['total']) }}</strong>
                <small>Registered students</small>
            </div>

            <div class="rpt-stat">
                <span>Active</span>
                <strong>{{ number_format($report['students']['active']) }}</strong>
                <small>Application access</small>
            </div>

            <div class="rpt-stat">
                <span>Disabled</span>
                <strong>{{ number_format($report['students']['disabled']) }}</strong>
                <small>Application unavailable</small>
            </div>

            <div class="rpt-stat">
                <span>Devices</span>
                <strong>{{ number_format($deviceTotal) }}</strong>
                <small>Registered devices</small>
            </div>

            <div class="rpt-stat">
                <span>Notifications</span>
                <strong>{{ number_format($notificationTotal) }}</strong>
                <small>Selected period</small>
            </div>

            <div class="rpt-stat">
                <span>Visitors</span>
                <strong>{{ number_format($report['visitors']['month']) }}</strong>
                <small>This month</small>
            </div>

        </div>


        {{-- ========================================================= --}}
        {{-- Application status --}}
        {{-- ========================================================= --}}

        <section class="admin-card rpt-card">

            <div class="admin-card-header rpt-card-header">

                <div>
                    <h3>Application status</h3>
                    <p>Student Desk availability by academic configuration.</p>
                </div>

                <div class="rpt-inline-stats">
                    <span><strong>{{ number_format($appTotal) }}</strong> configurations</span>
                    <span class="is-success"><strong>{{ number_format($report['application']['active']) }}</strong> active</span>
                    <span class="is-danger"><strong>{{ number_format($report['application']['inactive']) }}</strong> inactive</span>
                </div>

            </div>

            <div class="rpt-body rpt-meters">

                @foreach ($services as $service)
                    @php $share = $percent($service['active'], $appTotal); @endphp

                    <div class="rpt-meter">

                        <div class="rpt-meter-label">
                            <strong>{{ $service['label'] }}</strong>
                            <span>{{ number_format($service['active']) }} / {{ number_format($appTotal) }} · {{ $share }}%</span>
                        </div>

                        <div class="rpt-meter-track" role="meter" aria-valuemin="0" aria-valuemax="100"
                            aria-valuenow="{{ $share }}" aria-label="{{ $service['label'] }} active">
                            <div class="rpt-meter-fill" style="width: {{ $share }}%"></div>
                        </div>

                    </div>
                @endforeach

            </div>

        </section>


        {{-- ========================================================= --}}
        {{-- Devices + Notifications --}}
        {{-- ========================================================= --}}

        <div class="rpt-two-column">

            <section class="admin-card rpt-card">

                <div class="admin-card-header rpt-card-header">
                    <div>
                        <h3>Devices</h3>
                        <p>Registered Student Desk devices.</p>
                    </div>
                </div>

                <div class="rpt-body">

                    <div class="rpt-tiles">
                        <div>
                            <span>Total devices</span>
                            <strong>{{ number_format($deviceTotal) }}</strong>
                        </div>

                        <div>
                            <span>Active devices</span>
                            <strong class="is-success">{{ number_format($report['devices']['active']) }}</strong>
                        </div>
                    </div>

                    <div class="rpt-shares">
                        @forelse ($report['device_types'] as $device)
                            @php $share = $percent($device->total, $deviceTotal); @endphp

                            <div class="rpt-share">
                                <div class="rpt-meter-label">
                                    <strong>{{ ucfirst($device->device_type) }}</strong>
                                    <span>{{ number_format($device->total) }} · {{ $share }}%</span>
                                </div>
                                <div class="rpt-meter-track">
                                    <div class="rpt-meter-fill" style="width: {{ $share }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="rpt-empty">No devices registered yet.</p>
                        @endforelse
                    </div>

                </div>

            </section>


            <section class="admin-card rpt-card">

                <div class="admin-card-header rpt-card-header">
                    <div>
                        <h3>Notifications</h3>
                        <p>Notification activity for the selected period.</p>
                    </div>
                </div>

                <div class="rpt-body">

                    <div class="rpt-tiles">
                        <div>
                            <span>Total</span>
                            <strong>{{ number_format($notificationTotal) }}</strong>
                        </div>

                        <div>
                            <span>Read</span>
                            <strong class="is-success">{{ number_format($report['notifications']['read']) }}</strong>
                        </div>

                        <div>
                            <span>Unread</span>
                            <strong class="is-gold">{{ number_format($report['notifications']['unread']) }}</strong>
                        </div>
                    </div>

                    @php $readRate = $percent($report['notifications']['read'], $notificationTotal); @endphp

                    <div class="rpt-share">
                        <div class="rpt-meter-label">
                            <strong>Read rate</strong>
                            <span>{{ $readRate }}%</span>
                        </div>
                        <div class="rpt-meter-track">
                            <div class="rpt-meter-fill is-success" style="width: {{ $readRate }}%"></div>
                        </div>
                    </div>

                    <div class="rpt-shares">
                        @forelse ($report['notification_types'] as $notification)
                            @php $share = $percent($notification->total, $notificationTotal); @endphp

                            <div class="rpt-share">
                                <div class="rpt-meter-label">
                                    <strong>{{ ucfirst($notification->type) }}</strong>
                                    <span>{{ number_format($notification->total) }} · {{ $share }}%</span>
                                </div>
                                <div class="rpt-meter-track">
                                    <div class="rpt-meter-fill" style="width: {{ $share }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="rpt-empty">No notifications in this period.</p>
                        @endforelse
                    </div>

                </div>

            </section>

        </div>


        {{-- ========================================================= --}}
        {{-- Visitors --}}
        {{-- ========================================================= --}}

        <section class="admin-card rpt-card">

            <div class="admin-card-header rpt-card-header">

                <div>
                    <h3>Visitors</h3>
                    <p>Student Desk website visitor activity.</p>
                </div>

                <div class="rpt-inline-stats">
                    <span><strong>{{ number_format($report['visitors']['today']) }}</strong> today</span>
                    <span><strong>{{ number_format($report['visitors']['month']) }}</strong> this month</span>
                    <span><strong>{{ number_format($report['visitors']['total']) }}</strong> total</span>
                </div>

            </div>

            @php
                $maxVisitors = max($report['visitor_activity']->max('total') ?? 0, 1);
            @endphp

            <div class="rpt-body">

                <div class="rpt-chart" role="img"
                    aria-label="Daily visitors: {{ $report['visitor_activity']->map(fn($day) => $day['date'] . ' ' . $day['total'])->implode(', ') }}">

                    @foreach ($report['visitor_activity'] as $visitor)
                        <div class="rpt-chart-col">

                            <span class="rpt-chart-value">{{ number_format($visitor['total']) }}</span>

                            <div class="rpt-chart-track">
                                <div class="rpt-chart-bar {{ $visitor['total'] > 0 ? '' : 'is-zero' }}"
                                    style="height: {{ max(($visitor['total'] / $maxVisitors) * 100, 2) }}%"></div>
                            </div>

                            <span class="rpt-chart-label">{{ $visitor['date'] }}</span>

                        </div>
                    @endforeach

                </div>

            </div>

        </section>


        {{-- ========================================================= --}}
        {{-- Recent Activity --}}
        {{-- ========================================================= --}}

        <section class="admin-card rpt-card">

            <div class="admin-card-header rpt-card-header">
                <div>
                    <h3>Recent student activity</h3>
                    <p>Recently active Student Desk devices.</p>
                </div>
            </div>


            <div class="table-responsive">

                <table class="settings-table reports-table" data-datatable="paginated">

                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Index</th>
                            <th>Device</th>
                            <th>Type</th>
                            <th>Last Activity</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($report['recent_activity'] as $activity)
                            <tr>
                                <td><strong>{{ $activity->user->name ?? 'Unknown' }}</strong></td>

                                <td>{{ $activity->user->stud_index ?? '-' }}</td>

                                <td>{{ $activity->device_name ?? '-' }}</td>

                                <td>{{ ucfirst($activity->device_type ?? '-') }}</td>

                                <td>
                                    @if ($activity->last_seen_at)
                                        {{ \Carbon\Carbon::parse($activity->last_seen_at)->format('d M Y h:i A') }}
                                    @else
                                        Never
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="report-empty">No recent activity available.</td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($report['recent_activity']->hasPages())
                @php
                    $activityPaginator = $report['recent_activity'];
                    $startPage = max(1, $activityPaginator->currentPage() - 1);
                    $endPage = min($activityPaginator->lastPage(), $activityPaginator->currentPage() + 1);
                @endphp

                <div class="pagination-wrapper report-pagination">
                    <p class="report-pagination-summary">
                        Showing {{ $activityPaginator->firstItem() }} to {{ $activityPaginator->lastItem() }} of
                        {{ $activityPaginator->total() }} results
                    </p>

                    <nav aria-label="Recent student activity pagination">
                        <ul class="report-pagination-list">
                            <li>
                                @if ($activityPaginator->onFirstPage())
                                    <span class="is-disabled" aria-disabled="true">Previous</span>
                                @else
                                    <a href="{{ $activityPaginator->previousPageUrl() }}" rel="prev">Previous</a>
                                @endif
                            </li>

                            @foreach ($activityPaginator->getUrlRange($startPage, $endPage) as $page => $url)
                                <li>
                                    @if ($page === $activityPaginator->currentPage())
                                        <span class="is-active" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}">{{ $page }}</a>
                                    @endif
                                </li>
                            @endforeach

                            <li>
                                @if ($activityPaginator->hasMorePages())
                                    <a href="{{ $activityPaginator->nextPageUrl() }}" rel="next">Next</a>
                                @else
                                    <span class="is-disabled" aria-disabled="true">Next</span>
                                @endif
                            </li>
                        </ul>
                    </nav>
                </div>
            @endif

        </section>

    </div>

    @push('scripts')
        <script>
            window.adminMajorsUrl = @json(url('/admin/manage/majors'));
        </script>

        <script src="{{ asset('js/admin/script.js') }}"></script>
    @endpush

@endsection
