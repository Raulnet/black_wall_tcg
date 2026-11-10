<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;

/**
 * **L'audit de réponse, la porte 4** (task E3/2.13) — guideline §7.1 : « *L'audit de réponse classe sur les
 * ressources publiques adverses : aucune réponse possible / limitée / ouverte, plus « incertain » quand aucune rune
 * n'est prête mais que la plage contient des cartes à coût nul ou que notre séquence déclenche un effet adverse.
 * Incertain ne bloque pas et se dit* » (`12-9-17` §8 (b)) ; ⚖️ E3-8 : la porte 4 dit si l'adversaire du balayage
 * pouvait répondre. Pur : il lit des faits publics, le contexte du siège et la liste des effets publics adverses que
 * notre séquence déclenche, et rend un {@see ResponseAuditResult} — qui ne bloque jamais
 * (`ResponseAuditResult#ne-bloque-pas`). Un effet déclenché répété est refusé par le résultat (une raison répétée).
 *
 * Frontière : rien de `Game\` hors `Game\Decision\`, et d'`Ast\` seulement `Ast\Index\Classification\`. La liste de
 * deck adverse (`Service\DeckAnalyse\RiftboundDeckComposition`, un objet valeur) est lue par le contexte et jamais
 * importée ici.
 *
 * <a id="lectures"></a>
 * ## Ce qui est lu, sur le siège adverse
 *
 * - **les runes prêtes** — {@see SeatPublicFacts::readyRunes()} (416.2, 107.1.d) ; `null` (un état non servi) est
 *   un aveu, jamais zéro ;
 * - **les activations publiques** — sur chaque carte publique de ses permanents (Base, unités, Gear déployés,
 *   Legend Zone), une **capacité de cadence `repeatable`** dans la classification (376, 377 : un effet qu'on paie
 *   pour l'activer). Le compte est celui des capacités, pas des cartes. Le **coût** d'une activation n'est pas dans
 *   la classification : une activation compte comme une réponse lisible, sans prix ;
 * - **la plage lisible** — sous la case `opponent_decklist`, sa liste (Main Deck) **moins les cartes vues**
 *   (`SeenCards::count()`, sous la case `seen_cards_count` ; sans elle, la liste entière, et la raison le dit) : une
 *   carte y reste tant que la liste en déclare plus d'exemplaires qu'on n'en a vu. S'y ajoute **sa Champion Zone**
 *   (108.3.e, publique), sans case. Une carte de la plage est une **réaction** quand l'un de ses effets classés a
 *   la vitesse {@see Speed::Reaction} (813), et son coût est son `energy` (un `energy` absent n'est pas lu) ;
 * - **sa main** — `handSize` (108.7.e) : une main vide n'ouvre rien, et la plage se réduit alors à sa Champion Zone,
 *   sans case.
 *
 * <a id="la-regle"></a>
 * ## La règle des quatre classes, dans l'ordre
 *
 * 1. `uncertain` quand une lecture manque : notre séquence déclenche un effet public adverse
 *    (`$triggeredPublicEffects` non vide) ; l'état de ses runes n'est pas servi ; la classification est absente et
 *    il a des cartes publiques à lire ; **ou** la plage n'est pas lisible (main non vide, et la case
 *    `opponent_decklist` non cochée, la classification absente ou une carte de la plage hors section) **et** les
 *    faits publics ne prouvent pas `open` — sans la case, `none` et `limited` ne se disent jamais d'une main non vide ;
 * 2. `open` quand **plusieurs** activations publiques, ou **une** activation et des runes prêtes, ou une réaction
 *    lisible dont le coût minimal est **au plus** le nombre de runes prêtes ;
 * 3. sans rune prête : `uncertain` si la plage porte une réaction **à coût nul** ; sinon `limited` sur **une seule**
 *    activation, `none` sans aucune ;
 * 4. avec des runes prêtes, en nombre **inférieur** au coût minimal d'une réaction de sa plage (ou sans réaction
 *    lisible du tout) : `limited`.
 *
 * Aucun littéral numérique : « aucune » est une liste vide, « une seule » une liste dont la première clef est aussi la
 * dernière, « à coût nul » un `energy` égal au compte d'une liste vide, « inférieur » une comparaison de deux comptes.
 *
 * <a id="raisons"></a>
 * ## Les raisons
 *
 * Chaque lecture faite est publiée, dans cet ordre : `hand_size:N`, `ready_runes:N` (ou `rune_states_not_served`),
 * `public_activations:N` et `unclassified_permanents:N` (ou `classification_not_read`), puis, la plage lue,
 * `zero_cost_reactions_in_range:N`, `min_reaction_cost:N` (`min_reaction_cost:none` sans réaction lisible) et
 * `range_cards_not_in_classification:N` (des cartes de la plage que la section ne porte pas : leur vitesse n'est pas
 * lue, la plage ne l'est donc pas non plus — elle compte comme non lue, l'aveu de la règle 1) ;
 * `seen_cards_not_checked` quand la plage n'a pas été rétrécie ; `opponent_decklist_not_checked` quand sa main n'est
 * pas vide et que la case n'est pas cochée ; enfin `triggered:{effet}` par effet déclenché, dans l'ordre reçu.
 */
