<?php

namespace App\Command;

use App\Service\TransactionWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:retry-replication', description: 'Retry pending and failed shared-record replication jobs')]
final class RetryReplicationCommand extends Command
{
    public function __construct(private readonly TransactionWriter $writer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $attempted = $this->writer->retryFailed();
        (new SymfonyStyle($input, $output))->success("Attempted {$attempted} replication job(s).");
        return Command::SUCCESS;
    }
}
