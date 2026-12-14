<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

/** Runs after InstrumentSeeder: each teacher teaches one or two of its instruments */
class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $instrumentIds = Instrument::pluck('id')->all();

        Teacher::factory()->count(12)->create()->each(
            fn (Teacher $teacher) => $teacher->instruments()->attach(
                fake()->randomElements($instrumentIds, fake()->numberBetween(1, 2)),
            ),
        );
    }
}
