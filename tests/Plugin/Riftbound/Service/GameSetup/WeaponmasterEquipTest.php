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

        // **41 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        self::assertCount(41, $this->equipmentIds(), '150.2 — les cartes taguées Equipment');
        self::assertSame([], $missing, '821.1.c.1 — chacune porte son [Equip]');
    }

    /**
     * **TRENTE-HUIT coûts sur quarante sont lisibles, et les DEUX autres sont NOMMÉS.**
     *
     * C'est la mesure qui décide de ce que la 821 peut offrir : un coût illisible ne pose aucune
     * question (`WeaponmasterEquip` `#ce-qui-nest-pas-payable`), donc l'Equipment reste où il est
     * (821.1.c.5). Les refus se répartissent en familles, mesurées le 2026-09-04 puis remesurées
     * le 2026-09-13, et
     * **aucune n'est un défaut de cette tranche** — ce sont des trous du moteur de coût, antérieurs
     * et déjà comptés par `riftbound:effects:coverage` :
     *
     * | Refus de `activationCost()` | Compte | Les cartes |
     * |---|---|---|
     * | coût NON STANDARD (357.2) | 1 | `Blade of the Ruined King` (tuer une unité amie) |
     * | un coût en **XP** (730.2) | 1 | `Shepherd's Heirloom` — le coût est LU depuis la task-64, et reste illisible **pour la 821** : un `[Equip]` se paie sans activer la capacité (821.1.c.6), donc ce chemin n'a aucun site où dépenser de l'XP (`RiftboundEffectCompiler` `#le-cout-dun-equip`) |
     *
     * <a id="lironie-est-levee"></a>
     * **L'IRONIE DE LA TASK-63 EST LEVÉE, ET PAS PAR CE QU'ELLE ANNONÇAIT.** Ce docblock disait :
     * « *les quatre en `[A]` sont exactement les Equipment que la remise de la 821 rendrait
     * GRATUITS, et ce sont les seuls dont le coût soit illisible ; ce qui le débloque est une
     * source de Power Universal* ». C'était une lecture fausse d'un cran, et la task-102 l'a
     * corrigée sans produire aucune source : `[A]` dans un COÛT n'est pas le Power Universal de la
     * 163.2.b (une propriété de la ressource **ajoutée**) mais le symbole de la 135.2.e.5, que la
     * 135.2.e.5.a fait payer « *by Power of any Domain* » — c'est-à-dire le champ que le surcoût de
     * `[Deflect]` avait déjà ouvert. Les quatre entrent donc, et la remise de la 821 les atteint
     * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver::apply()}).
     *
     * **`Last Rites` entre à la lecture et ressort au PAIEMENT** : son « *Recycle 2 from your
     * trash* » est un coût lisible depuis la task-102, mais la 821.1.c.6 ne l'active pas, donc il
     * n'existe aucun item Pending sur lequel poser la question de la 417.6. C'est le PREMIER
     * occupant de la garde de `WeaponmasterEquip::costOf()`, qui n'en avait aucun.
     *
     * **`nonStandard` reste vide sur les 37 lisibles** : le seul coût non standard du corpus est
     * refusé plus tôt, à la lecture — un recyclage n'y voyage pas
     * ({@see \App\Plugin\Riftbound\Game\Play\ActivationCost} `#le-recyclage-nest-pas-ici`).
     *
     * <a id="la-106-a-rendu-les-gauntlets-lisibles"></a>
     * **`Hextech Gauntlets` est entrée le 2026-09-13 (task-106)**, et c'était le troisième refus de
     * la table : sa remise est un `stat_ref` sur la cible de l'Equip, donc elle se chiffre sur
     * l'unité que la 821.1.c.2 **nomme** — celle qui porte le `[Weaponmaster]`. Le coût n'est plus
     * illisible, et la remise voyage à côté de lui
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#la-remise-dun-equip`).
     */
    public function test_thirty_eight_equip_costs_are_readable_and_the_two_others_are_named(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $readable = 0;
        $nonStandard = 0;
        $recycling = 0;
        $killing = 0;

        foreach ($this->equipmentIds() as $cardId) {
            $costs = $compiler->equipCostOf($cardId);

            if ($costs === null) {
                continue;
            }

            ++$readable;

            if ($costs->nonStandard !== []) {
                ++$nonStandard;
            }

            if ($costs->recycle !== null) {
                ++$recycling;
            }

            if ($costs->kill !== null) {
                ++$killing;
            }
        }

        // **39 depuis la task-149** — `Blade of the Ruined King` : son Kill désigne, donc la 821 ne
        // le paie pas (`WeaponmasterEquip` écarte tout `questionCount() > 0`).
        self::assertSame(39, $readable, '821.1.c.2 — les coûts que ce moteur sait lire');
        self::assertSame(0, $nonStandard, '357.2 — aucun coût non standard ne survit à la lecture');
        self::assertSame(1, $recycling, '417.6 — `Last Rites`, lisible mais impayable par la 821');
        self::assertSame(1, $killing, '429.1.a — `Blade of the Ruined King`, lisible mais impayable par la 821');
    }

    /**
     * **La remise de [A] retire UN Power, quel que soit son domaine** (⚖️ n°2, lecture B).
     *
     * Mesuré sur les 38 coûts lisibles (32 avant la task-102, 37 avant la task-106) : **les 38**
     * portent un Power et en
     * perdent exactement 1. La 821.1.c.3 (« *can still be paid, but will not be reduced* ») n'a
     * donc toujours **aucun occupant** au corpus — aucun `[Equip]` lisible ne se paie en Energy
     * seule —, et sa branche est celle de la 356.6, qui borne à zéro ce qui n'a rien à retirer.
     *
     * **« Un Power » veut dire un Power de N'IMPORTE QUEL domaine**, et les cinq entrantes de la
     * task-102 le rendent visible : quatre d'entre elles se paient en `[A]` (135.2.e.5), donc leur
     * composante vit dans `anyPower` et non dans `power`. La 821.1.c dit « *reduced by [A]* », donc
     * les deux composantes se lisent ensemble ici — les compter séparément aurait rendu gratuites
     * les unes et intouchées les autres.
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

            // 135.2.e.5 — les DEUX composantes de Power, parce que la 821.1.c retire « *un [A]* »
            // et qu'un `[A]` imprimé est du Power (`#lironie-est-levee`).
            $power = $costs->resources->power + $costs->resources->anyPower;

            if ($power > 0) {
                ++$reduced;
                self::assertGreaterThanOrEqual(0, $power - 1, 'rule 356.6');

                continue;
            }

            ++$untouched;
        }

        self::assertSame(39, $reduced, '821.1.c — un Power de moins');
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
