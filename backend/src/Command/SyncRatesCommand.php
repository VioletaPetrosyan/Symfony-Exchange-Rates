<?php

namespace App\Command;

use App\Service\RateSyncService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:rates:sync',
    description: 'Fetch and sync exchange rates from CBR',
)]
class SyncRatesCommand extends Command
{
    public function __construct(
        private readonly RateSyncService $rateSyncService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'date',
            'd',
            InputOption::VALUE_OPTIONAL,
            'Date to fetch rates for (format: Y-m-d). Defaults to today.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $dateStr = $input->getOption('date');
        $date = null;

        if ($dateStr !== null) {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
            if ($date === false) {
                $io->error("Invalid date format: {$dateStr}. Use Y-m-d.");
                return Command::FAILURE;
            }
            $date = $date->setTime(0, 0);
        }

        $io->info('Starting exchange rate sync...');

        try {
            $result = $this->rateSyncService->sync($date);
            $io->success("Synced {$result['synced']} rates for date {$result['date']}");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error("Sync failed: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
