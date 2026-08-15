<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;

/**
 * Le **budget de Power d'un deck, par domaine** : ce que sa liste consomme contre ce que son
 * rune deck et ses fournisseurs offrent.
 *
 * <a id="pourquoi-pas-une-arete"></a>
 * **Pourquoi un agrégat et jamais une arête de graphe** (arbitrage Raulnet, 2026-08-16, né de sa
 * relecture du graphe : « Fizz demande une rune Chaos et n'est pas relié au Seal »). Le
 * rattachement est réel — la 164.2.b fait d'une rune de base une source de 1 Power de son
 * domaine, et `Seal of Discord` en ajoute un de Chaos — mais **485 des 967 cartes du corpus
 * impriment un Power**. Relier chaque demandeur à chaque fournisseur ferait du nœud fournisseur
 * une étoile de plusieurs centaines d'arêtes, c'est-à-dire un dessin qui ne dit rien. La question
 * est vraie et se répond par des **totaux**, pas par des liens.
 *
 * <a id="frontiere-kpi"></a>
 * **La frontière avec les KPI de ressources, qui posent une question voisine et différente.**
 * Elle mérite d'être lue avant toute modification, parce que deux nombres de même nom y répondent
 * à deux questions :
 *
 * | | Ce qu'il répond | Unité |
 * |---|---|---|
 * | [KPI 15](../../document/deck-analyse/kpi-resources.md#kpi-15) `domainBalance` | quelle **part** du Power va à quelle couleur, contre la part de runes | des parts, et un écart |
 * | [KPI 17](../../document/deck-analyse/kpi-resources.md#kpi-17) `powerBalance` | à quelle vitesse le deck consume son plateau | un total, **sans domaine** |
 * | ce budget | **combien** de Power chaque domaine demande et offre | des totaux, par domaine |
 *
 * Aucun des trois ne se recalcule ici et aucun ne recalcule celui-ci. Deux différences sont
 * structurelles et se vérifient plutôt qu'elles ne se promettent :
 *
 * - **les bi-domaines ne sont PAS répartis.** Le KPI 15 compte le Power d'une carte bi-domaine
 *   sous **chacun** de ses domaines, ce que son propre dossier documente comme une lecture
 *   optimiste ([`kpi-resources.md#bi-domaines`](../../document/deck-analyse/kpi-resources.md#bi-domaines))
 *   — la donnée source ne distingue pas « l'un ou l'autre » de « un de chaque ». Ce panneau
 *   **refuse le choix** et les range dans `ambiguous`, ce que `CardCost::isRepresentable()` fait
 *   déjà côté moteur. Les deux chiffres divergent donc sur tout deck portant une telle carte, et
 *   c'est voulu : additionner sous deux domaines un Power qu'on ne paiera qu'une fois est
 *   exactement ce qu'un total ne doit pas faire ;
 * - **le KPI 17 est l'invariant qui les rattache.** `powerDemanded` y compte chaque carte **une
 *   fois**, donc la somme de toutes les lignes de `demand.printed` **plus** la ligne ambiguë lui
 *   est égale — un test le tient (`RiftboundDeckPowerBudgetTest`). C'est ce qui prouve que ce
 *   panneau ne perd ni ne double aucune carte, sans qu'il ait à relire le KPI.
 *
 * <a id="quatre-nombres-jamais-sommes"></a>
 * **Les quatre nombres ne se somment ni ne se soustraient JAMAIS**, et ce n'est pas de la prudence
 * — ils n'ont pas la même **récurrence**, ce qui a été trouvé en écrivant l'écran et vaut d'être
 * lu avant d'ajouter le moindre total :
 *
 * | Champ | Combien de fois on le paie / l'obtient |
 * |---|---|
 * | `demand.printed` | une fois par exemplaire joué |
 * | `demand.text` | à chaque activation de la capacité |
 * | `supply.runes` | une fois — recycler retire la rune du jeu (416.1.b) |
 * | `supply.providers` | à chaque activation, donc plusieurs fois par partie |
 *
 * Additionner une capacité réutilisable et une ressource à usage unique fabriquerait un nombre que
 * rien n'a mesuré ; les soustraire affirmerait une comparabilité que rien ne fonde. Ce dossier
 * n'admet un seuil que **mesuré** (`resources/deck-baseline/`), donc il n'y a ici ni total, ni
 * écart, ni ratio, ni couleur — quatre entiers et leur ligne d'aveu.
 *
 * <a id="seal-des-deux-cotes"></a>
 * **Une même carte peut être des deux côtés**, et le corpus en fait la règle plutôt que
 * l'exception : `Seal of Discord` coûte 1 Power Chaos **et** en ajoute 1. Les deux colonnes le
 * comptent chacune une fois, ce qui est exact — un fournisseur qu'il faut d'abord payer n'est pas
 * un fournisseur gratuit, et c'est précisément la lecture qu'un écart aurait effacée.
 *
 * <a id="population"></a>
 * **Une seule population pour les deux colonnes : le main deck.** C'est celle de tous les KPI de
 * cette couche (`RiftboundDeckComposition` : la pile que la 103.2.a rend tirable) et la seule qui
 * rende les deux colonnes comparables entre elles. Ce qu'elle écarte est **compté et nommé** dans
 * `outside` plutôt que tu : le Legend de `Kai'Sa Daughter of the Void` ajoute du Power sans
 * jamais être tiré, et le taire ferait lire une offre absente là où elle est permanente.
 *
 * <a id="ambigu"></a>
 * **`ambiguous` est une ligne d'aveu, jamais un reste.** Chaque motif y dit ce que la donnée ne
 * permet pas de trancher, et aucun n'est réparti sur une supposition :
 *
 * | Motif | Ce que la donnée ne dit pas |
 * |---|---|
 * | `multi_domain` | 41 cartes du corpus : `power: 1` avec deux domaines ne distingue pas « l'un ou l'autre » de « un de chaque » |
 * | `undeclared_domain` | un `add_resource` ou un coût de texte dont `domain` est `null` — le Power Universal de la 163.2.b et un domaine non écrit sont indistinguables |
 * | `uncountable_amount` | un montant que l'artefact ne rend pas constant (`chosen_amount`) — il n'y a pas de nombre à sommer |
 *
 * Les deux derniers sont la même ambiguïté que `.agent/roadmap.md` relève sur l'`alternateCost`
 * de `Death from Below` : `null` n'y sépare pas « n'importe quel domaine » d'un domaine non dit.
 */
