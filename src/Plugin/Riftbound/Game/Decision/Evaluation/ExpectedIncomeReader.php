<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceDurability;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceForm;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSource;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceTrigger;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * **Le revenu attendu au prochain tour, « 2 + ramp visible »** (task E3/2.3) — guideline §6.1, et `07-bilan` Q27 :
 * les sources **visibles** et dont la condition tient, « *jamais deviné* ». C'est la première lecture de la
 * classification en partie (cadrage E3, bloc A) : elle se lit par le contexte de jeu
 * (`PlayGameContext::classification()`, ⚖️ E3-6), jamais par l'AST.
 *
 * Pur et sans dépendance : {@see PublicFacts} (ce que la projection masquée sert), la section `classification` de
 * l'index général et {@see ModeParameters}. Il n'importe rien de `Game\` hors de `Game\Decision\` et de
 * `ModeParameters`, et d'`Ast\` que les objets valeur de `Ast\Index\Classification\`.
 *
 * <a id="les-six"></a>
 * ## Six termes, trois par siège
 *
 * | Terme | Échelle | Ce qu'il dit |
 * |---|---|---|
 * | `expected_income` | `runes` | le revenu de base du mode + une unité par source **comptée** (`#correspondance`) |
 * | `expected_income:unverifiable` | `count` | les sources qu'aucun fait public ne permet de lire, **jamais ajoutées** |
 * | `expected_income:unclassified` | `count` | les permanents publics que la classification ne porte pas, ou porte non classés |
 *
 * puis les mêmes suffixés de `:opponent` pour l'adversaire. Le revenu de base est
 * {@see ModeParameters::baseRuneIncome()} — la constante du moteur, 315.3.b — et jamais un nombre écrit ici.
 *
 * <a id="permanents"></a>
 * ## Les permanents publics lus
 *
 * La Base (`base`, runes à part : 107.1.c, 107.1.d), les unités des Battlefields (`units`, 107.2.c), les Gear
 * déployés (`deployedGear`, 830.1.b.1, 148.1.a.2) et la Legend Zone (`legendZone`, 107.4, 355.10.a.1). Un
 * exemplaire compte autant de fois qu'il est posé.
 *
 * **Pas la Champion Zone** : elle est publique (108.3.e), mais le champion y attend d'être joué (108.3.b, 108.3.d)
 * et n'est pas sur le Board — les capacités d'un permanent n'agissent que sur le Board (365.1, 384.2). **Pas une
 * carte cachée** (811) : on sait qu'elle existe, jamais laquelle. **Pas la main** (108.7.c), ni les Battlefields
 * eux-mêmes, que personne ne possède comme permanent du siège.
 *
 * <a id="correspondance"></a>
 * ## La correspondance condition → fait public
 *
 * Une {@see ResourceSource} porte sa condition par sa **clef** — un pointeur JSON vers le nœud de l'artefact
 * (`ResourceSource#enum-ou-valeur`) — et le nœud vit dans l'AST, que ce lecteur ne lit pas. Ce qu'il sait lire :
 *
 * | Déclencheur | Durabilité | Condition | Fait public qui la tient | Verdict |
 * |---|---|---|---|---|
 * | `activated` | `recurring` | `null` | la source est sur le Board, et prête au prochain tour (315.1.b) | **comptée** |
 * | `on_awaken` | `recurring` | `null` | la source est sur le Board (315 revient chaque tour) | **comptée** |
 * | `static` | `permanent` | `null` | la source est sur le Board (365.1) | **comptée** |
 * | `on_play` | `one_shot`, `permanent` | toute | aucun : la carte est déjà jouée (420), ce qu'elle a produit est un stock | ignorée |
 * | toute | `one_shot` | toute | aucun : produit une fois, perdu en fin de tour (316.3) | ignorée |
 * | `on_event` | toute | pointeur | aucun : l'événement (`held`, `conquered`…) n'est nommé que par le nœud | `unverifiable` |
 * | `activated`, `on_awaken`, `static` | toute | pointeur | aucun : la comparaison (`xp >= 6`…) n'est que dans le nœud | `unverifiable` |
 * | toute | toute | toute, forme `xp` | — : de l'XP n'est pas un revenu de runes (730.1, 731) | ignorée |
 *
 * **Une activation compte sans lire l'état prêt de sa source** : `PublicFacts` ne sert l'état que des runes, mais
 * l'Awaken Phase du siège prépare tous les objets qu'il contrôle (315.1.b) avant le tour que ce revenu décrit ;
 * l'état d'aujourd'hui ne dit donc rien de demain.
 *
 * **Ce qu'il ne lit pas, nommé** : le maintien d'un champ (K'Sante, `held`) — `PublicFacts::$battlefieldHolders`
 * dirait qui tient, mais la classification ne nomme pas l'événement ; le niveau d'XP (Honeyfruit, Level 6) — ni la
 * classification ni `SeatPublicFacts` ne le portent ; la **quantité** produite (le nœud d'effet la porte, la source
 * non : une source compte pour une unité) ; le **coût** d'une activation ; la **restriction** d'usage (une source
 * restreinte compte comme une autre) ; le **domaine** d'un Power. Une source est comptée, ignorée ou
 * `unverifiable` : jamais devinée.
 */
final class ExpectedIncomeReader
{
    /** Le suffixe des sources qu'aucun fait public ne lit (`#correspondance`). */
    public const UNVERIFIABLE = 'unverifiable';

    /** Le suffixe des permanents publics que la classification ne porte pas, ou porte non classés. */
    public const UNCLASSIFIED = 'unclassified';

    /** Le suffixe des trois termes de l'adversaire. */
    public const OPPONENT = 'opponent';

    /** L'échelle des deux comptes. */
    public const COUNT_SCALE = 'count';

    /**
     * Les six termes (`#les-six`) : trois pour `$seat`, trois suffixés `:opponent` pour l'autre siège du Duel.
     *
     * @return array<string, Term>
     */
    public function read(
        PublicFacts $facts,
        int $seat,
        ClassificationSection $classification,
        ModeParameters $mode,
    ): array {
        return [
            ...self::forSeat($facts->seat($seat), '', $classification, $mode),
            ...self::forSeat(
                $facts->seat(self::opponentOf($facts, $seat)),
                EvaluationTerm::SUFFIX_SEPARATOR . self::OPPONENT,
                $classification,
                $mode,
            ),
        ];
    }

    /** @return array<string, Term> les trois termes d'un siège, chacun suivi de `$suffix` */
    private static function forSeat(
        SeatPublicFacts $facts,
        string $suffix,
        ClassificationSection $classification,
        ModeParameters $mode,
    ): array {
        $counted = [];
        $unverifiable = [];
        $unclassified = [];
        foreach (self::permanents($facts) as $cardId) {
            $card = $classification->cardOf($cardId);
            if (null === $card || $card->isUnclassified()) {
                $unclassified[] = $cardId;
                continue;
            }
            foreach ($card->resources as $source) {
                $verdict = self::verdict($source);
                if (true === $verdict) {
                    $counted[] = $source;
                } elseif (null === $verdict) {
                    $unverifiable[] = $source;
                }
            }
        }

        $income = EvaluationTerm::ExpectedIncome;
        $separator = EvaluationTerm::SUFFIX_SEPARATOR;
        $terms = [
            Term::measured($income->value . $suffix, $mode->baseRuneIncome() + \count($counted), $income->scale()),
            Term::measured(
                $income->value . $separator . self::UNVERIFIABLE . $suffix,
                \count($unverifiable),
                self::COUNT_SCALE,
            ),
            Term::measured(
                $income->value . $separator . self::UNCLASSIFIED . $suffix,
                \count($unclassified),
                self::COUNT_SCALE,
            ),
        ];
        $named = [];
        foreach ($terms as $term) {
            $named[$term->name] = $term;
        }

        return $named;
    }

    /**
     * `#correspondance` — `true` comptée, `false` ignorée, `null` non lisible (`unverifiable`).
     */
    private static function verdict(ResourceSource $source): ?bool
    {
        if (ResourceForm::Xp === $source->form) {
            return false;
        }
        if (ResourceTrigger::OnPlay === $source->trigger || ResourceDurability::OneShot === $source->durability) {
            return false;
        }
        if (ResourceTrigger::OnEvent === $source->trigger || null !== $source->condition) {
            return null;
        }

        return true;
    }

    /**
     * `#permanents` — Base, unités des Battlefields, Gear déployés, Legend Zone ; ni la Champion Zone, ni une
     * carte cachée, ni la main.
     *
     * @return list<string>
     */
    private static function permanents(SeatPublicFacts $facts): array
    {
        return [
            ...$facts->base,
            ...array_merge(...array_values($facts->units)),
            ...array_merge(...array_values($facts->deployedGear)),
            ...$facts->legendZone,
        ];
    }

    /** L'autre siège du Duel ; un état qui n'en porte pas exactement un autre est refusé. */
    private static function opponentOf(PublicFacts $facts, int $seat): int
    {
        $others = array_values(array_diff($facts->seatIndexes(), [$seat]));
        $opponent = array_shift($others);
        if (null === $opponent || [] !== $others) {
            throw new \InvalidArgumentException(
                sprintf('Seat %d needs exactly one opponent to read the expected income.', $seat),
            );
        }

        return $opponent;
    }
}
