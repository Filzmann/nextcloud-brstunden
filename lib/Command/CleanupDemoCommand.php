<?php

declare(strict_types=1);

namespace OCA\BrStunden\Command;

use OCA\BrStunden\Service\BrStundenDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den sicheren BRStunden-Demo-Pack vollständig wieder auf (app-eigene Demodaten und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private BrStundenDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void { $this->setName('brstunden:demo:cleanup')->setDescription($this->t('Entfernt die synthetischen Demo-Zeiteinträge und Demokonten vollständig wieder.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln('<info>' . (string)$result['deletedEntries'] . ' ' . $this->t('synthetische Demo-Zeiteinträge,') . ' ' . (string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen wurden entfernt.') . '</info>');
        return self::SUCCESS;
    }
}
