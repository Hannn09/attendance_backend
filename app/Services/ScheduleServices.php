<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;

class ScheduleServices
{
    /**
     * Create a new shift schedule.
     *
     * @param int $userId
     * @param string $shiftName
     * @return Schedule
     * @throws Exception
     */
    public function createShift(int $userId, string $shiftName): Schedule
    {
        try {
            return Schedule::create([
                'user_id' => $userId,
                'shift_name' => $shiftName,
            ]);
        } catch (Exception $e) {
            throw new Exception('Failed to create schedule: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing shift schedule.
     *
     * @param int $scheduleId
     * @param string $shiftName
     * @return Schedule
     * @throws Exception
     */
    public function updateShift(int $scheduleId, string $shiftName): Schedule
    {
        try {
            $schedule = Schedule::find($scheduleId);

            if (!$schedule) {
                throw new Exception('Schedule not found');
            }

            $schedule->update([
                'shift_name' => $shiftName,
            ]);

            return $schedule->fresh();
        } catch (Exception $e) {
            throw new Exception('Failed to update schedule: ' . $e->getMessage());
        }
    }

    /**
     * Get shift schedules by user ID.
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getShiftByUser(int $userId)
    {
        return Schedule::where('user_id', $userId)->get();
    }

    /**
     * Get a specific schedule by ID.
     *
     * @param int $scheduleId
     * @return Schedule|null
     */
    public function getShiftById(int $scheduleId): ?Schedule
    {
        return Schedule::find($scheduleId);
    }

    /**
     * Update shift schedule by user ID.
     *
     * @param int $userId
     * @param string $shiftName
     * @return Schedule
     * @throws Exception
     */
    public function updateShiftByUser(int $userId, string $shiftName): Schedule
    {
        try {
            $schedule = Schedule::where('user_id', $userId)->first();

            if (!$schedule) {
                // If no schedule exists for the user, create a new one
                return $this->createShift($userId, $shiftName);
            }

            $schedule->update([
                'shift_name' => $shiftName,
            ]);

            return $schedule->fresh();
        } catch (Exception $e) {
            throw new Exception('Failed to update schedule by user: ' . $e->getMessage());
        }
    }

    public function getSchedulesByDate(string $date): Collection
    {
        return User::where('role', 'karyawan')
            ->with(['schedules' => function ($query) use ($date) {
                $query->whereDate('date', $date);
            }])
            ->get()
            ->map(function ($user) {
                $shift = $user->schedules->first();
                return [
                    'user_id'     => $user->id,
                    'name'        => $user->name,
                    'shift_name'  => $shift?->shift_name ?? null,
                    'schedule_id' => $shift?->id,
                ];
            });
    }

    public function upsertSchedule(int $userId, string $date, string $shiftName): Schedule
    {
        return Schedule::updateOrCreate(
            ['user_id' => $userId, 'date' => $date],
            ['shift_name' => $shiftName]
        );
    }
}
