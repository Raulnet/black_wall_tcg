<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Exception\DeckIndexNotCompiled;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\UnservablePlay;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use LogicException;

/**
 * **Du Playbook d'un deck à son index** (task E2/3.4, guideline §5.3) — note du 2026-10-22 §6, point 2 : « *l'index
 * du deck est le Playbook compilé, […] construit par commande à partir de l'index général et du Playbook* ». Le
 * service lit, il n'écrit rien : l'écriture est {@see DeckIndexWriter}, la commande est la 4.3.
 *
 * Dans l'ordre : le Playbook ({@see DeckPlaybookLoader}, task 2.6), la liste du deck ({@see DeckCardSource}), la
 * classification de chaque carte (`InteractionIndex::classificationOf()`, task 1.5), les Plays servis
 * ({@see PlayStore::servableFor()}, task 3.2), les cases (`#niveau-1`), puis {@see UsageCompiler} (task 2.8). La
 * version est l'empreinte du Playbook (`derivedFrom.contentFingerprint`) × la version de la classification : la
 * cascade de la note §3. **Cinq dépendances.**
 *
 * <a id="refus"></a>
 * ## Ce qu'il refuse de compiler
 *
 * {@see DeckIndexNotCompiled} : pas de Playbook (**jamais un index sans Playbook**), un Playbook sans
 * `contentFingerprint`, un index général sans section `classification` (un 1.2), un slug qu'aucun deck en base ne
 * porte alors que le Playbook existe, deux decks au même slug.
 *
 * <a id="niveau-1"></a>
 * ## Compilé au niveau des cases qu'on lui donne ; les fichiers suivis sont au niveau 1
 *
 * `compile($slug, $boxes)` compile sous les cases `$boxes` ; `null`, le défaut, vaut {@see self::levelOne()} —
 * `InformationBoxes::fromLevel(InformationLevel::One, forPlay: true)`, le niveau auquel tout siège CPU joue (E1,
 * mesure 1.4). La commande `riftbound:deck-index:build` ne passe aucune case : les fichiers suivis sont au niveau 1, et
 * `--check` les recompile au même niveau. Sous des cases sans `own_hand` (la case des deux dérivées qui en demandent
 * une, `PreconditionVariable.php#derivees`), une étape qui nomme l'une d'elles est refusée `hidden_at_level`
 * (RFT-IA-010) : c'est l'index qu'un siège hors du niveau 1 reçoit, compilé **en mémoire** et jamais écrit
 * (`SeatOfflineReadings`, task E3/3.2).
 *
 * <a id="sans-classification"></a>
 * ## Une carte que l'index général ne porte pas
 *
 * `classificationOf()` rend `null` pour une carte absente de la section. Elle n'est **pas** passée au compilateur
 * 2.8, qui attend des `CardClassification` : en fabriquer une (coût `null`, aucun tag) ferait évaluer un filtre sur
 * des valeurs que personne n'a lues — `maxPower` laisse passer `null` (`CardFilter#semantique`), et le refus
 * `card_unclassified` qui en sortirait serait inventé. Elle est listée dans `unclassified`, sans refus et sans usage,
 * et garde son entrée `cards` (`usages: []`). Une carte que la section porte **non classée** (`isUnclassified()`)
 * passe, elle, au compilateur, qui la liste et refuse les étapes dont le filtre la retient
 * (`UsageCompiler#non-classee`).
 *
 * <a id="non-servis"></a>
 * ## Les Plays qui ne servent pas
 *
 * Seuls les Plays que le magasin sert (`validated`, `integrated`, à la version épinglée) sont passés à 2.8 ; chaque
 * référence qui ne sert pas devient une ligne `unservable` ({@see UnservablePlay}) avec le statut que le magasin lui
 * connaît, `null` s'il ne l'a pas. Le `unservable` que 2.8 rend est alors exactement les références non servies —
 * un désaccord est un défaut de l'un des deux et lève.
 */
