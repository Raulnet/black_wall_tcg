<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **Le balayage des critères** — le pendant exact de `MulliganInformationRuleTest`, qui tient la
 * même règle sur les politiques (étape 10, tâche 5).
 *
 * Un critère est l'autre moitié de la paire qui identifie une mesure, et il peut se tromper de
 * deux façons que rien d'autre ne verrait :
 *
 *  - **il lit ce qu'un joueur ne voit pas.** La mesure du mulligan compare une politique à un
 *    *oracle* qui choisit en connaissant la suite, et l'écart entre les deux est le coût de ne pas
 *    savoir. Un critère qui regarderait l'ordre du paquet noterait comme parfait ce qui ne l'est
 *    pas — et le nombre serait faux **dans le sens flatteur**, le seul sens où personne ne
 *    soupçonne rien ;
 *  - **il porte un nom qui ne dit pas son plan.** Deux plans mesurés sous une même étiquette
 *    produisent deux nombres de même forme dans un même champ, qu'un lecteur comparera. C'est le
 *    deuxième interdit de l'étape, et la leçon que `MulliganPolicyCatalog` avait déjà payée sur
 *    `declared`.
 *
 * **Paramétré sur les critères, jamais écrit critère par critère** : les implémentations sont
 * découvertes en balayant `Game/Decision/Mulligan/`, donc le quatrième critère est couvert le jour
 * où son fichier arrive. Une liste figée couvrirait exactement ceux dont quelqu'un s'est souvenu,
 * ce qui n'est pas le mode d'échec.
 */
final class MulliganCriterionRuleTest extends TestCase
{
    /**
     * Ce qu'un critère ne doit pas nommer — la même liste que pour une politique, et pour la
     * même raison : `Zone::cards()` rend l'ordre d'un paquet, et depuis une entité Doctrine on
     * navigue partout.
     */
    private const OUT_OF_REACH = [
        'App\Plugin\Riftbound\Game\Boardgame',
        'App\Plugin\Riftbound\Game\Player',
        'App\Plugin\Riftbound\Game\Zone',
        'App\Plugin\Riftbound\Game\CardInstance',
        'App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition',
        'App\Plugin\Riftbound\Entity\CardRiftbound',
    ];

    /** Deux plans distincts, pour vérifier qu'un critère bâti sur un plan le porte dans son nom. */
    private const PLAN_ONE = 'plan-one';
    private const PLAN_TWO = 'plan-two';

    public function test_at_least_one_criterion_was_discovered(): void
    {
        self::assertNotEmpty(
            iterator_to_array(self::criteria()),
            'le balayage n\'a rien trouvé, donc tous les autres cas sont vrais pour rien',
        );
    }

    /**
     * **Trois arguments, et pas un quatrième.** Une main, les runes du tour 1, l'approvisionnement
     * déclaré : un argument de plus serait une seconde source de vérité, et la seule qui reste à
     * portée est celle qu'aucun joueur n'a.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    #[DataProvider('criteria')]
    public function test_a_criterion_is_handed_a_hand_and_nothing_else(string $criterion): void
    {
        $parameters = (new \ReflectionMethod($criterion, 'isSatisfied'))->getParameters();

        self::assertCount(3, $parameters, 'un quatrième argument serait une seconde source de vérité');
        self::assertSame('array', (string) $parameters[0]->getType(), 'la main, et rien de plus');
    }

    /**
     * La signature ne suffit pas : un critère pourrait prendre un `Boardgame` dans son
     * **constructeur** et le garder. Ceci lit la source.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    #[DataProvider('criteria')]
    public function test_a_criterion_names_nothing_that_would_reveal_an_order(string $criterion): void
    {
        $file = (new \ReflectionClass($criterion))->getFileName();
        self::assertIsString($file);

        // Les docblocks expliquent justement ce qui est hors de portée : seul le code est lu.
        $code = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', (string) file_get_contents($file));

        foreach (self::OUT_OF_REACH as $forbidden) {
            self::assertStringNotContainsString(
                $forbidden,
                $code,
                sprintf('%s va chercher %s — un critère qui lit le paquet est un oracle', $criterion, $forbidden),
            );
        }
    }

    /**
     * **Un critère est pur.** La même main doit rendre la même réponse : un critère qui varierait
     * ferait bouger un taux sans qu'aucune politique ni aucun tirage n'ait changé, et l'écart
     * serait attribué à la case du tableau croisé.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    #[DataProvider('criteria')]
    public function test_a_criterion_answers_the_same_hand_the_same_way(string $criterion): void
    {
        $instance = self::instantiate($criterion, self::PLAN_ONE);
        $hand = [self::card('a', 1), self::card('b', 5)];

        self::assertSame(
            $instance->isSatisfied($hand, 2, ['fury' => 12]),
            $instance->isSatisfied($hand, 2, ['fury' => 12]),
        );
    }

    /**
     * **Deux critères ne répondent jamais au même nom.** C'est la paire (politique, critère) qui
     * identifie une mesure, donc un doublon rendrait deux questions indiscernables dans un champ
     * qui a l'air de les distinguer.
     */
    public function test_no_two_criteria_answer_to_the_same_name(): void
    {
        $names = [];
        foreach (self::criteria() as [$criterion]) {
            $name = self::instantiate($criterion, self::PLAN_ONE)->name();
            self::assertNotSame('', $name, $criterion . ' n\'a pas de nom');
            $names[] = $name;
        }

        self::assertSame(\count($names), \count(array_unique($names)), 'deux questions, un seul nom');
    }

