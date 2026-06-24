<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    protected $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Handle base64 photo upload.
     *
     * @param string|null $base64Photo
     * @param string $prefix
     * @return string|null
     */
    private function handlePhotoUpload($photoFile, string $prefix = 'check_in'): ?string
    {
        if (!$photoFile || !$photoFile->isValid()) {
            return null;
        }

        // Validate file
        $extension = $photoFile->getClientOriginalExtension();
        $allowedExtensions = ['jpg', 'jpeg', 'png'];

        if (!in_array(strtolower($extension), $allowedExtensions)) {
            throw new Exception('Invalid file format. Only JPG and PNG are allowed.');
        }

        // Generate unique filename
        $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $extension;

        // Store file in local disk (root is storage_path('app/private'))
        $path = $photoFile->storeAs('attendance_photos', $filename, 'local');

        // Return the path for database storage
        return 'storage/app/private/attendance_photos/' . $filename;
    }
    /**
     * Check-in user for attendance.
     */
    public function checkIn(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'photo' => 'required|image|max:2048|mimes:jpeg,jpg,png',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
            ]);

            // Get authenticated user
            $user = $request->user();

            // Handle photo file upload
            $photoPath = $this->handlePhotoUpload($request->file('photo'), 'check_in');

            $attendance = $this->attendanceService->checkIn(
                $user->id,
                $photoPath,
                $validated['latitude'] ?? null,
                $validated['longitude'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Berhasil check-in',
                'data' => $attendance,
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
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Check-out user from attendance.
     */
    public function checkOut(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'photo' => 'required|image|max:2048|mimes:jpeg,jpg,png',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
            ]);

            // Get authenticated user
            $user = $request->user();

            // Handle photo file upload
            $photoPath = $this->handlePhotoUpload($request->file('photo'), 'check_out');

            $attendance = $this->attendanceService->checkOut(
                $user->id,
                $photoPath,
                $validated['latitude'] ?? null,
                $validated['longitude'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Berhasil check-out',
                'data' => $attendance,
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
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get today's attendance for authenticated user.
     */
    public function today(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $today = Carbon::now()->toDateString();

            $attendance = $this->attendanceService->getAttendanceByUserAndDate($user->id, $today);

            if (!$attendance) {
                return response()->json([
                    'success' => true,
                    'message' => 'Belum melakukan check-in hari ini',
                    'data' => null,
                ], 200);
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil data absensi hari ini',
                'data' => $attendance,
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
     * Get attendance history for authenticated user.
     */
    public function history(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $limit = $request->get('limit', 30);

            $attendances = $this->attendanceService->getAttendancesByUser($user->id, $limit);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil riwayat absensi',
                'data' => $attendances,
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
     * Get attendance by ID (admin use).
     */
    public function show(int $id): JsonResponse
    {
        try {
            $attendance = $this->attendanceService->getAttendanceById($id);

            if (!$attendance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data absensi tidak ditemukan',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil data absensi',
                'data' => $attendance,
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
     * Update attendance status (admin use).
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:Tepat Waktu,Terlambat,Izin,Alpha',
            ]);

            $attendance = $this->attendanceService->updateAttendanceStatus(
                $id,
                $validated['status']
            );

            return response()->json([
                'success' => true,
                'message' => 'Status absensi berhasil diperbarui',
                'data' => $attendance,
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
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
