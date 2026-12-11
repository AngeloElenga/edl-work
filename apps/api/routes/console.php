<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rappels d'entretien aux candidats (24 h et 2 h avant).
\Illuminate\Support\Facades\Schedule::command('interviews:remind')->everyFifteenMinutes()->withoutOverlapping();

// Rappels de séance de formation (24 h avant).
\Illuminate\Support\Facades\Schedule::command('trainings:remind')->everyFifteenMinutes()->withoutOverlapping();

// Services : livraisons à valider, jalons dus, publication des avis (chaque matin).
\Illuminate\Support\Facades\Schedule::command('services:remind')->dailyAt('07:40')->timezone('Africa/Kinshasa')->withoutOverlapping();
