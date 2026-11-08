<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\DeclaredInputsOutsideTests;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;

/**
 * <a id="la-seule-fabrique"></a>
 * **La seule fabrique des deux entrées déclarées du moteur** — task 3.6, RFT-IA-011, ⚖️ n°10 de
 * l'[ADR 0166](../../../../../docs/adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md) : la source de
 * pioche déclarée ({@see DeclaredRandomOperations}) et le siège dont le profil est entièrement déclaré
 * ({@see RiftboundSeatPolicyResolver::resolveDeclared()}). Elle reçoit `%kernel.environment%` (`services.yaml`) et
 * **refuse tout sauf `test`** ({@see DeclaredInputsOutsideTests}) : « inaccessibles en partie » est une propriété
 * du conteneur, pas une consigne.
 *
 * **Le refus tombe à l'appel, pas à la construction** : le service existe dans tout environnement — le
 * conteneur de `prod` se compile comme celui de `test` — mais il n'y rend rien. `DeclaredInputsFactoryTest` tient
 * qu'aucun autre fichier de `src/` ne construit une `DeclaredRandomOperations` ni n'appelle `resolveDeclared()`.
 *
 * Son premier appelant est le coureur de scénario (3.10) ; aucun chemin de session ne l'atteint, et ce chemin
 * refuse de son côté tout `behaviour` déclaré ({@see DeclaredBehaviourGuard}).
 */
final readonly class DeclaredInputs
{
    /** Le seul environnement où une entrée déclarée existe. */
    public const ENVIRONMENT = 'test';

    public function __construct(
        private string $environment,
        private RiftboundSeatPolicyResolver $resolver,
    ) {
    }

    /**
     * La source de pioche d'un scénario — à passer à `RiftboundGameSetup::setUp()` sous une graine `null`.
     *
     * @param array<string, list<string>> $orders       opération qualifiée → codes, dans l'ordre produit
     * @param array<string, int>          $picks        opération qualifiée → index tiré
     * @param array<string, string>       $codeByCardId `cardId` → `publicCode` (ou son préfixe)
     *
     * @throws DeclaredInputsOutsideTests hors `APP_ENV=test`
     */
    public function randomOperations(array $orders, array $picks, array $codeByCardId): DeclaredRandomOperations
    {
        $this->assertTest('random_operations');

        return new DeclaredRandomOperations($orders, $picks, $codeByCardId);
    }

    /**
     * Le profil d'un siège entièrement déclaré — les huit genres de `policyFor()` répondus par UNE
     * `DeclaredAnswers`, celle que l'appelant garde pour toute la partie.
     *
     * @throws DeclaredInputsOutsideTests hors `APP_ENV=test`
     */
    public function seatProfile(DeclaredAnswers $answers, int $seatIndex): ResolvedSeatProfile
    {
        $this->assertTest('seat_profile');

        return $this->resolver->resolveDeclared($answers, $seatIndex);
    }

    private function assertTest(string $input): void
    {
        if ($this->environment !== self::ENVIRONMENT) {
            throw DeclaredInputsOutsideTests::for($this->environment, $input);
        }
    }
}
