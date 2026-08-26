<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Service\GameSetup\ResolvedSeatProfile;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le contrat des deux moitiés** — le garde-fou que la task-07 §4 demandait, et qui n'existait
 * jusqu'ici que sous forme de phrase répétée dans cinq docblocks.
 *
 * <a id="contrat"></a>
 * ## Ce qu'il vérifie, et pourquoi il vaut mieux qu'une consigne
 *
 * Chaque `AwaitingKind` qui a un producteur doit être servi **des deux côtés** :
 *
 * | Moitié | Ce que ça veut dire | Ce que ce test interroge |
 * |---|---|---|
 * | humain | `POST /action` accepte une réponse à cette attente | `RiftboundApplySessionAction` la cite |
 * | CPU | une politique **nommée** répond sans qu'on demande | `ResolvedSeatProfile::policyFor()` |
 *
 * Un kind produit sans l'une des deux est un **blocage de partie pour un type de siège** : un humain
 * à qui on ne peut pas répondre, ou une machine qui attend pour toujours. Le contrat était tenu à la
 * main jusqu'ici, tranche après tranche, et c'est exactement le genre de discipline qui finit par
 * sauter — `AwaitingKind::producers()` avait déjà dérivé pendant une tranche entière faute d'un test
 * (voir `AwaitingKindProducerTest` `#pourquoi`).
 *
 * <a id="deux-sens"></a>
 * **Il vaut dans les deux sens**, comme `RefusalCodeTest` : une attente sans répondeur est un
 * blocage, un répondeur sans attente est du code sans entrée — ce que la task-04 a déjà payé une
 * fois en écrivant puis retirant toute une machinerie de déclenchements.
 *
 * <a id="pas-une-partie"></a>
 * **Il lit le mapping, pas une partie.** Monter les cinq situations demanderait cinq parties
 * complètes, et elles existent déjà, chacune dans son propre test
 * (`GameSessionAdvanceControllerTest` pour la 117 et la Main Phase, `GameSessionPlayCardTest` pour
 * la 444, `GameSessionPlaySpellTest` pour la fenêtre de Reactions, `GameSessionShowdownTest` pour le
 * Showdown). Celui-ci répond à l'autre question — *reste-t-il un genre que personne ne sert ?* — et
 * c'est une question sur la table de correspondance.
 *
 * **Le résolveur vient du conteneur** et n'est pas câblé à la main : ce qui est éprouvé est le
 * profil qu'une **vraie** partie recevrait, câblage compris. Aucun deck n'est passé, donc rien
 * n'interroge la base — le repli du résolveur est ici la bonne branche, puisque la question porte
 * sur les cinq genres et non sur le plan de tel deck.
 */
final class SeatDecisionContractTest extends KernelTestCase
{
    /** Le fichier qui décide de ce que `POST /action` accepte. */
    private const HUMAN_PATH = __DIR__
        . '/../../../../../src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php';

    /**
     * **Toute attente produite a un répondeur CPU nommé.**
     *
     * `None` en est exclue par sa définition même : elle dit « rien n'est attendu de personne », donc
     * il n'y a personne à faire répondre.
     */
    public function test_every_produced_awaiting_has_a_named_cpu_policy(): void
    {
        $profile = $this->profile(RiftboundSeatPolicyResolver::DEFAULT);

        foreach (AwaitingKind::producers() as $kind) {
            if ($kind === AwaitingKind::None) {
                self::assertNull($profile->policyFor($kind), 'none n’attend personne');

                continue;
            }

            $policy = $profile->policyFor($kind);

            self::assertNotNull($policy, sprintf(
                'AwaitingKind::%s a un producteur et aucune politique CPU — la première partie CPU qui '
                . "l'atteint se bloquerait",
                $kind->name,
            ));
            self::assertNotSame('', $policy->name(), sprintf('la politique de %s doit se nommer', $kind->name));
        }
    }

