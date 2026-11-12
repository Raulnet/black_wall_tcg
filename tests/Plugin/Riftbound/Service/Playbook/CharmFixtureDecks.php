<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use App\Plugin\Riftbound\Service\Playbook\UsageCompiler;

/**
 * **Charm sous deux decks, les fixtures** (task E3/5.2) — note du 2026-10-22 §6, point 4 : « *même carte, deux decks,
 * deux usages* ». Tout vit sous `tests/Plugin/Riftbound/Fixtures/charm/`, rien sous `Resources/` :
 *
 * - deux listes de fixture, `charm_attack` et `charm_control` (`{slug}.deck.json`), qui portent toutes deux *Charm*
 *   (OGN-043, « *Move an enemy unit.* ») ;
 * - deux Plays de fixture **`validated`** (`plays/`), dont la seconde étape de chacun retient *Charm* par sa
 *   classification réelle — `movement`, `one_shot`, `opponent` : le Play d'attaque l'emploie au **tempo**
 *   (`clear-the-way`), celui de contrôle à la **protection** (`peel-the-attacker`) ;
 * - deux Playbooks v2 de fixture (`{slug}.playbook.json`) qui référencent chacun le sien ;
 * - `θ` et les classes d'importance, **déclarés de test** (⚖️ E3-2) dans `{slug}.declared-values.json` : le lecteur
 *   v2 refuse une donnée du deck structurée (`PlaybookV2Parts::term()`, task E2/1.12), donc le Playbook les garde en
 *   aveu et le test les substitue aux deux termes de ses `DeckValues`. L'échelle est
 *   `PertinenceScale::provisional()` (1.9), bornée par les bornes déclarées (2.11).
 *
 * Les deux index sont compilés **en mémoire** par {@see DeckIndexCompiler} : la liste est une source déclarée, le
 * magasin est le dossier `plays/` de la fixture, la classification est l'index général réel (`InteractionIndex.json`,
 * artefact de `riftbound:index:build`). Aucun fichier n'est écrit.
 */
trait CharmFixtureDecks
{
    private static function charmFixtures(): string
    {
        return __DIR__ . '/../../Fixtures/charm';
    }

    private static function interactionIndexPath(): string
    {
        return __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
    }

    private function charmCompiler(string $slug): DeckIndexCompiler
    {
        return new DeckIndexCompiler(
            new DeckPlaybookLoader(self::charmFixtures()),
            new DeclaredDeckCardSource(self::charmDeck($slug)),
            new InteractionIndex(self::interactionIndexPath()),
            self::charmStore(),
            new UsageCompiler(new PreconditionBoxChecker()),
        );
    }

    /** L'index du deck de fixture, compilé en mémoire au niveau 1 (`DeckIndexCompiler#niveau-1`). */
    private function charmIndex(string $slug): DeckIndex
    {
        return $this->charmCompiler($slug)->compile($slug);
    }

    private static function charmPlaybook(string $slug): DeckPlaybook
    {
        $playbook = (new DeckPlaybookLoader(self::charmFixtures()))->load($slug);
        self::assertNotNull($playbook);

        return $playbook;
    }

    private static function charmStore(): PlayStore
    {
        return new PlayStore(self::charmFixtures() . '/plays', new PlayReader());
    }

    /** @return list<Play> les Plays que le magasin de fixture sert à ce Playbook */
    private static function charmServable(string $slug): array
    {
        return self::charmStore()->servableFor(self::charmPlaybook($slug))->plays;
    }

    /**
     * Les identifiants de la liste, une fois chacun et triés — la forme de `DeckCardSource::cardIdsOf()`.
     *
     * @return list<string>
     */
    private static function charmDeck(string $slug): array
    {
        $deck = self::charmJson($slug . '.deck.json');
        \assert(\is_array($deck['cards'] ?? null));
        $ids = array_values(array_unique(array_map(
            static fn (array $card): string => (string) $card['id'],
            $deck['cards'],
        )));
        sort($ids, \SORT_STRING);

        return $ids;
    }

    /** L'échelle de la 1.9, bornée par les bornes déclarées de la fixture (⚖️ E3-2). */
    private static function charmScale(string $slug): PertinenceScale
    {
        $bounds = self::charmJson($slug . '.declared-values.json')['bounds'] ?? null;
        \assert(\is_array($bounds));

        return PertinenceScale::provisional()->withBounds(array_map('intval', $bounds));
    }

    /**
     * Les `DeckValues` du Playbook de fixture, `θ` et les classes d'importance remplacés par les valeurs déclarées de
     * test ; les cinq autres restent l'aveu du fichier.
     */
    private static function charmDeckValues(string $slug): DeckValues
    {
        $declared = self::charmJson($slug . '.declared-values.json');
        \assert(\is_int($declared['theta'] ?? null) && \is_array($declared['importanceClasses'] ?? null));
        $values = self::charmPlaybook($slug)->values;
        $classes = array_map(
            static fn (mixed $class): ImportanceClass => ImportanceClass::from((string) $class),
            $declared['importanceClasses'],
        );

        return new DeckValues(
            ImportanceClasses::declared($classes)->toTerm('importanceClasses'),
            $values->costPriority,
            $values->rigidity,
            Term::measured('theta', $declared['theta'], PertinenceScale::PROVISIONAL),
            $values->epsilon,
            $values->riskAttitude,
            $values->planPrior,
        );
    }

    /** @return array<string, mixed> */
    private static function charmJson(string $file): array
    {
        $decoded = json_decode(
            (string) file_get_contents(self::charmFixtures() . '/' . $file),
            true,
            flags: \JSON_THROW_ON_ERROR,
        );
        \assert(\is_array($decoded));

        return $decoded;
    }
}
