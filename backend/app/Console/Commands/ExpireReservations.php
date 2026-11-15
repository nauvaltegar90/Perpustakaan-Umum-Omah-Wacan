<?php

namespace App\Console\Commands;

use App\Services\LoanService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';

    protected $description = 'Expire reserved loans whose pickup deadline has passed and release their stock';

    public function handle(LoanService $loans): int
    {
        $count = $loans->expireOverdue();

        $this->info("{$count} reservations expired.");

        return self::SUCCESS;
    }
}
