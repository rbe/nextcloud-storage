<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Command;

use OCA\SecureStorageDiagnosis\Service\DiagnosisRunner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class RunDiagnosisCommand extends Command {
    public function __construct(
        private DiagnosisRunner $diagnosisRunner,
    ) {
        parent::__construct();
    }

    protected function configure(): void {
        $this
            ->setName('secure_storage_diagnosis:run')
            ->setDescription('Run Storage Share diagnosis checks from inside this instance')
            ->addOption('scanner-url', null, InputOption::VALUE_REQUIRED, 'HTTPS scanner URL on port 443')
            ->addOption('user', null, InputOption::VALUE_REQUIRED, 'Limit the primary storage check to this user. File-id replace is always skipped.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $scannerUrl = $input->getOption('scanner-url');
        $userId = $input->getOption('user');
        $report = $this->diagnosisRunner->run(
            is_string($scannerUrl) ? $scannerUrl : null,
            is_string($userId) ? $userId : null,
        );
        $output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return 0;
    }
}
