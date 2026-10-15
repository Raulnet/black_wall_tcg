<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;

/**
 * Les chaînes qu'un deck porte, **chacune avec ses colonnes mesurées** — l'entrée du dériveur de
 * playbook et, avant lui, de la comparaison qui nommera le critère de sélection.
 *
 * <a id="une-seule-derivation"></a>
 * **L'inventaire n'est pas réimplémenté, il est lu.** `RiftboundDeckInteractions::derive()` est la
 * source des appariements, et cette classe ne fait qu'y accrocher des mesures. Redériver les
 * extrémités autrement — en réinterrogeant l'index carte par carte — ferait deux dérivations d'un
 * même fait, et l'[étape 12](roadmap.md#etape-12) a payé deux fois pour apprendre qu'elles
 * divergent en silence. C'est la même propriété que `DerivedChain` tient une couche plus loin.
 *
 * C'est aussi pourquoi les **auto-appariements** voyagent avec les appariements plutôt que d'être
 * recalculés : `derive()` les rend dans le même retour, et l'intersection qui les a produits n'est
 * pas reproductible depuis les deux listes publiées ([`ChainCandidate` #auto](ChainCandidate.php)).
 *
 * <a id="kpi-6"></a>
 * **La probabilité d'assemblage n'est pas une formule neuve : c'est le KPI 6 posé sur deux
 * groupes.** Une chaîne a deux extrémités, un KPI 6 prend des groupes, et « tenir au moins une
 * carte de chaque groupe » est mot pour mot la question qu'on pose à une chaîne. Écrire ici une
 * seconde inclusion-exclusion aurait produit un nombre de même forme sous un autre code, donc deux
 * définitions d'une même quantité — exactement ce que le dossier interdit. Le KPI apporte avec lui
 * ce qu'un calcul refait aurait perdu : les groupes rendus disjoints, et le Chosen Champion comme
 * le Champion Legend marqués `guaranteed` plutôt que cherchés en main, l'erreur qui avait coûté un
 * facteur 3 à 10 ([`verification.md`](verification.md#bugs-trouves)).
 *
 * **Aucune colonne n'en classe une autre.** Cette classe rend une liste dans l'ordre de l'index et
 * ne trie rien : trier serait déjà choisir, et *quelle* chaîne un deck joue est l'hypothèse que la
 * task-14 fait trancher sur données.
 */
