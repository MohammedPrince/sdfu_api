@extends('admin.layouts.app')

@section('title', 'Push Notifications')

@section('page-title', 'Push Notifications')

@section('page-description', 'Send push notifications to all students in an academic group or to one student.')

@section('content')

    <div class="manage-page">

        {{-- =========================================================
             SUCCESS MESSAGE
             ========================================================= --}}

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif


        {{-- =========================================================
             ERROR MESSAGE
             ========================================================= --}}

        @if ($errors->any())

            <div class="alert alert-danger">

                <ul>

                    @foreach ($errors->all() as $error)
                        <li>
                            {{ $error }}
                        </li>
                    @endforeach

                </ul>

            </div>

        @endif


        {{-- =========================================================
             TABS
             Re-open the tab whose form failed validation.
             ========================================================= --}}

        @php
            $initialTab = match (true) {
                old('audience') !== null || old('frequency') !== null => 'campaigns',
                old('sequence') !== null => 'templates',
                old('student_index') !== null => 'students',
                old('welcome_title') !== null => 'welcome',
                old('faculty_code') !== null => 'group',
                default => '',
            };
        @endphp

        <div class="admin-tabs" role="tablist" aria-label="Notification tools" data-tabs
            data-initial-tab="{{ $initialTab }}">

            <button type="button" class="admin-tab" role="tab" id="tab-group" aria-controls="panel-group"
                data-tab="group" aria-selected="true">Academic group</button>

            <button type="button" class="admin-tab" role="tab" id="tab-students" aria-controls="panel-students"
                data-tab="students" aria-selected="false" tabindex="-1">Selected students</button>

            <button type="button" class="admin-tab" role="tab" id="tab-campaigns" aria-controls="panel-campaigns"
                data-tab="campaigns" aria-selected="false" tabindex="-1">Scheduled campaigns</button>

            <button type="button" class="admin-tab" role="tab" id="tab-templates" aria-controls="panel-templates"
                data-tab="templates" aria-selected="false" tabindex="-1">Templates</button>

            <button type="button" class="admin-tab" role="tab" id="tab-welcome" aria-controls="panel-welcome"
                data-tab="welcome" aria-selected="false" tabindex="-1">Welcome message</button>

        </div>


        {{-- =========================================================
             NOTIFICATION CARDS + PHONE PREVIEW
             ========================================================= --}}

        <div class="notification-grid has-preview" data-tab-group="group students welcome">


            {{-- =====================================================
                 PUSH TO ALL STUDENTS
                 ===================================================== --}}

            <div class="admin-card admin-tab-panel" role="tabpanel" id="panel-group" aria-labelledby="tab-group"
                data-tab-panel="group" data-preview-title="#title" data-preview-body="#body">

                <div class="admin-card-header">

                    <div>

                        <h3>
                            Push to All Students
                        </h3>

                        <p>
                            Send to every student who has the app installed. Leave the filters
                            empty to reach the whole university, or pick a faculty, major, batch
                            or semester to narrow it down.
                        </p>

                    </div>

                </div>


                <form method="POST" action="{{ route('admin.notifications.push') }}" data-push-all-form>

                    @csrf


                    {{-- =================================================
                         ACADEMIC GROUP
                         ================================================= --}}

                    <div class="settings-section">

                        <h4>
                            Academic Group
                        </h4>


                        <div class="form-grid">


                            {{-- Faculty --}}

                            <div class="form-group">

                                <label for="faculty_code">
                                    Faculty
                                </label>


                                <select name="faculty_code" id="faculty_code" class="form-control">

                                    <option value="">
                                        All faculties
                                    </option>


                                    @foreach ($faculties as $faculty)
                                        <option value="{{ $faculty->faculty_code }}"
                                            {{ old('faculty_code') == $faculty->faculty_code ? 'selected' : '' }}>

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


                                <select name="major_code" id="major_code" class="form-control" disabled>

                                    <option value="">
                                        All majors
                                    </option>

                                </select>

                            </div>


                            {{-- Batch --}}

                            <div class="form-group">

                                <label for="batch">
                                    Batch
                                </label>


                                <select name="batch" id="batch" class="form-control">

                                    <option value="">
                                        All batches
                                    </option>


                                    @foreach ($batches as $batch)
                                        <option value="{{ $batch->batch }}"
                                            {{ old('batch') == $batch->batch ? 'selected' : '' }}>

                                            {{ $batch->batch }}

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
                                        All semesters
                                    </option>


                                    @for ($semester = 1; $semester <= 10; $semester++)
                                        <option value="{{ $semester }}"
                                            {{ old('semester') == $semester ? 'selected' : '' }}>

                                            {{ $semester }}

                                        </option>
                                    @endfor

                                </select>

                            </div>

                        </div>

                    </div>


                    {{-- =================================================
                         NOTIFICATION
                         ================================================= --}}

                    <div class="settings-section">

                        <h4>
                            Notification
                        </h4>


                        <div class="form-grid">


                            <div class="form-group">

                                <label for="notification_type">
                                    Notification Type
                                </label>

                                <select name="notification_type" id="notification_type" class="form-control" required>

                                    <option value="">Select Type</option>
                                    <option value="general">Announcement</option>
                                    <option value="timetable">Timetable</option>
                                    <option value="result">Result</option>
                                    <option value="fees">Fees</option>

                                </select>

                            </div>


                            {{-- Title --}}

                            <div class="form-group">

                                <label for="title">
                                    Title
                                </label>


                                <input type="text" name="title" id="title" class="form-control"
                                    value="{{ old('title') }}" maxlength="255" required placeholder="Notification title">

                            </div>


                            {{-- Body --}}

                            <div class="form-group">

                                <label for="body">
                                    Body
                                </label>

                                <textarea name="body" id="body" class="form-control" rows="5" maxlength="2000" required
                                    placeholder="Write notification message...">{{ old('body') }}</textarea>

                            </div>

                        </div>

                    </div>


                    {{-- Submit --}}

                    <div class="form-actions">

                        <button type="submit" class="btn-primary">

                            Push to All Students

                        </button>

                    </div>

                </form>

            </div>


            {{-- =====================================================
                 PUSH TO SELECTED STUDENTS
                 ===================================================== --}}

            <div class="admin-card admin-tab-panel" role="tabpanel" id="panel-students"
                aria-labelledby="tab-students" data-tab-panel="students" data-preview-title="#one_title"
                data-preview-body="#one_body" hidden>

                <div class="admin-card-header">

                    <div>

                        <h3>
                            Push to One Student
                        </h3>

                        <p>
                            Send a notification directly to one student using the
                            student index number.
                        </p>

                    </div>

                </div>


                <form method="POST" action="{{ route('admin.notifications.push.one') }}">

                    @csrf


                    {{-- =================================================
                         STUDENT
                         ================================================= --}}

                    <div class="settings-section">

                        <h4>
                            Student
                        </h4>


                        <div class="form-grid">

                            <div class="form-group">

                                <label for="student_index">
                                    Student Index
                                </label>


                                <input type="text" name="student_index" id="student_index" class="form-control"
                                    value="{{ old('student_index') }}" maxlength="2000" required
                                    placeholder="Enter student indexes separated by commas">

                            </div>

                            <div class="form-group">

                                <label for="one_notification_type">
                                    Notification Type
                                </label>

                                <select name="notification_type" id="one_notification_type" class="form-control" required>

                                    <option value="">Select Type</option>
                                    <option value="general">Announcement</option>
                                    <option value="timetable">Timetable</option>
                                    <option value="result">Result</option>
                                    <option value="fees">Fees</option>

                                </select>

                            </div>

                        </div>

                    </div>


                    {{-- =================================================
                         NOTIFICATION
                         ================================================= --}}

                    <div class="settings-section">

                        <h4>
                            Notification
                        </h4>


                        <div class="form-grid">


                            {{-- Title --}}

                            <div class="form-group">

                                <label for="one_title">
                                    Title
                                </label>


                                <input type="text" name="title" id="one_title" class="form-control"
                                    value="{{ old('title') }}" maxlength="255" required
                                    placeholder="Notification title">

                            </div>


                            {{-- Body --}}

                            <div class="form-group">

                                <label for="one_body">
                                    Body
                                </label>


                                <textarea name="body" id="one_body" class="form-control" rows="5" maxlength="2000" required
                                    placeholder="Write notification message...">{{ old('body') }}</textarea>

                            </div>

                        </div>

                    </div>


                    {{-- Submit --}}

                    <div class="form-actions">

                        <button type="submit" class="btn-primary">

                            Push Notification

                        </button>

                    </div>

                </form>

            </div>


            {{-- =====================================================
                 WELCOME MESSAGE (first login only)
                 ===================================================== --}}

            <div class="admin-card admin-tab-panel" role="tabpanel" id="panel-welcome"
                aria-labelledby="tab-welcome" data-tab-panel="welcome" data-preview-title="#welcome_title"
                data-preview-body="#welcome_body" hidden>

                <div class="admin-card-header">

                    <div>
                        <h3>Welcome Message</h3>
                        <p>
                            Sent once to every new student on their first login: it goes into their
                            inbox and is pushed to their phone as soon as the app registers it.
                        </p>
                    </div>

                    <span class="status-badge {{ $welcome->is_active ? 'active' : 'inactive' }}">
                        {{ $welcome->is_active ? 'On' : 'Off' }}
                    </span>

                </div>


                <form method="POST" action="{{ route('admin.notifications.welcome.update') }}">

                    @csrf
                    @method('PUT')

                    <div class="settings-section">

                        <h4>Message</h4>

                        <div class="form-grid">

                            <div class="form-group">
                                <label for="welcome_type">Notification Type</label>

                                <select name="welcome_type" id="welcome_type" class="form-control" required>
                                    @foreach (\App\Models\WelcomeNotification::TYPES as $value => $label)
                                        <option value="{{ $value }}"
                                            {{ old('welcome_type', $welcome->type) === $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="welcome_title">Title</label>

                                <input type="text" name="welcome_title" id="welcome_title" class="form-control"
                                    value="{{ old('welcome_title', $welcome->title) }}" maxlength="255" required>
                            </div>

                            <div class="form-group">
                                <label for="welcome_body">Body</label>

                                <textarea name="welcome_body" id="welcome_body" class="form-control" rows="7"
                                    maxlength="2000" required>{{ old('welcome_body', $welcome->body) }}</textarea>

                                <small class="form-text text-muted">
                                    You can use <code>{first_name}</code> or <code>{name}</code>
                                    to include the student's name.
                                </small>
                            </div>

                        </div>

                    </div>

                    <div class="settings-section">

                        <h4>Delivery</h4>

                        <div class="status-list">

                            <div class="status-item">

                                <div class="status-info">
                                    <strong>Send to new students</strong>
                                    <span>
                                        Once per student, on the first login. Delivered to
                                        {{ number_format($welcomedSince) }} new
                                        {{ $welcomedSince === 1 ? 'student' : 'students' }} so far.
                                    </span>
                                </div>

                                <label class="switch">
                                    <input type="hidden" name="welcome_active" value="0">
                                    <input type="checkbox" name="welcome_active" id="welcome_active" value="1"
                                        aria-label="Send to new students"
                                        {{ old('welcome_active', $welcome->is_active) ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>

                            </div>

                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Save Welcome Message</button>
                    </div>

                </form>

            </div>


            {{-- =====================================================
                 PHONE PREVIEW (follows the open form)
                 ===================================================== --}}

            <aside class="admin-card notification-preview" aria-label="Notification preview">

                <h3>Preview on phone</h3>

                <div class="notification-preview-screen">

                    <div class="notification-preview-card">

                        <img src="{{ asset('images/logo.png') }}" alt="">

                        <div class="notification-preview-body">

                            <div class="notification-preview-meta">
                                <span>STUDENT DESK</span>
                                <span>now</span>
                            </div>

                            <strong data-preview-out="title">Notification title</strong>

                            <p data-preview-out="body">Your message will appear here.</p>

                        </div>

                    </div>

                </div>

                <p class="notification-preview-hint">
                    Long messages are cut off on the lock screen; students see the full text in the app.
                </p>

            </aside>

        </div>


        <div class="admin-tab-panel" role="tabpanel" id="panel-campaigns" aria-labelledby="tab-campaigns"
            data-tab-panel="campaigns" hidden>
            @include('admin.partials.scheduled-campaigns')
        </div>

        <div class="admin-tab-panel" role="tabpanel" id="panel-templates" aria-labelledby="tab-templates"
            data-tab-panel="templates" hidden>
            @include('admin.partials.campaign-templates')
        </div>


        {{-- =========================================================
             PUSHED NOTIFICATIONS
             ========================================================= --}}

        <div class="admin-card saved-settings-card">


            {{-- =====================================================
                 HEADER
                 ===================================================== --}}

            <div class="admin-card-header">

                <div>

                    <h3>
                        Pushed Notifications
                    </h3>

                    <p>
                        Notification history sent to students through the
                        Student Desk application.
                    </p>

                </div>


                <div class="notifications-count">

                    <strong>
                        {{ number_format($notificationsTotal) }}
                    </strong>

                    <span>
                        {{ $notificationsTotal === 1 ? 'Notification' : 'Notifications' }}
                    </span>

                </div>

            </div>


            {{-- =====================================================
                 TABLE (DataTables, server-side, searchable by index)
                 ===================================================== --}}

            <div class="notification-history-wrapper">

                {{-- Shown while rows are ticked --}}
                <div class="notification-bulk-bar" data-bulk-bar hidden>
                    <span><strong data-bulk-count>0</strong> selected</span>
                    <button type="button" class="btn-danger btn-sm" data-bulk-delete="one">Delete selected</button>
                    <button type="button" class="btn-secondary btn-sm" data-bulk-delete="send"
                        title="Also delete each selected message for every student who received it in the same send">
                        Delete selected for all recipients
                    </button>
                    <button type="button" class="btn-secondary btn-sm" data-bulk-clear>Clear</button>
                </div>

                <table id="pushedNotificationsTable" data-datatable="custom"
                    class="settings-table notification-history-table display nowrap" style="width:100%">

                    <thead>
                        <tr>
                            <th data-priority="1" data-orderable="false" class="notification-select-cell">
                                <input type="checkbox" class="notification-select-all"
                                    aria-label="Select all notifications on this page">
                            </th>
                            <th data-priority="3">Student</th>
                            <th data-priority="1">Student Index</th>
                            <th data-priority="2">Title</th>
                            <th data-priority="6">Message</th>
                            <th data-priority="7">Type</th>
                            <th data-priority="5">Status</th>
                            <th data-priority="4">Sent At</th>
                            <th data-priority="2" data-orderable="false">Actions</th>
                        </tr>
                    </thead>

                    <tbody></tbody>

                </table>

                {{-- One "Delete all" for the whole table (follows the student-index search) --}}
                <div class="notification-table-footer">
                    <button type="button" class="btn-danger-outline btn-sm" data-delete-all hidden>
                        Delete all
                    </button>
                </div>

            </div>

        </div>

    </div>


    {{-- =========================================================
         SCRIPTS
         ========================================================= --}}

    @push('scripts')
        <script>
            window.adminMajorsUrl = @json(url('/admin/manage/majors'));
        </script>

        <script src="{{ asset('js/admin/script.js') }}"></script>

        {{-- Group push: "All majors" label after faculty change + confirm a whole-university send --}}
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const form = document.querySelector('[data-push-all-form]');
                const faculty = document.getElementById('faculty_code');
                const major = document.getElementById('major_code');

                if (!form) {
                    return;
                }

                // script.js resets the list to "Select Major"; here an empty major means all majors
                if (faculty && major) {
                    new MutationObserver(function () {
                        const first = major.options[0];

                        if (first && first.value === '' && first.textContent.trim() === 'Select Major') {
                            first.textContent = 'All majors';
                        }
                    }).observe(major, { childList: true });
                }

                form.addEventListener('submit', function (event) {
                    const filtered = ['faculty_code', 'major_code', 'batch', 'semester']
                        .some(function (name) {
                            const field = form.elements[name];
                            return field && !field.disabled && field.value !== '';
                        });

                    const message = filtered
                        ? 'Send this notification to every student with the app installed in the selected group?'
                        : 'No filter selected. Send this notification to ALL students in the university who have the app installed?';

                    if (!window.confirm(message)) {
                        event.preventDefault();
                        return;
                    }

                    const button = form.querySelector('button[type="submit"]');

                    if (button) {
                        // Stop a double click from sending twice
                        setTimeout(function () {
                            button.disabled = true;
                            button.textContent = 'Sending…';
                        }, 0);
                    }
                });
            });
        </script>

        {{-- Tabs + live phone preview --}}
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const tabList = document.querySelector('[data-tabs]');

                if (!tabList) {
                    return;
                }

                const tabs = Array.from(tabList.querySelectorAll('[data-tab]'));
                const panels = Array.from(document.querySelectorAll('[data-tab-panel]'));
                const groups = Array.from(document.querySelectorAll('[data-tab-group]'));
                const storageKey = 'admin.notifications.tab';
                const names = tabs.map(tab => tab.dataset.tab);

                const previewTitle = document.querySelector('[data-preview-out="title"]');
                const previewBody = document.querySelector('[data-preview-out="body"]');
                let unbindPreview = function () {};

                function bindPreview(panel) {
                    unbindPreview();

                    const titleInput = panel && panel.dataset.previewTitle
                        ? document.querySelector(panel.dataset.previewTitle) : null;
                    const bodyInput = panel && panel.dataset.previewBody
                        ? document.querySelector(panel.dataset.previewBody) : null;

                    if (!titleInput || !bodyInput || !previewTitle || !previewBody) {
                        return;
                    }

                    const render = function () {
                        previewTitle.textContent = titleInput.value.trim() || 'Notification title';
                        previewBody.textContent = bodyInput.value.trim() || 'Your message will appear here.';
                    };

                    titleInput.addEventListener('input', render);
                    bodyInput.addEventListener('input', render);
                    render();

                    unbindPreview = function () {
                        titleInput.removeEventListener('input', render);
                        bodyInput.removeEventListener('input', render);
                    };
                }

                function activate(name, focusTab) {
                    if (!names.includes(name)) {
                        name = names[0];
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

                    groups.forEach(function (group) {
                        group.hidden = !group.dataset.tabGroup.split(' ').includes(name);
                    });

                    bindPreview(panels.find(panel => panel.dataset.tabPanel === name));

                    // Re-measure DataTables that were hidden while their tab was closed
                    if (typeof DataTable !== 'undefined') {
                        try {
                            DataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
                        } catch (error) {
                            // No visible tables, or Responsive not loaded
                        }
                    }

                    try {
                        sessionStorage.setItem(storageKey, name);
                    } catch (error) {
                        // Storage unavailable (private mode) — tab just won't be remembered
                    }
                }

                tabs.forEach(function (tab, index) {
                    tab.addEventListener('click', function () {
                        activate(tab.dataset.tab, false);
                    });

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

                // Validation errors win, then the tab used last in this browser tab
                let initial = tabList.dataset.initialTab;

                if (!initial) {
                    try {
                        initial = sessionStorage.getItem(storageKey) || '';
                    } catch (error) {
                        initial = '';
                    }
                }

                activate(initial || names[0], false);
            });
        </script>

        {{-- DataTables is loaded in the admin layout; this table is server-side --}}

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const tableElement = document.getElementById('pushedNotificationsTable');

                if (!tableElement || typeof DataTable === 'undefined') {
                    return;
                }

                // Show load errors (e.g. expired session) in the console instead of an alert
                DataTable.ext.errMode = 'none';

                const table = new DataTable(tableElement, {
                    serverSide: true,
                    processing: true,
                    responsive: true,
                    autoWidth: false,
                    searchDelay: 400,
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[7, 'desc']],

                    ajax: {
                        url: @json(route('admin.notifications.data')),
                    },

                    columns: [
                        { data: 'select', orderable: false, searchable: false, className: 'notification-select-cell' },
                        { data: 'student' },
                        { data: 'student_index' },
                        { data: 'title' },
                        { data: 'message' },
                        { data: 'type' },
                        { data: 'status' },
                        { data: 'sent_at' },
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
                        searchPlaceholder: 'Search by student index...',
                        lengthMenu: '_MENU_ per page',
                        info: 'Showing _START_ to _END_ of _TOTAL_ results',
                        infoEmpty: 'No results',
                        infoFiltered: '(filtered from _MAX_)',
                        emptyTable: 'No pushed notifications yet.',
                        zeroRecords: 'No notifications found for this student index.',
                        processing: 'Loading...',
                    },
                });

                table.on('error.dt', function (event, settings, techNote, message) {
                    console.error('Pushed notifications table error:', message);
                });

                // Row Delete / bulk delete of ticked rows (optionally for every recipient
                // of the same send) / one Delete all under the table. Row clicks are
                // delegated on the wrapper so they also work inside Responsive child rows.
                const wrapper = tableElement.closest('.notification-history-wrapper');
                const deleteUrl = @json(route('admin.notifications.destroy', ['notification' => '__ID__']));
                const bulkDeleteUrl = @json(route('admin.notifications.destroy.many'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const countOut = document.querySelector('.notifications-count strong');
                const countLabel = document.querySelector('.notifications-count span');
                const bulkBar = wrapper.querySelector('[data-bulk-bar]');
                const bulkCount = wrapper.querySelector('[data-bulk-count]');
                const bulkButtons = Array.from(wrapper.querySelectorAll('[data-bulk-delete]'));
                const deleteAllUrl = @json(route('admin.notifications.destroy.all'));
                const deleteAllButton = wrapper.querySelector('[data-delete-all]');
                const selectAll = tableElement.querySelector('.notification-select-all');

                function rowBoxes() {
                    return Array.from(tableElement.querySelectorAll('tbody .notification-select'));
                }

                function selectedIds() {
                    return rowBoxes().filter(box => box.checked).map(box => Number(box.value));
                }

                function refreshSelection() {
                    const boxes = rowBoxes();
                    const ticked = boxes.filter(box => box.checked).length;

                    bulkBar.hidden = ticked === 0;
                    bulkCount.textContent = ticked;

                    boxes.forEach(box => box.closest('tr').classList.toggle('is-selected', box.checked));

                    if (selectAll) {
                        selectAll.checked = boxes.length > 0 && ticked === boxes.length;
                        selectAll.indeterminate = ticked > 0 && ticked < boxes.length;
                    }
                }

                async function sendDelete(url, payload) {
                    const response = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const result = await response.json();

                    if (countOut) {
                        countOut.textContent = Number(result.total).toLocaleString();
                    }
                    if (countLabel) {
                        countLabel.textContent = result.total === 1 ? 'Notification' : 'Notifications';
                    }

                    // Stay on the current page; if it is now past the end, go to the last page
                    table.ajax.reload(function () {
                        const info = table.page.info();
                        if (info.page > 0 && info.start >= info.recordsDisplay) {
                            table.page('last').draw('page');
                        }
                    }, false);
                }

                // Every redraw (paging, search, sort, reload) starts with nothing ticked
                table.on('draw', refreshSelection);

                // A tick must not open/close the Responsive details row of its cell
                tableElement.addEventListener('click', function (event) {
                    if (event.target.matches('.notification-select, .notification-select-all')) {
                        event.stopPropagation();
                    }
                }, true);

                wrapper.addEventListener('change', function (event) {
                    if (event.target === selectAll) {
                        rowBoxes().forEach(box => { box.checked = selectAll.checked; });
                    }
                    if (event.target.matches('.notification-select, .notification-select-all')) {
                        refreshSelection();
                    }
                });

                wrapper.querySelector('[data-bulk-clear]').addEventListener('click', function () {
                    rowBoxes().forEach(box => { box.checked = false; });
                    refreshSelection();
                });

                bulkButtons.forEach(function (bulkDelete) {
                    bulkDelete.addEventListener('click', async function () {
                        const ids = selectedIds();

                        if (ids.length === 0) {
                            return;
                        }

                        const forAll = bulkDelete.dataset.bulkDelete === 'send';
                        const plural = ids.length === 1 ? '' : 's';
                        const question = forAll
                            ? 'Delete the ' + ids.length + ' selected message' + plural
                                + ' for EVERY student who received them in the same send?\nThey will also disappear from the students\' app.'
                            : 'Delete ' + ids.length + ' selected notification' + plural
                                + '?\nThey will also disappear from the students\' app.';

                        if (!window.confirm(question)) {
                            return;
                        }

                        bulkButtons.forEach(button => { button.disabled = true; });

                        try {
                            await sendDelete(bulkDeleteUrl, { ids: ids, scope: forAll ? 'send' : 'one' });
                        } catch (error) {
                            console.error('Bulk delete failed:', error);
                            window.alert('Could not delete the selected notifications. Please refresh the page and try again.');
                        } finally {
                            bulkButtons.forEach(button => { button.disabled = false; });
                        }
                    });
                });

                // One "Delete all" under the table: everything, or only the searched student index
                function refreshDeleteAll() {
                    const info = table.page.info();
                    const search = table.search().trim();

                    deleteAllButton.hidden = info.recordsDisplay === 0;
                    deleteAllButton.textContent = search
                        ? 'Delete all ' + info.recordsDisplay.toLocaleString() + ' matching "' + search + '"'
                        : 'Delete all ' + info.recordsDisplay.toLocaleString() + ' notifications';
                }

                table.on('draw', refreshDeleteAll);

                deleteAllButton.addEventListener('click', async function () {
                    const info = table.page.info();
                    const search = table.search().trim();
                    const what = search
                        ? info.recordsDisplay.toLocaleString() + ' notification(s) of students matching "' + search + '"'
                        : 'ALL ' + info.recordsDisplay.toLocaleString() + ' pushed notifications';

                    const typed = window.prompt(
                        'This deletes ' + what + ', also from the students\' app. It cannot be undone.\n\nType DELETE to confirm:'
                    );

                    if (typed === null) {
                        return;
                    }

                    if (typed.trim() !== 'DELETE') {
                        window.alert('Nothing was deleted. Type DELETE in capital letters to confirm.');
                        return;
                    }

                    deleteAllButton.disabled = true;

                    try {
                        await sendDelete(deleteAllUrl, { search: search, confirm: 'DELETE' });
                    } catch (error) {
                        console.error('Delete all failed:', error);
                        window.alert('Could not delete the notifications. Please refresh the page and try again.');
                    } finally {
                        deleteAllButton.disabled = false;
                    }
                });

                wrapper.addEventListener('click', async function (event) {
                    const button = event.target.closest('[data-delete-notification]');

                    if (!button) {
                        return;
                    }

                    if (!window.confirm('Delete this notification for this student?\nIt will also disappear from their app.')) {
                        return;
                    }

                    button.disabled = true;

                    try {
                        await sendDelete(deleteUrl.replace('__ID__', button.dataset.deleteNotification), {});
                    } catch (error) {
                        console.error('Delete notification failed:', error);
                        window.alert('Could not delete the notification. Please refresh the page and try again.');
                        button.disabled = false;
                    }
                });

                // Numeric keyboard on phones for the index search box
                const searchInput = document.querySelector('#pushedNotificationsTable_wrapper .dt-search input');

                if (searchInput) {
                    searchInput.setAttribute('inputmode', 'numeric');
                }
            });
        </script>
    @endpush

@endsection
