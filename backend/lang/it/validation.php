<?php

// Italian messages for the rules the form requests use. A rule missing here
// falls back to Laravel's English (APP_FALLBACK_LOCALE): add its message when
// a request starts using it.

return [
    'array' => 'Il campo :attribute deve essere un elenco.',
    'boolean' => 'Il campo :attribute deve essere vero o falso.',
    'confirmed' => 'La conferma del campo :attribute non corrisponde.',
    'current_password' => 'La password non è corretta.',
    'date_format' => 'Il campo :attribute non contiene una data valida.',
    'different' => 'Il campo :attribute deve essere diverso da :other.',
    'distinct' => 'Il campo :attribute contiene un valore ripetuto.',
    'email' => 'Il campo :attribute deve contenere un indirizzo email valido.',
    'enum' => 'Il valore selezionato per :attribute non è valido.',
    'exists' => 'Il valore selezionato per :attribute non esiste.',
    'in' => 'Il valore selezionato per :attribute non è valido.',
    'integer' => 'Il campo :attribute deve essere un numero intero.',
    'max' => [
        'string' => 'Il campo :attribute non può superare :max caratteri.',
    ],
    'min' => [
        'string' => 'Il campo :attribute deve contenere almeno :min caratteri.',
    ],
    'required' => 'Il campo :attribute è obbligatorio.',
    'string' => 'Il campo :attribute deve contenere del testo.',
    'unique' => 'Il valore del campo :attribute è già in uso.',

    // Shown in place of the column name; columns not listed here read fine
    // with underscores turned into spaces (codice_fiscale → codice fiscale)
    'attributes' => [
        'name' => 'nome',
        'role' => 'ruolo',
        'current_password' => 'password attuale',
        'data_nascita' => 'data di nascita',
        'citta' => 'città',
        'cap' => 'CAP',
        'referente_nome' => 'nome del referente',
        'referente_cognome' => 'cognome del referente',
        'referente_relazione' => 'relazione del referente',
        'referente_telefono' => 'telefono del referente',
        'referente_email' => 'email del referente',
        'contatto_referente' => 'contattare il referente',
        'instrument_ids' => 'strumenti',
        'instrument_ids.*' => 'strumento',
        'student_id' => 'allievo',
        'instrument_id' => 'strumento',
        'teacher_id' => 'insegnante',
        'data_inizio' => 'data di inizio',
    ],
];
