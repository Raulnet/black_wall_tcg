<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Ce qu'une chaîne **rend**, en unités comptables — pioches, défausses, coût écarté, exécutions
 * (étape 12).
 *
 * `ChainCeiling` répond *combien de fois* l'événement peut survenir ; celle-ci répond *ce que ça
 * produit*. `Traveling Merchant` se déclenche sur `move_completed` et fait une chose par
 * déclenchement : défausser 1, puis piocher 1. Trois mouvements rendent donc **3 pioches et 3
 * défausses** — le chiffre que le cadrage annonçait, et deux nombres, jamais un.
 *
 * **Deux colonnes, pas une soustraction.** Une défausse est ici un *coût* (`cost_gated`), et
 * l'écrire « rendement net : 0 » serait faux deux fois : une carte défaussée n'est pas une carte
 * piochée en moins, et elle atterrit dans une zone que d'autres cartes du même deck exploitent —
 * les 57 lecteurs de trash mesurés au cadrage. `gains` et `costs` restent donc séparés, et rien
 * dans cette classe n'offre le moyen de les additionner.
 *
 * **Aucun agrégat de natures différentes.** Les unités sont les identifiants du vocabulaire fermé
 * (`EffectDictionary` pour ce qui est joué, les `kind` de `CostNode` pour ce qui est payé), une
 * colonne chacun. Sommer `draw` et `kill` ne décrirait aucun deck : c'est le troisième interdit du
 * dossier, et la raison pour laquelle il n'existe pas de champ « total ».
 *
 * **Pas de Might.** L'[étape 8] a établi que le Might rendu par un modificateur dépend d'un plateau
 * et d'un choix. Un nœud `modifier` n'est donc jamais chiffré : il sort dans `unpriced`, nommé.
 *
 * **Ce qui n'est pas chiffrable ne vaut pas 1.** Un facteur inconnu — `for_each` (dépend du
 * plateau), un `repeat` borné par une condition et non par un compte, un montant `stat_ref` —
 * rend **tout son sous-arbre** non chiffré, et la raison est comptée dans `unpriced`. Remplacer
 * un facteur inconnu par 1 publierait un nombre qui n'est ni un plancher ni un plafond ; le
 * déclarer laisse le lecteur voir ce que le compte omet. C'est le même aveu que les deux sites
 * `SILENT_DISCARD` de `report-gaps` : une perte nommée, pas un trou.
 *
 * **Ce que le nombre reste.** Un plafond, comme tout ce que cette étape produit : les branches
 * conditionnelles et les modes d'un choix sont tous comptés, chacun dans sa colonne. Une carte qui
 * offre « pioche 1 **ou** tue 1 » sort à `draw 1` et `kill 1` — deux plafonds de colonnes exacts,
 * qu'aucune partie ne réalisera ensemble.
 */
