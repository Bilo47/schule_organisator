<?php

use App\Models\Benachrichtigung;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alte In-App-Benachrichtigungen (älter als 90 Tage) täglich löschen.
Schedule::command('model:prune', ['--model' => [Benachrichtigung::class]])->daily();
