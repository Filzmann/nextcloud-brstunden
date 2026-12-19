<?php

declare(strict_types=1);

namespace OCA\BrStunden\Command;

use OCA\BrStunden\Service\BrStundenDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Stellt den sicheren BRStunden-Demo-Pack für automatisierte Staging-Setups bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private BrStundenDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void { $this->setName('brstunden:demo:seed')->setDescription($this->t('Erzeugt synthetische Demo-Zeiteinträge für zwei Demo-BR-Mitglieder (flz-demo-brstunden-*).')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln('<info>' . (string)$result['entries'] . ' ' . $this->t('synthetische Demo-Zeiteinträge für das Jahr') . ' ' . (string)$result['year'] . ' ' . $this->t('wurden angelegt.') . '</info>');
        return self::SUCCESS;
    }
}
