<?php

namespace App\Command;

use App\Service\DatabaseSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:db:seed',
    description: 'Seed database with default currencies and settings',
)]
class SeedDatabaseCommand extends Command
{
    public function __construct(
        private readonly DatabaseSeeder $databaseSeeder,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->info('Seeding database...');

        try {
            $result = $this->databaseSeeder->seed();
            $io->success("Seeded {$result['currencies']} currencies and {$result['settings']} settings");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error("Seeding failed: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
