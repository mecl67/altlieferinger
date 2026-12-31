<?php

return [
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:8080'), '/'),
    'article_id_start' => 1000,
    'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],

    'joomla' => [
        'source' => env('JOOMLA_EXPORT_SOURCE', 'https://www.altlieferinger.at/images/joomla_export.json'),
        'draft_ids' => array_map('intval', array_filter(explode(',', (string) env('JOOMLA_DRAFT_IDS', '1,12')))),

        // index.php?Itemid=<n> zeigt auf Joomla-Menuepunkte, die der Export nicht enthaelt.
        // Die Zuordnung folgt den Linktexten im Willkommensartikel. Werte: Pfad oder "slug:<alter-slug>".
        // 130 ("Informationen") bitte pruefen und ergaenzen.
        'item_ids' => [
            108 => '/news',
            129 => '/termine',
            194 => 'slug:projekte',
            195 => 'slug:archiv',
        ],

        // Alter Menuepfad => [Menuetext, Anfang des alten Artikel-Slugs]
        'menu_articles' => [
            'ueber-uns' => ['Über uns', 'ueber-uns'],
            'verein/projekte' => ['Projekte', 'projekte'],
            'verein/dabbeljuuh' => ['dabbelJUUH', 'dabbeljuuh'],
            'verein/musik' => ['Musik', 'musik'],
            'verein/archiv' => ['Archiv', 'archiv'],
            'verein/mitgliedschaft' => ['Mitgliedschaft', 'mitgliedschaft'],
            'verein/links' => ['Links', 'links'],
            'verein/impressum-datenschutzerklaerung' => ['Impressum & Datenschutz', 'impressum'],
        ],
    ],
];
