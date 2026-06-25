<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttendanceReportController extends Controller
{
    /**
     * Display all attendance reports.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $attendances = Attendance::with('user')
                ->orderBy('date', 'desc')
                ->orderBy('check_in_time', 'desc')
                ->get();

            $data = $attendances->map(function ($attendance) {
                return [
                    'userId' => $attendance->user_id,
                    'name' => $attendance->user?->name,
                    'checkin_time' => $attendance->check_in_time,
                    'checkout_time' => $attendance->check_out_time,
                    'checkin_latitude' => $attendance->check_in_latitude,
                    'checkin_longitude' => $attendance->check_in_longitude,
                    'checkout_latitude' => $attendance->check_out_latitude,
                    'checkout_longitude' => $attendance->check_out_longitude,
                    'status' => $this->mapStatus($attendance->status),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mendapatkan data laporan absensi',
                'data' => $data
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data laporan absensi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate attendance report based on filters.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function generate(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validated = $request->validate([
                'start_date' => 'required|date|before_or_equal:end_date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'type' => 'nullable|in:all,hadir,telat,tidak_hadir',
                'user_id' => 'nullable|integer|exists:users,id'
            ]);

            $startDate = Carbon::parse($validated['start_date']);
            $endDate = Carbon::parse($validated['end_date']);
            $type = $validated['type'] ?? 'all';
            $userId = $validated['user_id'] ?? null;

            // Build query for users
            $usersQuery = User::where('role', 'karyawan');

            if ($userId) {
                $usersQuery->where('id', $userId);
            }

            $users = $usersQuery->get();

            // Build attendance query
            $attendanceQuery = Attendance::with('user')
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

            // Apply status filter
            if ($type !== 'all') {
                $statusFilter = $this->getStatusFilter($type);
                $attendanceQuery->whereIn('status', $statusFilter);
            }

            if ($userId) {
                $attendanceQuery->where('user_id', $userId);
            }

            $attendances = $attendanceQuery->orderBy('date')->orderBy('check_in_time')->get();

            // Group attendances by user
            $groupedAttendances = $attendances->groupBy('user_id');

            // Build report data
            $reportData = $users->map(function ($user) use ($groupedAttendances, $startDate, $endDate) {
                $userAttendances = $groupedAttendances->get($user->id, collect());

                // Calculate statistics
                $stats = $this->calculateStatistics($userAttendances);

                // Get all dates in range
                $dates = [];
                $currentDate = $startDate->copy();

                while ($currentDate->lte($endDate)) {
                    $attendance = $userAttendances->firstWhere('date', $currentDate->toDateString());

                    $dates[] = [
                        'date' => $currentDate->toDateString(),
                        'day' => $currentDate->translatedFormat('l'),
                        'is_weekend' => $currentDate->isWeekend(),
                        'attendance' => $attendance ? [
                            'id' => $attendance->id,
                            'check_in_time' => $attendance->check_in_time,
                            'check_out_time' => $attendance->check_out_time,
                            'status' => $attendance->status,
                            'is_overtime' => $attendance->is_overtime,
                            'check_in_photo' => $attendance->check_in_photo,
                            'check_out_photo' => $attendance->check_out_photo,
                            'check_in_latitude' => $attendance->check_in_latitude,
                            'check_in_longitude' => $attendance->check_in_longitude,
                            'check_out_latitude' => $attendance->check_out_latitude,
                            'check_out_longitude' => $attendance->check_out_longitude,
                        ] : null
                    ];

                    $currentDate->addDay();
                }

                return [
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'name' => $user->name,
                        'face_picture_path' => $user->face_picture_path,
                    ],
                    'statistics' => $stats,
                    'attendances' => $dates,
                ];
            });

            // Calculate overall statistics
            $overallStats = $this->calculateOverallStatistics($attendances);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil generate laporan absensi',
                'data' => [
                    'period' => [
                        'start_date' => $startDate->toDateString(),
                        'end_date' => $endDate->toDateString(),
                        'total_days' => $startDate->diffInDays($endDate) + 1,
                    ],
                    'filters' => [
                        'type' => $type,
                        'user_id' => $userId,
                    ],
                    'overall_statistics' => $overallStats,
                    'reports' => $reportData,
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal generate laporan absensi',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get status filter based on type.
     */
    private function getStatusFilter(string $type): array
    {
        return match ($type) {
            'hadir' => ['Tepat Waktu'],
            'telat' => ['Terlambat'],
            'tidak_hadir' => ['Alpha', 'Izin'],
            default => ['Tepat Waktu', 'Terlambat', 'Izin', 'Alpha'],
        };
    }

    /**
     * Map status to simplified format.
     */
    private function mapStatus(string $status): string
    {
        return match ($status) {
            'Tepat Waktu' => 'hadir',
            'Terlambat' => 'telat',
            'Izin', 'Alpha' => 'absent',
            default => 'hadir',
        };
    }

    /**
     * Calculate statistics for a user.
     */
    private function calculateStatistics($attendances): array
    {
        $total = $attendances->count();
        $hadir = $attendances->where('status', 'Tepat Waktu')->count();
        $telat = $attendances->where('status', 'Terlambat')->count();
        $izin = $attendances->where('status', 'Izin')->count();
        $alpha = $attendances->where('status', 'Alpha')->count();
        $overtime = $attendances->where('is_overtime', true)->count();

        return [
            'total_attendance' => $total,
            'hadir' => $hadir,
            'telat' => $telat,
            'izin' => $izin,
            'alpha' => $alpha,
            'overtime' => $overtime,
            'attendance_percentage' => $total > 0 ? round((($hadir + $telat) / $total) * 100, 2) : 0,
        ];
    }

    /**
     * Calculate overall statistics.
     */
    private function calculateOverallStatistics($attendances): array
    {
        $total = $attendances->count();
        $hadir = $attendances->where('status', 'Tepat Waktu')->count();
        $telat = $attendances->where('status', 'Terlambat')->count();
        $izin = $attendances->where('status', 'Izin')->count();
        $alpha = $attendances->where('status', 'Alpha')->count();
        $overtime = $attendances->where('is_overtime', true)->count();

        return [
            'total_attendance' => $total,
            'hadir' => $hadir,
            'telat' => $telat,
            'izin' => $izin,
            'alpha' => $alpha,
            'overtime' => $overtime,
            'attendance_percentage' => $total > 0 ? round((($hadir + $telat) / $total) * 100, 2) : 0,
        ];
    }
}
