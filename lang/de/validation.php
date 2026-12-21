<?php

// Deutsche Fehlermeldungen – nur für die Regeln, die Trackstar verwendet.
// Kommt eine neue Regel dazu, hier ergänzen (sonst erscheint die englische Meldung).
return [
    'required' => ':attribute fehlt.',
    'email' => ':attribute ist keine gültige E-Mail-Adresse.',
    'date' => ':attribute ist kein gültiges Datum.',
    'in' => 'Bitte eine gültige Auswahl für :attribute treffen.',
    'exists' => 'Die Auswahl für :attribute gibt es nicht.',
    'string' => ':attribute muss Text sein.',
    'min' => [
        'string' => ':attribute muss mindestens :min Zeichen lang sein.',
    ],
    'max' => [
        'string' => ':attribute darf höchstens :max Zeichen lang sein.',
    ],

    'attributes' => [
        'channel' => 'Eingangsweg',
        'customer_name' => 'Name',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'address' => 'Adresse',
        'subject' => '„Worum geht es?“',
        'description' => 'Details',
        'employee_id' => 'Zuständig',
        'next_step' => 'Nächster Schritt',
        'due_date' => 'Fälligkeit',
        'text' => 'Textbaustein',
        'password' => 'Passwort',
        'reason' => 'Begründung',
        'note' => 'Beschreibung',
    ],
];
