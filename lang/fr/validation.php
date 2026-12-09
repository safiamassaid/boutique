<?php

/*
| Messages d'erreur des formulaires en français (site et tableau de bord).
| Les règles absentes d'ici s'affichent en anglais.
*/
return [
    'accepted' => 'Le champ :attribute doit être accepté.',
    'array' => 'Le champ :attribute n\'est pas valide.',
    'boolean' => 'Le champ :attribute doit être oui ou non.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'exists' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'image' => 'Le fichier :attribute doit être une image.',
    'in' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
        'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'file' => 'Le fichier :attribute doit faire au moins :min Ko.',
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'regex' => 'Le format du champ :attribute n\'est pas valide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_without' => 'Le champ :attribute est obligatoire si :values n\'est pas rempli.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette valeur de :attribute est déjà utilisée.',
    'uploaded' => 'Le fichier :attribute n\'a pas pu être envoyé.',
    'url' => 'Le champ :attribute doit être une adresse web valide (https://…).',

    'attributes' => [
        'name' => 'nom',
        'customer_name' => 'nom',
        'phone' => 'téléphone',
        'email' => 'e-mail',
        'subject' => 'sujet',
        'body' => 'message',
        'city' => 'wilaya / ville',
        'address' => 'adresse',
        'note' => 'remarque',
        'quantity' => 'quantité',
        'password' => 'mot de passe',
        'description' => 'description',
        'short_description' => 'résumé',
        'category_id' => 'catégorie',
        'position' => 'ordre d\'affichage',
    ],
];
