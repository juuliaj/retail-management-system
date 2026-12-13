<?php

namespace App\Command;

use App\Entity\TransactionPlacement;
use App\Service\Distribution;
use App\Service\TransactionWriter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import-csv', description: 'Import transaction records from a header-based CSV file')]
final class ImportCsvCommand extends Command
{
    private const BATCH_SIZE = 250;

    public function __construct(
        private readonly TransactionWriter $writer,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'Path to the CSV file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('file');
        if (!is_readable($path)) {
            $io->error("CSV file is not readable: {$path}");
            return Command::FAILURE;
        }

        $file = new \SplFileObject($path, 'r');
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',', '"', '');
        $headers = $file->fgetcsv();
        if (!is_array($headers) || count($headers) < 1) {
            $io->error('CSV must have a header row.');
            return Command::FAILURE;
        }
        $headers = array_map(static fn ($header) => trim((string) $header), $headers);
        $fileHash = hash_file('sha256', $path);
        if ($fileHash === false) {
            $io->error('Unable to calculate the CSV file hash.');
            return Command::FAILURE;
        }

        $rowNumber = 0;
        $recordNumber = 0;
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        while (!$file->eof()) {
            $values = $file->fgetcsv();
            if (!is_array($values) || $values === [null] || $values === false) {
                continue;
            }
            if (count($values) !== count($headers)) {
                $io->warning('Skipped malformed row '.($rowNumber + 1).': column count differs from the header.');
                ++$rowNumber;
                continue;
            }

            $id = hash('sha256', $fileHash.':'.$rowNumber);
            if ($this->entityManager->find(TransactionPlacement::class, $id) !== null) {
                ++$skipped;
                ++$rowNumber;
                ++$recordNumber;
                continue;
            }

            $payload = array_combine($headers, $values);
            if ($payload === false) {
                ++$failed;
                ++$rowNumber;
                continue;
            }
            $placement = $this->writer->create($id, $payload, Distribution::forRow($recordNumber));
            if ($placement->getReplicationStatus() === 'failed') {
                ++$failed;
            } else {
                ++$imported;
            }
            ++$rowNumber;
            ++$recordNumber;
            if ($recordNumber % self::BATCH_SIZE === 0) {
                $this->entityManager->clear();
            }
        }

        $io->success("Imported {$imported}; skipped {$skipped}; failed {$failed}.");
        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