final class ResponseAudit
{
    public const HAND_SIZE = 'hand_size';
    public const READY_RUNES = 'ready_runes';
    public const RUNE_STATES_NOT_SERVED = 'rune_states_not_served';
    public const PUBLIC_ACTIVATIONS = 'public_activations';
    public const UNCLASSIFIED_PERMANENTS = 'unclassified_permanents';
    public const ZERO_COST_REACTIONS = 'zero_cost_reactions_in_range';
    public const MIN_REACTION_COST = 'min_reaction_cost';
    public const NO_REACTION = 'none';
    public const TRIGGERED = 'triggered';
    public const OPPONENT_DECKLIST_NOT_CHECKED = 'opponent_decklist_not_checked';
    public const SEEN_CARDS_NOT_CHECKED = 'seen_cards_not_checked';
    public const CLASSIFICATION_NOT_READ = 'classification_not_read';
    public const NOT_IN_CLASSIFICATION = 'range_cards_not_in_classification';

    /**
     * @param list<string> $triggeredPublicEffects les effets publics adverses que notre séquence déclenche
     *
     * @throws \InvalidArgumentException l'adversaire est le siège du contexte ; un effet déclenché répété
     */
    public function audit(
        PublicFacts $facts,
        int $opponent,
        PlayGameContext $context,
        array $triggeredPublicEffects,
    ): ResponseAuditResult {
        if ($opponent === $context->seatIndex) {
            throw new \InvalidArgumentException(
                sprintf('The response audit reads the opponent, not seat %d.', $opponent),
            );
        }
        $seat = $facts->seat($opponent);
        $classification = $context->hasClassification() ? $context->classification() : null;
        $reasons = [self::reason(self::HAND_SIZE, $seat->handSize)];
        $ready = $seat->readyRunes();
        $reasons[] = null === $ready ? self::RUNE_STATES_NOT_SERVED : self::reason(self::READY_RUNES, $ready);
        $activations = self::activations($seat, $classification, $reasons);
        $range = self::range($seat, $opponent, $context, $classification, $reasons);
        foreach ($triggeredPublicEffects as $effect) {
            $reasons[] = self::TRIGGERED . ':' . $effect;
        }

        return new ResponseAuditResult(
            self::classify($ready, $activations, $range, [] !== $triggeredPublicEffects),
            $reasons,
        );
    }

    /**
     * `#la-regle`.
     *
     * @param list<string>|null $activations `null` : la classification n'est pas lue
     * @param list<int>|null    $range       les coûts des réactions de la plage ; `null` : la plage n'est pas lue
     */
    private static function classify(?int $ready, ?array $activations, ?array $range, bool $triggered): ResponseClass
    {
        if ($triggered || null === $ready || null === $activations) {
            return ResponseClass::Uncertain;
        }
        $several = [] !== $activations && array_key_first($activations) !== array_key_last($activations);
        $anyRune = $ready > self::nothing();
        $reachable = $anyRune && null !== $range && [] !== $range && min($range) <= $ready;
        if ($several || ([] !== $activations && $anyRune) || $reachable) {
            return ResponseClass::Open;
        }
        if (null === $range) {
            return ResponseClass::Uncertain;
        }
        if (!$anyRune) {
            if (\in_array(self::nothing(), $range, true)) {
                return ResponseClass::Uncertain;
            }

            return [] === $activations ? ResponseClass::None : ResponseClass::Limited;
        }

        return ResponseClass::Limited;
    }

