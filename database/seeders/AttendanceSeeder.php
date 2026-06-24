<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing attendance records to avoid duplicates
        Attendance::query()->delete();

        // Get karyawan users
        $users = User::where('role', 'karyawan')->get();

        if ($users->isEmpty()) {
            $this->command->warn('No karyawan users found. Please run UserSeeder first.');
            return;
        }

        // Generate attendance data for the last 30 days
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        foreach ($users as $user) {
            $currentDate = $startDate->copy();

            while ($currentDate->lte($endDate)) {
                // Skip weekends (Saturday = 6, Sunday = 7)
                if ($currentDate->isWeekend()) {
                    $currentDate->addDay();
                    continue;
                }

                // Random attendance status
                $status = $this->getRandomStatus();

                // Create attendance record based on status
                if ($status === 'Alpha') {
                    // For Alpha status, set default time but mark as absent
                    // The check_in_time is required by DB schema but status indicates absence
                    Attendance::create([
                        'user_id' => $user->id,
                        'date' => $currentDate->toDateString(),
                        'check_in_time' => '00:00:00',
                        'check_out_time' => null,
                        'check_in_photo' => null,
                        'check_out_photo' => null,
                        'status' => $status,
                        'is_overtime' => false,
                        'latitude' => null,
                        'longitude' => null,
                    ]);
                } elseif ($status === 'Izin') {
                    // For Izin (permission) status
                    Attendance::create([
                        'user_id' => $user->id,
                        'date' => $currentDate->toDateString(),
                        'check_in_time' => '00:00:00',
                        'check_out_time' => null,
                        'check_in_photo' => null,
                        'check_out_photo' => null,
                        'status' => $status,
                        'is_overtime' => false,
                        'latitude' => null,
                        'longitude' => null,
                    ]);
                } else {
                    // For Tepat Waktu and Terlambat
                    $checkInTime = $this->getCheckInTime($status);
                    $checkOutTime = $this->getCheckOutTime($checkInTime);

                    Attendance::create([
                        'user_id' => $user->id,
                        'date' => $currentDate->toDateString(),
                        'check_in_time' => $checkInTime,
                        'check_out_time' => $checkOutTime,
                        'check_in_photo' => 'check_in_' . $user->id . '_' . $currentDate->format('Y-m-d') . '.jpg',
                        'check_out_photo' => $checkOutTime ? 'check_out_' . $user->id . '_' . $currentDate->format('Y-m-d') . '.jpg' : null,
                        'status' => $status,
                        'is_overtime' => $this->isOvertime($checkOutTime),
                        'latitude' => -6.2088 + (rand(-100, 100) / 100000),
                        'longitude' => 106.8456 + (rand(-100, 100) / 100000),
                    ]);
                }

                $currentDate->addDay();
            }
        }

        $this->command->info('Attendance data seeded successfully.');
    }

    /**
     * Get random attendance status.
     */
    private function getRandomStatus(): string
    {
        $statuses = ['Tepat Waktu', 'Terlambat', 'Izin', 'Alpha'];
        $weights = [70, 15, 5, 10]; // Percentage weights

        return $this->weightedRandom($statuses, $weights);
    }

    /**
     * Get check-in time based on status.
     */
    private function getCheckInTime(string $status): string
    {
        $baseTime = '08:00:00'; // Standard work start time

        return match ($status) {
            'Tepat Waktu' => Carbon::createFromTimeString($baseTime)
                ->subMinutes(rand(0, 15))
                ->format('H:i:s'),
            'Terlambat' => Carbon::createFromTimeString($baseTime)
                ->addMinutes(rand(5, 60))
                ->format('H:i:s'),
            'Izin' => Carbon::createFromTimeString($baseTime)
                ->addMinutes(rand(30, 120))
                ->format('H:i:s'),
            default => $baseTime,
        };
    }

    /**
     * Get check-out time based on check-in time.
     */
    private function getCheckOutTime(string $checkInTime): ?string
    {
        // 10% chance of no check-out
        if (rand(1, 10) === 1) {
            return null;
        }

        $checkIn = Carbon::createFromTimeString($checkInTime);
        $workHours = rand(8, 10); // Work between 8-10 hours

        return $checkIn->addHours($workHours)->format('H:i:s');
    }

    /**
     * Check if attendance is overtime.
     */
    private function isOvertime(?string $checkOutTime): bool
    {
        if (!$checkOutTime) {
            return false;
        }

        $standardEnd = Carbon::createFromTimeString('17:00:00');
        $actualEnd = Carbon::createFromTimeString($checkOutTime);

        return $actualEnd->gt($standardEnd);
    }

    /**
     * Weighted random selection.
     */
    private function weightedRandom(array $items, array $weights): string
    {
        $totalWeight = array_sum($weights);
        $random = rand(1, $totalWeight);
        $currentWeight = 0;

        foreach ($items as $index => $item) {
            $currentWeight += $weights[$index];
            if ($random <= $currentWeight) {
                return $item;
            }
        }

        return $items[0];
    }
}
