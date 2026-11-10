<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusedUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\ResolvedPrecondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use InvalidArgumentException;
use LogicException;

/**
 * **Du Playbook et de la classification aux usages d'une carte** (task E2/2.8) — guideline §5.3 : « *le Playbook
 * reste ce qu'un humain lit ; l'index est ce que la décision lit* ». Pour chaque `PlayReference` du Playbook, le
 * Play à la version épinglée ; pour chaque étape, les cartes que son `CardFilter` retient
 * (`CardFilter.php#semantique`) ; pour chacune, un `CardUsage` si toutes les préconditions de l'étape se lisent aux
 * cases fournies ({@see PreconditionBoxChecker}, task 2.5), sinon un `RefusedUsage` par précondition refusée. Une
 * carte qui sert deux étapes a deux usages.
 *
 * Pur et déterministe : des objets en entrée, des objets en sortie, aucun fichier lu, aucun état. Une seule
 * dépendance, le `PreconditionBoxChecker`. Il ne trie pas les Plays par statut ni par portée : ce qui sert en partie
 * est la question du magasin (task 3.2).
 *
 * <a id="non-classee"></a>
 * ## Une carte non classée ne sert rien
 *
 * Une carte dont `isUnclassified()` est listée dans `unclassified` et ne reçoit aucun usage. Le filtre peut
 * pourtant la retenir — `families: [unclassified]`, ou un champ de carte seul (`maxEnergy`, `replaceablePower`,
 * `championTag`) — : chaque étape qui la retient reçoit alors un refus `card_unclassified`, pour que l'étape qu'elle
 * aurait servie se lise au lieu de disparaître. Une étape dont le filtre ne la retient pas ne dit rien d'elle.
 *
 * <a id="refus"></a>
 * ## La traduction des refus de case
 *
 * - `BoxRefusal::HiddenAtLevel` → `RefusalReason::HiddenAtLevel`, avec la variable et la case requise
 *   ({@see self::refusalsOf()}). Atteint depuis les dérivées de E3 (task E3/1.10, ADR 0171) : `flexibility` et
 *   `rebuild_delay` demandent `own_hand` (`PreconditionVariable.php#derivees`), refusées sous des cases qui ne la
 *   cochent pas — jamais au niveau 1, qui la coche.
 * - `BoxRefusal::NeverReadable` → **une `LogicException`, pas un refus de l'index** : la case requise est une
 *   fonction du cas de l'enum (`PreconditionVariable::box()`), ni du Play ni du deck ; une variable qui mènerait à
 *   `full_state` serait un défaut du vocabulaire, le même pour tous les decks, et l'index n'est pas l'endroit où
 *   l'avouer — `ResolvedPrecondition` refuse déjà `full_state` pour la même raison (`full_state_box`).
 *
 * <a id="case-resolue"></a>
 * ## La case d'une précondition lisible sans case requise
 *
 * `ResolvedPrecondition::$box` est requis, et le vérificateur rend `null` quand la variable n'en demande aucune
 * (tous les cas d'E2). La case enregistrée est alors celle que l'origine de la variable désigne
 * ({@see self::originBox()}) : `public_information` pour une variable publique, `own_decklist` pour ce que le deck
 * dit de lui-même.
 */
