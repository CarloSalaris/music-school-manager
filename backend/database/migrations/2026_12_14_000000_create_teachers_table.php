<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cognome');
            $table->string('email')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->boolean('attivo')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // The instruments each teacher teaches
        Schema::create('instrument_teacher', function (Blueprint $table) {
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            // An instrument someone teaches can't be deleted: deactivate it instead
            $table->foreignId('instrument_id')->constrained()->restrictOnDelete();
            $table->primary(['teacher_id', 'instrument_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instrument_teacher');
        Schema::dropIfExists('teachers');
    }
};
