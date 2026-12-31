<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdminService;
use App\Services\MoodleSyncService;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;


class MainController extends Controller
{
    protected $adminService;
    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    public function testConnection()
    {
        $url = 'http://41.41.217.230/ott/api/index.php?faculty_code=2&major_code=2&batch=2022&semester=1&ttid=40';

        try {

            $response = Http::acceptJson()
                ->connectTimeout(15)
                ->timeout(30)
                ->get($url, [
                    'faculty_code' => 3,
                    'major_code' => 3,
                    'batch' => 2023,
                    'semester' => 2,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Connection successful',
                'http_code' => $response->status(),
                'data' => $response->json(),
            ], $response->status());

        } catch (\Illuminate\Http\Client\ConnectionException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Connection failed',
                'error' => $e->getMessage(),
            ], 500);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Request failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function index()
    {
        Helper::recordVisitor();

        $visitorCount = Helper::visitorCount();
        $applicationStatus = Helper::checkApplicationStatus();

        return view('home', compact('visitorCount', 'applicationStatus'));
    }

    public function privacyPolicy()
    {
        return view('privacy-policy');
    }

    public function dashboard()
    {

        $studentCount = $this->adminService->countStudents();

        $courseCount = $this->adminService->countCourses();

        $notificationCount = $this->adminService->countNotifications();

        $visitorCount = $this->adminService->getVisitorCounts();

        $applicationOverview = $this->adminService->getApplicationOverview();

        $recentNotifications = $this->adminService->getRecentNotifications();

        return view('admin.dashboard', compact(
            'studentCount',
            'courseCount',
            'notificationCount',
            'visitorCount',
            'applicationOverview',
            'recentNotifications'
        ));
    }

    public function manageApplication(Request $request)
    {
        $editAppVersion = null;
        $settings = null;

        $faculties = $this->adminService->getFaculties();
        $majors = $this->adminService->getMajors();
        $batches = $this->adminService->getBatches();
        $savedSettings = $this->adminService->getSavedSettings();
        $appVersions = $this->adminService->getAppVersions();

        $editSetting = null;

        if ($request->filled('edit')) {

            $editSetting = SystemSetting::find(
                $request->integer('edit')
            );
        }

        if ($request->filled('edit_version')) {

            $editAppVersion = $this->adminService->getAppVersion(
                (int) $request->input('edit_version')
            );
        }

        return view('admin.manage', compact(
            'faculties',
            'majors',
            'batches',
            'settings',
            'savedSettings',
            'editSetting',
            'appVersions',
            'editAppVersion'
        ));
    }

    public function storeAppVersion(Request $request)
    {
        $validated = $request->validate([
            'platform' => [
                'required',
                'string',
                Rule::in(['ios', 'android']),
            ],

            'minimum_version' => [
                'required',
                'string',
                'max:30',
                'regex:/^\d+(\.\d+){0,3}$/',
            ],

            'app_url' => [
                'required',
                'url',
                'max:2048',
            ],

            'force_update' => [
                'nullable',
                'boolean',
            ],
        ]);


        $validated['created_by'] = auth()->id();

        $storeAppVersion = $this->adminService->storeAppVersion($validated);
        if (!$storeAppVersion) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to add app version.');
        }