    /**
     * **Un critère bâti sur un plan porte ce plan dans son nom.**
     *
     * Il se reconnaît à sa signature — un paramètre `string` obligatoire est l'identifiant du plan
     * (`comboName`, `chainName`) — et non à une liste, pour qu'un critère de plus soit couvert
     * sans que personne y pense. Deux instances construites sur deux plans doivent porter deux
     * noms : `all_combo_groups_in_hand` seul nommerait une **famille**, et le corpus porte 80
     * combos de récursion et 21 tribales.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    #[DataProvider('criteria')]
    public function test_a_plan_bound_criterion_carries_its_plan_in_its_name(string $criterion): void
    {
        if (!self::isPlanBound($criterion)) {
            // Le versant symétrique : un critère qui ne sert aucun plan nommé doit rendre le
            // **même** nom quoi qu'on lui passe. C'est ce qui en fait une question unique plutôt
            // qu'une famille, et c'est aussi vérifiable que l'inverse.
            self::assertSame(
                self::instantiate($criterion, self::PLAN_ONE)->name(),
                self::instantiate($criterion, self::PLAN_TWO)->name(),
                $criterion . ' change de nom sans changer de plan',
            );

            return;
        }

        self::assertNotSame(
            self::instantiate($criterion, self::PLAN_ONE)->name(),
            self::instantiate($criterion, self::PLAN_TWO)->name(),
            sprintf('%s nomme une famille et pas un plan : deux plans y seraient comparables', $criterion),
        );
    }

    /**
     * Découverts en balayant le répertoire, comme les politiques.
     *
     * @return iterable<string, array{class-string<MulliganCriterion>}>
     */
    public static function criteria(): iterable
    {
        $directory = \dirname(__DIR__, 6) . '/src/Plugin/Riftbound/Game/Decision/Mulligan';

        foreach (glob($directory . '/*.php') ?: [] as $file) {
            $class = 'App\Plugin\Riftbound\Game\Decision\Mulligan\\' . basename($file, '.php');
            if (!class_exists($class)) {
                continue;
            }

            if (!is_a($class, MulliganCriterion::class, true) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            yield (new \ReflectionClass($class))->getShortName() => [$class];
        }
    }

    /**
     * Construit depuis la **signature**, avec un échantillon par nom de paramètre — et
     * **échoue bruyamment** sur un paramètre inconnu plutôt que de sauter le critère. Un garde
     * qui se tait sur ce qu'il ne sait pas construire ne garde que ce qu'il connaissait déjà.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    private static function instantiate(string $criterion, string $plan): MulliganCriterion
    {
        $constructor = (new \ReflectionClass($criterion))->getConstructor();
        if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
            return new $criterion();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $arguments[] = match ($parameter->getName()) {
                'comboName', 'chainName' => $plan,
                // La forme du KPI 6 d'un côté, une extrémité par rôle de l'autre : deux
                // vocabulaires qui existent déjà, et qu'un échantillon générique trahirait.
                'groups' => [['cards' => ['a']], ['cards' => ['b']]],
                'roles' => [['a'], ['b']],
                'maxDistance' => 0,
                // Une dépendance de règle partagée (`TurnOnePlayability`) se construit seule :
                // c'est un collaborateur, pas un plan, et le critère DOIT la recevoir plutôt que
                // d'en garder une copie — trois appelants lisent cette règle sous trois
                // approvisionnements et leurs réponses ne se comparent que tant qu'elle a un
                // seul domicile.
                default => self::collaborator($parameter) ?? self::fail(sprintf(
                    'Le balayage ne sait pas construire %s::$%s — lui donner un échantillon plutôt '
                    . 'que laisser ce critère hors du garde.',
                    $criterion,
                    $parameter->getName(),
                )),
            };
        }

        return new $criterion(...$arguments);
    }

    /** Un collaborateur sans argument, ou `null` si le paramètre n'en est pas un. */
    private static function collaborator(\ReflectionParameter $parameter): ?object
    {
        $type = $parameter->getType();
        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || !class_exists($type->getName())) {
            return null;
        }

        $class = new \ReflectionClass($type->getName());

        return ($class->getConstructor()?->getNumberOfRequiredParameters() ?? 0) === 0
            ? $class->newInstance()
            : null;
    }

    /**
     * Un critère est **bâti sur un plan** s'il réclame une chaîne de caractères : c'est
     * l'identifiant du plan qu'il sert.
     *
     * @param class-string<MulliganCriterion> $criterion
     */
    private static function isPlanBound(string $criterion): bool
    {
        foreach ((new \ReflectionClass($criterion))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if (!$parameter->isOptional() && $type instanceof \ReflectionNamedType && $type->getName() === 'string') {
                return true;
            }
        }

        return false;
    }

    private static function card(string $cardId, int $cost): MulliganCardView
    {
        return new MulliganCardView($cardId, $cardId, $cost, 0, ['fury']);
    }
}
