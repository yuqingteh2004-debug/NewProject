<?php

namespace App\Console\Commands;

use Database\Seeders\ReliefScenarioSeeder;
use Illuminate\Console\Command;

class SeedReliefScenarios extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seed:relief-scenarios';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Seed realistic relief scenarios for Ahmad\'s absences';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Running Relief Scenario Seeder...');
        $this->newLine();

        $seeder = new ReliefScenarioSeeder();
        $seeder->setCommand($this);
        $seeder->run();

        $this->newLine();
        $this->info('✅ Relief scenarios have been created!');
        $this->info('📊 You can now view the relief assignments in the dashboard.');
        $this->info('🔗 Visit: /relief or /admin/relief to see the data.');

        return Command::SUCCESS;
    }
}
