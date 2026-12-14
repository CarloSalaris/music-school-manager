<?php

namespace App\Models;

use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'nome',
    'cognome',
    'email',
    'telefono',
    'attivo',
    'note',
])]
#[Appends(['instrument_ids'])]
class Teacher extends Model
{
    /** @use HasFactory<TeacherFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attivo' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Instrument, $this> */
    public function instruments(): BelongsToMany
    {
        return $this->belongsToMany(Instrument::class)->orderBy('nome');
    }

    /** What the form edits; `instruments` (with their names) is for display */
    protected function instrumentIds(): Attribute
    {
        return Attribute::get(fn () => $this->instruments->pluck('id')->all());
    }
}
