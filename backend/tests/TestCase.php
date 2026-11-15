<?php

namespace Tests;

use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Delapan pengaturan selalu tersedia; dibaca lewat SettingService. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }
}
