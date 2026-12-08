<?php

namespace App\Console\Commands;

use Database\Seeders\DemoBusinessesSeeder;
use Illuminate\Console\Command;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed
                            {--fresh-questions : Leave Feel The Beat disambiguation question open}
                            {--resolved : Pre-resolve Jimmy Boy conflicts and generate a draft demo site}';

    protected $description = 'Seed Feel The Beat Dance Academy (Panvel) and Jimmy Boy (Mumbai) demo businesses with provenance';

    public function handle(DemoBusinessesSeeder $seeder): int
    {
        $freshQuestions = (bool) $this->option('fresh-questions');
        $resolved = (bool) $this->option('resolved');

        $seeder->run($freshQuestions, $resolved);

        $this->info('Demo businesses seeded for demo@example.com / password.');
        $this->line(' - Feel The Beat Dance Academy (Panvel)' . ($freshQuestions ? ' [disambiguation OPEN]' : ' [disambiguation pre-selected]'));
        $this->line(' - Jimmy Boy (Mumbai)' . ($resolved ? ' [conflicts resolved + draft site created]' : ' [conflicts OPEN]'));

        return self::SUCCESS;
    }
}