    /**
     * Les capacités `repeatable` de ses cartes publiques (`#lectures`) ; `null` quand la classification manque et
     * qu'il y a des cartes à lire.
     *
     * @param list<string> $reasons
     *
     * @return list<string>|null
     */
    private static function activations(
        SeatPublicFacts $seat,
        ?ClassificationSection $classification,
        array &$reasons,
    ): ?array {
        $permanents = self::permanents($seat);
        if (null === $classification) {
            if ([] === $permanents) {
                $reasons[] = self::reason(self::PUBLIC_ACTIVATIONS, self::nothing());

                return [];
            }
            $reasons[] = self::CLASSIFICATION_NOT_READ;

            return null;
        }
        $activations = [];
        $unclassified = [];
        foreach ($permanents as $cardId) {
            $card = $classification->cardOf($cardId);
            if (null === $card || $card->isUnclassified()) {
                $unclassified[] = $cardId;
                continue;
            }
            foreach ($card->effects as $effect) {
                if (Cadence::Repeatable === $effect->cadence) {
                    $activations[] = $cardId;
                }
            }
        }
        $reasons[] = self::reason(self::PUBLIC_ACTIVATIONS, \count($activations));
        $reasons[] = self::reason(self::UNCLASSIFIED_PERMANENTS, \count($unclassified));

        return $activations;
    }

    /**
     * Les coûts des réactions de la plage lisible (`#lectures`) ; `null` quand sa main n'est pas vide et que la plage
     * ne se lit pas (case non cochée, ou classification absente).
     *
     * @param list<string> $reasons
     *
     * @return list<int>|null
     */
    private static function range(
        SeatPublicFacts $seat,
        int $opponent,
        PlayGameContext $context,
        ?ClassificationSection $classification,
        array &$reasons,
    ): ?array {
        $handEmpty = $seat->handSize === self::nothing();
        $checked = $context->has(InformationBox::OpponentDecklist);
        if (!$handEmpty && !$checked) {
            $reasons[] = self::OPPONENT_DECKLIST_NOT_CHECKED;

            return null;
        }
        if (null === $classification) {
            if ([] === $seat->championZone && $handEmpty) {
                return self::costs([], $reasons);
            }
            if (!\in_array(self::CLASSIFICATION_NOT_READ, $reasons, true)) {
                $reasons[] = self::CLASSIFICATION_NOT_READ;
            }

            return null;
        }
        $cards = $seat->championZone;
        if (!$handEmpty) {
            $cards = [...$cards, ...self::remaining($opponent, $context, $reasons)];
        }
        $read = array_map($classification->cardOf(...), $cards);
        $classified = array_values(array_filter($read));
        $costs = self::costs($classified, $reasons);
        $reasons[] = self::reason(self::NOT_IN_CLASSIFICATION, \count($read) - \count($classified));

        return \count($read) === \count($classified) ? $costs : null;
    }

    /**
     * Sa liste moins ce qui en a été vu : une carte reste tant que la liste en déclare plus d'exemplaires.
     *
     * @param list<string> $reasons
     *
     * @return list<string>
     */
    private static function remaining(int $opponent, PlayGameContext $context, array &$reasons): array
    {
        $knowledge = $context->knowledge;
        $seen = $knowledge->has(InformationBox::SeenCardsCount) ? $knowledge->seenCards() : null;
        if (null === $seen) {
            $reasons[] = self::SEEN_CARDS_NOT_CHECKED;
        }
        $remaining = [];
        foreach ($context->opponentDecklist()->mainCards as $cardId => $entry) {
            $cardId = (string) $cardId;
            if (null === $seen || $entry['quantity'] > $seen->count($opponent, $cardId)) {
                $remaining[] = $cardId;
            }
        }

        return $remaining;
    }

    /**
     * Les coûts des réactions parmi ces cartes, et les deux raisons de la plage.
     *
     * @param list<CardClassification> $cards
     * @param list<string>             $reasons
     *
     * @return list<int>
     */
    private static function costs(array $cards, array &$reasons): array
    {
        $costs = [];
        foreach ($cards as $card) {
            $reaction = array_filter($card->effects, static fn ($e): bool => Speed::Reaction === $e->speed);
            if ([] !== $reaction && null !== $card->energy) {
                $costs[] = $card->energy;
            }
        }
        $free = array_filter($costs, static fn (int $cost): bool => $cost === self::nothing());
        $reasons[] = self::reason(self::ZERO_COST_REACTIONS, \count($free));
        $reasons[] = self::MIN_REACTION_COST . ':' . ([] === $costs ? self::NO_REACTION : (string) min($costs));

        return $costs;
    }

    /** @return list<string> Base, unités, Gear déployés, Legend Zone — ses cartes publiques en jeu */
    private static function permanents(SeatPublicFacts $seat): array
    {
        return [
            ...$seat->base,
            ...array_merge(...array_values($seat->units)),
            ...array_merge(...array_values($seat->deployedGear)),
            ...$seat->legendZone,
        ];
    }

    private static function reason(string $name, int $count): string
    {
        return sprintf('%s:%d', $name, $count);
    }

    /** « Aucun », « nul » : le compte d'une liste vide (`#la-regle`). */
    private static function nothing(): int
    {
        return \count([]);
    }
}
