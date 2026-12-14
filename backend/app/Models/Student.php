<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nome',
    'cognome',
    'email',
    'telefono',
    'data_nascita',
    'codice_fiscale',
    'indirizzo',
    'citta',
    'cap',
    'genitore_nome',
    'genitore_cognome',
    'genitore_telefono',
    'genitore_email',
    'attivo',
    'note',
])]
#[Appends(['is_minorenne'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    public const ADULT_AGE = 18;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'data_nascita' => 'date:Y-m-d',
            'attivo' => 'boolean',
        ];
    }

    /** Derived from data_nascita; null when the birth date is unknown. */
    protected function isMinorenne(): Attribute
    {
        return Attribute::get(
            fn () => $this->data_nascita === null
                ? null
                : $this->data_nascita->age < self::ADULT_AGE,
        );
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** The students a user may reach: those of the enrollments they reach */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->role === Role::Insegnante) {
            $query->whereHas('enrollments', fn (Builder $enrollments) => $enrollments->visibleTo($user));
        }
    }

    /**
     * Students under (true) or at/over (false) the adult age today.
     * Students without a birth date match neither.
     */
    #[Scope]
    protected function minorenne(Builder $query, bool $minor = true): void
    {
        $cutoff = today()->subYears(self::ADULT_AGE);

        $minor
            ? $query->whereDate('data_nascita', '>', $cutoff)
            : $query->whereDate('data_nascita', '<=', $cutoff);
    }
}
