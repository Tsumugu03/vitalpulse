<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\HealthScoringService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun demo + 14 hari data (13 hari lalu s.d. hari ini).
     * Alur cerita: minggu normal -> pekan ujian -> mulai pulih.
     * Aman dijalankan berulang kali.
     */
    public function run(HealthScoringService $scoring): void
    {
        $user = User::updateOrCreate(
            ['email' => 'mahasiswa@vitalpulse.test'],
            ['name' => 'Rani Pratiwi', 'password' => 'password'] // di-hash oleh cast model
        );

        $user->healthProfile()->updateOrCreate([], [
            'age' => 20,
            'faculty' => 'Fakultas Teknik',
            'study_program' => 'Teknik Informatika',
            'target_sleep_hours' => 7.5,
            'target_steps' => 7000,
            'medical_notes' => 'Riwayat maag ringan.',
        ]);

        $user->dailyCheckins()->delete();
        $user->wearableRecords()->delete();
        $user->chatMessages()->delete();

        // [tidur, kualitas, stres, kafein, air, keluhan, langkah, detak, spo2, catatan]
        $days = [
            [7.5, 4, 2, 1, 8, ['tidak_ada'],                              8200, 72, 98.0, 'Kuliah normal, sempat jalan sore.'],
            [7.0, 4, 2, 1, 7, ['mata_lelah'],                             7600, 73, 98.0, null],
            [7.8, 5, 1, 0, 8, ['tidak_ada'],                              9100, 70, 99.0, 'Akhir pekan, istirahat cukup.'],
            [6.5, 3, 3, 2, 6, ['mata_lelah', 'nyeri_punggung'],           6400, 75, 97.0, 'Mulai mengerjakan tugas besar.'],
            [5.5, 3, 4, 3, 5, ['pusing', 'mata_lelah'],                   4800, 78, 97.0, null],
            [4.5, 2, 4, 3, 4, ['pusing', 'lemas', 'nyeri_punggung'],      3500, 82, 97.0, 'Pekan UTS dimulai.'],
            [4.0, 2, 5, 4, 4, ['lemas', 'maag', 'mata_lelah'],            2900, 85, 96.0, 'Begadang belajar.'],
            [4.2, 1, 5, 4, 3, ['pusing', 'maag', 'lemas'],                3100, 86, 96.0, null],
            [5.0, 2, 4, 3, 5, ['mata_lelah', 'nyeri_punggung'],           4200, 81, 97.0, 'Satu ujian lagi.'],
            [6.0, 3, 3, 2, 6, ['lemas'],                                  5600, 77, 97.0, 'UTS selesai.'],
            [8.5, 4, 2, 1, 7, ['tidak_ada'],                              6100, 73, 98.0, 'Tidur balas dendam.'],
            [7.2, 4, 2, 1, 8, ['tidak_ada'],                              7800, 72, 98.0, null],
            [6.0, 3, 3, 2, 5, ['mata_lelah'],                             5200, 76, 98.0, 'Revisi laporan praktikum.'],
            [6.8, 3, 3, 1, 6, ['nyeri_punggung'],                         6300, 74, 98.0, null],
        ];

        $profile = $user->healthProfile()->first();
        $start = Carbon::today()->subDays(count($days) - 1);

        foreach ($days as $i => [$sleep, $quality, $stress, $caffeine, $water, $symptoms, $steps, $hr, $spo2, $note]) {
            $date = $start->copy()->addDays($i)->toDateString();

            $wearable = $user->wearableRecords()->create([
                'record_date' => $date,
                'steps' => $steps,
                'sleep_minutes' => (int) round($sleep * 60),
                'avg_heart_rate' => $hr,
                'spo2' => $spo2,
                'source' => 'csv',
            ]);

            $checkin = $user->dailyCheckins()->make([
                'checkin_date' => $date,
                'sleep_hours' => $sleep,
                'sleep_quality' => $quality,
                'stress_level' => $stress,
                'caffeine_cups' => $caffeine,
                'water_glasses' => $water,
                'symptoms' => $symptoms,
                'notes' => $note,
            ]);
            $checkin->recovery_score = $scoring->calculateDailyScore($checkin, $profile, $wearable);
            $checkin->save();
        }
    }
}
