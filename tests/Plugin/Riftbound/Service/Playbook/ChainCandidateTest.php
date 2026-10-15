<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\Playbook\ChainCandidate;
use PHPUnit\Framework\TestCase;

/**
 * **Le quatrième motif d'exclusion — `practically_inert`** (⚖️ n°1 amendé, Raulnet 2026-08-16).
 *
 * L'étape 14.1 a rendu lisible un désaccord qui existait déjà : le critère de l'étape 13 retenait
 * `event:permanent_killed` sur `Kai Sa Daughter Of The Void By Prohell` — la chaîne dont la mesure
 * **démontre** qu'aucun de ses quatre couples ne se déclenche. Un plan bâti dessus fait creuser
 * vers deux cartes qui ne se parlent pas.
 *
 * **Chacun des deux premiers tests aurait rougi avant l'amendement** : `unplannableReason()`
 * rendait `null` sur une chaîne entièrement nominale, donc le dériveur la retenait comme n'importe
 * quelle autre.
 *
 * <a id="frontiere"></a>
 * **La frontière testée ici est doctrinale, pas technique.** `nominal` est une **démonstration** —
 * une restriction écrite des deux côtés prouve que le déclenchement n'a pas lieu ;
 * `indeterminate` dit qu'une restriction existe **sans** que la grammaire l'ait enregistrée
 * ({@see ChainLink} `#unrecorded`). Écarter sur le second ferait dépendre le plan d'un deck de ce
 * que le corpus n'a pas encore su lire, ce que ce dossier refuse partout ailleurs — d'où les deux
 * tests d'éligibilité, qui sont la moitié qui empêche le motif de déborder.
 */
final class ChainCandidateTest extends TestCase
{
    /** Tous les couples démontrés inertes : la chaîne existe, elle ne se déclenche jamais. */
    public function test_a_chain_whose_every_pair_is_demonstrated_nominal_cannot_be_a_plan(): void
    {
        $candidate = self::chain(self::link(ChainLink::NOMINAL, ['nominal' => 4]));

        self::assertTrue($candidate->linkIsDemonstratedInert());
        self::assertSame('practically_inert', $candidate->unplannableReason());
        self::assertFalse($candidate->isPlannable());
    }

    /**
     * **Un doute n'est pas une réfutation** : une chaîne dont les restrictions sont `unrecorded`
     * reste éligible.
     *
     * C'est le cas de `Vex Champion Deck` sur le corpus (`event:unit_stunned`, indéterminé 7/7) :
     * son plan est conservé, et il l'est parce que son niveau tient à un trou de grammaire tarifé
     * dans `report-gaps`, jamais à un fait de jeu.
     */
    public function test_an_indeterminate_link_stays_eligible(): void
    {
        $candidate = self::chain(self::link(ChainLink::INDETERMINATE, ['indeterminate' => 7]));

        self::assertFalse($candidate->linkIsDemonstratedInert());
        self::assertNull($candidate->unplannableReason());
    }

    /** Et le cas ordinaire : un lien pratique n'a jamais été en question. */
    public function test_a_practical_link_stays_eligible(): void
    {
        $candidate = self::chain(self::link(ChainLink::PRACTICAL, ['practical' => 4, 'nominal' => 3]));

        self::assertFalse($candidate->linkIsDemonstratedInert());
        self::assertNull($candidate->unplannableReason());
    }

    /**
     * **Une ligne `nominal` sans aucun couple confronté n'est pas une démonstration.**
     *
     * Le résumé d'un appariement part de `nominal` et ne monte que si un couple le fait monter :
     * une clef dont aucun artefact n'a pu être lu rend donc `nominal` avec zéro couple. Traiter ce
     * silence comme une preuve écarterait un plan sur une **absence de mesure**, c'est-à-dire
     * l'inverse exact de ce que le motif affirme.
     */
    public function test_a_nominal_summary_with_no_confronted_pair_proves_nothing(): void
    {
        $candidate = self::chain(self::link(ChainLink::NOMINAL, []));

        self::assertFalse($candidate->linkIsDemonstratedInert());
        self::assertNull($candidate->unplannableReason());
    }

    /**
     * Hors des clefs d'événement il n'y a **aucun lien à lire**, et le motif de nature répond en
     * premier — un appariement de coût n'a jamais eu de déclenchement à confronter.
     */
    public function test_a_pairing_with_no_link_is_named_by_its_nature(): void
    {
        $candidate = self::chain(null, nature: InteractionIndex::COST_ENABLING, key: 'zone:self:hand');

        self::assertFalse($candidate->linkIsDemonstratedInert());
        self::assertSame('not_a_trigger_chain', $candidate->unplannableReason());
    }

