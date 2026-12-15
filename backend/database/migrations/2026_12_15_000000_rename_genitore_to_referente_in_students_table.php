<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RENAMED = [
        'genitore_nome' => 'referente_nome',
        'genitore_cognome' => 'referente_cognome',
        'genitore_telefono' => 'referente_telefono',
        'genitore_email' => 'referente_email',
    ];

    /**
     * "Genitore" became "referente": the person to contact on the student's
     * behalf, a parent or a guardian of a minor, or the support
     * administrator of an adult. Whether to contact them is a choice per
     * student (contatto_referente), no longer implied by the age.
     */
    public function up(): void
    {
        // Two steps, so the renamed columns exist when the new ones are
        // placed after them
        Schema::table('students', function (Blueprint $table) {
            foreach (self::RENAMED as $from => $to) {
                $table->renameColumn($from, $to);
            }
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('referente_relazione', 50)->nullable()->after('referente_cognome');
            $table->boolean('contatto_referente')->default(false)->after('referente_email');
        });

        // Until now, a referente with contacts was the one to contact
        DB::table('students')
            ->where(fn ($query) => $query->whereNotNull('referente_telefono')->orWhereNotNull('referente_email'))
            ->update(['contatto_referente' => true]);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['referente_relazione', 'contatto_referente']);
        });

        Schema::table('students', function (Blueprint $table) {
            foreach (self::RENAMED as $from => $to) {
                $table->renameColumn($to, $from);
            }
        });
    }
};
