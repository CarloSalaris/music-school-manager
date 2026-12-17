<?php

namespace App\Models;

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
    'referente_nome',
    'referente_cognome',
    'referente_relazione',
    'referente_telefono',
    'referente_email',
    'contatto_referente',
    'attivo',
    'note',
])]
#[Appends(['eta', 'is_minorenne'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    public const ADULT_AGE = 18;

    /** Read only by the office (hidePrivateFrom) */
    public const PRIVATE_FIELDS = ['codice_fiscale', 'indirizzo', 'citta', 'cap'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'data_nascita' => 'date:Y-m-d',
            'contatto_referente' => 'boolean',
            'attivo' => 'boolean',
        ];
    }

    /** Age in years today, from data_nascita; null when the birth date is unknown. */
    protected function eta(): Attribute
    {
        return Attribute::get(fn () => $this->data_nascita?->age);
    }

    /** Null when the birth date is unknown. */
    protected function isMinorenne(): Attribute
    {
        return Attribute::get(fn () => $this->eta === null ? null : $this->eta < self::ADULT_AGE);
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
        if ($user->role->seesOnlyOwnStudents()) {
            $query->whereHas('enrollments', fn (Builder $enrollments) => $enrollments->visibleTo($user));
        }
    }

    /**
     * Drops the documents and the home address from this record's JSON for a
     * role that sees only its own students: teaching needs the contacts and
     * the age, not those. Same response shape, fewer keys.
     */
    public function hidePrivateFrom(User $user): static
    {
        return $user->role->seesOnlyOwnStudents()
            ? $this->makeHidden(self::PRIVATE_FIELDS)
            : $this;
    }

    /** Students with (true) or without (false) an active enrollment */
    #[Scope]
    protected function conIscrizioneAttiva(Builder $query, bool $with = true): void
    {
        $active = fn (Builder $enrollments) => $enrollments->where('attivo', true);

        $with
            ? $query->whereHas('enrollments', $active)
            : $query->whereDoesntHave('enrollments', $active);
    }

    /**
     * Students under (true) or at/over (false) the adult age today.
     * Students without a birth date match neither.
     */
    #[Scope]
    protected function minorenne(Builder $query, bool $minor = true): void
    {
        $minor
            ? $query->etaTra(null, self::ADULT_AGE - 1)
            : $query->etaTra(self::ADULT_AGE, null);
    }

    /**
     * Students aged from $min to $max years today, both included; either end
     * may be null. Students without a birth date match no range.
     */
    #[Scope]
    protected function etaTra(Builder $query, ?int $min, ?int $max): void
    {
        if ($min !== null) {
            // Aged $min or more: born at least $min years ago
            $query->whereDate('data_nascita', '<=', today()->subYears($min));
        }
        if ($max !== null) {
            // Aged $max or less: not yet $max + 1
            $query->whereDate('data_nascita', '>', today()->subYears($max + 1));
        }
    }
}
