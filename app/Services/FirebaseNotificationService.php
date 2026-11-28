<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use App\Models\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;

class FirebaseNotificationService
{
    public function __construct(
        private Messaging $messaging
    ) {
    }


    /**
     * Send notification to one student.
     */
    public function sendToStudentIndex(
        string $studentIndex,
        string $notification_type,
        string $title,
        string $body,
        array $data = []
    ): bool {


        $type = $notification_type;

        $user = User::where('stud_index', $studentIndex)->where('role_id', 2)->first();

        if (!$user) {
            return false;
        }

        $devices = UserDevice::where('user_id', $user->id)->where('is_active', true)->whereNotNull('fcm_token')->get();

        if ($devices->isEmpty()) {
            return false;
        }

        $this->storeNotification(
            $user,
            $title,
            $body,
            $type,
            $data
        );

        $this->sendToDevices(
            $devices,
            $title,
            $body,
            $type,
            $data
        );

        return true;
    }


    /**
     * Send notification to all students
     * matching academic group.
     */
    public function sendToAcademicGroup(
        string $facultyCode,
        string $majorCode,
        string $batch,
        int $semester,
        string $notification_type,
        string $title,
        string $body,

        array $data = []
    ): int {

        $type = $notification_type;

        $users = User::where('role_id', 2)
            ->where('faculty_code', $facultyCode)
            ->where('major_code', $majorCode)
            ->where('batch', $batch)
            ->where('semester', $semester)
            ->get();


        if ($users->isEmpty()) {
            return 0;
        }


        $userIds = $users->pluck('id')->values();

        $devices = UserDevice::whereIn('user_id', $userIds)
            ->where('is_active', true)
            ->whereNotNull('fcm_token')
            ->get();


        if ($devices->isEmpty()) {
            return 0;
        }


        /*
        |--------------------------------------------------------------------------
        | Store notification for every student
        |--------------------------------------------------------------------------
        */

        foreach ($users as $user) {

            Notification::create([

                'user_id' => $user->id,

                'title' => $title,

                'body' => $body,

                'type' => $type,

                'data' => $data,

            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Send Firebase notification
        |--------------------------------------------------------------------------
        */

        $this->sendToDevices(
            $devices,
            $title,
            $body,
            $type,
            $data
        );


        return $users->count();
    }


    /**
     * Store and push a notification to a list of students.
     * Works in chunks of 500 (FCM multicast limit), so it is safe for
     * "all students" broadcasts.
     *
     * @return array{students:int, with_device:int, success:int, failed:int}
     */
    public function sendToUsers(
        Collection $users,
        string $notification_type,
        string $title,
        string $body,
        array $data = []
    ): array {

        $result = [
            'students' => $users->count(),
            'with_device' => 0,
            'success' => 0,
            'failed' => 0,
        ];

        if ($users->isEmpty()) {
            return $result;
        }

        $now = now();
        $encodedData = json_encode($data);

        foreach ($users->chunk(500) as $chunk) {

            // Store in-app notification for every student (bulk insert)
            Notification::insert(
                $chunk->map(fn(User $user) => [
                    'user_id' => $user->id,
                    'title' => $title,
                    'body' => $body,
                    'type' => $notification_type,
                    'data' => $encodedData,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all()
            );

            $devices = UserDevice::whereIn('user_id', $chunk->pluck('id'))
                ->where('is_active', true)
                ->whereNotNull('fcm_token')
                ->get();

            $result['with_device'] += $devices->pluck('user_id')->unique()->count();

            foreach ($devices->chunk(500) as $deviceChunk) {

                $sendResult = $this->sendToDevices(
                    $deviceChunk,
                    $title,
                    $body,
                    $notification_type,
                    $data
                );

                $result['success'] += $sendResult['success'];
                $result['failed'] += $sendResult['failed'];
            }
        }

        return $result;
    }


    /**
     * Send Firebase notification to devices.
     */
    private function sendToDevices(
        Collection $devices,
        string $title,
        string $body,
        string $type,
        array $data = []
    ): array {

        $tokens = $devices
            ->pluck('fcm_token')
            ->filter()
            ->unique()
            ->values()
            ->all();


        if (empty($tokens)) {

            Log::warning('FCM: No device tokens found');

            return [
                'success' => 0,
                'failed' => 0,
            ];
        }


        Log::info('FCM: Sending notification', [
            'token_count' => count($tokens),
            'title' => $title,
            'body' => $body,
        ]);


        $notification = FirebaseNotification::create(
            $title,
            $body
        );


        $message = CloudMessage::new()
            ->withNotification($notification)
            ->withData([
                'type' => $type,
                ...$this->stringifyData($data),
            ]);


        try {

            $report = $this->messaging->sendMulticast(
                $message,
                $tokens
            );


            $successCount = $report->successes()->count();

            $failedCount = $report->failures()->count();


            Log::info('FCM: Send completed', [
                'success' => $successCount,
                'failed' => $failedCount,
            ]);


            foreach ($report->failures()->getItems() as $failure) {

                Log::error('FCM: Delivery failed', [
                    'error' => $failure->error()->getMessage(),
                ]);
            }


            foreach ($report->invalidTokens() as $token) {

                UserDevice::where(
                    'fcm_token',
                    $token
                )->update([
                            'is_active' => false,
                        ]);
            }


            return [
                'success' => $successCount,
                'failed' => $failedCount,
            ];


        } catch (\Throwable $e) {

            Log::error('FCM: Exception', [
                'class' => get_class($e),
                'message' => $e->getMessage(),
            ]);


            return [
                'success' => 0,
                'failed' => count($tokens),
            ];
        }
    }

    /**
     * Store notification.
     */
    private function storeNotification(
        User $user,
        string $title,
        string $body,
        string $type,
        array $data
    ): void {

        Notification::create([

            'user_id' => $user->id,

            'title' => $title,

            'body' => $body,

            'type' => $type,

            'data' => $data,

        ]);
    }


    /**
     * Convert FCM data values to strings.
     */
    private function stringifyData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {

            $result[$key] = is_scalar($value)
                ? (string) $value
                : json_encode($value);
        }

        return $result;
    }

    public function sendTestToken(
        string $token,
        string $title = 'Test Notification',
        string $body = 'Firebase notification test'
    ): bool {
        try {
            $notification = FirebaseNotification::create(
                $title,
                $body
            );

            // firebase-php 8 removed CloudMessage::withTarget(); support both 7 and 8
            $message = (method_exists(CloudMessage::class, 'withToken')
                    ? CloudMessage::new()->withToken($token)
                    : CloudMessage::withTarget('token', $token))
                ->withNotification($notification)
                ->withData([
                    'type' => 'test',
                ]);

            $this->messaging->send($message);

            Log::info('FCM test sent successfully');

            return true;

        } catch (\Throwable $e) {

            Log::error('FCM test failed', [
                'class' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            //dd('FCM test failed: ' . $e->getMessage());

            return false;
        }
    }

    public function sendToStudentIndexes(
        array $studentIndexes,
        string $notification_type,
        string $title,
        string $body,
        array $data = []
    ): array {

        $sentStudents = 0;
        $notFound = 0;
        $totalSuccess = 0;
        $totalFailed = 0;

        foreach ($studentIndexes as $studentIndex) {

            $result = $this->sendToStudentIndexResult(
                studentIndex: $studentIndex,
                notification_type: $notification_type,
                title: $title,
                body: $body,
                data: $data
            );

            if ($result['sent']) {
                $sentStudents++;
            } else {
                $notFound++;
            }

            $totalSuccess += $result['success'];
            $totalFailed += $result['failed'];
        }

        return [
            'sent_students' => $sentStudents,
            'not_found' => $notFound,
            'success' => $totalSuccess,
            'failed' => $totalFailed,
        ];
    }
    private function sendToStudentIndexResult(
        string $studentIndex,
        string $notification_type,
        string $title,
        string $body,
        array $data = []
    ): array {

        $type = $notification_type;

        $user = User::where('stud_index', $studentIndex)
            ->where('role_id', 2)
            ->first();

        if (!$user) {
            Log::warning('FCM: Student not found', [
                'student_index' => $studentIndex,
            ]);

            return [
                'sent' => false,
                'success' => 0,
                'failed' => 0,
            ];
        }

        $devices = UserDevice::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereNotNull('fcm_token')
            ->get();

        if ($devices->isEmpty()) {

            Log::warning('FCM: No active device for student', [
                'student_index' => $studentIndex,
                'user_id' => $user->id,
            ]);

            return [
                'sent' => false,
                'success' => 0,
                'failed' => 0,
            ];
        }

        // Store notification in database
        $this->storeNotification(
            $user,
            $title,
            $body,
            $type,
            $data
        );

        // Send to all active devices belonging to this student
        $sendResult = $this->sendToDevices(
            $devices,
            $title,
            $body,
            $type,
            $data
        );

        return [
            'sent' => $sendResult['success'] > 0,
            'success' => $sendResult['success'],
            'failed' => $sendResult['failed'],
        ];
    }
}