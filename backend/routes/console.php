<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pesanan yang lewat batas ambil dikadaluarsakan dan stoknya dilepas (Modul 17).
Schedule::command('reservations:expire')->everyFifteenMinutes()->withoutOverlapping();
