<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Decision\Choice\FirstCardInHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Location\FirstLocationPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Decision\Mode\FirstModePolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DeclinesOptionalCostsPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferOrderPolicy;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Decision\Predict\KeepsTopCardPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\PassAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\PassFocusAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy;
use App\Plugin\Riftbound\Service\GameSetup\CpuMulliganStep;
use App\Plugin\Riftbound\Service\GameSetup\ResolvedSeatProfile;
use PHPUnit\Framework\TestCase;

/**
 * Le détail qu'un pas de mulligan CPU laisse au journal — task-15.
 *
 * **La couture que ce test tient** : `RiftboundAdvanceSession` écrit ce détail DEUX fois (la ligne
 * de `session_decisions` et l'`AdvancedStep` rendu au client). Il vient d'une seule méthode pour
 * qu'ils ne puissent pas diverger, et c'est ce qui se vérifie ici plutôt qu'à travers deux appels
 * HTTP qui ne compareraient jamais les deux sorties entre elles.
 */
final class CpuMulliganStepTest extends TestCase
{
    /** Les cartes, toujours — c'est ce que le snapshot ne porte pas. */
    public function test_the_detail_always_carries_both_sides_of_rule_117(): void
    {
        $detail = $this->step()->detail();

        self::assertSame(['ogn-001-298', 'ogn-002-298'], $detail['setAside'], '117.1');
        self::assertSame(['ven-010-166', 'ven-011-166'], $detail['drawn'], '117.2');
    }

    /**
     * **Le plan quand il y en a un** : le fichier et sa version, jamais le critère.
     *
     * `decided_by` porte déjà `keeps_for:{critère}` ; le répéter ici donnerait deux vérités à tenir
     * d'accord pour aucune question de plus (⚖️ B, Raulnet 2026-08-15). Ce que ce bloc ajoute est
     * ce que le critère ne peut pas dire — quelle **version** du plan a décidé.
     */
    public function test_a_seat_that_followed_a_plan_names_the_file_and_its_version(): void
    {
        $resolved = $this->profile('endless_jinx', 'sha256:deadbeef');

        $detail = $this->step($resolved->planDetail())->detail();

        self::assertSame(['slug' => 'endless_jinx', 'version' => 'sha256:deadbeef'], $detail['plan']);
        self::assertArrayHasKey('setAside', $detail, 'le plan s\'ajoute aux cartes, il ne les remplace pas');
    }

    /** **L'absence EST l'information** : un repli n'écrit aucune clef plutôt qu'un plan anonyme. */
    public function test_a_seat_that_followed_no_plan_writes_no_plan_key(): void
    {
        $detail = $this->step($this->profile()->planDetail())->detail();

        self::assertArrayNotHasKey('plan', $detail);
        self::assertSame(['setAside', 'drawn'], array_keys($detail));
    }

    /**
     * Un profil autour de la politique de repli — les huit autres genres n'entrent pas dans ce
     * que la 117 consigne, et le profil les porte quand même (`ResolvedSeatProfile` `#un-profil`).
     */
    private function profile(?string $slug = null, ?string $version = null): ResolvedSeatProfile
    {
        return new ResolvedSeatProfile(
            mulligan: new UnplayableFirstTurnPolicy(),
            mainPhase: new FirstPlayThenFirstMovePolicy(),
            payment: new MostRunesReadyPolicy(),
            reaction: new PassAlwaysPolicy(),
            showdown: new PassFocusAlwaysPolicy(),
            target: new FirstLegalTargetPolicy(),
            choice: new FirstCardInHandPolicy(),
            orderTriggers: new OfferOrderPolicy(),
            optionalCost: new DeclinesOptionalCostsPolicy(),
            mode: new FirstModePolicy(),
            predict: new KeepsTopCardPolicy(),
            location: new FirstLocationPolicy(),
            planSlug: $slug,
            planVersion: $version,
        );
    }

    /** @param array<string, mixed> $plan */
    private function step(array $plan = []): CpuMulliganStep
    {
        return new CpuMulliganStep(
            outcome: new MulliganOutcome(
                seatIndex: 0,
                policyName: 'test',
                setAsideCardIds: ['ogn-001-298', 'ogn-002-298'],
                drawnCardIds: ['ven-010-166', 'ven-011-166'],
            ),
            actionId: 'declared:0,1',
            decidedBy: 'test',
            handSize: 4,
            plan: $plan,
        );
    }
}