final readonly class UsageCompiler
{
    public function __construct(private PreconditionBoxChecker $checker)
    {
    }

    /**
     * @param array<string, CardClassification> $cards la classification de chaque carte du deck, par `cardId`
     * @param list<Play>                        $plays les Plays disponibles, à toutes leurs versions
     *
     * @throws InvalidArgumentException une clef de `$cards` qui n'est pas le `cardId` de sa classification,
     *                                  deux Plays au même identifiant et à la même version
     * @throws LogicException           une variable qui demanderait `full_state` (`#refus`)
     */
    public function compile(
        DeckPlaybook $playbook,
        array $cards,
        array $plays,
        InformationBoxes $boxes,
    ): CompiledUsages {
        [$classified, $unclassified] = self::partition($cards);
        $byPin = self::pinned($plays);
        $usages = [];
        $refused = [];
        $unservable = [];
        foreach ($playbook->plays as $reference) {
            $play = $byPin[$reference->id . '@' . $reference->version] ?? null;
            if ($play === null) {
                $unservable[] = $reference;
                continue;
            }
            foreach ($play->steps as $step) {
                [$resolved, $hidden] = $this->resolve($step, $boxes);
                foreach ($classified as $card) {
                    if (!$step->cards->matches($card)) {
                        continue;
                    }
                    if ($hidden === []) {
                        $usages[$card->cardId][] = new CardUsage(
                            $reference,
                            $step->id,
                            $resolved,
                            $step->reservation,
                        );
                        continue;
                    }
                    $refused = [...$refused, ...self::refusalsOf($card->cardId, $reference, $step, $hidden)];
                }
                $refused = [...$refused, ...self::unclassifiedRefusals($reference, $step, $unclassified)];
            }
        }
        usort($unservable, static fn (PlayReference $a, PlayReference $b): int => strcmp($a->id, $b->id));

        return new CompiledUsages(
            self::sortUsages($usages),
            self::sortRefused($refused),
            array_values(array_map(static fn (CardClassification $card): string => $card->cardId, $unclassified)),
            $unservable,
        );
    }

    /**
     * Les cartes classées et les non classées, chacune triée par `cardId`.
     *
     * @param array<string, CardClassification> $cards
     *
     * @return array{list<CardClassification>, array<string, CardClassification>}
     */
    private static function partition(array $cards): array
    {
        ksort($cards, SORT_STRING);
        $classified = [];
        $unclassified = [];
        foreach ($cards as $cardId => $card) {
            if ((string) $cardId !== $card->cardId) {
                throw new InvalidArgumentException(sprintf(
                    'Card key "%s" carries the classification of "%s".',
                    $cardId,
                    $card->cardId,
                ));
            }
            if ($card->isUnclassified()) {
                $unclassified[$card->cardId] = $card;
                continue;
            }
            $classified[] = $card;
        }

        return [$classified, $unclassified];
    }

    /**
     * Les préconditions lisibles de l'étape, résolues avec leur case, et les refusées avec leur verdict.
     *
     * @return array{list<ResolvedPrecondition>, list<array{PreconditionVariable, BoxCheck}>}
     */
    private function resolve(PlayStep $step, InformationBoxes $boxes): array
    {
        $resolved = [];
        $hidden = [];
        foreach ($step->preconditions as $precondition) {
            $check = $this->checker->check($precondition, $boxes);
            if ($check->isReadable()) {
                $resolved[] = ResolvedPrecondition::of(
                    $precondition,
                    $check->box() ?? self::originBox($precondition->variable),
                );
                continue;
            }
            $hidden[] = [$precondition->variable, $check];
        }

        return [$resolved, $hidden];
    }

    /**
     * Un refus par précondition refusée (`#refus`).
     *
     * @param list<array{PreconditionVariable, BoxCheck}> $hidden
     *
     * @return list<RefusedUsage>
     */
    private static function refusalsOf(string $cardId, PlayReference $reference, PlayStep $step, array $hidden): array
    {
        $refusals = [];
        foreach ($hidden as [$variable, $check]) {
            if (BoxRefusal::NeverReadable === $check->reason()) {
                throw new LogicException(sprintf(
                    'Variable "%s" requires the full state, which no seat ever reads (Play "%s", step "%s").',
                    $variable->value,
                    $reference->id,
                    $step->id,
                ));
            }
            $refusals[] = new RefusedUsage(
                $cardId,
                $reference->id,
                $step->id,
                $variable,
                $check->box(),
                RefusalReason::HiddenAtLevel,
            );
        }

        return $refusals;
    }

    /**
     * `#non-classee` — un refus `card_unclassified` par carte non classée que le filtre de l'étape retient.
     *
     * @param array<string, CardClassification> $unclassified
     *
     * @return list<RefusedUsage>
     */
    private static function unclassifiedRefusals(PlayReference $reference, PlayStep $step, array $unclassified): array
    {
        $refusals = [];
        foreach ($unclassified as $card) {
            if ($step->cards->matches($card)) {
                $refusals[] = new RefusedUsage(
                    $card->cardId,
                    $reference->id,
                    $step->id,
                    null,
                    null,
                    RefusalReason::CardUnclassified,
                );
            }
        }

        return $refusals;
    }

    /** `#case-resolue` — la case que l'origine de la variable désigne, quand aucune n'est requise. */
    private static function originBox(PreconditionVariable $variable): InformationBox
    {
        return match ($variable->origin()) {
            VariableOrigin::Deck => InformationBox::OwnDecklist,
            VariableOrigin::OwnHand => InformationBox::OwnHand,
            // Le contexte de la partie (mode, matchup) se déclare sur la table ; aucun cas en E2. Une dérivée sans
            // case (ADR 0171) ne lit que ce qui est public.
            VariableOrigin::Public, VariableOrigin::Context, VariableOrigin::Derived => InformationBox::PublicInformation,
        };
    }

    /**
     * @param list<Play> $plays
     *
     * @return array<string, Play> par `id@version`
     */
    private static function pinned(array $plays): array
    {
        $byPin = [];
        foreach ($plays as $play) {
            $pin = $play->id . '@' . $play->version;
            if (isset($byPin[$pin])) {
                throw new InvalidArgumentException(
                    sprintf('Two Plays "%s" at version %d.', $play->id, $play->version),
                );
            }
            $byPin[$pin] = $play;
        }

        return $byPin;
    }

    /**
     * @param array<string, list<CardUsage>> $usages
     *
     * @return array<string, list<CardUsage>>
     */
    private static function sortUsages(array $usages): array
    {
        ksort($usages, SORT_STRING);
        foreach ($usages as $cardId => $list) {
            usort($list, static fn (CardUsage $a, CardUsage $b): int => self::compare(
                [$a->play->id, $a->step],
                [$b->play->id, $b->step],
            ));
            $usages[$cardId] = $list;
        }

        return $usages;
    }

    /**
     * @param list<RefusedUsage> $refused
     *
     * @return list<RefusedUsage>
     */
    private static function sortRefused(array $refused): array
    {
        $key = static fn (RefusedUsage $refusal): array => [
            $refusal->cardId,
            $refusal->play,
            $refusal->step,
            $refusal->variable->value ?? '',
            $refusal->reason->value,
        ];
        usort($refused, static fn (RefusedUsage $a, RefusedUsage $b): int => self::compare($key($a), $key($b)));

        return $refused;
    }

    /**
     * Ordre de chaînes octet par octet, clef par clef — jamais `<=>`, qui compare deux textes numériques en nombres.
     *
     * @param list<string> $a
     * @param list<string> $b
     */
    private static function compare(array $a, array $b): int
    {
        foreach ($a as $i => $value) {
            $order = strcmp($value, $b[$i]);
            if ($order !== 0) {
                return $order;
            }
        }

        return 0;
    }
}
