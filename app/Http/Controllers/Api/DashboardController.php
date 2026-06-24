<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics for admin.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $today = Carbon::now()->toDateString();

            // Get total karyawan count
            $totalKaryawan = User::where('role', 'karyawan')->count();

            // Get today's attendance statistics
            $todayAttendances = Attendance::where('date', $today)->get();

            // Count late today (Terlambat)
            $telatHariIni = $todayAttendances
                ->where('status', 'Terlambat')
                ->count();

            // Count absent today (Alpha + Izin)
            $absenHariIni = $todayAttendances
                ->whereIn('status', ['Alpha', 'Izin'])
                ->count();

            // Calculate belum absen (haven't checked in yet)
            $belumAbsen = $totalKaryawan - $todayAttendances->count();

            // Get on-time count
            $tepatWaktuHariIni = $todayAttendances
                ->where('status', 'Tepat Waktu')
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mendapatkan data dashboard',
                'data' => [
                    'total_employees' => $totalKaryawan,
                    'late_today' => $telatHariIni,
                    'absent_today' => $absenHariIni,
                    'not_checked_in' => $belumAbsen,
                    'on_time_today' => $tepatWaktuHariIni,
                ]
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data dashboard',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get dashboard statistics for employee (karyawan).
     *
     * @param \Illuminate\Http\Request $request
     * @return JsonResponse
     */
    public function employeeDashboard(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Get all attendances for the authenticated user
            $attendances = Attendance::where('user_id', $user->id)->get();

            // Count on-time (hadir tepat waktu)
            $hadir = $attendances
                ->where('status', 'Tepat Waktu')
                ->count();

            // Count absent (Alpha + Izin)
            $absent = $attendances
                ->whereIn('status', ['Alpha', 'Izin'])
                ->count();

            // Count late (Terlambat)
            $telat = $attendances
                ->where('status', 'Terlambat')
                ->count();

            // Count overtime
            $overtime = $attendances
                ->where('is_overtime', true)
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mendapatkan data dashboard karyawan',
                'data' => [
                    'present' => $hadir,
                    'absent' => $absent,
                    'overtime' => $overtime,
                    'late' => $telat,
                ]
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data dashboard karyawan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
