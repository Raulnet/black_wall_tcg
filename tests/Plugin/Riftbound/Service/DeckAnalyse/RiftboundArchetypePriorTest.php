<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusDistribution;
use App\Core\Deck\Baseline\CorpusPosition;
use App\Plugin\Riftbound\Service\DeckAnalyse\ArchetypeSignature;
use App\Plugin\Riftbound\Service\DeckAnalyse\CorpusAxis;
use App\Plugin\Riftbound\Service\DeckAnalyse\ModifierSignature;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundArchetypePrior;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * L'archétype dérivé (étape 4), tenu sur **ce qui le rend réfutable** plutôt que sur ses valeurs.
 *
 * Ce qu'un classifieur peut rater ici n'est pas un calcul — comparer trois nombres à trois
 * médianes est trivial — mais les quatre façons d'avoir l'air de répondre : étiqueter une
 * conjonction vide, départager deux signatures qui se contredisent, confondre un champ absent avec
 * un axe qui échoue, et publier un verdict sans l'évidence qui permet de le contester.
 */
final class RiftboundArchetypePriorTest extends TestCase
{
    private const BASELINE = __DIR__ . '/../../../../../resources/deck-baseline/riftbound.json';

    /** Les trois axes de la signature `aggro`, dans l'ordre où la table les déclare. */
    private const AGGRO = [
        'boardPressure.byTurn.2.reachableMight',
        'interactionSpeed.actionCopies',
        'runeEconomy.byTurn.1.strandedShare',
    ];

    /** Une signature complète, et une seule : c'est le seul cas où un archétype est rendu. */
    public function test_one_complete_signature_names_the_archetype(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive($this->positions([
            self::AGGRO[0] => [9.0, 4.0],
            self::AGGRO[1] => [1.0, 5.0],
            self::AGGRO[2] => [0.1, 0.5],
        ]));

        self::assertSame('aggro', $derived['archetype']);
        self::assertNull($derived['why']);
    }

    /**
     * **Deux axes sur trois ne font pas un archétype.** Un « au moins deux sur trois » serait un
     * seuil choisi sur un compte, exactement ce que le dossier interdit sur une valeur — et le
     * payload dit `2/3` pour qu'on voie que ça n'a pas tenu de peu.
     */
    public function test_a_signature_missing_one_axis_abstains_and_says_by_how_much(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive($this->positions([
            self::AGGRO[0] => [9.0, 4.0],
            self::AGGRO[1] => [1.0, 5.0],
            self::AGGRO[2] => [0.9, 0.5],
        ]));

        self::assertNull($derived['archetype']);
        self::assertSame(RiftboundArchetypePrior::NO_SIGNATURE, $derived['why']);
        self::assertSame(2, $this->signature($derived, 'aggro')['matched']);
    }

    /**
     * **Deux signatures complètes rendent `null` et ne se départagent pas.** Choisir la
     * « meilleure » demanderait un score, et les axes ne sont pas pondérés — il n'y en a pas. La
     * contradiction est nommée, comme `DeckPlan` refuse un troisième archétype plutôt que d'en
     * élire un.
     */
    public function test_two_complete_signatures_contradict_rather_than_compete(): void
    {
        // Un jeu de positions où `aggro` et `tempo` tiennent leurs trois axes en même temps :
        // les deux partagent le corps posé au tour 2 et se séparent sur l'interaction, donc un
        // deck qui agit beaucoup ET pose beaucoup complète les deux.
        $both = (new RiftboundArchetypePrior())->derive($this->positions([
            'boardPressure.byTurn.2.reachableMight' => [9.0, 4.0],
            'interactionSpeed.actionCopies' => [9.0, 5.0],
            'runeEconomy.byTurn.2.strandedShare' => [0.0, 0.2],
            'removalDensity.byTurn.3.affordableCopies' => [9.0, 4.0],
            'interactionSpeed.abilityOpenCopies' => [9.0, 0.5],
            'runeEconomy.byTurn.1.strandedShare' => [0.9, 0.5],
        ]));

        self::assertNull($both['archetype']);
        self::assertSame(RiftboundArchetypePrior::CONTRADICTION, $both['why']);
    }

