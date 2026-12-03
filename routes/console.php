<?php

use App\Services\BookingExpirationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('bookings:cancel-expired', function () {
    $count = BookingExpirationService::cancelExpired();
    $this->info("Cancelled {$count} expired unpaid booking(s).");
})->purpose('Cancel approved bookings whose payment deadline has passed');

Schedule::command('bookings:cancel-expired')->everyMinute();
