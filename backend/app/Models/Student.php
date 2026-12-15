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
