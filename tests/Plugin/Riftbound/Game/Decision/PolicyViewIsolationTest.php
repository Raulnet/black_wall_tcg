<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
use App\Tests\Plugin\Riftbound\Game\Decision\Chain\ChainViewTest;
use PHPUnit\Framework\TestCase;

/**
 * **Aucune politique ne reçoit le plateau** — RFT-GAME-023, vérifié sur les signatures plutôt que
 * promis dans un docblock.
 *
 * <a id="pourquoi"></a>
 * ## La phrase existait depuis le premier jour, la vérification non
 *
 * `MulliganPolicy` l'écrit ainsi : « *It reads a `MulliganView`, never a `Player` or a `Boardgame`.
 * That is the whole information rule, and it is enforced by the signature rather than by
 * discipline.* » C'était vrai — pour cette interface-là. Il y en a **cinq** depuis la task-07, et la
 * garantie « par la signature » n'était garantie par rien : elle tenait à ce que chaque auteur ait
 * relu la bonne phrase dans le bon fichier.
 *
 * Ce test la rend structurelle. Il balaie tout `Game/Decision/` — les interfaces comme leurs
 * implémentations — et refuse qu'une méthode publique accepte l'un des trois types par lesquels la
 * partie entière est atteignable :
 *
 * | Type | Ce qu'il donnerait | Règle |
 * |---|---|---|
 * | `Boardgame` | les deux mains, l'ordre des deux decks, **et la graine** | 108.5 |
 * | `Player` | `Zone::cards()`, donc l'ordre de ses propres decks | 108.5.d |
 * | `Zone` | le même ordre, une zone à la fois | 108.5.d |
 *
 * La graine est le pire des trois et mérite d'être nommée : `Boardgame::deriveSeed()` est publique
 * et statique, donc un siège qui la tient **rejoue tous les mélanges à venir** — la tricherie ne
 * serait pas de regarder un deck, elle serait de connaître l'avenir.
 *
 * <a id="pas-le-retour"></a>
 * **Il ne regarde que les paramètres**, jamais les types de retour, et c'est exact : une politique
 * ne peut divulguer que ce qu'on lui a donné. Une méthode qui *rendrait* un `Boardgame` sans en
 * recevoir un ne pourrait le fabriquer que de rien.
 */
final class PolicyViewIsolationTest extends TestCase
{
    private const DECISIONS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Game/Decision';

    /**
     * Les types par lesquels toute la partie est atteignable. `CardInstance` n'y est pas : une
     * carte que le siège tient déjà est ce qu'une vue lui montre légitimement.
     */
    private const FORBIDDEN = [Boardgame::class, Player::class, Zone::class];

    /**
     * Les vues que la politique de la chaîne reçoit (E3/1.16) : elles ne PORTENT aucun objet du moteur.
     *
     * @var list<class-string>
     */
    private const VIEWS = [ChainView::class, OptionCandidate::class];

    /**
     * Ce qu'une vue ne porte jamais, à aucune profondeur : le plateau, la partie et son état stocké, une instance de
     * carte — `CardInstance` est permis en PARAMÈTRE d'une politique (ci-dessous), jamais dans ce qu'une vue de la
     * chaîne transporte, qui n'est fait que de termes et d'identifiants (ADR 0065, guideline §7.5).
     */
    private const NOT_IN_A_VIEW = [
        Boardgame::class,
        Player::class,
        Zone::class,
        GameSession::class,
        GameSnapshot::class,
        CardInstance::class,
    ];

    /**
     * Un objet qu'une vue porte est une valeur du vocabulaire de la décision, jamais un service : il vit sous
     * `Game\Decision\`, `Core\Evaluation\` ou la classification (les types de clef d'`OptionGroup`), ou c'est un enum.
     */
    private const VALUE_NAMESPACES = [
        'App\\Plugin\\Riftbound\\Game\\Decision\\',
        'App\\Core\\Evaluation\\',
        'App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\',
    ];

    /** Sur les types DÉCLARÉS des propriétés, récursivement : aucun chemin de classe ne mène au moteur. */
    public function test_a_chain_view_declares_no_engine_object_nor_service(): void
    {
        $seen = [];
        foreach (self::VIEWS as $view) {
            $this->assertDeclaredTypes($view, $seen);
        }
        self::assertContains(ChainView::class, array_keys($seen));
    }

    /** Sur une INSTANCE, récursivement, tableaux compris : ce que les types de tableau ne disent pas se voit ici. */
    public function test_a_chain_view_carries_no_engine_object_nor_service(): void
    {
        $seen = self::assertViewIsolated(ChainViewTest::aView());
        self::assertContains(OptionCandidate::class, $seen);
    }

    /**
     * Le parcours d'instance, rendu public pour qu'une vue CONSTRUITE (`ChainViewFactoryTest`, E3/3.6) passe le même
     * garde que la fixture.
     *
     * @return list<class-string> les classes des objets atteints
     */
    public static function assertViewIsolated(object $view): array
    {
        $seen = [];
        self::assertCarried($view, $seen);

        return array_map(static fn (object $o): string => $o::class, $seen);
    }

