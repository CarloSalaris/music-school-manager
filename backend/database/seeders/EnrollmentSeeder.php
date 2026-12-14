<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

/**
 * Runs after the students and teachers: every student studies one instrument
 * (some two) with a teacher who teaches it; a few have given up an older one.
 */
class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        // instrument id => ids of the teachers who teach it
        $teachersByInstrument = [];
        foreach (Teacher::with('instruments')->get() as $teacher) {
            foreach ($teacher->instruments as $instrument) {
                $teachersByInstrument[$instrument->id][] = $teacher->id;
            }
        }

        foreach (Student::select(['id', 'attivo'])->get() as $student) {
            $instrumentIds = fake()->randomElements(
                array_keys($teachersByInstrument),
                fake()->boolean(20) ? 2 : 1,
            );

            foreach ($instrumentIds as $instrumentId) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'instrument_id' => $instrumentId,
                    'teacher_id' => fake()->randomElement($teachersByInstrument[$instrumentId]),
                    'data_inizio' => fake()->dateTimeBetween('-3 years')->format('Y-m-d'),
                    // A student who left has no active enrollment
                    'attivo' => $student->attivo && ! fake()->boolean(10),
                ]);
            }
        }
    }
}
