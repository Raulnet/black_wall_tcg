<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Rule\Import\AbstractImportRulesCommand;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Plugin\Riftbound\Service\RuleImport\RiftboundRulebookParser;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console riftbound:rules:import` — loads `document/RiftboundCoreRules_en_EN.md`
 * into `game_rules` / `game_rule_texts`, so that every rule the project cites by number is
 * a row something can link to.
 *
 * Run by `make db` after `riftbound:game:create` — which is what creates the Riftbound game
 * and its cards; this command would create the game too, but never gets the chance.
 *
 * `--locale=fr_FR` imports the French document as a translation. **It is not wired into
 * `make db`**, and the reason is measured rather than cautious: the French version trails
 * the English one by a revision and carries 346 numbers the English document does not, so
 * loading it would ship a rules browser silently mixing two versions of the game. Cyberpunk
 * is the counter-example — its two languages are index-for-index aligned, and both are
 * imported.
 */
#[AsCommand(
    name: 'riftbound:rules:import',
    description: 'Imports the Riftbound core rules document as GameRule/GameRuleText rows',
)]
final class RiftboundImportRulesCommand extends AbstractImportRulesCommand
{
    public function __construct(
        string $projectDir,
        EntityManagerInterface $entityManager,
        GameRepository $gameRepository,
        RulebookImporter $importer,
        private readonly RiftboundRulebookParser $parser,
    ) {
        parent::__construct($projectDir, $entityManager, $gameRepository, $importer);
    }

    protected function gameName(): string
    {
        return 'Riftbound';
    }

    protected function gameSlug(): string
    {
        return 'riftbound';
    }

    protected function documentPath(string $locale): ?string
    {
        return sprintf('/src/Plugin/Riftbound/document/RiftboundCoreRules_%s.md', $locale);
    }

    /**
     * `.junie/agent.riftbound.json` names the English document authoritative and the French
     * one translation-only; this is where that statement becomes behaviour.
     */
    protected function referenceLocale(): string
    {
        return 'en_EN';
    }

    protected function parser(): RulebookParserInterface
    {
        return $this->parser;
    }
}