        return redirect()
            ->route('admin.manage')
            ->with('success', 'App version added successfully.');
    }

    public function updateAppVersion(Request $request, $id)
    {
        $validated = $request->validate([
            'platform' => [
                'required',
                'string',
                Rule::in(['ios', 'android']),
            ],

            'minimum_version' => [
                'required',
                'string',
                'max:30',
                'regex:/^\d+(\.\d+){0,3}$/',
            ],

            'app_url' => [
                'required',
                'url',
                'max:2048',
            ],

            'force_update' => [
                'nullable',
                'boolean',
            ],
        ]);

        $validated['id'] = $id;

        $updated = $this->adminService->updateAppVersion($validated);

        if (!$updated) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to update app version.');
        }

        return redirect()
            ->route('admin.manage')
            ->with('success', 'App version updated successfully.');
    }

    public function deleteAppVersion(int $id)
    {
        $result = $this->adminService->deleteAppVersion($id);

        return redirect()
            ->route('admin.manage')
            ->with(
                'success',
                $result['platform'] . ' app version deleted successfully.'
            );
    }

    public function updateApplication(Request $request)
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:system_settings,id'],

            // Each one is optional: empty = all faculties / majors / batches / semesters
            'faculty_code' => ['nullable', 'string', 'max:50'],
            'major_code' => ['nullable', 'string', 'max:50'],
            'batch' => ['nullable', 'string', 'max:50'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],

            'api_active' => ['required', 'boolean'],
            'fee_active' => ['required', 'boolean'],
            'result_active' => ['required', 'boolean'],
            'timetable_active' => ['required', 'boolean'],

            // Also give the narrower saved settings inside this group the same values
            'apply_to_narrower' => ['nullable', 'boolean'],
        ]);

        // Majors are listed per faculty, so a major needs its faculty
        if (filled($validated['major_code'] ?? null) && blank($validated['faculty_code'] ?? null)) {
            return redirect()->back()->withInput()
                ->withErrors(['major_code' => 'Select the faculty of this major, or leave the major empty.']);
        }

        $scope = [];

        foreach (SystemSetting::SCOPE as $column) {
            $scope[$column] = filled($validated[$column] ?? null) ? $validated[$column] : null;
        }

        $features = [];

        foreach (SystemSetting::FEATURES as $feature) {
            $features[$feature] = $request->boolean($feature);
        }

        /*
        |--------------------------------------------------------------------------
        | Save the rule (edit by id, or create/update by its scope)
        |--------------------------------------------------------------------------
        */

        $setting = !empty($validated['id']) ? SystemSetting::findOrFail($validated['id']) : null;

        // Editing a rule into the scope of another saved rule: update that one instead
        $sameScope = SystemSetting::query();

        foreach ($scope as $column => $value) {
            $value === null ? $sameScope->whereNull($column) : $sameScope->where($column, $value);
        }

        $existing = $sameScope->when($setting, fn($q) => $q->whereKeyNot($setting->id))->first();

        if ($setting && $existing) {
            $setting->delete();
            $setting = $existing;
        }

        $setting ??= $existing ?? new SystemSetting();
        $setting->fill($scope + $features + ['user_id' => auth()->id()])->save();

        /*
        |--------------------------------------------------------------------------
        | Apply to the narrower rules inside this group
        |--------------------------------------------------------------------------
        | A narrower saved rule wins for its students. So "Disable for all" only
        | reaches everyone if those rules get the same values too.
        |--------------------------------------------------------------------------
        */

        $narrowerUpdated = 0;

        if ($request->boolean('apply_to_narrower')) {
            $narrower = SystemSetting::query()->whereKeyNot($setting->id);

            foreach ($scope as $column => $value) {
                if ($value !== null) {
                    $narrower->where($column, $value);
                }
            }

            $narrowerUpdated = $narrower->update($features + ['updated_at' => now()]);
        }

        $label = $this->settingScopeLabel($setting);
        $message = "Application settings saved for {$label}.";

        if ($narrowerUpdated > 0) {
            $message .= " Also applied to {$narrowerUpdated} more specific "
                . ($narrowerUpdated === 1 ? 'setting' : 'settings') . ' inside this group.';
        }

        return redirect()
            ->route('admin.manage')
            ->with('success', $message);
    }

    /**
     * Remove a saved rule: its students fall back to the next broader rule
     * (or to fully active when none applies).
     */
    public function deleteApplicationSetting(SystemSetting $setting)
    {
        $label = $this->settingScopeLabel($setting);

        $setting->delete();

        return redirect()
            ->route('admin.manage')
            ->with('success', "Removed the setting for {$label}. Those students now follow the broader settings.");
    }

    private function settingScopeLabel(SystemSetting $setting): string
    {
        if ($setting->isGlobal()) {
            return 'all students';
        }

        $parts = [];

        if (filled($setting->faculty_code)) {
            $faculty = $this->adminService->getFaculties()->firstWhere('faculty_code', $setting->faculty_code);
            $parts[] = $faculty->faculty_desc_e ?? 'faculty ' . $setting->faculty_code;
        }

        if (filled($setting->major_code)) {
            $major = $this->adminService->getMajors()
                ->where('faculty_code', $setting->faculty_code)
                ->firstWhere('major_code', $setting->major_code);
            $parts[] = $major->major_desc_e ?? 'major ' . $setting->major_code;
        }

        if (filled($setting->batch)) {
            $parts[] = 'batch ' . $setting->batch;
        }

        if (filled($setting->semester)) {
            $parts[] = 'semester ' . $setting->semester;
        }

        return trim(implode(', ', $parts));
    }

    public function getMajors(string $faculty_code)
    {
        $majors = $this->adminService->getMajorsByFaculty($faculty_code);

        return response()->json($majors);
    }

    //Studnets Start
    public function students(Request $request)
    {

        $filters = [
            'search' => trim($request->input('search', '')),
            'faculty_code' => $request->input('faculty_code'),
            'major_code' => $request->input('major_code'),
            'batch' => $request->input('batch'),
            'semester' => $request->input('semester'),
            'status' => $request->input('status'),
        ];

        $students = $this->adminService->getStudents($filters);
        $faculties = $this->adminService->getFaculties();
        $majors = $this->adminService->getMajors();
        $batches = $this->adminService->getStudentBatches();

        // "Sync to Moodle" tab: batches come from the SIS, not from app users
        $sisBatches = app(MoodleSyncService::class)->batches();

        return view('admin.students', compact(
            'students',
            'faculties',
            'majors',
            'batches',
            'filters',
            'sisBatches'
        ));
    }
    /**
     * Server-side data for the Students DataTable.
     * The filter form values arrive as filters[...]; DataTables sends paging, search and order.
     */
    public function studentsData(Request $request): JsonResponse
    {
        $filters = [
            'search' => trim((string) $request->input('filters.search', '')),
            'faculty_code' => $request->input('filters.faculty_code'),
            'major_code' => $request->input('filters.major_code'),
            'batch' => $request->input('filters.batch'),
            'semester' => $request->input('filters.semester'),
            'status' => $request->input('filters.status'),
        ];

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $search = trim((string) $request->input('search.value', ''));
        $direction = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';

        // Column index sent by DataTables -> sortable field (same order as the table headers)
        $columns = ['select', 'student', 'faculty', 'major', 'batch', 'semester', 'status', 'devices', 'last_activity', 'actions'];
        $orderBy = $columns[(int) $request->input('order.0.column', 1)] ?? 'student';

        $result = $this->adminService->getStudentsTable($filters, $search, $start, $length, $orderBy, $direction);

        $data = $result['rows']->map(function (User $student) {

            $lastSeen = $student->devices_max_last_seen_at
                ? Carbon::parse($student->devices_max_last_seen_at)
                : null;

            return [
                'select' => '<input type="checkbox" class="notification-select student-select" value="' . (int) $student->id . '"'
                    . ' data-suspended="' . ($student->suspended_at ? '1' : '0') . '"'
                    . ' aria-label="Select ' . e($student->name) . '">',

                'student' => '<div class="student-table-info"><div>'
                    . '<strong>' . e($student->name) . '</strong>'
                    . '<span>' . e($student->stud_index) . '</span>'
                    . ($student->email ? '<small>' . e($student->email) . '</small>' : '')
                    . '</div></div>',

                'faculty' => '<span class="student-academic-name">' . e($student->faculty_desc_e) . '</span>',

                'major' => '<span class="student-academic-name">' . e($student->major_desc_e) . '</span>',

                'batch' => e($student->batch),

                'semester' => e($student->semester),

                'status' => match (true) {
                    !$student->account_active => '<span class="status-badge inactive">Disabled</span>',
                    $student->suspended_at !== null => '<span class="status-badge suspended" title="'
                        . e('Suspended ' . $student->suspended_at->format('d M Y h:i A')
                            . ($student->suspension_reason ? ' - ' . $student->suspension_reason : ''))
                        . '">Suspended</span>',
                    default => '<span class="status-badge active">Active</span>',
                },

                'devices' => '<span class="student-device-count">' . (int) $student->devices_count . '</span>',

                'last_activity' => $lastSeen
                    ? '<div class="student-last-activity"><strong>' . $lastSeen->format('d M Y')
                        . '</strong><span>' . $lastSeen->format('h:i A') . '</span></div>'
                    : '<span class="student-never">Never</span>',

                'actions' => view('admin.partials.student-actions', ['student' => $student])->render(),
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data' => $data,
        ]);
    }

    public function showStudents(string $studentId)
    {
        $id = base64_decode($studentId, true);

        if ($id === false || !ctype_digit($id)) {
            abort(404);
        }

        $student = User::where('id', (int) $id)->where('role_id', Helper::STUDENT_ROLE)->firstOrFail();
        $student = $this->adminService->getStudentDetails($student);
        $devices = $student->devices()->latest('last_seen_at')->paginate(5);

        return view('admin.student-details', compact('student', 'devices'));
    }

    public function updateStudentStatus(Request $request, string $studentId)
    {
        $id = base64_decode($studentId, true);

        if ($id === false || !ctype_digit($id)) {
            abort(404);
        }

        $student = User::where('id', (int) $id)->where('role_id', Helper::STUDENT_ROLE)->firstOrFail();
        $isActive = $request->boolean('is_active');

        $this->adminService->updateStudentStatus($student, $isActive);

        return redirect()
            ->route('admin.students.show', [
                'studentId' => $studentId,
            ])
            ->with(
                'success',
                $isActive
                ? 'Student account activated successfully.'
                : 'Student account disabled successfully.'
            );
    }
    public function resetPassword(Request $request, string $studentId)
    {
        $id = base64_decode($studentId, true);

        if ($id === false || !ctype_digit($id)) {
            abort(404);
        }

        $student = User::where('id', (int) $id)->where('role_id', Helper::STUDENT_ROLE)->firstOrFail();

        $studIndex = $student->stud_index;

        $success = $this->adminService->resetStudentPassword($studIndex);

        if ($success) {
            return redirect()
                ->back()
                ->with('success', 'Student password has been reset to the Moodle default password.');
        } else {
            return redirect()
                ->back()
                ->with('error', 'Failed to reset student password. Moodle password not found or update failed.');
        }
    }

    public function reports(Request $request)
    {
        $validated = $request->validate([
            'faculty_code' => ['nullable', 'string', 'max:50'],
            'major_code' => ['nullable', 'string', 'max:50'],
            'batch' => ['nullable', 'string', 'max:50'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $report = $this->adminService->getReports($validated);

        $faculties = $this->adminService->getFaculties();
        $batches = $this->adminService->getBatches();

        $majors = collect();

        if (!empty($validated['faculty_code'])) {
            $majors = $this->adminService->getMajorsByFaculty(
                $validated['faculty_code']
            );
        }

        return view('admin.reports', [
            'report' => $report,
            'faculties' => $faculties,
            'majors' => $majors,
            'batches' => $batches,
            'filters' => $validated,
        ]);
    }

    //Disable Account
    public function updateStudentAccountStatus($studentId)
    {
        $studentId = base64_decode($studentId, true);

        if (!$studentId || !is_numeric($studentId)) {
            return redirect()
                ->back()
                ->with('error', 'Invalid student account.');
        }

        $result = $this->adminService->toggleStudentAccountStatus((int) $studentId);

        if (!$result['success']) {
            return redirect()
                ->back()
                ->with('error', $result['message']);
        }

        return redirect()
            ->back()
            ->with('success', $result['message']);
    }

    /**
     * Suspend / unsuspend one student from the row actions.
     */
    public function suspendStudent(Request $request, string $studentId)
    {
        $id = base64_decode($studentId, true);

        if ($id === false || !ctype_digit($id)) {
            return redirect()->back()->with('error', 'Invalid student account.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:suspend,unsuspend'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->adminService->setStudentsSuspended(
            [(int) $id],
            $validated['action'] === 'suspend',
            $validated['reason'] ?? null
        );

        $this->logSuspension($request, $validated['action'], $result);

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Suspend / unsuspend the students ticked in the table.
     */
    public function suspendStudents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'in:suspend,unsuspend'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->adminService->setStudentsSuspended(
            $validated['ids'],
            $validated['action'] === 'suspend',
            $validated['reason'] ?? null
        );

        $this->logSuspension($request, $validated['action'], $result);

        return response()->json([
            'success' => true,
            'count' => $result['count'],
            'message' => $result['message'],
        ]);
    }

    private function logSuspension(Request $request, string $action, array $result): void
    {
        if (($result['count'] ?? 0) > 0) {
            \Illuminate\Support\Facades\Log::info('Students ' . $action . 'ed', [
                'admin_id' => $request->user()?->id,
                'student_ids' => $result['ids'],
                'reason' => $request->input('reason'),
            ]);
        }
    }

    public function forceLogout($studentId)
    {
        $studentId = base64_decode($studentId, true);

        if (!$studentId || !is_numeric($studentId)) {
            return redirect()
                ->back()
                ->with('error', 'Invalid student account.');
        }

        $result = $this->adminService->forceLogout((int) $studentId);

        if (!$result['success']) {
            return redirect()
                ->back()
                ->with('error', $result['message']);
        }

        return redirect()
            ->back()
            ->with('success', $result['message']);
    }


    public function forceLogoutAll()
    {


        $result = $this->adminService->forceLogoutAll();

        if (!$result['success']) {
            return redirect()
                ->back()
                ->with('error', $result['message']);
        }

        return redirect()
            ->back()
            ->with('success', $result['message']);
    }

    //Studnets End

    //Timetable Start

    public function getTimetableCourses(Request $request)
    {
        $validated = $request->validate([
            'faculty_code' => ['required', 'integer'],
            'major_code' => ['required', 'integer'],
            'batch' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $courses = $this->adminService->getTimetableCourses(
            (int) $validated['faculty_code'],
            (int) $validated['major_code'],
            $validated['batch'],
            (int) $validated['semester']
        );

        return response()->json([
            'courses' => $courses,
        ]);
    }

    public function createTimeTable()
    {
        return view('admin.create_timetable', [
            'faculties' => $this->adminService->getFaculties(),
            'majors' => $this->adminService->getMajors(),
            'batches' => $this->adminService->getBatches(),
            'instructors' => $this->adminService->getTimetableInstructors(),
            'classrooms' => $this->adminService->getTimetableClassrooms(),
            'times' => $this->adminService->getTimetableTimes(),
        ]);
    }

    public function storeTimeTable(Request $request)
    {

        $validated = $request->validate([
            'faculty_code' => ['required', 'integer'],
            'major_code' => ['required', 'integer'],
            'batch' => ['required', 'string', 'max:4'],
            'semester' => ['required', 'integer', 'min:1', 'max:12'],
            'ttid' => ['required', 'integer'],

            'timetable' => ['required', 'array'],
        ]);

        $result = $this->adminService->createTimeTable($validated);

        if (!$result['success']) {
            return back()
                ->withInput()
                ->with('error', $result['message']);
        }

        return redirect()->route('admin.timetable.create')->with('success', $result['message']);
    }

    public function displayTimeTable()
    {

        $timetables = $this->adminService->getSavedTimetableConfigurations();

        return view('admin.display_timetable', [
            'timetables' => $timetables,
        ]);
    }

    public function editTimeTable(int $faculty_code, int $major_code, string $batch, int $ttid, string $type)
    {
        $type = strtolower($type);

        if (!in_array($type, ['edit', 'view'], true)) {
            abort(404);
        }

        $rows = $this->adminService->getSavedTimetableRows($faculty_code, $major_code, $batch, $ttid);

        if ($rows->isEmpty()) {
            return redirect()
                ->route('admin.timetable.manage')
                ->with('error', 'Timetable not found.');
        }

        $semester = $this->adminService->getTimetableSemester($faculty_code, $major_code, $batch, $ttid);

        /*
        |--------------------------------------------------------------------------
        | Convert database rows to editor entries
        |--------------------------------------------------------------------------
        */

        $existingEntries = [];

        foreach ($rows as $row) {

            /*
            |--------------------------------------------------------------------------
            | Period is the global tim.id
            |--------------------------------------------------------------------------
            |
            | 1-4   Saturday
            | 5-8   Sunday
            | 9-12  Monday
            | 13-16 Tuesday
            | 17-20 Wednesday
            | 21-24 Thursday
            |
            */

            $period = (int) $row->Period;

            if ($period < 1 || $period > 24) {
                continue;
            }

            $day = intdiv($period - 1, 4);


            /*
            |--------------------------------------------------------------------------
            | Determine entry type
            |--------------------------------------------------------------------------
            */

            if (
                !empty($row->LabPeriod) ||
                !empty($row->LabID) ||
                !empty($row->Instructor_ID_Lab)
            ) {

                $entryType = 'lab';

            } elseif (
                !empty($row->Period2) ||
                !empty($row->ClassID2) ||
                !empty($row->Instructor_ID_Tut)
            ) {

                $entryType = 'tutorial';

            } else {

                $entryType = 'theory';
            }


            /*
            |--------------------------------------------------------------------------
            | Determine instructor/classroom
            |--------------------------------------------------------------------------
            */

            $instructorId = $row->Instructor_ID;
            $classId = $row->ClassID;

            if ($entryType === 'tutorial') {

                $instructorId =
                    $row->Instructor_ID_Tut ?: $row->Instructor_ID;

                $classId =
                    $row->ClassID2 ?: $row->ClassID;
            }

            if ($entryType === 'lab') {

                $instructorId =
                    $row->Instructor_ID_Lab ?: $row->Instructor_ID;

                $classId =
                    $row->LabID ?: $row->ClassID;
            }


            /*
            |--------------------------------------------------------------------------
            | Hours
            |--------------------------------------------------------------------------
            */

            $hours = 2;

            if ($entryType === 'lab') {
                $hours = (int) ($row->PracticalHrs ?? 0);
            } elseif ($entryType === 'tutorial') {
                $hours = (int) ($row->TutorialHrs ?? 0);
            } else {
                $hours = (int) ($row->TheoryHrs ?? 0);
            }


            $existingEntries[$day][$period][] = [

                'course_code' => $row->Course_Code,

                'stud_group' => (string) $row->Stud_Group,

                'instructor_id' => $instructorId,

                'class_id' => $classId,

                'entry_type' => $entryType,

                'theory_hrs' => $entryType === 'theory'
                    ? $hours
                    : 0,

                'practical_hrs' => $entryType === 'lab'
                    ? $hours
                    : 0,
            ];
        }

        return view('admin.edit_timetable', [

            'faculties' =>
                $this->adminService->getFaculties(),

            'majors' =>
                $this->adminService->getMajors(),

            'batches' =>
                $this->adminService->getBatches(),

            'instructors' =>
                $this->adminService->getTimetableInstructors(),

            'classrooms' =>
                $this->adminService->getTimetableClassrooms(),

            'semester' => $semester,

            'ttid' => $ttid,

            'facultyCode' => $faculty_code,

            'majorCode' => $major_code,

            'batchValue' => $batch,

            'existingEntries' => $existingEntries,

            'type' => $type,

            'isViewMode' => $type === 'view',

            'isEditMode' => $type === 'edit',
        ]);
    }

    public function updateTimeTable(Request $request, int $faculty_code, int $major_code, string $batch, int $ttid)
    {
        $validated = $request->validate([
            'faculty_code' => [
                'required',
                'integer',
            ],

            'major_code' => [
                'required',
                'integer',
            ],

            'batch' => [
                'required',
                'string',
                'max:4',
            ],

            'semester' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'ttid' => [
                'required',
                'integer',
            ],

            'timetable' => [
                'nullable',
                'array',
            ],
        ]);


        /*
        |--------------------------------------------------------------------------
        | Security / route consistency
        |--------------------------------------------------------------------------
        */

        if (
            (int) $validated['faculty_code'] !== $faculty_code ||
            (int) $validated['major_code'] !== $major_code ||
            (string) $validated['batch'] !== $batch ||
            (int) $validated['ttid'] !== $ttid
        ) {

            return redirect()
                ->back()
                ->with('error', 'Invalid timetable configuration.');
        }


        /*
        |--------------------------------------------------------------------------
        | Build database rows
        |--------------------------------------------------------------------------
        */

        $rows = $this->buildTimetableRows(
            $validated['timetable'] ?? [],
            $faculty_code,
            $major_code,
            $batch,
            $ttid
        );


        /*
        |--------------------------------------------------------------------------
        | Replace timetable
        |--------------------------------------------------------------------------
        */

        $this->adminService->replaceTimetable(
            $faculty_code,
            $major_code,
            $batch,
            $ttid,
            $rows
        );


        return redirect()
            ->route('admin.timetable.display')
            ->with(
                'success',
                'Timetable updated successfully.'
            );
    }

    public function printTimeTable(
        int $faculty_code,
        int $major_code,
        string $batch,
        int $ttid
    ) {
        $rows = $this->adminService->getSavedTimetableRows(
            $faculty_code,
            $major_code,
            $batch,
            $ttid
        );

        if ($rows->isEmpty()) {
            return redirect()
                ->back()
                ->with('error', 'Timetable not found.');
        }

        /*
        |--------------------------------------------------------------------------
        | Faculty
        |--------------------------------------------------------------------------
        */

        $faculties = $this->adminService->getFaculties();

        $facultyName = (string) $faculty_code;

        foreach ($faculties ?? [] as $faculty) {
            if (
                is_object($faculty) &&
                (string) ($faculty->faculty_code ?? '') === (string) $faculty_code
            ) {
                $facultyName = $faculty->faculty_desc_e ?? $faculty_code;
                break;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Major
        |--------------------------------------------------------------------------
        */

        $majors = $this->adminService->getMajors();

        $majorName = (string) $major_code;

        foreach ($majors ?? [] as $major) {
            if (
                is_object($major) &&
                (string) ($major->major_code ?? '') === (string) $major_code
            ) {
                $majorName = $major->major_desc_e ?? $major_code;
                break;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Semester
        |--------------------------------------------------------------------------
        */

        $semester = $this->adminService->getTimetableSemester(
            $faculty_code,
            $major_code,
            $batch,
            $ttid
        );

        /*
        |--------------------------------------------------------------------------
        | Courses
        |--------------------------------------------------------------------------
        */

        $courseCodes = $rows
            ->pluck('Course_Code')
            ->filter()
            ->unique()
            ->values();

        $courses = collect();

        if ($courseCodes->isNotEmpty()) {
            $courses = DB::connection('mysql_ott')
                ->table('tbl_courses')
                ->where('Faculty_Code', $faculty_code)
                ->where('Major_Code', $major_code)
                ->where('Batch_Year', $batch)
                ->whereIn('Course_Code', $courseCodes)
                ->where('del', 0)
                ->get()
                ->keyBy('Course_Code');
        }

        /*
        |--------------------------------------------------------------------------
        | Instructors
        |--------------------------------------------------------------------------
        */

        $instructors = $this->adminService->getTimetableInstructors();

        $instructorMap = collect($instructors ?? [])
            ->filter(fn($item) => is_object($item))
            ->keyBy(fn($item) => (string) ($item->Instructor_ID ?? ''));

        /*
        |--------------------------------------------------------------------------
        | Classrooms
        |--------------------------------------------------------------------------
        */

        $classroomData = $this->adminService->getTimetableClassrooms();

        $classrooms = [];
        $labs = [];

        if (is_array($classroomData)) {
            $classrooms = $classroomData['classrooms'] ?? [];
            $labs = $classroomData['labs'] ?? [];
        } else {
            $classrooms = $classroomData ?? [];
        }

        $classroomMap = collect($classrooms)
            ->filter(fn($item) => is_object($item))
            ->keyBy(fn($item) => (string) ($item->Class_ID ?? ''));

        // $labMap = collect($labs)
        //     ->filter(fn($item) => is_object($item))
        //     ->keyBy(fn($item) => (string) ($item->Id ?? ''));

        $labMap = collect($labs)
            ->filter(fn($item) => is_object($item))
            ->keyBy(fn($item) => (string) ($item->LabID ?? ''));

        /*
        |--------------------------------------------------------------------------
        | Build printable timetable
        |--------------------------------------------------------------------------
        */

        $timetable = [];

        foreach ($rows as $row) {

            $period = (int) $row->Period;

            if ($period < 1 || $period > 24) {
                continue;
            }

            $dayId = intdiv($period - 1, 4);
            $slot = (($period - 1) % 4) + 1;

            /*
            |--------------------------------------------------------------------------
            | Determine entry type
            |--------------------------------------------------------------------------
            */

            if (
                !empty($row->LabPeriod) ||
                !empty($row->LabID) ||
                !empty($row->Instructor_ID_Lab)
            ) {
                $type = 'lab';
            } elseif (
                !empty($row->Period2) ||
                !empty($row->ClassID2) ||
                !empty($row->Instructor_ID_Tut)
            ) {
                $type = 'tutorial';
            } else {
                $type = 'theory';
            }

            /*
            |--------------------------------------------------------------------------
            | Instructor
            |--------------------------------------------------------------------------
            */

            $instructorId = $row->Instructor_ID;

            if ($type === 'tutorial') {
                $instructorId = $row->Instructor_ID_Tut ?: $row->Instructor_ID;
            }

            if ($type === 'lab') {
                $instructorId = $row->Instructor_ID_Lab ?: $row->Instructor_ID;
            }

            $instructor = $instructorMap->get((string) $instructorId);

            $instructorName = $instructor
                ? ($instructor->Instructor_Name ?? $instructorId)
                : $instructorId;

            /*
            |--------------------------------------------------------------------------
            | Room
            |--------------------------------------------------------------------------
            */

            if ($type === 'tutorial') {
                $classId = $row->ClassID2 ?: $row->ClassID;

                $classroom = $classroomMap->get((string) $classId);

                $roomName = $classroom
                    ? ($classroom->Class_Name ?? $classId)
                    : $classId;

            } elseif ($type === 'lab') {

                /*
                |--------------------------------------------------------------------------
                | LAB ROOM
                |--------------------------------------------------------------------------
                | Lab entries use LabID -> tbl_labs.LabID
                */

                $labId = $row->LabID;

                $lab = $labMap->get((string) $labId);

                if ($lab) {

                    $roomName = $lab->LabName ?? $labId;

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | Fallback only if the LabID cannot be found
                    |--------------------------------------------------------------------------
                    */

                    $roomName = $labId ?: 'N/A';
                }

            } else {

                $classId = $row->ClassID;

                $classroom = $classroomMap->get((string) $classId);

                $roomName = $classroom
                    ? ($classroom->Class_Name ?? $classId)
                    : $classId;
            }

            /*
            |--------------------------------------------------------------------------
            | Course
            |--------------------------------------------------------------------------
            */

            $courseCode = $row->Course_Code;

            $course = $courses->get($courseCode);

            $courseName = $course
                ? ($course->Course_Name ?? '')
                : '';

            /*
            |--------------------------------------------------------------------------
            | Type label
            |--------------------------------------------------------------------------
            */

            $typeLabel = match ($type) {
                'theory' => 'Lecture',
                'tutorial' => 'Tutorial',
                'lab' => 'Practical / Lab',
                default => ucfirst($type),
            };

            /*
            |--------------------------------------------------------------------------
            | Add entry
            |--------------------------------------------------------------------------
            */

            $timetable[$dayId][$slot][] = [
                'course_code' => $courseCode,
                'course_name' => $courseName,
                'instructor' => $instructorName,
                'room' => $roomName,
                'group' => $row->Stud_Group ?? '',
                'type' => $typeLabel,
            ];
        }

        return view('admin.timetable.print_timetable', [
            'facultyName' => $facultyName,
            'majorName' => $majorName,
            'batch' => $batch,
            'semester' => $semester,
            'ttid' => $ttid,
            'timetable' => $timetable,
        ]);
    }

    public function deleteTimeTable(int $faculty_code, int $major_code, string $batch, int $ttid)
    {

        $deleted = $this->adminService->deleteTimetable($faculty_code, $major_code, $batch, $ttid);

        if ($deleted === 0) {

            return redirect()
                ->route('admin.timetable.display')
                ->with(
                    'error',
                    'Timetable not found.'
                );
        }


        return redirect()
            ->route('admin.timetable.display')
            ->with(
                'success',
                'Timetable deleted successfully.'
            );
    }

    public function manageTimeTable()
    {

        $faculties = $this->adminService->getFaculties();
        $majors = $this->adminService->getMajors();
        $batches = $this->adminService->getBatches();

        // For TTID, we'll need to get this from somewhere - let's use a default or get from settings
        // For now, we'll pass empty arrays and let the view handle it or we can get from database
        $savedSettings = $this->adminService->getSavedSettings();

        // Load server configuration from file
        $serverConfig = null;
        $configFile = storage_path('app/config/server_config.json');
        if (File::exists($configFile)) {
            $configData = json_decode(File::get($configFile), true);
            if (is_array($configData)) {
                $serverConfig = $configData;
            }
        }

        return view('admin.manage_timetable', compact(
            'faculties',
            'majors',
            'batches',
            'savedSettings',
            'serverConfig'
        ));
    }

    public function fetchTimetable(Request $request)
    {
        $validated = $request->validate([
            'faculty_code' => ['required', 'string', 'max:50'],
            'major_code' => ['required', 'string', 'max:50'],
            'batch' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'integer', 'min:1', 'max:12'],
            'ttid' => ['required', 'integer'],
        ]);

        $result = $this->adminService->syncTimetableData(
            $validated['faculty_code'],
            $validated['major_code'],
            $validated['batch'],
            $validated['semester'],
            $validated['ttid']
        );

        if ($result['success']) {

            $timetableData = $result['timetableData'] ?? [];

            $timetableHtml = Helper::formatTimetableForDisplay(
                $result['timetableData'] ?? []
            );

            return redirect()
                ->back()
                ->with('success', $result['message'])
                ->with('timetable_data', $timetableData)
                ->with('timetable_html', $timetableHtml)
                ->with('timetable_records', $result['records'] ?? []);
        }

        return redirect()
            ->back()
            ->with(
                'error',
                'Failed to synchronize timetable: ' . $result['message']
            );
    }

    public function getTimeTable()
    {

        return view('admin.show_timetable', [
            'faculties' => $this->adminService->getFaculties(),
            'majors' => $this->adminService->getMajors(),
            'batches' => $this->adminService->getBatches(),

        ]);
    }

    public function showTimeTable(Request $request)
    {
        $validated = $request->validate([
            'faculty_code' => ['required', 'string', 'max:50'],
            'major_code' => ['required', 'string', 'max:50'],
            'batch' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'integer', 'min:1', 'max:12'],
            'ttid' => ['required', 'integer'],
        ]);

        $timetableData = $this->adminService->getTimetableData(
            $validated['faculty_code'],
            $validated['major_code'],
            $validated['batch'],
            $validated['semester'],
            $validated['ttid']
        );

        if (empty($timetableData['timetableDetails'])) {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'No timetable found for the selected criteria.'
                );
        }

        $timetableHtml = Helper::formatTimetableForDisplay(
            $timetableData
        );

        return view('admin.show_timetable', [
            'faculties' => $this->adminService->getFaculties(),
            'majors' => $this->adminService->getMajors(),
            'batches' => $this->adminService->getBatches(),
            'timetableData' => $timetableData,
            'timetableHtml' => $timetableHtml,
            'timetableSelection' => $validated,
        ]);
    }

    public function saveServerConfig(Request $request)
    {
        $validated = $request->validate([
            'server_ip' => [
                'required',
                'regex:/^(?:(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)\.){3}(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(?::(?:\d{1,5}))?$/',
            ],
        ]);
        $configData = [
            'server_ip' => $validated['server_ip'],
        ];

        $configDir = storage_path('app/config');
        if (!File::exists($configDir)) {
            File::makeDirectory($configDir, 0755, true);
        }

        File::put($configDir . '/server_config.json', json_encode($configData, JSON_PRETTY_PRINT));

        return redirect()->back()->with('success', 'Server configuration saved successfully!');
    }

    private function buildTimetableRows(array $timetable, int $facultyCode, int $majorCode, string $batch, int $ttid): array
    {

        $rows = [];

        foreach ($timetable as $day => $periods) {

            foreach ($periods as $period => $entries) {

                foreach ($entries as $entry) {

                    $courseCode = trim(
                        $entry['course_code'] ?? ''
                    );

                    if ($courseCode === '') {
                        continue;
                    }


                    $group = (int) (
                        $entry['stud_group'] ?? 1
                    );


                    $entryType = $entry['entry_type'] ?? 'theory';


                    $instructorId = !empty($entry['instructor_id'])
                        ? (int) $entry['instructor_id']
                        : null;

                    $classId = !empty($entry['class_id'])
                        ? (int) $entry['class_id']
                        : null;


                    $theoryHours = (int) (
                        $entry['theory_hrs'] ?? 0
                    );

                    $practicalHours = (int) (
                        $entry['practical_hrs'] ?? 0
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Base row
                    |--------------------------------------------------------------------------
                    */

                    $row = [

                        'TTID' => $ttid,

                        'Dept_Name' => '0',

                        'Batch_Year' => $batch,

                        'Course_Code' => $courseCode,

                        'Stud_Group' => (string) $group,

                        'Instructor_ID' => null,

                        'Instructor_ID_Tut' => null,

                        'Instructor_ID_Lab' => null,

                        'TheoryHrs' => 0,

                        'TutorialHrs' => 0,

                        'Period' => (int) $period,

                        'Period2' => null,

                        'LabPeriod' => null,

                        'ClassID' => null,

                        'ClassID2' => null,

                        'LabID' => null,

                        'PracticalHrs' => null,

                        'Faculty_Code' => $facultyCode,

                        'Major_Code' => $majorCode,

                        'Major_Minor' => null,

                        'User_Name' => auth()->user()->email ?? null,

                        'FZ_Flag' => 0,

                        'Dissolved' => 0,

                        'FZ_Semester' => 0,

                        'c_c' => 0,

                        'new_course_flag' => 1,
                    ];


                    /*
                    |--------------------------------------------------------------------------
                    | Theory
                    |--------------------------------------------------------------------------
                    */

                    if ($entryType === 'theory') {

                        $row['Instructor_ID'] =
                            $instructorId;

                        $row['ClassID'] =
                            $classId;

                        $row['TheoryHrs'] =
                            $theoryHours;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Tutorial
                    |--------------------------------------------------------------------------
                    */ elseif ($entryType === 'tutorial') {

                        $row['Instructor_ID_Tut'] =
                            $instructorId;

                        $row['ClassID2'] =
                            $classId;

                        $row['Period2'] =
                            (int) $period;

                        $row['TutorialHrs'] =
                            $theoryHours;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | LAB
                    |--------------------------------------------------------------------------
                    */ elseif ($entryType === 'lab') {

                        $row['Instructor_ID_Lab'] =
                            $instructorId;

                        $row['LabID'] =
                            $classId;

                        $row['LabPeriod'] =
                            (int) $period;

                        $row['PracticalHrs'] =
                            $practicalHours;
                    }


                    $rows[] = $row;
                }
            }
        }

        return $rows;
    }

    //Timetable End

}