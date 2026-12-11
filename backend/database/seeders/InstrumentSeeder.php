<?php

namespace Database\Seeders;

use App\Models\Instrument;
use Illuminate\Database\Seeder;

class InstrumentSeeder extends Seeder
{
    private const NAMES = [
        'Basso elettrico',
        'Batteria',
        'Canto',
        'Chitarra',
        'Flauto',
        'Pianoforte',
        'Sassofono',
        'Tromba',
        'Violino',
        'Violoncello',
    ];

    public function run(): void
    {
        foreach (self::NAMES as $nome) {
            Instrument::create(['nome' => $nome]);
        }
    }
}
