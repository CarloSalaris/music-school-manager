<?php

// Italian messages for the rules the form requests use. A rule missing here
// falls back to Laravel's English (APP_FALLBACK_LOCALE): add its message when
// a request starts using it.

return [
    'boolean' => 'Il campo :attribute deve essere vero o falso.',
    'date_format' => 'Il campo :attribute non contiene una data valida.',
    'email' => 'Il campo :attribute deve contenere un indirizzo email valido.',
    'max' => [
        'string' => 'Il campo :attribute non può superare :max caratteri.',
    ],
    'required' => 'Il campo :attribute è obbligatorio.',
    'string' => 'Il campo :attribute deve contenere del testo.',

    // Shown in place of the column name; columns not listed here read fine
    // with underscores turned into spaces (codice_fiscale → codice fiscale)
    'attributes' => [
        'data_nascita' => 'data di nascita',
        'citta' => 'città',
        'cap' => 'CAP',
        'genitore_nome' => 'nome del genitore',
        'genitore_cognome' => 'cognome del genitore',
        'genitore_telefono' => 'telefono del genitore',
        'genitore_email' => 'email del genitore',
    ],
];
