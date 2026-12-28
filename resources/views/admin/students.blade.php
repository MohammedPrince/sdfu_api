@extends('admin.layouts.app')

@section('title', 'Students')

@section('page-title', 'Students')

@section('page-description')
    Manage Future University Student Desk accounts and registered devices
@endsection

@section('content')

    <div class="manage-page">

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <div class="admin-tabs" role="tablist" aria-label="Student tools" data-student-tabs>

            <button type="button" class="admin-tab" role="tab" id="tab-accounts" aria-controls="panel-accounts"
                data-tab="accounts" aria-selected="true">Student accounts</button>

            <button type="button" class="admin-tab" role="tab" id="tab-moodle" aria-controls="panel-moodle"
                data-tab="moodle" aria-selected="false" tabindex="-1">Sync to Moodle</button>

        </div>

        <div class="admin-tab-panel" role="tabpanel" id="panel-accounts" aria-labelledby="tab-accounts"
            data-tab-panel="accounts">

        <div class="manage-settings-grid">

            {{-- =====================================================
             LEFT: STUDENT SEARCH / FILTER
             ===================================================== --}}
            <div class="admin-card">

                <div class="admin-card-header">

                    <div>
                        <h3>Student Search</h3>

                        <p>
                            Search and filter students by academic information
                            and account status.
                        </p>
                    </div>

                </div>


                <form method="GET" action="{{ route('admin.students') }}">

                    {{-- Search --}}
                    <div class="settings-section">

                        <h4>Search Student</h4>

                        <div class="form-grid">

                            <div class="form-group form-group-full">

                                <label for="search">
                                    Student Index / Name
                                </label>

                                <input type="text" name="search" id="search" class="form-control"
                                    value="{{ $filters['search'] ?? '' }}" placeholder="Enter student index or name">

                            </div>

                        </div>

                    </div>


                    {{-- Academic Filters --}}
                    <div class="settings-section">

                        <h4>Academic Information</h4>

                        <div class="form-grid">

                            {{-- Faculty --}}
                            <div class="form-group">

                                <label for="faculty_code">
                                    Faculty
                                </label>

                                <select name="faculty_code" id="faculty_code" class="form-control">

                                    <option value="">
                                        All Faculties
                                    </option>

                                    @foreach ($faculties as $faculty)
                                        <option value="{{ $faculty->faculty_code }}" @selected(($filters['faculty_code'] ?? '') == $faculty->faculty_code)>
                                            {{ $faculty->faculty_desc_e }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>


                            {{-- Major --}}
                            <div class="form-group">

                                <label for="major_code">
                                    Major
                                </label>

                                <select name="major_code" id="major_code" class="form-control" >
                                    <option value="">
                                        Select Major
                                    </option>

                                    @foreach ($majors as $major)
                                        <option value="{{ $major->major_code }}"
                                            {{ old('major_code', $editSetting->major_code ?? '') == $major->major_code ? 'selected' : '' }}>
                                            {{ $major->major_desc_e }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>


                            {{-- Batch --}}
                            <div class="form-group">

                                <label for="batch">
                                    Batch
                                </label>

                                <select name="batch" id="batch" class="form-control">

                                    <option value="">
                                        All Batches
                                    </option>

                                    @foreach ($batches as $batch)
                                        <option value="{{ $batch }}" @selected(($filters['batch'] ?? '') == $batch)>
                                            {{ $batch }}
                                        </option>
                                    @endforeach

                                </select>

                            </div>


                            {{-- Semester --}}
                            <div class="form-group">

                                <label for="semester">
                                    Semester
                                </label>

                                <select name="semester" id="semester" class="form-control">

                                    <option value="">
                                        All Semesters
                                    </option>

                                    @for ($i = 1; $i <= 10; $i++)
                                        <option value="{{ $i }}" @selected(($filters['semester'] ?? '') == $i)>
                                            {{ $i }}
                                        </option>
                                    @endfor

                                </select>

                            </div>

                        </div>

                    </div>


                    {{-- Account --}}
                    <div class="settings-section">

                        <h4>Account</h4>

                        <div class="status-list">

                            <div class="status-item">

                                <div class="status-info">

                                    <strong>
                                        Account Status
                                    </strong>

                                    <span>
                                        Show students according to their
                                        Student Desk account status.
                                    </span>

                                </div>

                                <select name="status" class="form-control student-status-select">

                                    <option value="">
                                        All
                                    </option>

                                    <option value="1" @selected(($filters['status'] ?? '') === '1')>
                                        Active
                                    </option>

                                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>
                                        Suspended
                                    </option>

                                    <option value="0" @selected(($filters['status'] ?? '') === '0')>
                                        Inactive
                                    </option>

                                </select>


                                <button type="submit" class="btn-primary">
                                    Search
                                </button>

                                <a href="{{ route('admin.students') }}" class="btn-secondary">
                                    Clear
                                </a>

                            </div>

                        </div>

                    </div>



                </form>

            </div>


            {{-- =====================================================
             RIGHT: STUDENT LIST
             ===================================================== --}}
            <div class="admin-card saved-settings-card">

                <div class="admin-card-header">

                    <div>

                        <h3>View/Manage Student Accounts</h3>

                        <p>
                            Students registered in the Future University
                            Student Desk application.
                        </p>

                    </div>

                    <div class="students-count">

                        <strong>
                            {{ number_format($students->total()) }}
                        </strong>

                        <span>
                            Students
                        </span>

                    </div>

                </div>

                {{-- Shown while rows are ticked --}}
                <div class="notification-bulk-bar" data-students-select-bar hidden>
                    <span><strong data-selected-count>0</strong> selected</span>
                    <button type="button" class="btn btn-sm btn-warning" data-bulk-suspend="suspend">
                        Suspend selected
                    </button>
                    <button type="button" class="btn btn-sm btn-success" data-bulk-suspend="unsuspend">
                        Unsuspend selected
                    </button>
                    <button type="button" class="btn btn-sm btn-light" data-clear-selection>Clear</button>
                </div>

                {{-- Server-side DataTable: filters above + search box below apply to all students --}}
                <div class="table-responsive students-datatable-wrapper">

                    <table id="studentsTable" data-datatable="custom"
                        class="settings-table students-table display nowrap" style="width:100%">

                        <thead>
                            <tr>
                                <th data-priority="1" data-orderable="false" class="notification-select-cell">
                                    <input type="checkbox" class="notification-select-all" data-select-all-students
                                        aria-label="Select all students on this page">
                                </th>
                                <th data-priority="1">Student</th>
                                <th data-priority="6">Faculty</th>
                                <th data-priority="5">Major</th>
                                <th data-priority="7">Batch</th>
                                <th data-priority="8">Semester</th>
                                <th data-priority="4">API</th>
                                <th data-priority="9">Devices</th>
                                <th data-priority="10">Last Activity</th>
                                <th data-priority="2">Actions</th>
                            </tr>
                        </thead>

                        <tbody></tbody>

                    </table>

                </div>

                <div class="students-bulk-actions">
                    <form method="POST" action="{{ route('admin.students.forceLogoutAll') }}"
                        onsubmit="return confirm('Are you sure you want to force logout ALL student accounts from all devices?');">

                        @csrf
                        @method('PATCH')

                        <button type="submit" class="btn btn-danger">
                            Force Logout All Accounts
                        </button>

                    </form>
                </div>

            </div>

        </div>

        </div>{{-- /panel-accounts --}}


        {{-- =====================================================
             SYNC TO MOODLE: create Moodle accounts for SIS students
             ===================================================== --}}
        <div class="admin-tab-panel" role="tabpanel" id="panel-moodle" aria-labelledby="tab-moodle"
            data-tab-panel="moodle" hidden>

            <div class="admin-card moodle-sync-card">

                <div class="admin-card-header">
                    <div>
                        <h3>Sync students from SIS to Moodle</h3>
                        <p>
                            Creates a Moodle account for every SIS student in the selected batch who does not
                            have one yet. Username is the student ID and the password is
                            <code>&lt;student ID&gt;@FUni</code>. Students already in Moodle (same username or
                            ID number) are never added again.
                        </p>
                    </div>
                </div>

                <form class="moodle-sync-form" data-moodle-sync-form novalidate>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="sync_batch">Batch <span aria-hidden="true">*</span></label>
                            <select id="sync_batch" name="batch" class="form-control" required>
                                <option value="">Select batch</option>
                                @foreach ($sisBatches as $sisBatch)
                                    <option value="{{ $sisBatch->batch }}">
                                        {{ $sisBatch->batch }} ({{ number_format($sisBatch->students) }} students)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="sync_faculty_code">Faculty</label>
                            <select id="sync_faculty_code" name="faculty_code" class="form-control">
                                <option value="">All faculties</option>
                                @foreach ($faculties as $faculty)
                                    <option value="{{ $faculty->faculty_code }}">{{ $faculty->faculty_desc_e }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="sync_major_code">Major</label>
                            <select id="sync_major_code" name="major_code" class="form-control" disabled>
                                <option value="">All majors</option>
                            </select>
                        </div>

                    </div>

                    <label class="moodle-sync-check">
                        <input type="checkbox" name="skip_inactive" value="1" checked>
                        <span>Skip students whose SIS status is Not Active, Dismissed, Withdrawn or Left</span>
                    </label>

                    <div class="moodle-sync-actions">
                        <button type="submit" class="btn-secondary" data-sync-preview>Preview</button>
                        <button type="button" class="btn-primary" data-sync-run hidden>Create accounts</button>
                        <button type="button" class="btn-secondary" data-sync-stop hidden>Stop</button>
                    </div>

                </form>

                <p class="moodle-sync-message" data-sync-message role="status" aria-live="polite" hidden></p>

                {{-- Preview result --}}
                <div class="moodle-sync-result" data-sync-result hidden>

                    <div class="moodle-sync-stats">
                        <div><strong data-stat="in_sis">0</strong><span>In SIS for this filter</span></div>
                        <div><strong data-stat="already_in_moodle">0</strong><span>Already in Moodle</span></div>
                        <div class="is-highlight"><strong data-stat="to_create">0</strong><span>To create</span></div>
                        <div><strong data-stat="skipped">0</strong><span>Skipped</span></div>
                    </div>

                    <p class="moodle-sync-skips" data-sync-skips></p>

                    <div class="moodle-sync-progress" data-sync-progress hidden>
                        <div class="moodle-sync-progress-bar"><span data-sync-bar></span></div>
                        <p data-sync-progress-text>0 created</p>
                    </div>

                    <div class="table-responsive" data-sync-sample-wrap>
                        <h4>First accounts to be created</h4>
                        <table class="settings-table moodle-sync-table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Faculty</th>
                                    <th>Batch</th>
                                </tr>
                            </thead>
                            <tbody data-sync-sample></tbody>
                        </table>
                    </div>

                </div>

            </div>

        </div>{{-- /panel-moodle --}}

        @push('scripts')
            <script>
                window.adminMajorsUrl = @json(url('/admin/manage/majors'));
            </script>

            <script src="{{ asset('js/admin/script.js') }}"></script>

            <script>
                document.addEventListener('DOMContentLoaded', function () {

                    const tableElement = document.getElementById('studentsTable');

                    if (!tableElement || typeof DataTable === 'undefined') {
                        return;
                    }

                    // Show load errors (e.g. expired session) in the console instead of an alert
                    DataTable.ext.errMode = 'none';

                    // Filter form values the page was opened with
                    const filters = @json($filters);

                    const table = new DataTable(tableElement, {
                        serverSide: true,
                        processing: true,
                        responsive: true,
                        autoWidth: false,
                        searchDelay: 400,
                        pageLength: 10,
                        lengthMenu: [10, 25, 50, 100],
                        order: [[1, 'asc']],

                        ajax: {
                            url: @json(route('admin.students.data')),
                            data: function (params) {
                                params.filters = filters;
                            },
                        },

                        columns: [
                            { data: 'select', orderable: false, searchable: false, className: 'notification-select-cell' },
                            { data: 'student' },
                            { data: 'faculty' },
                            { data: 'major' },
                            { data: 'batch' },
                            { data: 'semester' },
                            { data: 'status' },
                            { data: 'devices' },
                            { data: 'last_activity' },
                            { data: 'actions', orderable: false, searchable: false },
                        ],

                        layout: {
                            topStart: 'search',
                            topEnd: 'pageLength',
                            bottomStart: 'info',
                            bottomEnd: 'paging',
                        },

                        language: {
                            search: '',
                            searchPlaceholder: 'Search by index, name or email...',
                            lengthMenu: '_MENU_ per page',
                            info: 'Showing _START_ to _END_ of _TOTAL_ students',
                            infoEmpty: 'No students',
                            infoFiltered: '(filtered from _MAX_)',
                            emptyTable: 'No students match these filters.',
                            zeroRecords: 'No students found.',
                            processing: 'Loading...',
                        },
                    });

                    table.on('error.dt', function (event, settings, techNote, message) {
                        console.error('Students table error:', message);
                    });

                    /* ---------- Suspend: selected rows ---------- */

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                        || @json(csrf_token());
                    const suspendUrl = @json(route('admin.students.suspend-bulk'));
                    const selectBar = document.querySelector('[data-students-select-bar]');
                    const selectedCount = selectBar.querySelector('[data-selected-count]');
                    const selectAll = tableElement.querySelector('[data-select-all-students]');

                    function rowBoxes() {
                        return Array.from(tableElement.querySelectorAll('tbody .student-select'));
                    }

                    function refreshSelection() {
                        const boxes = rowBoxes();
                        const ticked = boxes.filter(box => box.checked);

                        selectBar.hidden = ticked.length === 0;
                        selectedCount.textContent = ticked.length;

                        boxes.forEach(box => box.closest('tr').classList.toggle('is-selected', box.checked));

                        selectAll.checked = boxes.length > 0 && ticked.length === boxes.length;
                        selectAll.indeterminate = ticked.length > 0 && ticked.length < boxes.length;
                    }

                    // Every redraw (paging, search, sort, reload) starts with nothing ticked
                    table.on('draw', refreshSelection);

                    // A tick must not open/close the Responsive details row of its cell
                    tableElement.addEventListener('click', function (event) {
                        if (event.target.matches('.student-select, [data-select-all-students]')) {
                            event.stopPropagation();
                        }
                    }, true);

                    tableElement.addEventListener('change', function (event) {
                        if (event.target === selectAll) {
                            rowBoxes().forEach(box => { box.checked = selectAll.checked; });
                        }
                        if (event.target.matches('.student-select, [data-select-all-students]')) {
                            refreshSelection();
                        }
                    });

                    selectBar.querySelector('[data-clear-selection]').addEventListener('click', function () {
                        rowBoxes().forEach(box => { box.checked = false; });
                        refreshSelection();
                    });

                    selectBar.querySelectorAll('[data-bulk-suspend]').forEach(function (button) {
                        button.addEventListener('click', async function () {
                            const action = button.dataset.bulkSuspend;
                            const ids = rowBoxes().filter(box => box.checked).map(box => Number(box.value));

                            if (ids.length === 0) {
                                return;
                            }

                            let reason = null;

                            if (action === 'suspend') {
                                reason = window.prompt(
                                    'Suspend ' + ids.length + ' student(s) from the app?\n'
                                    + 'They are signed out now and cannot log in until unsuspended.\n\n'
                                    + 'Reason (optional):', ''
                                );
                                if (reason === null) {
                                    return;
                                }
                            } else if (!window.confirm('Unsuspend ' + ids.length + ' student(s)? They will be able to log in again.')) {
                                return;
                            }

                            selectBar.querySelectorAll('button').forEach(b => { b.disabled = true; });

                            try {
                                const response = await fetch(suspendUrl, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                    },
                                    body: JSON.stringify({ ids: ids, action: action, reason: reason ? reason.trim() : null }),
                                });

                                const result = await response.json().catch(() => ({}));

                                if (!response.ok) {
                                    throw new Error(result.message || ('HTTP ' + response.status));
                                }

                                window.alert(result.message);
                                table.ajax.reload(null, false);
                            } catch (error) {
                                window.alert('Could not update the students: ' + error.message);
                            } finally {
                                selectBar.querySelectorAll('button').forEach(b => { b.disabled = false; });
                            }
                        });
                    });

                    /* ---------- Suspend: one row (ask for an optional reason) ---------- */

                    tableElement.addEventListener('submit', function (event) {
                        const form = event.target.closest('[data-suspend-form]');

                        if (!form) {
                            return;
                        }

                        const reason = window.prompt(
                            'Suspend this student from the app?\n'
                            + 'They are signed out now and cannot log in until unsuspended.\n\n'
                            + 'Reason (optional):', ''
                        );

                        if (reason === null) {
                            event.preventDefault();
                            return;
                        }

                        form.querySelector('input[name="reason"]').value = reason.trim();
                    });
                });
            </script>

            {{-- Tabs: Student accounts / Sync to Moodle --}}
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const tabList = document.querySelector('[data-student-tabs]');

                    if (!tabList) {
                        return;
                    }

                    const tabs = Array.from(tabList.querySelectorAll('[data-tab]'));
                    const panels = Array.from(document.querySelectorAll('[data-tab-panel]'));
                    const storageKey = 'admin.students.tab';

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

                        panels.forEach(function (panel) {
                            panel.hidden = panel.dataset.tabPanel !== name;
                        });

                        // The students table was measured while hidden
                        if (typeof DataTable !== 'undefined') {
                            try {
                                DataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
                            } catch (error) {
                                // No visible table
                            }
                        }

                        try {
                            sessionStorage.setItem(storageKey, name);
                        } catch (error) {
                            // Storage unavailable: the tab just isn't remembered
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

                    let initial = '';
                    try {
                        initial = sessionStorage.getItem(storageKey) || '';
                    } catch (error) {
                        initial = '';
                    }

                    activate(initial || tabs[0].dataset.tab, false);
                });
            </script>

            {{-- Sync to Moodle --}}
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const form = document.querySelector('[data-moodle-sync-form]');

                    if (!form) {
                        return;
                    }

                    const previewUrl = @json(route('admin.students.moodle-sync.preview'));
                    const runUrl = @json(route('admin.students.moodle-sync.run'));
                    const majorsUrl = @json(url('/admin/manage/majors'));
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

                    const facultySelect = form.querySelector('#sync_faculty_code');
                    const majorSelect = form.querySelector('#sync_major_code');
                    const previewButton = form.querySelector('[data-sync-preview]');
                    const runButton = form.querySelector('[data-sync-run]');
                    const stopButton = form.querySelector('[data-sync-stop]');
                    const message = document.querySelector('[data-sync-message]');
                    const result = document.querySelector('[data-sync-result]');
                    const skips = document.querySelector('[data-sync-skips]');
                    const sample = document.querySelector('[data-sync-sample]');
                    const sampleWrap = document.querySelector('[data-sync-sample-wrap]');
                    const progress = document.querySelector('[data-sync-progress]');
                    const bar = document.querySelector('[data-sync-bar]');
                    const progressText = document.querySelector('[data-sync-progress-text]');

                    let previewed = null;   // filters the preview was made for
                    let toCreate = 0;
                    let running = false;
                    let stopRequested = false;

                    const fmt = n => Number(n).toLocaleString();

                    function showMessage(text, kind) {
                        message.textContent = text;
                        message.dataset.kind = kind || 'info';
                        message.hidden = !text;
                    }

                    function filters() {
                        return {
                            batch: form.batch.value,
                            faculty_code: form.faculty_code.value || null,
                            major_code: form.major_code.value || null,
                            skip_inactive: form.skip_inactive.checked ? 1 : 0,
                        };
                    }

                    async function post(url, payload) {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify(payload),
                        });

                        const body = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            const firstError = body.errors ? Object.values(body.errors)[0][0] : null;
                            throw new Error(firstError || body.message || ('HTTP ' + response.status));
                        }

                        return body;
                    }

                    function setBusy(busy) {
                        running = busy;
                        Array.from(form.elements).forEach(el => {
                            if (el !== stopButton) el.disabled = busy;
                        });
                        if (!busy) {
                            majorSelect.disabled = !facultySelect.value;
                        }
                        stopButton.hidden = !busy;
                    }

                    // Any filter change invalidates the preview
                    form.addEventListener('change', function (event) {
                        if (event.target === facultySelect) {
                            loadMajors(facultySelect.value);
                        }
                        previewed = null;
                        runButton.hidden = true;
                    });

                    async function loadMajors(facultyCode) {
                        majorSelect.innerHTML = '<option value="">All majors</option>';
                        majorSelect.disabled = true;

                        if (!facultyCode) {
                            return;
                        }

                        try {
                            const response = await fetch(majorsUrl + '/' + encodeURIComponent(facultyCode), {
                                headers: { 'Accept': 'application/json' },
                            });
                            const majors = await response.json();

                            (Array.isArray(majors) ? majors : []).forEach(function (major) {
                                const option = document.createElement('option');
                                option.value = major.major_code;
                                option.textContent = major.major_desc_e;
                                majorSelect.appendChild(option);
                            });
                        } catch (error) {
                            console.error('Majors failed to load:', error);
                        } finally {
                            majorSelect.disabled = running;
                        }
                    }

                    function renderPreview(data) {
                        result.hidden = false;
                        progress.hidden = true;

                        result.querySelector('[data-stat="in_sis"]').textContent = fmt(data.in_sis);
                        result.querySelector('[data-stat="already_in_moodle"]').textContent = fmt(data.already_in_moodle);
                        result.querySelector('[data-stat="to_create"]').textContent = fmt(data.to_create);
                        result.querySelector('[data-stat="skipped"]').textContent =
                            fmt(data.skipped_inactive + data.skipped_no_profile + data.skipped_no_name);

                        const parts = [];
                        if (data.skipped_inactive) parts.push(fmt(data.skipped_inactive) + ' inactive / dismissed / withdrawn / left');
                        if (data.skipped_no_profile) parts.push(fmt(data.skipped_no_profile) + ' without a student_profile_e record');
                        if (data.skipped_no_name) parts.push(fmt(data.skipped_no_name) + ' without a first name');
                        skips.textContent = parts.length ? 'Skipped: ' + parts.join(', ') + '.' : '';

                        sample.innerHTML = '';
                        data.sample.forEach(function (row) {
                            const tr = document.createElement('tr');
                            [row.username, row.name, row.email, row.faculty, row.batch].forEach(function (value) {
                                const td = document.createElement('td');
                                td.textContent = value || '—';
                                tr.appendChild(td);
                            });
                            sample.appendChild(tr);
                        });
                        sampleWrap.hidden = data.sample.length === 0;

                        toCreate = data.to_create;
                        runButton.hidden = toCreate === 0;
                        runButton.textContent = 'Create ' + fmt(toCreate) + ' Moodle account' + (toCreate === 1 ? '' : 's');
                    }

                    form.addEventListener('submit', async function (event) {
                        event.preventDefault();

                        if (!form.batch.value) {
                            showMessage('Select a batch first.', 'error');
                            form.batch.focus();
                            return;
                        }

                        setBusy(true);
                        stopButton.hidden = true;
                        showMessage('Checking SIS and Moodle…', 'info');

                        try {
                            const data = await post(previewUrl, filters());
                            previewed = JSON.stringify(filters());
                            renderPreview(data);
                            showMessage(data.to_create
                                ? fmt(data.to_create) + ' student(s) can be added to Moodle.'
                                : 'Everyone in this selection already has a Moodle account.', data.to_create ? 'info' : 'success');
                        } catch (error) {
                            showMessage('Preview failed: ' + error.message, 'error');
                        } finally {
                            setBusy(false);
                        }
                    });

                    stopButton.addEventListener('click', function () {
                        stopRequested = true;
                        stopButton.disabled = true;
                        showMessage('Stopping after the current group of students…', 'info');
                    });

                    runButton.addEventListener('click', async function () {
                        const current = JSON.stringify(filters());

                        if (previewed !== current) {
                            showMessage('The filters changed. Click Preview again first.', 'error');
                            return;
                        }

                        if (!window.confirm('Create ' + fmt(toCreate) + ' Moodle account(s) for batch ' + form.batch.value
                            + '?\nPassword for each: <student ID>@FUni')) {
                            return;
                        }

                        stopRequested = false;
                        stopButton.disabled = false;
                        setBusy(true);
                        progress.hidden = false;
                        sampleWrap.hidden = true;

                        let created = 0;
                        let attempted = 0;
                        const total = Math.max(toCreate, 1);

                        try {
                            while (!stopRequested) {
                                const chunk = await post(runUrl, JSON.parse(current));

                                created += chunk.created;
                                attempted += chunk.attempted;

                                bar.style.width = Math.min(100, Math.round((attempted / total) * 100)) + '%';
                                progressText.textContent = fmt(created) + ' created'
                                    + (chunk.remaining ? ', ' + fmt(chunk.remaining) + ' left…' : '');

                                if (chunk.attempted === 0 || chunk.remaining === 0) {
                                    break;
                                }
                            }

                            showMessage(stopRequested
                                ? 'Stopped. ' + fmt(created) + ' Moodle account(s) were created.'
                                : 'Done. ' + fmt(created) + ' Moodle account(s) created.', 'success');
                        } catch (error) {
                            showMessage('Stopped with an error after ' + fmt(created) + ' account(s): ' + error.message
                                + '. Click Preview to see what is left, then run again.', 'error');
                        } finally {
                            setBusy(false);
                            runButton.hidden = true;
                            previewed = null;
                        }
                    });
                });
            </script>
        @endpush
    @endsection
