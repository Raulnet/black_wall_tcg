<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **821.1.c — ce que le corpus donne réellement à payer**, mesuré sur les artefacts et jamais
 * déclaré ({@see \App\Plugin\Riftbound\Service\GameSetup\WeaponmasterEquip}).
 *
 * Ce fichier ne monte aucun plateau : il répond à la seule question qui soit une fonction du
 * **corpus** — combien de coûts d'`[Equip]` ce moteur sait lire, et lesquels il refuse. Ce que
 * la 821 en fait ensuite (la remise, l'attente, l'attache) dépend d'un plateau et se mesure
 * ailleurs.
 */
final class WeaponmasterEquipTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    private const CARDS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    /**
     * **Les QUARANTE Equipment du corpus portent tous un `[Equip]`**, et le cadrage de la task-63
     * disait le contraire — il annonçait `Jagged Cutlass` (ven-073-166) sans coût. Remesuré le
     * 2026-09-04 : elle en porte un (1 Power Body). La 821.1.c.4 (« *doesn't have an Equip cost* »)
     * n'a donc **aucun occupant** au corpus, et la branche qui la tient est écrite pour la règle,
     * pas pour une carte.
     */
    public function test_every_equipment_of_the_corpus_carries_an_equip_ability(): void
    {
        $this->skipWithoutCorpus();

        $missing = [];

        foreach ($this->equipmentIds() as $cardId) {
            $artifact = json_decode((string) file_get_contents(self::CORPUS.'/'.$cardId.'.json'), true);
            self::assertIsArray($artifact);

            $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
            $carries = false;

            foreach ($abilities as $ability) {
                $carries = $carries || (is_array($ability) && ($ability['fromKeywordId'] ?? null) === 'equip');
            }

            if (!$carries) {
                $missing[] = $cardId;
            }
        }

        self::assertCount(40, $this->equipmentIds(), '150.2 — les cartes taguées Equipment');
        self::assertSame([], $missing, '821.1.c.1 — chacune porte son [Equip]');
    }

    /**
     * **TRENTE-DEUX coûts sur quarante sont lisibles, et les HUIT autres sont NOMMÉS.**
     *
     * C'est la mesure qui décide de ce que la 821 peut offrir : un coût illisible ne pose aucune
     * question (`WeaponmasterEquip` `#ce-qui-nest-pas-payable`), donc l'Equipment reste où il est
     * (821.1.c.5). Les huit refus se répartissent en quatre familles, mesurées le 2026-09-04, et
     * **aucune n'est un défaut de cette tranche** — ce sont des trous du moteur de coût, antérieurs
     * et déjà comptés par `riftbound:effects:coverage` :
     *
     * | Refus de `activationCost()` | Compte | Les cartes |
     * |---|---|---|
     * | `activated_cost:power_without_domain` | 4 | `Forgefire Cape`, `Rabadon's Deathcrown`, `Shurelya's Requiem`, `Spinning Axe` — leur `[Equip]` se paie en `[A]` (135.2.e.5), que la 163.2.b appelle Power Universal et qu'aucune source ne produit |
     * | coût NON STANDARD (357.2) | 2 | `Last Rites` (recycler 2 depuis le Trash) et `Blade of the Ruined King` (tuer une unité amie) |
     * | `activated:cost_modifier` (403.2) | 1 | `Hextech Gauntlets`, dont la remise est un `stat_ref` sur la cible de l'Equip |
     * | un coût en **XP** (730.2) | 1 | `Shepherd's Heirloom` — le coût est LU depuis la task-64, et reste illisible **pour la 821** : un `[Equip]` se paie sans activer la capacité (821.1.c.6), donc ce chemin n'a aucun site où dépenser de l'XP (`RiftboundEffectCompiler` `#le-cout-dun-equip`) |
     *
     * **Les quatre en `[A]` sont l'ironie de cette tranche et elle est nommée** : ce sont
     * exactement les Equipment que la remise de la 821 rendrait GRATUITS, et ce sont les seuls dont
     * le coût soit illisible. Le moteur offre donc moins que la règle sur eux — le côté sûr —, et
     * ce qui le débloque est une source de Power Universal, pas une ligne de la 821.
     *
     * **`nonStandard` est vide sur les 32 lisibles** : les deux coûts non standard du corpus sont
     * refusés plus tôt, à la lecture, donc la garde de `WeaponmasterEquip::costOf()` qui les écarte
     * n'a **aucun occupant** aujourd'hui — elle reste écrite parce que la 357.2 ne dit pas qu'elle
     * en restera sans.
     */
    public function test_thirty_two_equip_costs_are_readable_and_the_eight_others_are_named(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $readable = 0;
        $nonStandard = 0;

        foreach ($this->equipmentIds() as $cardId) {
            $costs = $compiler->equipCostOf($cardId);

            if ($costs === null) {
                continue;
            }

            ++$readable;

            if ($costs->nonStandard !== []) {
                ++$nonStandard;
            }
        }

        self::assertSame(32, $readable, '821.1.c.2 — les coûts que ce moteur sait lire');
        self::assertSame(0, $nonStandard, '357.2 — aucun coût non standard ne survit à la lecture');
    }

    /**
     * **La remise de [A] retire UN Power, quel que soit son domaine** (⚖️ n°2, lecture B).
     *
     * Mesuré sur les 32 coûts lisibles : **les 32** portent un Power et en perdent exactement 1.
     * La 821.1.c.3 (« *can still be paid, but will not be reduced* ») n'a donc **aucun occupant**
     * au corpus — aucun `[Equip]` lisible ne se paie en Energy seule —, et sa branche est celle
     * de la 356.6, qui borne à zéro ce qui n'a rien à retirer.
     *
     * Ce test lit l'arithmétique **sans plateau** : il applique la même soustraction que
     * `CostResolver::apply()` sur les coûts du corpus, ce qui répond à « la remise a-t-elle un
     * occupant » sans monter 34 parties.
     */
    public function test_the_rainbow_discount_removes_one_power_from_every_readable_cost(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $reduced = 0;
        $untouched = 0;

        foreach ($this->equipmentIds() as $cardId) {
            $costs = $compiler->equipCostOf($cardId);

            if ($costs === null || $costs->nonStandard !== []) {
                continue;
            }

            $power = $costs->resources->power;

            if ($power > 0) {
                ++$reduced;
                self::assertGreaterThanOrEqual(0, $power - 1, 'rule 356.6');

                continue;
            }

            ++$untouched;
        }

        self::assertSame(32, $reduced, '821.1.c — un Power de moins');
        self::assertSame(0, $untouched, '821.1.c.3 — pas de composante Power, pas de remise');
    }

    /**
     * @return list<string>
     */
    private function equipmentIds(): array
    {
        $cards = json_decode((string) file_get_contents(self::CARDS), true);
        self::assertIsArray($cards);

        $ids = [];

        foreach ($cards as $card) {
            if (!is_array($card) || !is_string($card['id'] ?? null)) {
                continue;
            }

            $classification = is_array($card['classification'] ?? null) ? $card['classification'] : [];
            $tags = is_array($classification['tags'] ?? null) ? $classification['tags'] : [];

            if (in_array('Equipment', array_map(strval(...), $tags), true)) {
                $ids[] = $card['id'];
            }
        }

        return $ids;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(self::CARDS),
            new DeclaredCharacteristics(),
        );
    }

    private function skipWithoutCorpus(): void
    {
        if (!is_dir(self::CORPUS) || glob(self::CORPUS.'/*.json') === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }
    }
}
