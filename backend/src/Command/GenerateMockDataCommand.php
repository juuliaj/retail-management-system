<?php

namespace App\Command;

use App\Service\MockTransactionFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:generate-mock-data', description: 'Generate mock retail transactions matching the sales data dictionary')]
final class GenerateMockDataCommand extends Command
{
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly MockTransactionFactory $factory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('rows', null, InputOption::VALUE_REQUIRED, 'Number of mock transactions to generate', '30')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Output CSV path (relative paths use the backend project root)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $rows = filter_var($input->getOption('rows'), FILTER_VALIDATE_INT);
        if ($rows === false || $rows < 1) {
            $io->error('The --rows option must be a positive integer.');
            return Command::FAILURE;
        }

        $projectDir = $this->kernel->getProjectDir();
        $dataDir = is_dir($projectDir.'/data') ? $projectDir.'/data' : dirname($projectDir).'/data';
        $dictionaryPath = $dataDir.'/sales_data_dictionary.csv';
        if (!is_readable($dictionaryPath)) {
            $io->error("Sales data dictionary is not readable: {$dictionaryPath}");
            return Command::FAILURE;
        }

        $dictionary = fopen($dictionaryPath, 'r');
        if ($dictionary === false) {
            $io->error("Unable to open sales data dictionary: {$dictionaryPath}");
            return Command::FAILURE;
        }
        fgetcsv($dictionary, escape: '');
        $columns = [];
        while (($row = fgetcsv($dictionary, escape: '')) !== false) {
            if (isset($row[0]) && trim($row[0]) !== '') {
                $columns[] = trim($row[0]);
            }
        }
        fclose($dictionary);

        if ($columns !== MockTransactionFactory::columns()) {
            $io->error('The dictionary columns do not match the mock transaction generator schema.');
            return Command::FAILURE;
        }

        $outputPath = $input->getOption('output');
        if ($outputPath === null) {
            $outputPath = $dataDir.'/retail_transactions.csv';
        } elseif (!str_starts_with((string) $outputPath, DIRECTORY_SEPARATOR)) {
            $outputPath = $projectDir.'/'.$outputPath;
        }
        $directory = dirname((string) $outputPath);
        if (!is_dir($directory) || !is_writable($directory)) {
            $io->error("Output directory is missing or not writable: {$directory}");
            return Command::FAILURE;
        }

        $file = fopen((string) $outputPath, 'wb');
        if ($file === false) {
            $io->error("Unable to write mock transactions to {$outputPath}");
            return Command::FAILURE;
        }

        fputcsv($file, $columns, ',', '"', '');
        for ($index = 0; $index < $rows; ++$index) {
            $transaction = $this->factory->create($index);
            fputcsv($file, array_map(static fn (string $column) => $transaction[$column], $columns), ',', '"', '');
        }
        fclose($file);

        $io->success("Generated {$rows} mock transactions at {$outputPath}.");
        $io->note('The default of 30 rows divides evenly across the three storage groups.');

        return Command::SUCCESS;
    }
}
