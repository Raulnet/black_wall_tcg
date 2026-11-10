<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **L'étage 2 de la comparaison : l'alignement** — guideline §7.3 étage 2 : « *la ligne qui sert l'étape suivante du
 * Play actif ou un plan viable ; une ligne qui en sert deux vaut davantage* » ; ⚖️ E3-5 : sans portefeuille, un plan
 * viable est un Play servi (`ChainView::$servedPlays`), le Play actif le premier d'entre eux.
 *
 * <a id="regle"></a>
 * ## La règle
 *
 * Une option **sert** un Play quand elle est regroupée au niveau `play_step` ({@see GroupingLevel::PlayStep}) et que
 * la composante `play` de sa clef est l'un des Plays servis : le regroupeur (2.12) ne la range à ce niveau que pour
 * l'étape qu'elle sert, et c'est **l'étape suivante** de ce Play. Le Play actif est l'un des Plays servis : le servir
 * compte comme servir un plan viable, ni plus ni moins (« *ou* »). Chaque option compte les Plays **distincts**
 * qu'elle sert ; l'étage garde celles qui en servent le plus — « *une qui en sert deux vaut davantage* ».
 *
 * Avec la clef de la 1.11, une option nomme **un** Play : le compte est zéro ou un aujourd'hui. Il est écrit en compte
 * pour que le portefeuille de E4, qui peut faire servir deux plans à une option, entre par insertion.
 *
 * <a id="reponses"></a>
 * ## Ce qu'il rend
 *
 * - aucun Play servi → `mute_by_default`, raison `no_play_served` (les 34 decks réels, ⚖️ E3-5) ;
 * - aucune option ne sert un Play servi → `narrowed`, toutes gardées, raison `no_option_aligned` ;
 * - sinon les options du compte le plus haut : `decided` si une seule, `narrowed` sinon.
 *
 * Une option **non notée** (`DecisionSpace::unrated()`) se lit comme les autres : l'étage ne lit que sa clef de groupe.
 *
 * <a id="frontiere"></a>
 * ## Côté deck — RFT-IA-005
 *
 * L'étage ne reçoit ni les poids ni la vue entière (qui les porte) : des candidates et une liste de Plays. Aucun
 * nombre n'en sort.
 */
final class AlignmentStage
{
    public const NO_PLAY_SERVED = 'no_play_served';

    public const NO_OPTION_ALIGNED = 'no_option_aligned';

    /**
     * @param list<OptionCandidate> $candidates  les options que l'étage précédent a laissées
     * @param list<string>          $servedPlays `ChainView.php#e3-5`, dans l'ordre du Playbook
     */
    public function narrow(array $candidates, array $servedPlays): StageVerdict
    {
        $before = Narrowing::ids($candidates);
        if ([] === $servedPlays) {
            return new StageVerdict(
                ComparisonStage::Alignment,
                StageStatus::MuteByDefault,
                self::NO_PLAY_SERVED,
                $before,
            );
        }
        $tallies = [];
        foreach ($candidates as $candidate) {
            $tallies[$candidate->id()] = \count(array_intersect(self::playsOf($candidate), $servedPlays));
        }
        if ([] === array_filter($tallies)) {
            return Narrowing::verdict(ComparisonStage::Alignment, $before, $before, self::NO_OPTION_ALIGNED);
        }
        $best = null;
        foreach ($tallies as $tally) {
            $best = null === $best ? $tally : max($best, $tally);
        }
        $kept = array_values(array_filter($before, static fn (string $id): bool => $tallies[$id] === $best));

        return Narrowing::verdict(ComparisonStage::Alignment, $kept, $before, self::NO_OPTION_ALIGNED);
    }

    /** @return list<string> les Plays que la clef de groupe nomme, distincts */
    private static function playsOf(OptionCandidate $candidate): array
    {
        $group = $candidate->option->group;
        $play = $group->key['play'] ?? null;

        return GroupingLevel::PlayStep === $group->level && null !== $play ? [$play] : [];
    }
}
