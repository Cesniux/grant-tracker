<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Puts the public demo back to its made-up starting data. Refuses to run outside demo mode.
 */
#[Signature('demo:reset')]
#[Description('Reset the demo user and made-up calls (demo mode only)')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        if (! config('app.demo_mode')) {
            $this->error('Demo mode is off. Not touching any data.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
