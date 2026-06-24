<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ScheduleServices;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    protected $scheduleService;

    public function __construct(ScheduleServices $scheduleService)
    {
        $this->scheduleService = $scheduleService;
    }

    /**
     * Store a newly created schedule in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => 'required|exists:users,id',
                'shift_name' => 'required|string|max:255',
            ]);

            $schedule = $this->scheduleService->createShift(
                $validated['user_id'],
                $validated['shift_name']
            );

            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil dibuat',
                'data' => $schedule,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified schedule in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'shift_name' => 'required|string|max:255',
            ]);

            $schedule = $this->scheduleService->updateShift($id, $validated['shift_name']);

            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil diperbarui',
                'data' => $schedule,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan atau terjadi kesalahan.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Get schedules by user ID.
     */
    public function getByUser(int $userId): JsonResponse
    {
        try {
            $schedules = $this->scheduleService->getShiftByUser($userId);

            return response()->json([
                'success' => true,
                'message' => 'Jadwal berhasil diambil',
                'data' => $schedules,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update schedule by user ID.
     */
    public function updateByUser(Request $request, int $userId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'shift_name' => 'required|string|in:pagi,siang,malam',
            ]);

            $schedule = $this->scheduleService->updateShiftByUser(
                $userId,
                $validated['shift_name']
            );

            return response()->json([
                'success' => true,
                'message' => 'Jadwal user berhasil diperbarui',
                'data' => $schedule,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui jadwal user',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());

        $schedules = $this->scheduleService->getSchedulesByDate($date);

        return response()->json([
            'success' => true,
            'data'    => $schedules,
            'date'    => $date,
        ]);
    }

    public function upsertByUserDate(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'date'       => 'required|date',
            'shift_name' => 'required|in:pagi,siang,malam,libur',
        ]);

        $schedule = $this->scheduleService->upsertSchedule(
            $userId,
            $validated['date'],
            $validated['shift_name']
        );

        return response()->json([
            'success' => true,
            'message' => 'Shift berhasil diperbarui',
            'data'    => $schedule,
        ]);
    }
}