final readonly class RiftboundChainCandidates
{
    /**
     * Le tour qui **est** la main d'ouverture : `cardsSeen()` ajoute une pioche par tour à la
     * main, donc zéro tour rend la main seule — les quatre cartes que la 117 juge.
     */
    public const OPENING_HAND_TURN = 0;

    public function __construct(
        private RiftboundDeckCompositionBuilder $compositions,
        private RiftboundDeckInteractions $interactions,
        private RiftboundComboKpi $comboKpi,
    ) {
    }

    /**
     * Toutes les chaînes de ce deck, dans l'ordre où l'index les publie.
     *
     * @return list<ChainCandidate>
     */
    public function of(Deck $deck): array
    {
        $composition = $this->compositions->build($deck);
        // Un SEUL appel : les appariements et les auto-appariements sont deux faces du même
        // parcours de l'index, et les demander deux fois en ferait deux dérivations d'un fait.
        $derived = $this->interactions->derive($this->cardIdsOf($deck));
        $pairings = $derived['pairings'];
        if ($pairings === []) {
            return [];
        }

        $selfPaired = $this->selfPairedByKey($derived['selfPairings']);

        $window = $this->windowFor($composition, $pairings);
        $assembly = $this->assemblyProbabilities($composition, $window, array_column($pairings, 'key'));

        $candidates = [];
        foreach ($pairings as $pairing) {
            // Les deux extrémités passent par `group()`, c'est-à-dire par **la fonction même** qui
            // a servi à la probabilité. Recompter les exemplaires à côté aurait produit un second
            // lecteur du même fait, et c'est le défaut que ce dossier a payé deux fois.
            $provider = $window->group($composition, $pairing['providers']);
            $consumer = $window->group($composition, $pairing['consumers']);

            $candidates[] = new ChainCandidate(
                key: $pairing['key'],
                nature: $pairing['nature'],
                providers: $pairing['providers'],
                consumers: $pairing['consumers'],
                ceiling: $pairing['ceiling'],
                assemblyByTurn: $assembly[$pairing['key']] ?? [],
                providerCopies: $provider['copies'],
                consumerCopies: $consumer['copies'],
                guaranteedRole: $provider['guaranteed'] || $consumer['guaranteed'],
                // `cards` est la liste que `group()` a RETENUE pour arriver à `copies` — donc la
                // population des deux compteurs, rendue par l'appel même qui les a produits. La
                // redériver des sections du deck donnerait un second lecteur du même fait.
                countedProviders: $provider['cards'],
                countedConsumers: $consumer['cards'],
                // Recopié, jamais reconstitué : l'inventaire a déjà croisé les deux extrémités et
                // en a retiré ces cartes de la liste des consommateurs, ce que le réintersecter
                // ici ne saurait pas reproduire (`ChainCandidate` #auto).
                selfPaired: $selfPaired[$pairing['key']] ?? [],
                // Même contrat : la confrontation de 14.1 a lieu dans l'inventaire, qui tient les
                // artefacts des deux bouts. La refaire ici la referait autrement.
                link: $pairing['link'],
            );
        }

        return $candidates;
    }

    /**
     * Les auto-appariements **indexés par clef** — un rangement de ce que `derive()` a rendu, et
     * rien d'autre.
     *
     * Une clef que l'inventaire n'apparie qu'avec elle-même n'a aucun candidat à porter sa liste :
     * elle reste dans le tableau sans trouver preneur, ce qui est exact — aucune colonne n'a été
     * mesurée pour elle, et lui en fabriquer serait le contraire de ce que cette classe promet.
     *
     * @param list<array{key: string, nature: ?string, cards: list<string>}> $selfPairings
     *
     * @return array<string, list<string>>
     */
    private function selfPairedByKey(array $selfPairings): array
    {
        $byKey = [];
        foreach ($selfPairings as $pairing) {
            $byKey[$pairing['key']] = $pairing['cards'];
        }

        return $byKey;
    }

    /**
     * Le KPI 6 posé **une fois** sur toutes les chaînes du deck, chacune déclarée comme une combo
     * à deux groupes.
     *
     * Un seul appel plutôt qu'un par chaîne : le KPI accepte une liste de combos et rend une
     * probabilité par combo, donc la population, la fenêtre et le traitement du Chosen Champion
     * sont partagés par construction. Les mesurer une par une les aurait rendus réassemblables
     * différemment d'une chaîne à l'autre.
     *
     * **Seules les combos qu'on a déclarées sont relues**, et ce filtre n'est pas de la prudence
     * décorative : le KPI publie aussi les *payoffs orphelins* d'un deck — une carte qui réclame un
     * tag dont le deck ne porte aucun bénéficiaire —, et ceux-là sortent **sans** `byTurn`, puisqu'il
     * n'y a aucune probabilité à publier sur un groupe vide. Ils ne peuvent pas porter une clef de
     * chaîne (leur nom est celui d'une carte), donc filtrer par les clefs demandées les écarte tous
     * sans avoir à deviner la forme de ce qui revient.
     *
     * `maxUses` n'est pas passé pour la même raison : ses combos de récursion répondent à une autre
     * question et reviendraient sous des noms qui ne sont pas des clefs de chaîne.
     *
     * @param list<string> $keys les chaînes déclarées, dans l'ordre de l'index
     *
     * @return array<string, array<int, float>> clef de chaîne => probabilité par tour
     */
    private function assemblyProbabilities(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $keys,
    ): array {
        $declared = array_flip($keys);

        $probabilities = [];
        foreach ($this->comboKpi->comboProbabilities($composition, $window) as $combo) {
            if (isset($declared[$combo['name']])) {
                $probabilities[$combo['name']] = $combo['byTurn'];
            }
        }

        return $probabilities;
    }

    /**
     * La fenêtre d'analyse des candidats : la population du deck, et **toutes** ses chaînes
     * déclarées comme des combos à deux groupes.
     *
     * @param list<array{key: string, providers: list<string>, consumers: list<string>, ...}> $pairings
     */
    private function windowFor(
        RiftboundDeckComposition $composition,
        array $pairings,
    ): RiftboundAnalysisWindow {
        $combos = [];
        foreach ($pairings as $pairing) {
            // La route deck du rejeu n'a pas d'assemblage (⚖️ n°4 A de la task-233, 417.5) : la déclarer au KPI 6
            // publierait une probabilité de main pour une carte revenue à un rang que rien ne donne.
            if ($pairing['key'] === ReplayRoute::DECK) {
                continue;
            }

            $combos[] = [
                'name' => $pairing['key'],
                'groups' => [$pairing['providers'], $pairing['consumers']],
            ];
        }

        return RiftboundAnalysisWindow::fromParameters(array_replace(
            RiftboundDeckAnalyse::DEFAULT_PARAMETERS,
            [
                'mainDeckSize' => $composition->mainDeckSize,
                'runeDeckSize' => $composition->runeDeckSize,
                'runeSplit' => $composition->runeSplit,
                'combos' => $combos,
                // `cardsSeen()` vaut « la main plus une pioche par tour », donc le tour 0 est la
                // main d'ouverture SEULE — les quatre cartes que le mulligan juge, et la
                // population sur laquelle l'étape 10 a publié ses formes closes. Le tour 1 en
                // verrait cinq et répondrait à une autre question, ce qui est exactement la
                // confusion que le dossier nomme (`roadmap.md#etape-10-criteres` : « deux
                // populations, pas un désaccord »).
                'turns' => [self::OPENING_HAND_TURN, 1, 2],
            ],
        ));
    }

    /**
     * Les identifiants **corpus** des cartes du deck : la clef de l'index, et le seul pont entre
     * une liste en base et un artefact sur disque.
     *
     * @return list<string>
     */
    private function cardIdsOf(Deck $deck): array
    {
        $ids = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $originId = $deckCard->getCard()?->getOriginId();
            if ($originId !== null) {
                $ids[] = $originId;
            }
        }

        return $ids;
    }
}