    /**
     * **L'ordre des motifs est une lecture, et il est tenu** : une chaîne inerte n'a pas à être
     * interrogée sur sa population, puisqu'elle ne se joue par aucune main, tirable ou non.
     */
    public function test_an_inert_chain_is_named_inert_even_when_it_is_also_out_of_hand(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::NOMINAL, ['nominal' => 2]),
            consumerCopies: 0,
        );

        self::assertSame('practically_inert', $candidate->unplannableReason());
    }

    /**
     * <a id="ornn"></a>
     * **Le cinquième motif — `inert_in_hand` (⚖️ n°1 de la task-110, Raulnet 2026-09-13), et le cas
     * reconstruit est celui d'Ornn.**
     *
     * `Ornn Fire Below The Mountain` / `event:permanent_killed` : le lien est `practical` par
     * `Disarming Rake` et `Pickpocket`, **au sideboard**, et la seule carte que `providerCopies`
     * compte est `Poro Snax` — dont la task-105 a démontré qu'il ne tue que lui-même, donc qu'il ne
     * déclenche personne. Les quatre premiers motifs passent tous : la chaîne vit, elle a trois
     * exemplaires tirables, ses deux bouts sont distincts. Ce test aurait rougi avant la task-110.
     */
    public function test_a_chain_whose_only_live_pairs_sit_outside_the_main_deck_cannot_be_a_plan(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::PRACTICAL, ['practical' => 4, 'nominal' => 2], byProvider: [
                'poro_snax' => ChainLink::NOMINAL,
                'disarming_rake' => ChainLink::PRACTICAL,
                'pickpocket' => ChainLink::PRACTICAL,
            ], byConsumer: [
                'scuttle_crab' => ChainLink::PRACTICAL,
                'sprite_fountain' => ChainLink::PRACTICAL,
            ]),
            countedProviders: ['poro_snax'],
            countedConsumers: ['scuttle_crab', 'sprite_fountain'],
        );

        self::assertFalse($candidate->linkIsDemonstratedInert(), 'un couple vit — ce n\'est pas la même inertie');
        self::assertTrue($candidate->linkIsInertOnDrawnCards());
        self::assertSame('inert_in_hand', $candidate->unplannableReason());
        self::assertFalse($candidate->isPlannable());
    }

    /**
     * **Une extrémité suffit, et c'est l'autre bout du même fait** : une chaîne se tient par ses
     * deux bouts, donc un bout dont aucune carte tirable ne se déclenche la rend injouable par la
     * main entière — que ce bout soit le fournisseur ou l'écouteur.
     */
    public function test_an_inert_listening_end_is_enough(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::PRACTICAL, ['practical' => 2, 'nominal' => 2], byProvider: [
                'p1' => ChainLink::PRACTICAL,
            ], byConsumer: [
                'c1' => ChainLink::NOMINAL,
                'sideboard_listener' => ChainLink::PRACTICAL,
            ]),
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
        );

        self::assertTrue($candidate->linkIsInertOnDrawnCards());
        self::assertSame('inert_in_hand', $candidate->unplannableReason());
    }

    /** Et le cas ordinaire : une carte comptée qui prend part à un couple vivant garde son plan. */
    public function test_a_counted_provider_that_is_practical_keeps_the_chain_eligible(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::PRACTICAL, ['practical' => 2], byProvider: [
                'p1' => ChainLink::PRACTICAL,
            ], byConsumer: [
                'c1' => ChainLink::PRACTICAL,
            ]),
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
        );

        self::assertFalse($candidate->linkIsInertOnDrawnCards());
        self::assertNull($candidate->unplannableReason());
    }

    /**
     * **Une carte comptée ABSENTE de la table n'est pas une carte nominale**, et c'est la garde de
     * {@see ChainCandidate::linkIsDemonstratedInert()} portée à la maille de la carte.
     *
     * Une extrémité absente est une extrémité **non confrontée** — un artefact illisible fait
     * sauter le couple entier —, donc la prendre pour une démonstration écarterait un plan sur une
     * absence de mesure, l'inverse exact de ce que le motif affirme.
     */
    public function test_a_counted_card_missing_from_the_table_proves_nothing(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::PRACTICAL, ['practical' => 1], byProvider: [], byConsumer: []),
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
        );

        self::assertFalse($candidate->linkIsInertOnDrawnCards());
        self::assertNull($candidate->unplannableReason());
    }

    /**
     * **L'ordre des motifs est une lecture, et elle est tenue des deux côtés** : une chaîne dont
     * TOUS les couples sont inertes reste `practically_inert`, parce que les deux motifs ne se
     * corrigent pas de la même façon — le second se corrige en puisant dans son propre sideboard,
     * le premier ne se corrige pas du tout.
     */
    public function test_a_wholly_inert_chain_is_named_practically_inert_before_inert_in_hand(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::NOMINAL, ['nominal' => 4], byProvider: [
                'p1' => ChainLink::NOMINAL,
            ], byConsumer: [
                'c1' => ChainLink::NOMINAL,
            ]),
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
        );

        self::assertTrue($candidate->linkIsInertOnDrawnCards());
        self::assertSame('practically_inert', $candidate->unplannableReason());
    }

    /** Et l'autre bord du même ordre : `inert_in_hand` passe avant les motifs qui comptent. */
    public function test_an_inert_in_hand_chain_is_named_so_even_when_it_is_also_out_of_hand(): void
    {
        $candidate = self::chain(
            self::link(ChainLink::PRACTICAL, ['practical' => 1, 'nominal' => 1], byProvider: [
                'p1' => ChainLink::NOMINAL,
                'sideboard_provider' => ChainLink::PRACTICAL,
            ], byConsumer: [
                'c1' => ChainLink::PRACTICAL,
            ]),
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
            consumerCopies: 0,
        );

        self::assertSame('inert_in_hand', $candidate->unplannableReason());
    }

    /**
     * **Hors des clefs d'événement le motif ne se pose pas** : une clef de zone n'a aucun
     * déclenchement à confronter, donc aucune table par carte — et la nature répond avant.
     */
    public function test_a_pairing_with_no_link_is_never_inert_in_hand(): void
    {
        $candidate = self::chain(
            null,
            nature: InteractionIndex::COST_ENABLING,
            key: 'zone:self:hand',
            countedProviders: ['p1'],
            countedConsumers: ['c1'],
        );

        self::assertFalse($candidate->linkIsInertOnDrawnCards());
        self::assertSame('not_a_trigger_chain', $candidate->unplannableReason());
    }

    /**
     * **Le rejeu est une chaîne** (task-233, ⚖️ n°1 A) : la sixième nature est éligible comme plan, au même titre
     * que `trigger_enabling`.
     */
    public function test_a_replay_chain_can_found_a_plan(): void
    {
        $candidate = self::chain(null, nature: InteractionIndex::REPLAY, key: ReplayRoute::HAND_SELF);

        self::assertNull($candidate->unplannableReason());
    }

    /**
     * **⚖️ n°2 A et n°4 A** : un `return` sans contrôleur ne fait pas un plan (`either_side`), la route deck non plus
     * (`no_assembly`, 417.5) — publiées, nommées, jamais retenues.
     */
    public function test_two_replay_keys_are_published_and_never_planned(): void
    {
        self::assertSame(
            'either_side',
            self::chain(null, nature: InteractionIndex::REPLAY, key: ReplayRoute::HAND_EITHER)->unplannableReason(),
        );
        self::assertSame(
            'no_assembly',
            self::chain(null, nature: InteractionIndex::REPLAY, key: ReplayRoute::DECK)->unplannableReason(),
        );
    }

    /**
     * @param array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *               byConsumer: array<string, string>}|null $link
     * @param list<string>                                   $countedProviders
     * @param list<string>                                   $countedConsumers
     */
    private static function chain(
        ?array $link,
        string $nature = InteractionIndex::TRIGGER_ENABLING,
        string $key = 'event:card_played',
        int $consumerCopies = 3,
        array $countedProviders = [],
        array $countedConsumers = [],
    ): ChainCandidate {
        return new ChainCandidate(
            key: $key,
            nature: $nature,
            providers: ['p1'],
            consumers: ['c1'],
            ceiling: 2,
            assemblyByTurn: [0 => 0.25],
            providerCopies: 3,
            consumerCopies: $consumerCopies,
            countedProviders: $countedProviders,
            countedConsumers: $countedConsumers,
            link: $link,
        );
    }

    /**
     * @param array<string, int>    $pairs      les seuls niveaux comptés — les autres valent zéro
     * @param array<string, string> $byProvider le niveau par carte de 14.4, côté fournisseur
     * @param array<string, string> $byConsumer idem côté écouteur
     *
     * Les deux tables sont **vides par défaut, et les cas d'avant la task-110 les laissent ainsi** :
     * ces tests-là n'éprouvent que le résumé de ligne, et une liste comptée vide ne démontre rien
     * ({@see ChainCandidate::linkIsInertOnDrawnCards()}).
     *
     * @return array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *                byConsumer: array<string, string>}
     */
    private static function link(
        string $level,
        array $pairs,
        array $byProvider = [],
        array $byConsumer = [],
    ): array {
        return [
            'level' => $level,
            'pairs' => array_replace(array_fill_keys(ChainLink::LEVELS, 0), $pairs),
            'byProvider' => $byProvider,
            'byConsumer' => $byConsumer,
        ];
    }
}
