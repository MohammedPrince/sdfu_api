<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MoodleSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Students → "Sync to Moodle" tab: create Moodle accounts for SIS students.
 */
class MoodleSyncController extends Controller
{
    public function __construct(private MoodleSyncService $moodleSync)
    {
    }

    /**
     * Who would be created, without writing anything.
     */
    public function preview(Request $request): JsonResponse
    {
        return response()->json($this->moodleSync->preview($this->filters($request)));
    }

    /**
     * Create the next chunk of accounts. The page calls this repeatedly until remaining = 0.
     */
    public function run(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        // A chunk hashes up to 50 passwords (~3 s); leave headroom on slow servers
        @set_time_limit(120);

        $result = $this->moodleSync->syncChunk($filters);

        if ($result['created'] > 0) {
            Log::info('Moodle sync: accounts created', [
                'admin_id' => Auth::id(),
                'filters' => $filters,
                'created' => $result['created'],
                'usernames' => $result['usernames'],
            ]);
        }

        unset($result['usernames']);

        return response()->json($result);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'batch' => ['required', 'string', 'max:6', 'regex:/^[A-Za-z0-9]+$/'],
            'faculty_code' => ['nullable', 'integer', 'min:1'],
            'major_code' => ['nullable', 'integer', 'min:1'],
            'skip_inactive' => ['nullable', 'boolean'],
        ]);

        return [
            'batch' => $validated['batch'],
            'faculty_code' => $validated['faculty_code'] ?? null,
            'major_code' => $validated['major_code'] ?? null,
            'skip_inactive' => (bool) ($validated['skip_inactive'] ?? true),
        ];
    }
}
