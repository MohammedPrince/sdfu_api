<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CampaignTemplate;
use App\Models\Notification;
use App\Models\ScheduledCampaign;
use App\Models\User;
use App\Models\WelcomeNotification;
use App\Services\AdminService;
use App\Services\FirebaseNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{


    public function __construct(

        public AdminService $adminService,
        public FirebaseNotificationService $firebaseNotificationService
    ) {

    }

    public function index()
    {
        $faculties = $this->adminService->getFaculties();
        $batches = $this->adminService->getBatches();
        // Rows are loaded by the DataTable from data(); only the count is needed here
        $notificationsTotal = Notification::count();

        $welcome = WelcomeNotification::current();
        // Welcome messages delivered so far (marked with data {"welcome":true})
        $welcomedSince = Notification::query()->where('data', 'like', '%"welcome":true%')->count();

        $campaigns = ScheduledCampaign::query()->latest()->get();
        $templateGroups = CampaignTemplate::query()
            ->orderBy('template_group')
            ->orderBy('sequence')
            ->get()
            ->groupBy('template_group');

        return view('admin.notifications', compact(
            'faculties',
            'batches',
            'notificationsTotal',
            'campaigns',
            'templateGroups',
            'welcome',
            'welcomedSince'
        ));
    }

    /**
     * Save the first-login welcome message template.
     */
    public function updateWelcome(Request $request)
    {
        $validated = $request->validate([
            'welcome_title' => ['required', 'string', 'max:255'],
            'welcome_body' => ['required', 'string', 'max:2000'],
            'welcome_type' => ['required', 'in:' . implode(',', array_keys(WelcomeNotification::TYPES))],
            'welcome_active' => ['nullable', 'boolean'],
        ]);

        $template = WelcomeNotification::current();

        $template->fill([
            'title' => $validated['welcome_title'],
            'body' => $validated['welcome_body'],
            'type' => $validated['welcome_type'],
            'is_active' => $request->boolean('welcome_active'),
            'updated_by' => $request->user()?->id,
        ])->save();

        return redirect()
            ->route('admin.notifications')
            ->with('success', $template->is_active
                ? 'Welcome message saved. New students will receive it on their first login.'
                : 'Welcome message saved. It is turned off, so new students will not receive it.');
    }

    /**
     * Server-side data for the Pushed Notifications DataTable.
     */
    public function data(Request $request): JsonResponse
    {
        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $search = trim((string) $request->input('search.value', ''));
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';

        // Column index sent by DataTables -> sortable field (same order as the table headers)
        // (column 0 is the selection checkbox and is not sortable)
        $columns = ['select', 'student', 'student_index', 'title', 'message', 'type', 'status', 'sent_at'];
        $orderBy = $columns[(int) $request->input('order.0.column', 7)] ?? 'sent_at';

        $result = $this->adminService->getPushedNotificationsTable($search, $start, $length, $direction, $orderBy);

        $data = $result['rows']->map(function (Notification $notification) {

            $user = $notification->user;
            $body = (string) $notification->body;

            return [
                'select' => '<input type="checkbox" class="notification-select" value="'
                    . $notification->id . '" aria-label="Select notification">',

                'student' => $user
                    ? '<strong>' . e($user->name ?? 'Student') . '</strong>'
                    : '<span class="notification-deleted-user">Student account removed</span>',

                'student_index' => $user
                    ? '<span class="notification-student-index">' . e($user->stud_index) . '</span>'
                    : '<span class="notification-muted">—</span>',

                'title' => '<strong class="notification-title">' . e($notification->title) . '</strong>',

                'message' => '<span class="notification-body" title="' . e($body) . '">'
                    . e(Str::limit($body, 60)) . '</span>',

                'type' => '<span class="notification-type" data-type="' . e(strtolower($notification->type ?? 'general')) . '">'
                    . e(ucfirst(strtolower($notification->type ?? 'general'))) . '</span>',

                'status' => $notification->read_at
                    ? '<span class="notification-status read">Read</span>'
                    : '<span class="notification-status unread">Unread</span>',

                'sent_at' => '<div class="notification-date"><strong>'
                    . $notification->created_at->format('d M Y') . '</strong><span>'
                    . $notification->created_at->format('h:i A') . '</span></div>',

                'actions' => '<div class="notification-actions">'
                    . '<button type="button" class="btn-danger btn-sm" data-delete-notification="'
                    . $notification->id . '">Delete</button>'
                    . '</div>',
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data' => $data,
        ]);
    }

    /**
     * Bulk delete of the notifications ticked in the table (one page at most).
     * scope=send also deletes each ticked message for every other student who
     * received it in the same send.
     */
    public function destroyMany(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
            'scope' => ['nullable', 'in:one,send'],
        ]);

        $ids = array_unique($validated['ids']);

        if (($validated['scope'] ?? 'one') === 'send') {
            $deleted = 0;

            Notification::query()
                ->whereIn('id', $ids)
                ->get(['id', 'title', 'body', 'type', 'created_at'])
                ->each(function (Notification $notification) use (&$deleted) {
                    $deleted += $this->sameSendQuery($notification)->delete();
                });
        } else {
            $deleted = Notification::query()->whereIn('id', $ids)->delete();
        }

        return $this->deletedResponse($deleted);
    }

    /**
     * "Delete all" under the table: every notification, or only those of the
     * students matching the current student-index search.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'confirm' => ['required', 'in:DELETE'],
        ]);

        $query = Notification::query();
        $search = trim((string) ($validated['search'] ?? ''));

        // Same filter as the table's search box (AdminRepository::getPushedNotificationsTable)
        if ($search !== '') {
            $query->whereIn(
                'user_id',
                User::query()->select('id')->where('stud_index', 'like', '%' . addcslashes($search, '%_\\') . '%')
            );
        }

        return $this->deletedResponse($query->delete());
    }

    /**
     * Delete one pushed notification (also removes it from the student's in-app inbox).
     */
    public function destroy(Notification $notification): JsonResponse
    {
        return $this->deletedResponse((int) $notification->delete());
    }

    /**
     * The same message sent to other students in the same send:
     * same title, body and type within 2 minutes.
     */
    private function sameSendQuery(Notification $notification)
    {
        $sentAt = $notification->created_at;

        return Notification::query()
            ->where('title', $notification->title)
            ->where('body', $notification->body)
            ->where('type', $notification->type)
            ->whereBetween('created_at', [$sentAt->copy()->subMinutes(2), $sentAt->copy()->addMinutes(2)]);
    }

    private function deletedResponse(int $deleted): JsonResponse
    {
        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'total' => Notification::count(),
            'message' => $deleted === 1
                ? 'Notification deleted.'
                : "{$deleted} notifications deleted.",
        ]);
    }

    /**
     * Push notification to all students
     * matching academic group.
     */
    public function pushToGroup(Request $request)
    {
        $validated = $request->validate([

            // All four are optional: empty means "all"
            'faculty_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'major_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'batch' => [
                'nullable',
                'string',
                'max:50',
            ],

            'semester' => [
                'nullable',
                'integer',
                'min:1',
                'max:12',
            ],

            'notification_type' => [
                'required',
                'string',
                'max:100',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'body' => [
                'required',
                'string',
                'max:2000',
            ],

        ]);


        // A whole-university send can take a while (500 tokens per FCM call)
        @set_time_limit(300);

        $result = $this->firebaseNotificationService->sendToAcademicGroup(
            facultyCode: $validated['faculty_code'] ?? null,
            majorCode: $validated['major_code'] ?? null,
            batch: $validated['batch'] ?? null,
            semester: isset($validated['semester']) ? (int) $validated['semester'] : null,
            notification_type: $validated['notification_type'],
            title: $validated['title'],
            body: $validated['body'],
        );

        if ($result['students'] === 0) {
            return redirect()
                ->route('admin.notifications')
                ->withInput()
                ->withErrors(['faculty_code' => 'No students with the app installed match this selection.']);
        }

        $message = "Notification sent to {$result['students']} student(s) with the app installed"
            . " ({$result['success']} device(s) delivered";

        $message .= $result['failed'] > 0 ? ", {$result['failed']} failed)." : ').';

        return redirect()
            ->route('admin.notifications')
            ->with('success', $message);
    }


    /**
     * Push notification to one student.
     */
    public function pushToOne(Request $request)
    {
        $validated = $request->validate([
            'student_index' => [
                'required',
                'string',
                'max:2000',
            ],

            'notification_type' => [
                'required',
                'string',
                'max:100',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'body' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        // Convert comma-separated indexes into a clean unique array
        $studentIndexes = collect(
            preg_split('/[\s,]+/', $validated['student_index'])
        )
            ->map(fn($index) => trim($index))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($studentIndexes)) {
            return redirect()
                ->route('admin.notifications')
                ->withErrors([
                    'student_index' => 'Please enter at least one student index.',
                ])
                ->withInput();
        }

        $result = $this->firebaseNotificationService->sendToStudentIndexes(
            studentIndexes: $studentIndexes,
            notification_type: $validated['notification_type'],
            title: $validated['title'],
            body: $validated['body'],
        );

        if ($result['sent_students'] === 0) {
            return redirect()
                ->route('admin.notifications')
                ->withErrors([
                    'student_index' =>
                        'No matching students with active registered devices were found.',
                ])
                ->withInput();
        }

        $message = sprintf(
            'Notification sent successfully to %d student(s).',
            $result['sent_students']
        );

        if ($result['not_found'] > 0) {
            $message .= sprintf(
                ' %d student index(es) were not found or have no active device.',
                $result['not_found']
            );
        }

        return redirect()
            ->route('admin.notifications')
            ->with('success', $message);
    }

    public function testFirebase()
    {
        $token = '';

        $sent = $this->firebaseNotificationService->sendTestToken(
            $token,
            'Test from Laravel',
            'Firebase test notification'
        );

        return response()->json([
            'success' => $sent,
        ]);
    }
}