    /**
     * **`combo` n'a aucun axe, donc il n'est jamais complet.** La conjonction vide est vraie en
     * logique : sans ce garde, tout deck du corpus serait un combo — le pire mode d'échec
     * possible, puisqu'il produirait un classifieur unanime et sûr de lui.
     */
    public function test_an_archetype_with_no_axis_is_never_awarded(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive([]);
        $combo = $this->signature($derived, 'combo');

        self::assertFalse($combo['complete']);
        self::assertFalse($combo['signable']);
        self::assertNull($derived['archetype']);
    }

    /**
     * **Un champ absent n'est pas un axe qui échoue.** Un champ partiel n'existe pas sur tous les
     * decks — la ligne de base le dit — et le compter comme un échec ferait porter l'abstention
     * sur un trou de données plutôt que sur une absence de signature. `holds` vaut donc `null`, et
     * les deux se lisent différemment parce qu'elles se disent différemment.
     */
    public function test_a_missing_field_is_unknown_and_not_a_failure(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive($this->positions([
            self::AGGRO[0] => [9.0, 4.0],
        ]));

        $axes = $this->signature($derived, 'aggro')['axes'];
        self::assertTrue($axes[0]['holds']);
        self::assertNull($axes[1]['holds'], 'un champ absent ne dit pas « non »');
        self::assertNull($axes[2]['holds']);
    }

    /**
     * **L'évidence est publiée même quand l'axe ne tient pas.** « 18/34 sur un axe qui demande le
     * haut » permet de voir qu'un deck a manqué d'un cheveu ; un booléen détruirait exactement
     * l'information qui permet de réfuter l'axe plutôt que le deck.
     */
    public function test_every_axis_publishes_its_rank_and_its_reason_either_way(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive($this->positions([
            self::AGGRO[0] => [1.0, 4.0],
            self::AGGRO[1] => [9.0, 5.0],
            self::AGGRO[2] => [0.9, 0.5],
        ]));

        foreach ($this->signature($derived, 'aggro')['axes'] as $axis) {
            self::assertFalse($axis['holds']);
            self::assertSame('12/34', $axis['rank']);
            self::assertNotSame('', $axis['why'], 'un axe sans raison ne peut pas être contesté');
            self::assertGreaterThan(0, $axis['kpi'], 'un axe qui ne cite pas son KPI est une supposition');
        }
    }

    /**
     * **Un axe dont la médiane touche une borne ne coupe pas**, donc il n'est pas un axe.
     * `interactionSpeed.abilityOpenCopies` a une médiane de 0 qui est aussi son minimum : « en
     * dessous » n'y écarterait personne. Refusé bruyamment plutôt que renvoyé `false` en silence.
     */
    public function test_an_axis_whose_median_does_not_cut_is_refused(): void
    {
        $axis = new CorpusAxis('somewhere', CorpusAxis::BELOW, 20, 'peu importe');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/ne coupe pas/');

        $axis->holds(new CorpusPosition(
            'somewhere',
            0.0,
            1,
            34,
            0,
            false,
            // Médiane collée au minimum : la moitié du corpus est à égalité avec elle.
            CorpusDistribution::of([0.0, 0.0, 1.0], 6),
        ));
    }

    /**
     * **Le garde de corpus : chaque axe déclaré doit exister dans la ligne de base et y
     * discriminer.**
     *
     * Un axe qui pointe un chemin absent ne tiendra jamais et abstiendra le classifieur en
     * silence ; un axe qui pointe un chemin **plat** ne sépare aucun deck et fait croire à une
     * signature là où il n'y a qu'une constante du jeu. Ni l'un ni l'autre ne produit d'erreur —
     * c'est ce test qui les rend visibles, et il vaut pour l'axe qu'on ajoutera demain.
     */
    public function test_every_declared_axis_exists_in_the_baseline_and_separates_decks(): void
    {
        $payload = json_decode((string) file_get_contents(self::BASELINE), true);
        self::assertIsArray($payload);
        $baseline = CorpusBaseline::fromArray($payload);

        $checked = 0;
        foreach (ArchetypeSignature::declared() as $signature) {
            foreach ($signature->axes as $axis) {
                $distribution = $baseline->distribution($axis->path);
                self::assertNotNull($distribution, sprintf('%s : chemin absent de la ligne de base', $axis->path));
                self::assertNotSame(
                    $distribution->min,
                    $distribution->max,
                    sprintf('%s : chemin plat, il ne sépare aucun deck', $axis->path),
                );

                $bound = $axis->direction === CorpusAxis::ABOVE ? $distribution->max : $distribution->min;
                self::assertNotSame(
                    $distribution->median,
                    $bound,
                    sprintf('%s (%s) : la médiane touche la borne, l\'axe ne coupe pas', $axis->path, $axis->direction),
                );
                ++$checked;
            }
        }

        self::assertGreaterThan(0, $checked, 'aucun axe déclaré : le garde ne prouverait rien');
    }

