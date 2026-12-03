<?php

use Illuminate\Support\Facades\Schedule;

// Renouvellement / clôture automatique des baux échus.
Schedule::command('contrats:actualiser')->dailyAt('01:00')->withoutOverlapping();
