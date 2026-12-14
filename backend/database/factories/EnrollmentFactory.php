<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Instrument;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'instrument_id' => Instrument::factory(),
            // A teacher who teaches the instrument, as EnrollmentRequest requires
            'teacher_id' => function (array $attributes) {
                $teacher = Teacher::factory()->create();
                $teacher->instruments()->attach($attributes['instrument_id']);

                return $teacher->id;
            },
            'data_inizio' => $this->faker->dateTimeBetween('-2 years')->format('Y-m-d'),
        ];
    }
}
