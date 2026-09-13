<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Ce qu'un fournisseur produit, confronté à ce qu'un écouteur **restreint** — le lien PRATIQUE
 * derrière le lien nominal (14.1).
 *
 * <a id="le-grief"></a>
 * **Le grief que cette classe répare.** L'appariement de l'[étape 12](../../document/deck-analyse/roadmap.md#etape-12)
 * lie fournisseurs et écouteurs par la seule clef d'événement : deux cartes qui prononcent
 * `card_played` sont rangées ensemble, qu'elles se déclenchent l'une l'autre ou non. Le cas qui a
 * ouvert l'étape 14 est `event:card_played` sur `Zed Lex 1` — `Fizz, Trickster` rejoue un **sort**
 * depuis la corbeille, et les cinq écouteurs du deck attendent tous autre chose : quatre écoutent
 * *leur propre* entrée (`subject.object: self`, et ce sont des unités quand Fizz rejoue un sort),
 * le cinquième attend un **gear** adverse. La ligne disait « ces cartes partagent un événement » ;
 * l'écran laissait lire « ces cartes se déclenchent entre elles ».
 *
 * <a id="trois-issues"></a>
 * **Trois issues, et la troisième n'est pas un échec.**
 *
 * | Niveau | Ce qu'il affirme |
 * |---|---|
 * | `practical` | rien dans les deux artefacts n'interdit que ce fournisseur déclenche cet écouteur |
 * | `nominal` | une restriction **démontre** que non — c'est une affirmation, pas un doute |
 * | `indeterminate` | l'artefact dit qu'une restriction existe **sans la représenter** (`unrecorded`) |
 *
 * L'asymétrie est voulue et c'est la doctrine de toute cette couche : elle rend des **plafonds**
 * (`ChainCeiling`, `maxUses`, le plancher de coût), donc l'absence d'obstacle vaut « atteignable »
 * et jamais « certain ». `practical` ne promet donc pas qu'on tirera les deux cartes, qu'on pourra
 * les payer, ni que le plateau s'y prêtera — il dit que la restriction ne s'y oppose pas. Seul
 * `nominal` est une **démonstration**, et c'est pour ça qu'il ne se prononce que sur des
 * restrictions écrites des deux côtés.
 *
 * <a id="unrecorded"></a>
 * **`unrecorded` est une réponse honnête et surtout pas un défaut à masquer.** La task-04 a rendu
 * `TriggerNode.subject` **requis** (schéma 2.150) précisément pour qu'une absence explicite de
 * restriction (`any`) cesse d'être indistinguable d'une restriction que personne n'a enregistrée
 * (`unrecorded`) — et les 93 clauses restantes sont tarifées dans `report-gaps`. Traiter
 * `unrecorded` comme `any` rendrait « pratique » un lien que le corpus ne sait pas juger, ce qui
 * est exactement l'erreur que 14.1 corrige, une couche plus bas. `Vex, Apathetic` (« *when an
 * opponent plays a unit while I'm at a battlefield* ») est le cas du corpus : sa localité est
 * `unrecorded`, donc son lien à Fizz reste indéterminé au lieu d'être compté pratique.
 *
 * <a id="une-derivation"></a>
 * **Le repérage des nœuds du fournisseur n'est pas refait ici** : `ChainCeiling::producingNodes()`
 * le rend, parce que « qu'est-ce qui produit cet événement ? » doit avoir **une** réponse dans ce
 * dossier. L'étape 12 a payé deux fois pour l'apprendre.
 *
 * <a id="pas-de-score"></a>
 * **Aucun score, aucune somme.** Un niveau est une étiquette d'un vocabulaire fermé à trois
 * valeurs ; il n'y a pas de champ scalaire où un poids pourrait se loger, et les niveaux de
 * plusieurs paires ne se moyennent pas — ils se résument par le plus fort, ce qui est une lecture
 * et non une note.
 */
final readonly class ChainLink
{
    /** Rien dans les deux artefacts n'interdit ce déclenchement. */
    public const PRACTICAL = 'practical';

    /** Une restriction écrite démontre que ce fournisseur ne déclenche pas cet écouteur. */
    public const NOMINAL = 'nominal';

    /**
     * Une restriction existe et **cette comparaison ne la tranche pas** — soit l'artefact ne la
     * représente pas (`unrecorded`), soit il la représente et la trancher demanderait un plateau
     * (`#restreint-mais-inconfrontable`, depuis les schémas 2.155/2.156).
     */
    public const INDETERMINATE = 'indeterminate';

    /**
     * Du plus faible au plus fort — l'ordre dans lequel une paire l'emporte sur une autre quand on
     * résume un appariement entier.
     *
     * `practical` domine parce qu'**une** paire qui se déclenche suffit à faire de l'appariement
     * une chaîne réelle ; `indeterminate` passe devant `nominal` parce qu'un doute n'est pas une
     * réfutation, et l'inverse ferait passer pour démontré ce qui n'est qu'inconnu.
     *
     * @var list<string>
     */
    public const LEVELS = [self::NOMINAL, self::INDETERMINATE, self::PRACTICAL];

    /** La section `abilities` de l'artefact — le Rules Text, où « *I* » est la carte elle-même. */
    private const RULES_TEXT = 'rules_text';

    /** La section `effectTextAbilities` (136) — où « *I* » est le PORTEUR (`#je-nest-pas-la-meme-carte`). */
    private const EFFECT_TEXT = 'effect_text';

    public function __construct(
        private ChainCeiling $ceiling,
        private CardTypes $cardTypes,
    ) {
    }

    /**
     * Le niveau de lien entre un fournisseur et un écouteur, pour un événement donné.
     *
     * @param array<string, mixed> $provider l'artefact de la carte qui fait survenir l'événement
     * @param array<string, mixed> $consumer l'artefact de la carte qui l'écoute
     */
    public function between(
        array $provider,
        string $providerId,
        array $consumer,
        string $consumerId,
        string $eventId,
    ): string {
        $produced = $this->ceiling->producingNodes($provider, $eventId);
        $subjects = $this->subjects($consumer, $eventId);

        // L'index a rangé ces deux cartes aux deux bouts d'une clef ; si l'une des deux moitiés
        // est introuvable ici, c'est un désaccord entre deux lectures, pas une incompatibilité —
        // et le dire « indéterminé » est la seule réponse qui ne mente pas.
        if ($produced === [] || $subjects === []) {
            return self::INDETERMINATE;
        }

        // 136.2.d / 718.3 — « *I* » ne désigne pas la même carte dans les deux sections
        // (`#je-nest-pas-la-meme-carte`). Les deux jeux de types sont calculés une fois, et le
        // sujet dit lequel le concerne.
        $own = $this->cardTypes->of($consumerId);
        $bearer = $this->bearerTypes($consumer);

        // Ce que le fournisseur EST — la même lecture que celle faite de l'écouteur juste
        // au-dessus, et la seule qui puisse répondre quand le nœud agit sur lui-même
        // (`#le-determinant`). Un identifiant que le corpus ne connaît pas rend `[]`, donc un
        // aveu et jamais un type supposé ({@see CardTypes}).
        $providerTypes = $this->cardTypes->of($providerId);

        $best = self::NOMINAL;
        foreach ($subjects as $entry) {
            $types = $entry['section'] === self::EFFECT_TEXT ? $bearer : $own;

            foreach ($produced as $node) {
                $pair = $this->confront(
                    $entry['subject'],
                    $node,
                    $types,
                    $providerTypes,
                    $entry['section'] === self::RULES_TEXT && $providerId !== $consumerId,
                );

                $best = $this->strongest($best, $pair);
            }
        }

        return $best;
    }

    /**
     * **818.1.b.2 — les types que le porteur d'un Effect Text peut avoir.**
     *
     * ```
     * 818.1.b.2. The chosen Unit will become the Top-Most Card for the Attach action.
     * 818.1.c.2. Equip is functionally short for "[Cost]: Attach this gear to a unit you control."
     * ```
     *
     * <a id="qui-porte"></a>
     * La réponse est lue sur la carte elle-même et jamais devinée : c'est le filtre `attachTo` de
     * sa capacité `[Equip]`, que les quarante Equipment du corpus portent **à l'identique**
     * (`cardTypeIds: ["unit"]`). Une carte sans `[Equip]` rend `[]`, et `[]` ne démontre rien —
     * `onItself()` répond alors `practical`, ce qui est la bonne réponse : on ne sait pas à quoi
     * elle serait attachée, donc on ne peut rien réfuter.
     *
     * **Ce n'est pas la 434 en général**, et c'est délibéré : la 434 attache n'importe quelle carte
     * à n'importe quelle autre, donc rien ne bornerait le porteur. Ce qui borne ici est le mot-clef
     * qui met la carte en jeu attachée, et il est écrit dans l'artefact.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<string>
     */
    private function bearerTypes(array $artifact): array
    {
        $abilities = \is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!\is_array($ability) || ($ability['fromKeywordId'] ?? null) !== 'equip') {
                continue;
            }

            $types = $this->filterTypes($ability['effect']['attachTo']['filter'] ?? null);

            if ($types !== []) {
                return $types;
            }
        }

        return [];
    }

    /** Le plus fort de deux niveaux — jamais une moyenne. */
    public function strongest(string $left, string $right): string
    {
        return array_search($right, self::LEVELS, true) > array_search($left, self::LEVELS, true)
            ? $right
            : $left;
    }

    /**
     * Une restriction d'écouteur contre un nœud de fournisseur.
     *
     * @param array<string, mixed> $subject       le `TriggerNode.subject` de l'écouteur (schéma 2.150)
     * @param array<string, mixed> $node          le nœud du fournisseur qui produit l'événement
     * @param list<string>         $types         les types imprimés de l'écouteur
     * @param list<string>         $providerTypes les types imprimés du fournisseur
     * @param bool                 $twoCards      l'écouteur dit « *moi* » d'une carte que le
     *                                            fournisseur n'est pas (383.4.a lue au Rules Text)
     */
    private function confront(
        array $subject,
        array $node,
        array $types,
        array $providerTypes,
        bool $twoCards,
    ): string {
        // Le corpus DIT qu'une restriction existe sans la porter : ni `any` ni une démonstration.
        if (($subject['object'] ?? 'unrecorded') === 'unrecorded'
            || ($subject['location'] ?? 'unrecorded') === 'unrecorded') {
            return self::INDETERMINATE;
        }

        // <a id="restreint-mais-inconfrontable"></a>
        // **UNE RESTRICTION ÉCRITE QUE CETTE COMPARAISON NE SAIT PAS TRANCHER RESTE UN DOUTE**, et
        // c'est ce qui empêche la task-71 de transformer des `indeterminate` en `practical` sans
        // rien démontrer. Deux formes depuis les schémas 2.155 et 2.156 :
        //
        // - une CIRCONSTANCE (`restrictions[]`) — « *on an opponent's turn* », « *in combat* » : ce
        //   sont des faits de PARTIE, et cette comparaison ne connaît que deux artefacts ;
        // - un LIEU nommé (`battlefield`, `other_battlefield`) — savoir si le fournisseur peut
        //   faire survenir l'événement À un Battlefield demande un plateau, pas un artefact.
        //
        // Les deux répondent `indeterminate` et non `practical`, parce que `practical` affirme
        // « rien ne l'interdit » : l'affirmer d'une restriction qu'on n'a pas lue serait exactement
        // l'inverse de ce que ce niveau existe pour dire. La grammaire les ENREGISTRE désormais
        // (c'est le gain de la task-71) ; les CONFRONTER est un autre travail, et il demande le
        // moteur de partie plutôt que l'index.
        if (($subject['restrictions'] ?? []) !== []
            || \in_array($subject['location'] ?? null, ['battlefield', 'other_battlefield'], true)) {
            return self::INDETERMINATE;
        }

        $itself = $this->actsOnItself($node);
        $producedTypes = $itself ? $providerTypes : $this->filterTypes($node['target']['filter'] ?? null);
        $producedSide = $itself ? 'friendly' : $this->controller($node['target']['filter'] ?? null);

        if ($subject['object'] === 'any') {
            return self::PRACTICAL;
        }

        if ($subject['object'] === 'self') {
            // <a id="le-determinant"></a>
            // **Un nœud qui n'agit que sur LUI-MÊME ne fait rien arriver à personne d'autre**, et
            // c'est une démonstration au sens de `#trois-issues` : la 383.4.a fait dire « *moi* »
            // à l'écouteur de sa propre carte, or le déterminant `self` dit que l'objet touché est
            // le fournisseur. Deux cartes distinctes, donc jamais la même — `Poro Snax` (coût
            // `kill` de soi) ne déclenche ni `Scuttle Crab` ni `Sprite Fountain`, ce que le seul
            // couple (type, côté) laissait passer parce que le filtre du nœud est **vide**.
            //
            // La règle ne vaut qu'au **Rules Text** : dans un Effect Text (136.2.d), « *moi* » est
            // le PORTEUR et non la carte qui écoute (`#je-nest-pas-la-meme-carte`), donc le
            // fournisseur pourrait être ce porteur — la comparaison de types répond alors, et elle
            // seule. Un déterminant **absent** ne réfute rien : c'est la doctrine d'`onFiltered()`,
            // un côté muet est une largeur et pas une contradiction.
            if ($itself && $twoCards) {
                return self::NOMINAL;
            }

            return $this->onItself($producedTypes, $producedSide, $types);
        }

        return $this->onFiltered($subject, $producedTypes, $producedSide);
    }

    /**
     * **Ce nœud agit-il sur la carte qui le porte ?** — le déterminant `self` d'une cible, que
     * {@see ChainYield} lit déjà pour compter un objet unique.
     *
     * Sa conséquence est lue aux DEUX bouts de `confront()` : un écouteur qui dit « *moi* »
     * (383.4.a) n'est jamais cet objet-là quand les deux cartes diffèrent, et un écouteur
     * **filtré** ne part que si le fournisseur lui-même satisfait le filtre — d'où les types
     * imprimés du fournisseur en guise de types produits, et `friendly` en guise de côté : l'objet
     * touché est la carte du fournisseur, sous le contrôle du joueur qui la joue.
     *
     * **LE DÉTERMINANT NE SUFFIT PAS, ET C'EST UN TEST QUI L'A DIT** : `self` se lit « *ce* », et
     * c'est la `reference` qui nomme QUOI. `Temporal Breach` écrit `determiner: self` avec
     * `reference.role: target_binding` — « *puis joue-**la*** », l'unité qu'on vient de bannir, qui
     * n'est pas la carte source. Seul `role: self` dit « *moi* » (383.4.a), donc c'est lui qu'on
     * exige : démontrer sur le seul déterminant aurait rendu `nominal` un lien réel.
     *
     * @param array<string, mixed> $node
     */
    private function actsOnItself(array $node): bool
    {
        $target = $node['target'] ?? null;
        if (!\is_array($target) || ($target['determiner'] ?? null) !== 'self') {
            return false;
        }

        $reference = $target['reference'] ?? null;

        return \is_array($reference) && ($reference['role'] ?? null) === 'self';
    }

    /**
     * « Quand **je** … » — l'événement doit survenir *sur l'écouteur lui-même* (383.4.a).
     *
     * Le fournisseur ne le déclenche donc que s'il peut produire l'événement sur CETTE carte, et
     * deux restrictions écrites suffisent à démontrer que non :
     *
     * - **le côté** : un nœud qui ne vise que l'adversaire (`controller: enemy`) ne touchera jamais
     *   une carte de cette liste-ci — c'est la moitié « les unités/gears *adverses* » du grief ;
     * - **le type** : `Fizz, Trickster` rejoue un sort, `Tideturner` est une unité. Aucun rejeu de
     *   sort ne joue une unité, donc le lien est vide, et c'est cette ligne qui vide quatre des
     *   cinq écouteurs de la chaîne qui a ouvert l'étape.
     *
     * Sans l'une ou l'autre, on ne démontre rien : le nœud peut produire n'importe quoi, donc
     * peut-être bien cette carte — un plafond répond « atteignable ».
     *
     * @param list<string> $producedTypes
     * @param list<string> $types
     */
    private function onItself(array $producedTypes, ?string $producedSide, array $types): string
    {
        if ($producedSide === 'enemy') {
            return self::NOMINAL;
        }

        if ($producedTypes !== [] && $types !== [] && array_intersect($producedTypes, $types) === []) {
            return self::NOMINAL;
        }

        return self::PRACTICAL;
    }

    /**
     * « Quand une carte *qui …* » — deux restrictions face à face.
     *
     * On ne conclut à l'incompatibilité que si les deux côtés déclarent la même dimension et
     * qu'elles sont disjointes. Un côté muet ne réfute rien : c'est une largeur, pas une
     * contradiction.
     *
     * @param array<string, mixed> $subject
     * @param list<string>         $producedTypes
     */
    private function onFiltered(array $subject, array $producedTypes, ?string $producedSide): string
    {
        $filter = $subject['filter']['filter'] ?? null;
        $wantedTypes = $this->filterTypes($filter);
        $wantedSide = $this->controller($filter);

        if ($wantedTypes !== [] && $producedTypes !== []
            && array_intersect($wantedTypes, $producedTypes) === []) {
            return self::NOMINAL;
        }

        if ($wantedSide !== null && $producedSide !== null && $wantedSide !== $producedSide) {
            return self::NOMINAL;
        }

        return self::PRACTICAL;
    }

    /**
     * @return list<string>
     */
    private function filterTypes(mixed $filter): array
    {
        $ids = \is_array($filter) ? ($filter['cardTypeIds'] ?? null) : null;

        return \is_array($ids) ? array_values(array_filter($ids, is_string(...))) : [];
    }

    private function controller(mixed $filter): ?string
    {
        $controller = \is_array($filter) ? ($filter['controller'] ?? null) : null;

        return \is_string($controller) ? $controller : null;
    }

    /**
     * Les restrictions que cette carte pose sur cet événement — une par capacité qui l'écoute,
     * **avec la section d'où elle vient**.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array{subject: array<string, mixed>, section: string}>
     */
    private function subjects(array $artifact, string $eventId): array
    {
        $subjects = [];

        // Les DEUX listes de l'artefact, nommées et parcourues séparément — c'est ce qui donne à
        // chaque sujet sa **section**, et un `abilityIndex` seul avait déjà cessé d'être une
        // adresse au moment où la 2.151 a séparé les deux (`DiagnosticNode::$section`, task-20).
        // Le parcours partait de la RACINE avant la task-30 : il voyait donc les deux listes, sans
        // savoir laquelle. Mesuré au passage : aucun sujet du corpus ne vit ailleurs que dans ces
        // deux listes, donc ce resserrage n'en perd aucun.
        foreach ([self::RULES_TEXT => 'abilities', self::EFFECT_TEXT => 'effectTextAbilities'] as $section => $key) {
            $list = \is_array($artifact[$key] ?? null) ? $artifact[$key] : [];

            foreach ($this->walk($list) as $node) {
                $trigger = $node['trigger'] ?? null;
                if (!\is_array($trigger) || !\is_array($trigger['events'] ?? null)) {
                    continue;
                }

                if (!\in_array($eventId, $trigger['events'], true)) {
                    continue;
                }

                if (\is_array($trigger['subject'] ?? null)) {
                    $subjects[] = ['subject' => $trigger['subject'], 'section' => $section];
                }
            }
        }

        return $subjects;
    }

    /**
     * @param array<mixed> $node
     *
     * @return \Generator<array<string, mixed>>
     */
    private function walk(array $node): \Generator
    {
        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->walk($value);
            }
        }
    }
}