    public function test_no_policy_accepts_the_board_a_player_or_a_zone(): void
    {
        $classes = $this->policyClasses();

        self::assertGreaterThanOrEqual(5, count($classes), 'les cinq genres de décision au moins');

        foreach ($classes as $class) {
            foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getParameters() as $parameter) {
                    $type = $parameter->getType();
                    $name = $type instanceof \ReflectionNamedType ? $type->getName() : null;

                    self::assertNotContains($name, self::FORBIDDEN, sprintf(
                        '%s::%s() reçoit un %s : une politique lit une vue masquée, jamais la partie '
                        . '(RFT-GAME-023)',
                        $class,
                        $method->getName(),
                        (string) $name,
                    ));
                }
            }
        }
    }

    /**
     * Et toute politique **se nomme** : c'est ce que `session_decisions.decided_by` consigne, donc ce
     * qu'une mesure compare. Une décision prise par du code anonyme ne se rejoue ni ne se contredit.
     */
    public function test_every_policy_is_named(): void
    {
        foreach ($this->policyClasses() as $class) {
            $reflection = new \ReflectionClass($class);
            if ($reflection->isInterface() || $reflection->isAbstract()) {
                continue;
            }

            self::assertTrue(
                $reflection->implementsInterface(NamedPolicy::class),
                sprintf('%s décide sans porter de nom', $class),
            );
        }
    }

    /**
     * Toute classe de `Game/Decision/` qui **décide** — c'est-à-dire qui implémente ou étend
     * `NamedPolicy`. Les vues, les critères et les objets de plan ne décident de rien et n'ont pas à
     * répondre de cette règle : ce sont eux, précisément, que les politiques reçoivent.
     *
     * @return list<class-string>
     */
    private function policyClasses(): array
    {
        $found = [];

        /** @var iterable<\SplFileInfo> $files */
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::DECISIONS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = $this->classIn((string) $file->getRealPath());
            if ($class === null || !is_a($class, NamedPolicy::class, true)) {
                continue;
            }

            $found[] = $class;
        }

        sort($found);

        return $found;
    }

    /**
     * Le FQCN déclaré par un fichier — lu dans sa source plutôt que déduit de son chemin, qui n'est
     * une convention que tant que personne ne la casse.
     *
     * @return class-string|null
     */
    private function classIn(string $path): ?string
    {
        $source = (string) file_get_contents($path);

        if (
            preg_match('/^namespace\s+([^;]+);/m', $source, $namespace) !== 1
            || preg_match('/^(?:final\s+)?(?:readonly\s+)?(?:abstract\s+)?(?:class|interface)\s+(\w+)/m', $source, $name) !== 1
        ) {
            return null;
        }

        /** @var class-string $class */
        $class = $namespace[1] . '\\' . $name[1];

        return class_exists($class) || interface_exists($class) ? $class : null;
    }

    /**
     * @param class-string       $class
     * @param array<string, bool> $seen
     */
    private function assertDeclaredTypes(string $class, array &$seen): void
    {
        if (isset($seen[$class])) {
            return;
        }
        $seen[$class] = true;
        self::assertValue($class);
        foreach ((new \ReflectionClass($class))->getProperties() as $property) {
            $type = $property->getType();
            $types = $type instanceof \ReflectionUnionType ? $type->getTypes() : [$type];
            foreach ($types as $named) {
                if ($named instanceof \ReflectionNamedType && !$named->isBuiltin()) {
                    /** @var class-string $name */
                    $name = $named->getName();
                    $this->assertDeclaredTypes($name, $seen);
                }
            }
        }
    }

    /** @param list<object> $seen */
    private static function assertCarried(mixed $value, array &$seen): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                self::assertCarried($item, $seen);
            }

            return;
        }
        if (!is_object($value) || in_array($value, $seen, true)) {
            return;
        }
        $seen[] = $value;
        self::assertValue($value::class);
        if ($value instanceof \UnitEnum) {
            return;
        }
        foreach ((new \ReflectionObject($value))->getProperties() as $property) {
            if ($property->isInitialized($value)) {
                self::assertCarried($property->getValue($value), $seen);
            }
        }
    }

    /** @param class-string $class */
    private static function assertValue(string $class): void
    {
        foreach (self::NOT_IN_A_VIEW as $forbidden) {
            self::assertFalse(is_a($class, $forbidden, true), sprintf(
                'une vue de la chaîne porte un %s (%s) : elle ne porte que des termes et des identifiants',
                $forbidden,
                $class,
            ));
        }
        self::assertFalse(is_a($class, NamedPolicy::class, true), sprintf('une vue porte une politique : %s', $class));
        $inside = array_filter(self::VALUE_NAMESPACES, static fn (string $ns): bool => str_starts_with($class, $ns));
        self::assertTrue(
            [] !== $inside || enum_exists($class),
            sprintf('une vue porte %s, hors du vocabulaire de la décision : un service ?', $class),
        );
    }
}
