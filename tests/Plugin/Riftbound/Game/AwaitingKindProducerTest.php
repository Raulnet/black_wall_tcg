<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\AwaitingKind;
use PHPUnit\Framework\TestCase;

/**
 * **Le test que `AwaitingKind::producers()` annonçait et que personne n'avait écrit.**
 *
 * Son docblock affirmait « un test vérifie que la projection ne rend rien d'autre » depuis la
 * task-02. Il n'existait pas, et la liste a dérivé sans bruit : la task-03 a donné un producteur à
 * `Pay` (444) sans l'y ajouter, et rien ne l'a dit pendant une tranche entière. La task-04 l'a
 * découvert en ajoutant une cinquième valeur.
 *
 * C'est la même discipline que `RefusalCodeTest`, et elle vaut **dans les deux sens** : une valeur
 * déclarée produite doit l'être quelque part, et une valeur produite quelque part doit être
 * déclarée. Le premier sens empêche une promesse d'API que rien ne tient ; le second empêche
 * qu'une attente arrive dans un navigateur sans que le vocabulaire l'ait annoncée.
 *
 * **La source est lue plutôt que la partie jouée**, et c'est assumé : monter les cinq situations
 * demanderait cinq parties complètes dont quatre existent déjà dans leurs propres tests
 * (`RiftboundSessionProjectionTest`, `RiftboundPlayCardActionTest`). Ce test-ci répond à l'autre
 * question — le vocabulaire et le code disent-ils la même chose — et c'est un grep qui y répond.
 */
final class AwaitingKindProducerTest extends TestCase
{
    /** Les fichiers qui décident de ce que `awaiting.kind` vaut. */
    private const PRODUCERS = [
        __DIR__ . '/../../../../src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php',
        __DIR__ . '/../../../../src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php',
        __DIR__ . '/../../../../src/Plugin/Riftbound/Service/GameSetup/RiftboundApplySessionAction.php',
    ];

    /**
     * Chaque valeur déclarée produite est bien citée par un producteur.
     *
     * `None` fait exception à la lecture littérale : la projection l'écrit via `awaitsNobody()`,
     * donc la citation existe — c'est ce qui la garde dans la même vérification que les autres.
     */
    public function test_every_declared_producer_is_cited_by_a_producing_class(): void
    {
        $sources = $this->sources();

        foreach (AwaitingKind::producers() as $kind) {
            self::assertStringContainsString(
                sprintf('AwaitingKind::%s', $kind->name),
                $sources,
                sprintf('AwaitingKind::%s est déclarée produite et personne ne la produit', $kind->name),
            );
        }
    }

    /**
     * **Et l'inverse : rien n'est produit sans être déclaré.**
     *
     * C'est le sens qui a manqué. Une valeur qu'un producteur écrit sans figurer dans
     * `producers()` arrive dans le navigateur comme un `kind` que le contrat dit impossible — et
     * `session-ux.js` traite un `kind` inconnu comme une erreur bruyante, à raison.
     */
    public function test_nothing_is_produced_without_being_declared(): void
    {
        $sources = $this->sources();
        $declared = array_map(static fn (AwaitingKind $k): string => $k->name, AwaitingKind::producers());

        foreach (AwaitingKind::cases() as $kind) {
            if (in_array($kind->name, $declared, true)) {
                continue;
            }

            self::assertStringNotContainsString(
                sprintf('AwaitingKind::%s', $kind->name),
                $sources,
                sprintf(
                    'AwaitingKind::%s est produite sans figurer dans producers() — ajoutez-la, ou retirez le producteur',
                    $kind->name,
                ),
            );
        }
    }

    /**
     * Toute attente cite la règle qui la fonde, sauf `none`, qui n'en demande aucune.
     *
     * C'est ce qui permet à l'écran d'afficher une puce `.rb-ruleref` à côté de ce qu'il demande,
     * donc de rendre vérifiable le fait que la demande est légitime.
     */
    public function test_every_awaiting_but_none_cites_a_rule(): void
    {
        foreach (AwaitingKind::cases() as $kind) {
            if ($kind === AwaitingKind::None) {
                self::assertNull($kind->rule());

                continue;
            }

            self::assertMatchesRegularExpression('/^\d{3}(\.\d+)*(\.[a-z])?$/', (string) $kind->rule(), $kind->name);
        }
    }

    /** `hasProducer()` et `producers()` ne peuvent pas se contredire. */
    public function test_has_producer_agrees_with_the_list(): void
    {
        foreach (AwaitingKind::cases() as $kind) {
            self::assertSame(
                in_array($kind, AwaitingKind::producers(), true),
                $kind->hasProducer(),
                $kind->name,
            );
        }
    }

    private function sources(): string
    {
        $source = '';
        foreach (self::PRODUCERS as $path) {
            self::assertFileExists($path);
            $source .= (string) file_get_contents($path);
        }

        return $source;
    }
}
