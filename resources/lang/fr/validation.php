<?php

// The messages the citizen forms can produce. Anything not listed here falls
// back to Laravel's English text.
return [
    'confirmed' => 'La confirmation ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'email' => 'Saisissez une adresse e-mail valide.',
    'exists' => 'La valeur choisie pour le champ « :attribute » n’est pas valide.',
    'lowercase' => 'Le champ « :attribute » doit être en minuscules.',
    'max' => ['string' => 'Le champ « :attribute » ne peut pas dépasser :max caractères.'],
    'min' => ['string' => 'Le champ « :attribute » doit contenir au moins :min caractères.'],
    'required' => 'Le champ « :attribute » est obligatoire.',
    'unique' => 'Cette valeur est déjà utilisée : « :attribute ».',

    'custom' => [
        'email' => ['unique' => 'Cette adresse e-mail est déjà utilisée.'],
    ],

    'attributes' => [
        'category_id' => 'catégorie',
        'city_id' => 'ville',
        'current_password' => 'mot de passe actuel',
        'district_id' => 'arrondissement',
        'email' => 'e-mail',
        'message' => 'message',
        'name' => 'nom',
        'password' => 'mot de passe',
        'quartier_id' => 'quartier',
        'subject' => 'sujet',
        'title' => 'description du problème',
    ],
];
