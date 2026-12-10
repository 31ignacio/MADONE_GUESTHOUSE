<?php

return [
    'timezone' => env('GH_TIMEZONE', 'Africa/Porto-Novo'),
    'currency' => 'FCFA',
    // Largeur utile des tickets thermiques (XPrinter 80C : papier 80 mm, zone imprimable ~72 mm).
    'thermal_width_mm' => 72,
    'backup_dir' => 'backups',
];
