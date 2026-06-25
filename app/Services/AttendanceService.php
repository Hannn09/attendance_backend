<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Schedule;
use Carbon\Carbon;
use Exception;

class AttendanceService
{
    /**
     * Check-in user for attendance.
     *
     * @param int $userId
     * @param string $photo
     * @param float|null $latitude
     * @param float|null $longitude
     * @return Attendance
     * @throws Exception
     */
    public function checkIn(int $userId, string $photo, ?float $latitude = null, ?float $longitude = null): Attendance
    {
        try {
            $today = Carbon::now()->toDateString();
            $currentTime = Carbon::now()->toTimeString();

            // Check if user already checked in today
            $existingAttendance = Attendance::where('user_id', $userId)
                ->where('date', $today)
                ->first();

            if ($existingAttendance) {
                throw new Exception('User already checked in today');
            }

            // Get user's schedule to determine status
            $status = $this->determineAttendanceStatus($userId, $currentTime);

            $attendance = Attendance::create([
                'user_id' => $userId,
                'date' => $today,
                'check_in_time' => $currentTime,
                'check_in_photo' => $photo,
                'status' => $status,
                'check_in_latitude' => $latitude,
                'check_in_longitude' => $longitude,
            ]);

            return $attendance;
        } catch (Exception $e) {
            throw new Exception('Failed to check in: ' . $e->getMessage());
        }
    }

    /**
     * Check-out user from attendance.
     *
     * @param int $userId
     * @param string $photo
     * @param float|null $latitude
     * @param float|null $longitude
     * @return Attendance
     * @throws Exception
     */
    public function checkOut(int $userId, string $photo, ?float $latitude = null, ?float $longitude = null): Attendance
    {
        try {
            $today = Carbon::now()->toDateString();
            $currentTime = Carbon::now()->toTimeString();

            // Find today's attendance record
            $attendance = Attendance::where('user_id', $userId)
                ->where('date', $today)
                ->first();

            if (!$attendance) {
                throw new Exception('No check-in record found for today');
            }

            if ($attendance->check_out_time) {
                throw new Exception('User already checked out today');
            }

            // Determine if overtime
            $isOvertime = $this->determineOvertime($userId, $currentTime);

            $attendance->update([
                'check_out_time' => $currentTime,
                'check_out_photo' => $photo,
                'is_overtime' => $isOvertime,
                'check_out_latitude' => $latitude,
                'check_out_longitude' => $longitude,
            ]);

            return $attendance->fresh();
        } catch (Exception $e) {
            throw new Exception('Failed to check out: ' . $e->getMessage());
        }
    }

    /**
     * Get attendance by user and date.
     *
     * @param int $userId
     * @param string $date
     * @return Attendance|null
     */
    public function getAttendanceByUserAndDate(int $userId, string $date): ?Attendance
    {
        return Attendance::where('user_id', $userId)
            ->where('date', $date)
            ->first();
    }

    /**
     * Get all attendances by user.
     *
     * @param int $userId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAttendancesByUser(int $userId, int $limit = 30)
    {
        return Attendance::where('user_id', $userId)
            ->orderBy('date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get attendance by ID.
     *
     * @param int $attendanceId
     * @return Attendance|null
     */
    public function getAttendanceById(int $attendanceId): ?Attendance
    {
        return Attendance::find($attendanceId);
    }

    /**
     * Determine attendance status based on schedule.
     *
     * @param int $userId
     * @param string $checkInTime
     * @return string
     */
    private function determineAttendanceStatus(int $userId, string $checkInTime): string
    {
        // Get user's schedule (assuming there's a shift schedule)
        $schedule = Schedule::where('user_id', $userId)->first();

        if (!$schedule) {
            return 'Tepat Waktu'; // Default if no schedule
        }

        // Parse shift name to determine expected time
        // This is a simple logic - you may need to adjust based on your shift configuration
        $expectedTime = $this->getExpectedTimeFromShift($schedule->shift_name);

        if ($checkInTime > $expectedTime) {
            return 'Terlambat';
        }

        return 'Tepat Waktu';
    }

    /**
     * Determine if checkout time is overtime.
     *
     * @param int $userId
     * @param string $checkOutTime
     * @return bool
     */
    private function determineOvertime(int $userId, string $checkOutTime): bool
    {
        $schedule = Schedule::where('user_id', $userId)->first();

        if (!$schedule) {
            return false;
        }

        // Assuming 8 hours work day
        $regularWorkEnd = '17:00:00'; // 5 PM

        return $checkOutTime > $regularWorkEnd;
    }

    /**
     * Get expected check-in time from shift name.
     *
     * @param string $shiftName
     * @return string
     */
    private function getExpectedTimeFromShift(string $shiftName): string
    {
        return match($shiftName) {
            'Morning Shift' => '09:00:00',
            'Afternoon Shift' => '14:00:00',
            'Night Shift' => '22:00:00',
            default => '09:00:00',
        };
    }

    /**
     * Update attendance status (for manual override or admin action).
     *
     * @param int $attendanceId
     * @param string $status
     * @return Attendance
     * @throws Exception
     */
    public function updateAttendanceStatus(int $attendanceId, string $status): Attendance
    {
        try {
            $attendance = Attendance::find($attendanceId);

            if (!$attendance) {
                throw new Exception('Attendance record not found');
            }

            $validStatuses = ['Tepat Waktu', 'Terlambat', 'Izin', 'Alpha'];

            if (!in_array($status, $validStatuses)) {
                throw new Exception('Invalid status value');
            }

            $attendance->update(['status' => $status]);

            return $attendance->fresh();
        } catch (Exception $e) {
            throw new Exception('Failed to update attendance status: ' . $e->getMessage());
        }
    }
}
