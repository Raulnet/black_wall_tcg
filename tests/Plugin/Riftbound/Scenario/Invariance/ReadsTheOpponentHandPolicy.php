<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario\Invariance;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;

/**
 * **Une politique TRICHEUSE, jetable, qui n'existe que dans `tests/`** (task 5.2) — la preuve que
 * `InvarianceTest` voit un profil qui lit la main adverse.
 *
 * Elle ne lit pas sa vue : elle lit l'état COMPLET de la session qu'on lui a tendue (ce que `PolicyViewIsolationTest`
 * interdit à toute politique de `src/`), en tire la main de l'adversaire, et joue sa première carte jouable si la
 * somme de contrôle des cartes de cette main est paire, finit la phase sinon. Une main cachée différente change donc
 * sa décision — exactement ce que le test d'invariance doit rougir.
 */
final readonly class ReadsTheOpponentHandPolicy implements MainPhasePolicy
{
    public const NAME = 'reads_the_opponent_hand';

    public function __construct(
        private GameSession $session,
        private RiftboundInMemoryStateWriter $writer,
        private int $opponent,
    ) {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(MainPhaseView $view): ?string
    {
        $hand = $this->cards($this->writer->latest($this->session)?->getState() ?? []);
        sort($hand);

        return crc32(implode(',', $hand)) % 2 === 0 ? $view->first(MainPhaseActionKind::Play) : null;
    }

    /**
     * Les `cardId` de la main de l'adversaire, lus dans l'état complet.
     *
     * @param array<mixed> $node
     *
     * @return list<string>
     */
    private function cards(array $node): array
    {
        $found = [];
        if (($node['ownerIndex'] ?? null) === $this->opponent && ($node['zone'] ?? null) === ZoneId::Hand->value
            && is_string($node['cardId'] ?? null)) {
            $found[] = $node['cardId'];
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                $found = [...$found, ...$this->cards($child)];
            }
        }

        return $found;
    }
}