final readonly class ChainYield
{
    /**
     * Les déterminants qui désignent **un** objet, et les seuls dont l'absence de compte se lit
     * comme 1 : `self` est la carte elle-même, `a` est « une » unité. `each`, `all` et `any`
     * dépendent du plateau et sortent non chiffrés — c'est le même refus que `for_each`.
     */
    private const SINGULAR_DETERMINERS = ['self', 'a'];

    /**
     * @param array<string, mixed> $artifact l'artefact CardAst de la carte **consommatrice** —
     *                                       celle dont une capacité déclenchée répond à
     *                                       l'événement
     * @param int                  $occurrences combien de fois l'événement survient, au plus :
     *                                          le plafond de `ChainCeiling`
     *
     * @return array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }
     */
    public function forTrigger(array $artifact, string $eventId, int $occurrences): array
    {
        // LES DEUX sections (schéma 2.151) : un écouteur d'Effect Text (136) est un écouteur.
        // `InteractionIndexBuilder` parcourt l'artefact en entier et voyait donc la section 136
        // sans qu'on la lui donne ; c'est ce rendement-ci, qui nomme `abilities`, qui restait en
        // arrière — et l'invariant « tout consommateur d'un événement est visible du rendement »
        // l'a dit tout de suite.
        $watchers = [
            ...$this->watchers($artifact['abilities'] ?? null, $eventId),
            ...$this->watchers($artifact['effectTextAbilities'] ?? null, $eventId),
        ];

        return $this->render(array_map(static fn (array $watcher): mixed => $watcher['effect'] ?? null, $watchers), $occurrences);
    }

    /**
     * <a id="rejeu"></a>
     * **Ce qu'une carte REJOUÉE refait par sa déclenchée d'entrée** — la route main du rejeu (task-233,
     * `ReplayRoute#trajectoire`) : rendue en main puis rejouée, elle est un nouvel objet (124) et ses seules capacités
     * qui repartent sont celles qui écoutent **sa propre** entrée (`card_played`, sujet `self`). Les écoutes de
     * l'entrée d'une AUTRE carte ne repartent pas pour elle, d'où ce filtre que `forTrigger()` n'a pas. Le Rules Text
     * seul : un Effect Text (136) écoute l'entrée de son porteur, pas celle de la carte.
     *
     * @param array<string, mixed> $artifact
     *
     * @return array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }
     */
    public function forOwnEntry(array $artifact, int $occurrences): array
    {
        $effects = [];
        foreach ($this->watchers($artifact['abilities'] ?? null, 'card_played') as $watcher) {
            foreach (TriggerListening::subjectsFor($watcher['trigger'] ?? null, 'card_played') as $subject) {
                if (($subject['object'] ?? null) === 'self') {
                    $effects[] = $watcher['effect'] ?? null;
                    break;
                }
            }
        }

        return $this->render($effects, $occurrences);
    }

    /**
     * **Ce qu'un sort refait quand on le rejoue** — son effet entier, exécuté une seconde fois (359.3.d) : la route
     * trash du rejeu (task-233). Les capacités `spell_effect` de l'artefact, rien d'autre.
     *
     * @param array<string, mixed> $artifact
     *
     * @return array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }
     */
    public function forSpell(array $artifact, int $occurrences): array
    {
        $effects = [];
        foreach (\is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (\is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect') {
                $effects[] = $ability['effect'] ?? null;
            }
        }

        return $this->render($effects, $occurrences);
    }

    /**
     * Le tally de quelques effets, à la hauteur d'un plafond — la forme commune des trois lectures publiques.
     *
     * @param list<mixed> $effects
     *
     * @return array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }
     */
    private function render(array $effects, int $occurrences): array
    {
        $tally = ['gains' => [], 'costs' => [], 'unpriced' => []];
        foreach ($effects as $effect) {
            $this->effect($effect, 1, $tally);
        }

        foreach (['gains', 'costs', 'unpriced'] as $column) {
            ksort($tally[$column]);
        }

        return [
            // **Combien de nœuds répondent à l'événement**, et non ce qu'ils rendent. Publié
            // parce qu'un rendement vide a deux causes opposées — une capacité qui ne rend rien
            // de comptable, ou une capacité que cette couche n'a pas vue — et que seul ce
            // nombre les sépare. Sans lui, le balayage de corpus devrait **redériver** la
            // règle de repérage pour se vérifier, c'est-à-dire refaire l'erreur qu'il traque.
            'watchers' => \count($effects),
            'occurrences' => $occurrences,
            'perOccurrence' => ['gains' => $tally['gains'], 'costs' => $tally['costs']],
            'total' => [
                'gains' => $this->scale($tally['gains'], $occurrences),
                'costs' => $this->scale($tally['costs'], $occurrences),
            ],
            'unpriced' => $tally['unpriced'],
        ];
    }

    /**
     * Les nœuds qui **surveillent** l'événement, où qu'ils soient dans l'artefact.
     *
     * Pas seulement les capacités déclenchées de premier niveau : `Noxian Emissary` porte la
     * sienne sous une capacité `static` conditionnée par `[Empowered]`, et un plafond compte
     * cette branche — c'est la règle du plafond, mot pour mot.
     *
     * **La règle est celle de `InteractionIndexBuilder::trigger()`, et elle doit le rester** :
     * l'index balaie tout l'artefact et déclare consommateur quiconque porte
     * `trigger.events`. Ne lire ici que le premier niveau faisait dire à l'index « cette carte
     * consomme `permanent_killed` » et à cette couche « elle ne rend rien » — deux dérivations
     * du même fait divergeant en silence, exactement le défaut que le plafond avait payé sur
     * les appariements « ≤0 ». Mesuré : 2 appariements du corpus, tous deux des `[Deathknell]`
     * sous `[Empowered]`.
     *
     * La descente **s'arrête sur une correspondance**, sans quoi une capacité déclenchée
     * imbriquée dans une autre serait comptée deux fois : une fois par ce balayage, une fois
     * par la descente de sa parente.
     *
     * @return list<array<string, mixed>>
     */
    private function watchers(mixed $node, string $eventId): array
    {
        if (!\is_array($node)) {
            return [];
        }

        // Les `alternatives` comprises (task-233) : la lecture de l'index, et elle seule (`TriggerListening`).
        if (\in_array($eventId, TriggerListening::events($node['trigger'] ?? null), true)) {
            /** @var array<string, mixed> $node */
            return [$node];
        }

        $found = [];
        foreach ($node as $value) {
            $found = [...$found, ...$this->watchers($value, $eventId)];
        }

        return $found;
    }

    /**
     * La descente est **structurelle**, jamais un balayage récursif de tout ce qui traîne : un
     * `walk()` générique compterait la cible d'un effet comme un effet.
     *
     * **Seules les formes que le corpus montre sous une capacité déclenchée sont traitées.** Le
     * reste sort par le `default`, nommé dans `unpriced` — deviner la descente d'un `kind`
     * qu'aucun test ne peut atteindre reviendrait à écrire du code non vérifié dans la couche
     * dont tout le propos est de dire ce qu'elle ne sait pas.
     *
     * Le `''` compte pour cette règle : un nœud sans `kind` est une surprise de structure et
     * doit se voir. C'est exactement ce qui est arrivé aux branches d'un `type_branch`, qui sont
     * des enveloppes `{cardTypeId, effect}` et non des effets — passées telles quelles, elles
     * étaient **silencieusement perdues**, et `Hwei, Brooding Painter` rendait deux unités au
     * lieu de quatre. Trouvé en lisant le résultat d'une carte réelle, pas par un test.
     *
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function effect(mixed $node, int $factor, array &$tally): void
    {
        if (!\is_array($node)) {
            return;
        }

        $kind = \is_string($node['kind'] ?? null) ? $node['kind'] : '';

        match ($kind) {
            'action' => $this->action($node, $factor, $tally),
            'cost_gated' => $this->costGated($node, $factor, $tally),
            'sequence' => $this->each($node['steps'] ?? [], $factor, $tally),
            // Les deux branches d'un conditionnel, les trois d'un branchement de type, tous les
            // modes d'un choix : un plafond de colonne compte chaque branche atteignable,
            // exactement comme le `ready` conditionnel que compte `ChainCeiling`. « Pioche 1 ou tue 1 »
            // sort à `draw 1` ET `kill 1` — deux plafonds exacts, jamais réalisés ensemble.
            'conditional' => $this->each([$node['then'] ?? null, $node['else'] ?? null], $factor, $tally),
            'choice' => $this->each($node['modes'] ?? [], $factor, $tally),
            'type_branch', 'domain_branch' => $this->branches($node, $factor, $tally),
            'optional', 'duration' => $this->effect($node['effect'] ?? null, $factor, $tally),
            'each_player_optional' => $this->effect($node['action'] ?? null, $factor, $tally),
            'delayed' => $this->effect($node['appliedEffect'] ?? null, $factor, $tally),
            'delayed_ability', 'triggered' => $this->nested($node, $factor, $tally),
            'repeat' => $this->repeat($node, $factor, $tally),
            // Le nœud dédié de la grammaire, compté sous le nom du dictionnaire. Cette classe
            // était le SEUL des trois lecteurs à faire la traduction, d'où `NodeEffect::ALIASES` :
            // elle comptait un token créé pendant que l'index n'en voyait aucun (14.2).
            'create_token' => $this->add($tally['gains'], NodeEffect::ALIASES['create_token'], $factor),
            // Un `for_each` multiplie par un compte de plateau, un `for_each_choice` par un
            // nombre de choix : ni l'un ni l'autre n'est lisible hors partie.
            'for_each', 'for_each_choice' => $this->add($tally['unpriced'], 'factor:' . $kind, 1),
            // Le Might et les mots-clés accordés — l'étape 8 a établi que la couche compte des
            // copies et jamais des points.
            'modifier' => $this->add($tally['unpriced'], 'modifier:' . $this->label($node, 'operation'), 1),
            // Une réduction « par correspondance » est un taux et non un nombre, et sa
            // `direction` peut valoir `increase` : la chiffrer en gain compterait une taxe
            // imposée à l'adversaire comme un cadeau fait à soi-même.
            'cost_modifier' => $this->add($tally['unpriced'], 'cost_modifier', 1),
            // Faire déclencher d'autres capacités rend ce que rendent CELLES-LÀ, et cette
            // couche ne les connaît pas : le compte serait faux dans les deux sens.
            'activate_triggers' => $this->add($tally['unpriced'], 'activate_triggers', 1),
            // Choisir une cible, nommer une carte, choisir un mot parmi deux : rien n'est rendu
            // par le nœud lui-même — ce qui en dépend est ailleurs dans la capacité. Une
            // exemption (« you don't kill a unit this way ») **retire** un effet, ce qu'un
            // plafond ignore par construction : il compte la branche où l'action a lieu.
            'choose', 'name_tag', 'choose_option', 'action_exemption' => null,
            default => $this->add($tally['unpriced'], 'node:' . $kind, 1),
        };
    }

    /**
     * Les branches d'un `type_branch` sont des enveloppes `{cardTypeId, effect}`.
     *
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function branches(array $node, int $factor, array &$tally): void
    {
        foreach (\is_array($node['branches'] ?? null) ? $node['branches'] : [] as $branch) {
            $this->effect(\is_array($branch) ? ($branch['effect'] ?? null) : null, $factor, $tally);
        }
    }

    /**
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function action(array $node, int $factor, array &$tally): void
    {
        $effectId = $node['effectId'] ?? null;
        if (!\is_string($effectId)) {
            return;
        }

        // Le Power et l'Energy ne sont pas la même monnaie — l'étape 11 s'est construite là-dessus,
        // et un `add_resource` qui perdrait laquelle serait un chiffre qu'on ne peut plus lire.
        $resource = $node['resource'] ?? null;
        $unit = $effectId . (\is_string($resource) ? ':' . $resource : '');

        $quantity = $this->quantity($node, $tally);
        if ($quantity !== null) {
            $this->add($tally['gains'], $unit, $factor * $quantity);
        }

        // « Jouer sans payer son coût » : un coût **écarté**, compté en écarts et jamais en
        // points. Les points seraient le coût imprimé d'une autre carte, et l'étape 11 a établi
        // que le coût imprimé n'est pas le coût payé.
        $waived = $node['ignoresCost'] ?? null;
        if (\is_string($waived)) {
            $this->add($tally['gains'], 'cost_waived:' . $waived, $factor);
        }

        $reduction = $node['costReduction'] ?? null;
        if ($reduction !== null) {
            $points = $this->constant($reduction);
            $points === null
                ? $this->add($tally['unpriced'], 'cost_reduction:' . $this->label($reduction, 'kind'), 1)
                : $this->add($tally['gains'], 'cost_reduction', $factor * $points);
        }
    }

    /**
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function costGated(array $node, int $factor, array &$tally): void
    {
        $costs = $node['cost'] ?? [];
        $costs = \is_array($costs) && array_is_list($costs) ? $costs : [$costs];
        foreach ($costs as $cost) {
            $this->cost($cost, $factor, $tally);
        }

        $this->each([$node['then'] ?? null, $node['else'] ?? null], $factor, $tally);
    }

    /**
     * Ce qu'une capacité **paie**. Le verbe est dans le `kind` du `CostNode` et non dans un
     * `effectId` — la distinction que l'index avait déjà payée, où l'ignorer
     * faisait perdre deux tiers des producteurs de `discard`.
     *
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function cost(mixed $cost, int $factor, array &$tally): void
    {
        if (!\is_array($cost) || !\is_string($cost['kind'] ?? null)) {
            return;
        }

        // Deux formes que le corpus ne met sous aucune capacité déclenchée aujourd'hui, et qui
        // sont donc nommées plutôt que traversées : un coût au choix est une liste de listes de
        // coûts, un coût non résolu est l'aveu de la grammaire elle-même.
        if (\in_array($cost['kind'], ['cost_choice', 'unresolved'], true)) {
            $this->add($tally['unpriced'], 'cost:' . $cost['kind'], 1);

            return;
        }

        $resource = $cost['resource'] ?? null;
        $unit = $cost['kind'] . (\is_string($resource) ? ':' . $resource : '');

        $quantity = $this->quantity($cost, $tally);
        if ($quantity !== null) {
            $this->add($tally['costs'], $unit, $factor * $quantity);
        }
    }

    /**
     * Un `repeat` compté par un nombre multiplie ; un `repeat` borné par une **condition**
     * (`until`, 2.146) n'a pas de compte, et son sous-arbre entier sort non chiffré.
     *
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function repeat(array $node, int $factor, array &$tally): void
    {
        $times = $this->constant($node['times'] ?? null);
        if ($times === null) {
            $this->add($tally['unpriced'], 'factor:repeat', 1);

            return;
        }

        $this->effect($node['effect'] ?? null, $factor * $times, $tally);
    }

    /**
     * Une capacité imbriquée — une capacité déclenchée retardée, ou une capacité qu'un effet
     * installe — rend ce que rend son effet : le décalage dans le temps ne change pas le compte.
     *
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function nested(array $node, int $factor, array &$tally): void
    {
        $ability = $node['ability'] ?? $node;
        $this->effect(\is_array($ability) ? ($ability['effect'] ?? null) : null, $factor, $tally);
    }

    /**
     * **Combien**, et `null` quand rien ne le dit — jamais 1 par défaut.
     *
     * Trois lectures, dans cet ordre : le montant s'il est constant, sinon le compte de la cible
     * s'il l'est, sinon 1 pour un objet unique désigné (`self`, `a`, ou aucune cible du tout —
     * « pioche » sans cible est une exécution). Tout le reste est un compte de plateau ou un
     * choix de joueur, et sort dans `unpriced` avec la raison.
     *
     * @param array<string, mixed>                                                              $node
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function quantity(array $node, array &$tally): ?int
    {
        if (($node['amount'] ?? null) !== null) {
            $amount = $this->constant($node['amount']);
            if ($amount === null) {
                $this->add($tally['unpriced'], 'amount:' . $this->label($node['amount'], 'kind'), 1);
            }

            return $amount;
        }

        $target = $node['target'] ?? null;
        if (!\is_array($target)) {
            return 1;
        }

        if (($target['quantity'] ?? null) !== null) {
            $quantity = $this->constant($target['quantity']);
            if ($quantity === null) {
                $this->add($tally['unpriced'], 'quantity:' . $this->label($target['quantity'], 'kind'), 1);
            }

            return $quantity;
        }

        $determiner = $this->label($target, 'determiner');
        if (\in_array($determiner, self::SINGULAR_DETERMINERS, true)) {
            return 1;
        }

        $this->add($tally['unpriced'], 'determiner:' . $determiner, 1);

        return null;
    }

    /** La valeur d'un `ValueNode` constant, et `null` pour toute autre forme. */
    private function constant(mixed $value): ?int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_array($value) && ($value['kind'] ?? null) === 'constant' && \is_int($value['amount'] ?? null)) {
            return $value['amount'];
        }

        return null;
    }

    /**
     * @param array{gains: array<string,int>, costs: array<string,int>, unpriced: array<string,int>} $tally
     */
    private function each(mixed $nodes, int $factor, array &$tally): void
    {
        foreach (\is_array($nodes) ? $nodes : [] as $node) {
            $this->effect($node, $factor, $tally);
        }
    }

    /** @param array<string, int> $column */
    private function add(array &$column, string $unit, int $count): void
    {
        $column[$unit] = ($column[$unit] ?? 0) + $count;
    }

    /**
     * @param array<string, int> $column
     *
     * @return array<string, int>
     */
    private function scale(array $column, int $factor): array
    {
        return array_map(static fn (int $count): int => $count * $factor, $column);
    }

    private function label(mixed $node, string $key): string
    {
        $value = \is_array($node) ? ($node[$key] ?? null) : null;

        return \is_string($value) ? $value : 'unknown';
    }
}
