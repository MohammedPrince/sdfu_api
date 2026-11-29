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

                {{-- Server-side DataTable: filters above + search box below apply to all students --}}
                <div class="table-responsive students-datatable-wrapper">

                    <table id="studentsTable" data-datatable="custom"
                        class="settings-table students-table display nowrap" style="width:100%">

                        <thead>
                            <tr>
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
                        order: [[0, 'asc']],

                        ajax: {
                            url: @json(route('admin.students.data')),
                            data: function (params) {
                                params.filters = filters;
                            },
                        },

                        columns: [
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
                });
            </script>
        @endpush
    @endsection
