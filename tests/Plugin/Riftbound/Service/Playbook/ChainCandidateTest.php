<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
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
     * @param array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *               byConsumer: array<string, string>}|null $link
     */
    private static function chain(
        ?array $link,
        string $nature = InteractionIndex::TRIGGER_ENABLING,
        string $key = 'event:card_played',
        int $consumerCopies = 3,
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
            link: $link,
        );
    }

    /**
     * @param array<string, int> $pairs les seuls niveaux comptés — les autres valent zéro
     *
     * Les deux cartes par extrémité (14.4) sont **vides ici, et c'est exact** : aucun motif ni
     * aucun compteur de `ChainCandidate` ne les lit, elles ne font que voyager jusqu'au payload.
     * Les remplir donnerait à ce test une donnée dont rien de ce qu'il éprouve ne dépend.
     *
     * @return array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *                byConsumer: array<string, string>}
     */
    private static function link(string $level, array $pairs): array
    {
        return [
            'level' => $level,
            'pairs' => array_replace(array_fill_keys(ChainLink::LEVELS, 0), $pairs),
            'byProvider' => [],
            'byConsumer' => [],
        ];
    }
}