    /**
     * **Et rien ne répond à une attente que personne ne pose** (`#deux-sens`).
     *
     * Entretenir une politique pour une attente sans producteur serait écrire un répondeur
     * qu'aucun appelant n'atteint — et lui donner l'air d'être exercé.
     *
     * <a id="plus-aucune-orpheline"></a>
     * **⚠️ CETTE MOITIÉ EST VIDE DEPUIS LE 2026-08-26, et le dire est le résultat.** La tranche 2b
     * de la task-40 a donné son producteur à `OrderTriggers` (383.3.d), la dernière valeur de ce
     * vocabulaire qui n'en avait pas : **les neuf attentes du contrat de `docs/getdesign.md` §12.12
     * ont désormais un producteur ET un répondeur**, ce qui n'était jamais arrivé depuis la task-02.
     *
     * Le test garde donc la boucle plutôt que de la retirer — c'est un garde à deux sens, et son
     * autre sens redeviendra utile au premier dixième `kind`. Ce qui est ajouté est l'assertion qui
     * **nomme** l'état d'aujourd'hui, pour qu'une valeur ajoutée sans producteur fasse rougir ici
     * au lieu de passer dans une boucle qui ne s'exécute pas (le test était `risky` autrement, et
     * un test sans assertion ne garde rien).
     */
    public function test_no_policy_answers_an_awaiting_nothing_produces(): void
    {
        $profile = $this->profile(RiftboundSeatPolicyResolver::DEFAULT);

        self::assertSame(
            [],
            array_values(array_filter(
                AwaitingKind::cases(),
                static fn (AwaitingKind $kind): bool => !$kind->hasProducer(),
            )),
            'les NEUF attentes ont un producteur depuis la task-40 (`#plus-aucune-orpheline`)',
        );

        foreach (AwaitingKind::cases() as $kind) {
            if ($kind->hasProducer()) {
                continue;
            }

            self::assertNull($profile->policyFor($kind), sprintf(
                'AwaitingKind::%s a une politique et aucun producteur — ajoutez le producteur, ou retirez '
                . 'la politique',
                $kind->name,
            ));
        }
    }

    /**
     * **Toute attente produite a un chemin humain.**
     *
     * La lecture est celle d'`AwaitingKindProducerTest` et pour la même raison : c'est le `match`
     * d'`RiftboundApplySessionAction` qui décide de ce qu'un `POST /action` sait faire, donc citer le
     * kind y est la condition nécessaire — et un kind qu'il ne citerait pas tomberait dans son
     * `default`, c'est-à-dire serait traité comme une action de Main Phase.
     */
    public function test_every_produced_awaiting_has_a_human_path(): void
    {
        self::assertFileExists(self::HUMAN_PATH);
        $source = (string) file_get_contents(self::HUMAN_PATH);

        foreach (AwaitingKind::producers() as $kind) {
            if ($kind === AwaitingKind::None) {
                continue;
            }

            self::assertStringContainsString(sprintf('AwaitingKind::%s', $kind->name), $source, sprintf(
                'AwaitingKind::%s a un producteur et aucun chemin `POST /action` — un humain resterait '
                . 'devant une attente à laquelle il ne peut pas répondre',
                $kind->name,
            ));
        }
    }

    /**
     * **Un `behaviour` nommé est un profil complet lui aussi** — le ⚖️ de la task-07 pris au mot.
     *
     * Un `behaviour` de mesure (`keep`, `unplayable_first_turn`) nomme une politique de **mulligan** ;
     * s'il ne servait que ce genre-là, une partie montée avec lui se bloquerait à la première fenêtre.
     * Les quatre autres genres prennent donc le défaut du profil
     * (`RiftboundSeatPolicyResolver` `#profil`), ce qui est aussi ce qu'une mesure demande : faire
     * varier une chose à la fois.
     */
    public function test_a_named_behaviour_is_a_whole_profile_too(): void
    {
        $named = $this->profile('keep');

        self::assertSame('keep', $named->mulligan->name(), 'le behaviour nomme bien le mulligan');

        foreach (AwaitingKind::producers() as $kind) {
            if ($kind === AwaitingKind::None) {
                continue;
            }

            self::assertNotNull($named->policyFor($kind), $kind->name);
        }
    }

    private function profile(string $behaviour): ResolvedSeatProfile
    {
        /** @var RiftboundSeatPolicyResolver $resolver */
        $resolver = static::getContainer()->get(RiftboundSeatPolicyResolver::class);

        return $resolver->resolve($behaviour, null, 0, onThePlay: true);
    }
}
