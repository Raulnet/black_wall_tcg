<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use PHPUnit\Framework\TestCase;

/**
 * **419.3 / 359.3 — les nœuds `play` du corpus qui visent un SORT**, et il y en a trois.
 *
 * Ce fichier PIN une **mesure** et non un comportement : la task-124 T2 s'était arrêtée sur ces
 * trois porteuses, et la task-161 a écrit le chemin (`PlayCard` `#un-sort-joue-en-resolution`) — les
 * deux `Kai'Sa` entrent, `Fizz, Trickster` bute sur sa capacité retardée. Un set qui ajoute une
 * quatrième carte fait rougir ce test, et le chemin se relit pour elle.
 *
 * C'est la stance d'`UnemittedEventTest` — la table fermée tenue **sur les artefacts** — appliquée
 * à un chantier plutôt qu'à un événement.
 */
final class LimitedPlaySpellCorpusTest extends TestCase
{
    /** Les trois seules cartes dont un nœud `play` (419.3) nomme un `spell`. */
    private const CARRIERS = ['ogn-112-298', 'ogn-112a-298', 'sfd-140-221'];

    public function test_exactly_three_cards_play_a_spell_by_effect(): void
    {
        self::assertSame(self::CARRIERS, $this->cardsWhosePlayNodeNamesASpell());
    }

    /**
     * @return list<string>
     */
    private function cardsWhosePlayNodeNamesASpell(): array
    {
        $dir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
        $found = [];

        foreach (glob($dir . '/*.json') ?: [] as $path) {
            /** @var array<string, mixed> $ast */
            $ast = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

            if ($this->namesASpell($ast)) {
                $found[] = (string) $ast['cardId'];
            }
        }

        sort($found);

        return $found;
    }

    private function namesASpell(mixed $node): bool
    {
        if (is_array($node)) {
            if (($node['effectId'] ?? null) === 'play') {
                $types = $node['target']['filter']['cardTypeIds'] ?? [];

                if (is_array($types) && in_array('spell', $types, true)) {
                    return true;
                }
            }

            foreach ($node as $child) {
                if ($this->namesASpell($child)) {
                    return true;
                }
            }
        }

        return false;
    }
}