    /**
     * **Deux formes complètes ne se contredisent pas.** Un deck peut être large ET rampant : ce
     * sont deux faits sur le plateau, pas deux réponses à une même question. Là où deux archétypes
     * complets rendent `null`, deux modificateurs sont simplement deux modificateurs — et c'est la
     * différence de nature entre « comment je gagne » et « quelle forme a mon plateau ».
     */
    public function test_two_shapes_coexist_where_two_plans_would_contradict(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive($this->positions([
            'tokenPressure.bodiedTokens' => [9.0, 2.0],
            'runePotential.perTurnCeiling' => [9.0, 1.0],
        ]));

        self::assertSame(['swarm', 'ramp'], $derived['modifiers']);
    }

    /**
     * `engine` n'a aucun axe, donc il n'est jamais décerné — même garde que `combo`, et le même
     * trou mesuré : ce qui le signerait vit dans l'inventaire de chaînes, hors ligne de base.
     */
    public function test_a_shape_with_no_axis_is_never_awarded(): void
    {
        $derived = (new RiftboundArchetypePrior())->derive([]);

        self::assertSame([], $derived['modifiers']);
        foreach ($derived['shapes'] as $shape) {
            if ($shape['modifier'] === 'engine') {
                self::assertFalse($shape['signable']);
                self::assertFalse($shape['complete']);
            }
        }
    }

    /**
     * **Une forme coupe au quartile, un plan à la médiane**, et le garde de corpus doit donc
     * vérifier le bon seuil pour chacun. Mesuré : à la médiane, `swarm` et `voltron` retenaient 17
     * decks sur 34 — la moitié du corpus, c'est-à-dire rien.
     */
    public function test_every_declared_shape_axis_cuts_at_its_own_quantile(): void
    {
        $payload = json_decode((string) file_get_contents(self::BASELINE), true);
        self::assertIsArray($payload);
        $baseline = CorpusBaseline::fromArray($payload);

        $checked = 0;
        foreach (ModifierSignature::declared() as $shape) {
            foreach ($shape->axes as $axis) {
                self::assertSame(CorpusAxis::QUARTILE, $axis->cut, $axis->path . ' : une forme coupe au quartile');

                $distribution = $baseline->distribution($axis->path);
                self::assertNotNull($distribution, sprintf('%s : chemin absent de la ligne de base', $axis->path));

                $threshold = $axis->direction === CorpusAxis::ABOVE ? $distribution->q3 : $distribution->q1;
                $bound = $axis->direction === CorpusAxis::ABOVE ? $distribution->max : $distribution->min;
                self::assertNotSame($threshold, $bound, sprintf('%s : le quartile touche la borne', $axis->path));
                ++$checked;
            }
        }

        self::assertGreaterThan(0, $checked);
    }

    /**
     * @param array<string, array{0: float, 1: float}> $values chemin => [valeur du deck, médiane]
     *
     * @return array<string, CorpusPosition>
     */
    private function positions(array $values): array
    {
        $positions = [];
        foreach ($values as $path => [$value, $median]) {
            $positions[$path] = new CorpusPosition(
                $path,
                $value,
                12,
                34,
                0,
                false,
                // Six observations : la médiane est celle qu'on veut, et **ni la médiane ni les
                // quartiles ne touchent une borne** — c'est la condition d'existence d'un axe, et
                // trois observations ne suffisaient pas (q3 y valait le maximum).
                CorpusDistribution::of(
                    [0.0, $median / 2, $median, $median * 1.5, $median * 2, $median * 3],
                    6,
                ),
            );
        }

        return $positions;
    }

    /**
     * @param array{signatures: list<array<string, mixed>>} $derived
     *
     * @return array<string, mixed>
     */
    private function signature(array $derived, string $archetype): array
    {
        foreach ($derived['signatures'] as $signature) {
            if ($signature['archetype'] === $archetype) {
                return $signature;
            }
        }

        self::fail(sprintf('Aucune signature "%s" dans le payload.', $archetype));
    }
}
