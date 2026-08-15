<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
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
}