final readonly class RiftboundDeckPowerBudget
{
    /** La ressource dont ce budget parle. L'Energy n'a pas de domaine (164.2.a), donc pas de ligne. */
    private const RESOURCE = 'power';

    /**
     * Le `kind` d'un nœud de COÛT. Un coût porte son verbe dans `kind` là où un effet le porte
     * dans `effectId` — la distinction que {@see \App\Plugin\Riftbound\Ast\Index\NodeEffect}
     * documente, et la confondre fait lire zéro coût de texte sur tout le corpus.
     */
    private const COST_NODE = 'resource';

    public function __construct(
        private RiftboundDeckCompositionBuilder $compositions,
        private RiftboundCardAstReader $asts,
    ) {
    }

    /**
     * Le budget de ce deck, composition et fenêtre construites ici.
     *
     * @return array<string, mixed>
     */
    public function of(Deck $deck): array
    {
        $composition = $this->compositions->build($deck);

        $window = RiftboundAnalysisWindow::fromParameters(array_replace(
            RiftboundDeckAnalyse::DEFAULT_PARAMETERS,
            [
                'mainDeckSize' => $composition->mainDeckSize,
                'runeDeckSize' => $composition->runeDeckSize,
                'runeSplit' => $composition->runeSplit,
            ],
        ));

        return $this->measure($composition, $window);
    }

    /**
     * Le même budget depuis une composition déjà construite — la forme pure, celle que les tests
     * exercent sans base de données.
     *
     * @return array{
     *     byDomain: list<array{
     *         domain: string,
     *         demand: array{printed: int, text: int},
     *         supply: array{runes: int, providers: int},
     *     }>,
     *     ambiguous: array{
     *         demand: list<array{reason: string, cards: int, copies: int, power: int}>,
     *         supply: list<array{reason: string, cards: int, copies: int, power: int}>,
     *     },
     *     outside: array{cards: int, copies: int},
     * }
     */
    public function measure(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $demand = $this->demand($composition, $window);
        $supply = $this->supply($composition, $window);

        $domains = array_unique([
            ...array_keys($demand['printed']),
            ...array_keys($demand['text']),
            ...array_keys($composition->runeSplit),
            ...array_keys($supply['providers']),
        ]);
        sort($domains);

        $rows = [];
        foreach ($domains as $domain) {
            $rows[] = [
                'domain' => $domain,
                'demand' => [
                    'printed' => $demand['printed'][$domain] ?? 0,
                    'text' => $demand['text'][$domain] ?? 0,
                ],
                'supply' => [
                    'runes' => (int) ($composition->runeSplit[$domain] ?? 0),
                    'providers' => $supply['providers'][$domain] ?? 0,
                ],
            ];
        }

        return [
            'byDomain' => $rows,
            'ambiguous' => [
                'demand' => $this->ambiguousRows($demand['ambiguous']),
                'supply' => $this->ambiguousRows($supply['ambiguous']),
            ],
            'outside' => $this->outside($composition),
        ];
    }

    /**
     * Ce que le main deck **consomme**, en deux sources qui ne se mélangent pas : le coût imprimé
     * de la carte et les coûts que son texte demande (Equip, capacités activées — les nœuds
     * `kind: resource` que l'index compte déjà comme demandeurs).
     *
     * @return array{
     *     printed: array<string, int>,
     *     text: array<string, int>,
     *     ambiguous: array<string, array<string, array{copies: int, power: int}>>,
     * }
     */
    private function demand(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $printed = [];
        $text = [];
        $ambiguous = [];

        foreach ($window->targetCards($composition) as $originId => $entry) {
            $card = $entry['card'];
            $copies = $entry['quantity'];
            $power = $card->getPower() ?? 0;
            $domains = $window->domainIds($card);

            // Un Power imprimé sous DEUX domaines ne dit pas comment il se répartit : la carte
            // entière part en aveu plutôt que d'être comptée deux fois (#ambigu).
            if ($power > 0 && \count($domains) === 1) {
                $printed[$domains[0]] = ($printed[$domains[0]] ?? 0) + $copies * $power;
            } elseif ($power > 0) {
                $this->admit($ambiguous, 'multi_domain', $originId, $copies, $copies * $power);
            }

            $this->textCosts($originId, $card, $copies, $text, $ambiguous);
        }

        return ['printed' => $printed, 'text' => $text, 'ambiguous' => $ambiguous];
    }

    /**
     * Les coûts de Power que le TEXTE d'une carte demande, lus dans son artefact.
     *
     * @param array<string, int>                                           $text
     * @param array<string, array<string, array{copies: int, power: int}>> $ambiguous
     */
    private function textCosts(
        string $originId,
        CardRiftbound $card,
        int $copies,
        array &$text,
        array &$ambiguous,
    ): void {
        foreach ($this->nodes($card, 'kind', self::COST_NODE) as $node) {
            if (($node['resource'] ?? null) !== self::RESOURCE) {
                continue;
            }

            $amount = $node['amount'] ?? null;
            $domain = $node['domain'] ?? null;

            if (!\is_int($amount)) {
                $this->admit($ambiguous, 'uncountable_amount', $originId, $copies, 0);
                continue;
            }

            if (!\is_string($domain)) {
                $this->admit($ambiguous, 'undeclared_domain', $originId, $copies, $copies * $amount);
                continue;
            }

            $text[$domain] = ($text[$domain] ?? 0) + $copies * $amount;
        }
    }

    /**
     * Ce que le main deck **offre** en plus de ses runes : les capacités `[Add]` qui produisent du
     * Power (429.2), avec les exemplaires que la liste en porte.
     *
     * @return array{
     *     providers: array<string, int>,
     *     ambiguous: array<string, array<string, array{copies: int, power: int}>>,
     * }
     */
    private function supply(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $providers = [];
        $ambiguous = [];

        foreach ($window->targetCards($composition) as $originId => $entry) {
            $copies = $entry['quantity'];

            foreach ($this->nodes($entry['card'], 'effectId', 'add_resource') as $node) {
                if (($node['resource'] ?? null) !== self::RESOURCE) {
                    continue;
                }

                $amount = $node['amount']['amount'] ?? null;
                $domain = $node['domain'] ?? null;

                if (($node['amount']['kind'] ?? null) !== 'constant' || !\is_int($amount)) {
                    $this->admit($ambiguous, 'uncountable_amount', $originId, $copies, 0);
                    continue;
                }

                if (!\is_string($domain)) {
                    $this->admit($ambiguous, 'undeclared_domain', $originId, $copies, $copies * $amount);
                    continue;
                }

                $providers[$domain] = ($providers[$domain] ?? 0) + $copies * $amount;
            }
        }

        return ['providers' => $providers, 'ambiguous' => $ambiguous];
    }

    /**
     * Les nœuds de l'artefact d'une carte dont `$key` vaut `$value`.
     *
     * Une carte sans artefact ne rend rien — la même réponse que
     * {@see RiftboundCardAstReader} donne partout ailleurs : le corpus et les artefacts
     * peuvent dériver, et un `null` n'est pas une erreur.
     *
     * @return list<array<string, mixed>>
     */
    private function nodes(CardRiftbound $card, string $key, string $value): array
    {
        $originId = $card->getOriginId();
        if ($originId === null) {
            return [];
        }

        $artifact = $this->asts->read($originId);
        if ($artifact === null) {
            return [];
        }

        $found = [];
        $this->walk($artifact, $key, $value, $found);

        return $found;
    }

    /**
     * @param array<string, mixed>       $node
     * @param list<array<string, mixed>> $found
     */
    private function walk(array $node, string $key, string $value, array &$found): void
    {
        if (($node[$key] ?? null) === $value) {
            $found[] = $node;
        }

        foreach ($node as $child) {
            if (\is_array($child)) {
                $this->walk($child, $key, $value, $found);
            }
        }
    }

    /**
     * Ce que la population écarte, **compté sans être réparti** (#population).
     *
     * @return array{cards: int, copies: int}
     */
    private function outside(RiftboundDeckComposition $composition): array
    {
        $cards = 0;
        $copies = 0;

        $piles = [$composition->battlefields, $composition->sideboardCards];
        foreach ([$composition->championLegend, $composition->chosenChampion] as $single) {
            if ($single !== null) {
                $piles[] = [['card' => $single, 'quantity' => 1]];
            }
        }

        foreach ($piles as $pile) {
            foreach ($pile as $entry) {
                if (!$this->carriesPower($entry['card'])) {
                    continue;
                }

                ++$cards;
                $copies += $entry['quantity'];
            }
        }

        return ['cards' => $cards, 'copies' => $copies];
    }

    /** Cette carte demande-t-elle ou offre-t-elle du Power, à quelque titre que ce soit ? */
    private function carriesPower(CardRiftbound $card): bool
    {
        if (($card->getPower() ?? 0) > 0) {
            return true;
        }

        $nodes = [
            ...$this->nodes($card, 'kind', self::COST_NODE),
            ...$this->nodes($card, 'effectId', 'add_resource'),
        ];

        foreach ($nodes as $node) {
            if (($node['resource'] ?? null) === self::RESOURCE) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ranger un aveu, **par carte et non par nœud**. Une carte dont deux capacités demandent un
     * Power de domaine non écrit est UNE carte ambiguë et non deux : ses exemplaires ne comptent
     * qu'une fois, son Power s'additionne.
     *
     * @param array<string, array<string, array{copies: int, power: int}>> $ambiguous
     */
    private function admit(
        array &$ambiguous,
        string $reason,
        string $cardId,
        int $copies,
        int $power,
    ): void {
        $ambiguous[$reason][$cardId] ??= ['copies' => $copies, 'power' => 0];
        $ambiguous[$reason][$cardId]['power'] += $power;
    }

    /**
     * @param array<string, array<string, array{copies: int, power: int}>> $ambiguous
     *
     * @return list<array{reason: string, cards: int, copies: int, power: int}>
     */
    private function ambiguousRows(array $ambiguous): array
    {
        ksort($ambiguous);

        $rows = [];
        foreach ($ambiguous as $reason => $byCard) {
            $rows[] = [
                'reason' => $reason,
                'cards' => \count($byCard),
                'copies' => array_sum(array_column($byCard, 'copies')),
                'power' => array_sum(array_column($byCard, 'power')),
            ];
        }

        return $rows;
    }
}