final readonly class DeckIndexCompiler
{
    public function __construct(
        private DeckPlaybookLoader $playbooks,
        private DeckCardSource $decks,
        private InteractionIndex $index,
        private PlayStore $store,
        private UsageCompiler $compiler,
    ) {
    }

    /** Les cases du niveau 1, celles des fichiers suivis (`#niveau-1`). */
    public static function levelOne(): InformationBoxes
    {
        return InformationBoxes::fromLevel(InformationLevel::One, true);
    }

    /**
     * @param InformationBoxes|null $boxes les cases sous lesquelles compiler ; `null` est le niveau 1 (`#niveau-1`)
     *
     * @throws DeckIndexNotCompiled `#refus`
     */
    public function compile(string $slug, ?InformationBoxes $boxes = null): DeckIndex
    {
        $playbook = $this->playbooks->load($slug) ?? throw DeckIndexNotCompiled::noPlaybook($slug);
        $playbookVersion = $playbook->version ?? throw DeckIndexNotCompiled::noPlaybookVersion($slug);
        $classification = $this->index->classificationVersion()
            ?? throw DeckIndexNotCompiled::noClassification($slug);
        $cardIds = $this->decks->cardIdsOf($slug) ?? throw DeckIndexNotCompiled::noDeck($slug);

        [$classified, $absent] = $this->classify($cardIds);
        $servable = $this->store->servableFor($playbook);
        $compiled = $this->compiler->compile(
            $playbook,
            $classified,
            $servable->plays,
            $boxes ?? self::levelOne(),
        );
        $unservable = self::unservable($servable, $compiled);

        $unclassified = array_values(array_unique([...$compiled->unclassified, ...$absent]));
        sort($unclassified, \SORT_STRING);

        return new DeckIndex(
            $slug,
            new DeckIndexVersion($playbookVersion, $classification),
            self::cards($cardIds, $compiled),
            $compiled->refused,
            $unclassified,
            $unservable,
        );
    }

    /**
     * Les classifications des cartes de la liste, et celles que l'index général ne porte pas (`#sans-classification`).
     *
     * @param list<string> $cardIds
     *
     * @return array{array<string, CardClassification>, list<string>}
     */
    private function classify(array $cardIds): array
    {
        $classified = [];
        $absent = [];
        foreach ($cardIds as $cardId) {
            $classification = $this->index->classificationOf($cardId);
            if (null === $classification) {
                $absent[] = $cardId;
                continue;
            }
            $classified[$cardId] = $classification;
        }

        return [$classified, $absent];
    }

    /**
     * Chaque carte de la liste avec ses usages, `[]` quand elle n'en a aucun ; triées par `cardId`.
     *
     * @param list<string> $cardIds
     *
     * @return array<string, list<CardUsage>>
     */
    private static function cards(array $cardIds, CompiledUsages $compiled): array
    {
        $cards = [];
        foreach ($cardIds as $cardId) {
            $cards[$cardId] = $compiled->usages[$cardId] ?? [];
        }
        ksort($cards, \SORT_STRING);

        return $cards;
    }

    /**
     * `#non-servis` — une ligne par référence non servie, triée par identifiant puis version.
     *
     * @return list<UnservablePlay>
     */
    private static function unservable(ServablePlays $servable, CompiledUsages $compiled): array
    {
        $unservable = array_map(
            static fn (array $row): UnservablePlay => new UnservablePlay($row['reference'], $row['status']),
            $servable->notServable,
        );
        $pins = static fn (array $references): array => array_map(
            static fn (PlayReference $reference): string => $reference->id . '@' . $reference->version,
            $references,
        );
        $expected = $pins(array_map(static fn (UnservablePlay $play): PlayReference => $play->reference, $unservable));
        $given = $pins($compiled->unservable);
        sort($expected, \SORT_STRING);
        sort($given, \SORT_STRING);
        if ($expected !== $given) {
            throw new LogicException(sprintf(
                'The store and the usage compiler disagree on the unservable Plays: [%s] against [%s].',
                implode(', ', $expected),
                implode(', ', $given),
            ));
        }
        usort(
            $unservable,
            static fn (UnservablePlay $a, UnservablePlay $b): int => strcmp($a->reference->id, $b->reference->id)
                ?: $a->reference->version <=> $b->reference->version,
        );

        return $unservable;
    }
}
