<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─────────────────────────────────────────────
// Tâches planifiées
// ─────────────────────────────────────────────

// Nettoyage des conversations inactives (toutes les nuits à 2h)
Schedule::command('conversations:cleanup')->dailyAt('02:00');

// Recalcul des statistiques analytics (toutes les heures)
Schedule::command('analytics:compute')->hourly();

// Synchronisation automatique des sites actifs (toutes les 6h)
Schedule::command('sites:sync-all')->everySixHours();
