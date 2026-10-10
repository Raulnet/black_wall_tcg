<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\AdditionalCost;

/**
 * **Ce qu'un siège peut faire de CETTE carte — `gestures`, par carte décrite (⚖️ n°2 de la
 * task-32, option A, Raulnet 2026-08-25).**
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi un champ de plus, alors que `legalActions` a été retiré
 *
 * Le front ne dérive aucune légalité et compose lui-même l'identifiant qu'il envoie
 * (`src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md#plus-de-legalactions`). Ça suffit à un **glissé** : on prend une carte, on la
 * pose sur une case, et l'identifiant se compose de ce qu'on dessine déjà — une instance et une
 * Location. Ça ne suffit pas à un **menu**, qui doit *énumérer* : lister « Activer », « Jouer à la
 * Base », « Déplacer vers Battlefield 2 » sans savoir lesquels le serveur offre ferait lire un
 * `422` à chaque entrée qu'on n'a pas su griser.
 *
 * `gestures` répond à cette question-là et à aucune autre. Ce n'est **pas** le retour de
 * `legalActions` sous un autre nom, et trois choses l'en distinguent :
 *
 * - **aucun identifiant composé n'est servi.** Une entrée porte le `kind` du geste et ce qu'il faut
 *   pour le composer (`destination`, `abilityIndex`), jamais son `id`. Le navigateur compose comme
 *   il compose déjà `play:`, `move:` et `add:` — c'est le précédent exact de la 7a, dont les
 *   candidates ne portent pas d'`id` non plus (`.agent/routing.md`) ;
 * - **c'est une PROJECTION de la même offre**, calculée une fois par requête depuis la liste que
 *   `POST /action` vérifie. Il n'y a donc pas deux énumérations à tenir d'accord — la garde est
 *   structurelle, pas verbale ;
 * - **elle est par CARTE et non globale.** Une liste globale d'actions se lit « voici tout ce qui
 *   est ouvert » ; celle-ci répond à « que puis-je faire de cette carte-ci », qui est exactement la
 *   question qu'un clic droit pose.
 *
 * <a id="unavailable"></a>
 * ## `unavailable` — et pourquoi ce n'est pas une seconde forme d'`unplayable`
 *
 * Une entrée porte `unavailable: null` quand le moteur l'offre, et le verdict d'`UnplayableHandCard`
 * sinon — `{layer, reason, rule, detail}`, **la forme exacte** que la main sert déjà, parce que
 * c'est le même producteur. Deux formes pour un même verdict seraient deux vocabulaires à tenir
 * d'accord, et le client **imprime l'identifiant** sans le traduire : il doit tomber sur le même mot
 * que `riftbound:effects:coverage` (`.agent/routing.md`).
 *
 * <a id="jamais-un-verdict-invente"></a>
 * ## Un geste sans verdict est ABSENT, jamais servi avec une raison inventée
 *
 * C'est la borne de ce service, et elle est plus importante que ce qu'il contient. Un geste figure
 * ici pour l'une de deux raisons seulement : **le moteur l'offre** (`unavailable: null`), ou **le
 * moteur a produit un verdict** qui dit pourquoi il ne l'offre pas. Il n'existe aujourd'hui de
 * verdicts que pour les cartes de main et le Chosen Champion (`RiftboundPlayableCards::verdicts()`,
 * quatre couches) ; une rune hors de la Main Phase, une unité hors de sa fenêtre de Move n'en ont
 * aucun, donc leur geste **n'apparaît pas** au lieu d'apparaître grisé sous un motif fabriqué.
 *
 * Un menu qui listerait « Recycler » grisé sans savoir pourquoi dirait quelque chose que personne
 * n'a mesuré, ce que ce dépôt refuse partout ailleurs (`.agent/plan-de-deck.md`, « aucun seuil
 * choisi »). Le jour où les unités du Board auront leur `unplayable` — la remontée que
 * `.agent/plateau.md` nomme depuis la tranche 6 —, ces gestes-là gagneront leur verdict ici sans
 * qu'une ligne de forme change.
 *
 * <a id="deux-questions-hors-offre"></a>
 * ## Les DEUX gestes que ce service ne porte pas, et où le navigateur les lit
 *
 * `target` (355.8) figure ici parce que l'offre le porte. **`choice` (423.1.a) n'y figure pas**, et
 * l'asymétrie n'est pas la nôtre : c'est celle du moteur. Les candidates d'une défausse sont la
 * **main** du choisissant (108.7), donc elles voyagent par `awaiting.detail`, **masquées par siège**,
 * et jamais par une offre que les deux sièges liraient. Le menu lit donc cette entrée-là où le
 * serveur la sert réellement, comme `discard.js` le fait déjà — deux sources parce qu'il y a deux
 * masquages, et non par commodité.
 *
 * @see RiftboundSessionProjection::project() pour le seul appelant, et `#un-seul-poseur`
 */
final readonly class RiftboundSeatGestures
{
    /**
     * <a id="vocabulaire"></a>
     * **Le vocabulaire fermé des gestes, dérivé du VERBE de l'identifiant.**
     *
     * La clef est le préfixe que `RiftboundTurnActions` compose, la valeur le `kind` servi. Deux
     * choses la rendent sûre : elle se lit dans le **sens de l'émission** (un identifiant existe
     * déjà, on le nomme), et un identifiant porteur d'`instanceId` dont le verbe n'y figure pas
     * **lève** — un `default` silencieux ferait disparaître un geste d'un menu sans que rien ne le
     * dise, ce qui est exactement le défaut qu'un menu existe pour éviter.
     *
     * <a id="le-geste-de-cacher"></a>
     * `hide:` est un geste de CARTE comme `play:` : il porte l'instance et sa `destination`
     * (`battlefield:{n}`), que le navigateur compose au glissé vers la case Hidden ou au menu. Ce
     * n'est pas un `play` (811.1.c.1, « *Hide is not a subset of Play* ») et il ne se range donc
     * pas sous son `kind`.
     *
     * `add:` se décline en quatre parce que la 164.2 en compte deux et que leurs annulations en
     * sont deux autres (`AddAbilities` `#undo`) : « épuiser » et « redresser » ne sont pas le même
     * mot à l'écran, et les confondre ferait proposer une action pour son contraire.
     */
    private const KINDS = [
        'play' => 'play',
        'move' => 'move',
        'activate' => 'activate',
        'unplay' => 'unplay',
        'target' => 'target',
        // 422 / 811.1.b (task-174) — CACHER une carte de main ou de Champion Zone à un Battlefield
        // contrôlé. L'offre en porte un par couple (carte, lieu) depuis la task-134, et son absence
        // d'ici faisait LEVER la projection dès qu'un siège humain pouvait cacher : aucun siège CPU
        // ne cache (ADR 0065), donc aucune partie mesurée ne l'avait jamais traversée
        // (`#le-geste-de-cacher`).
        'hide' => 'hide',
        'add:exhaust' => 'exhaust',
        'add:ready' => 'ready',
        'add:recycle' => 'recycle',
        'add:takeback' => 'takeback',
        // 383.3.a / 420.3 (task-178) — payer le coût de base d'une capacité qui JOUE sa source : la
        // seule réponse sans objet qui soit aussi un geste de carte (`#payer-cest-jouer`).
        'basecost:pay' => 'basecost',
    ];

    /**
     * **La table `instanceId => gestes`, dans la forme que la projection posera.**
     *
     * L'ordre des entrées d'une carte est celui de l'offre, et il est **stable** : `RiftboundTurnActions`
     * range `pass` en tête puis les gestes de plateau, les gestes de main en queue. Un menu dont
     * les entrées changeraient de place d'un état à l'autre ferait cliquer à côté, donc l'ordre
     * n'est ni trié ni recomposé ici.
     *
     * @param list<array<string, mixed>>                 $offeredActions l'offre du moteur pour ce siège, telle que `POST /action` la vérifie
     * @param array<string, array<string, mixed>>        $blocks         les verdicts par instance (`RiftboundSessionProjection::handBlocks()`)
     * @param list<RiftboundActivation>                  $restricted     377.2.b — les activations que SEULE leur condition d'usage retire (`#restriction`)
     * @param list<string>                               $restrictedMoves 144 — les unités que SEULE leur restriction empêche de bouger (task-177)
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function of(array $offeredActions, array $blocks, array $restricted = [], array $restrictedMoves = []): array
    {
        $gestures = [];

        foreach ($offeredActions as $action) {
            $instanceId = $action['instanceId'] ?? null;
            if (!is_string($instanceId)) {
                // `pass` (305), `chain:pass_priority` (339), `showdown:pass_focus` (347.2) et les
                // `declared:` de la 117 : des gestes de PARTIE et non de carte. Ils n'ont pas
                // d'instance parce qu'ils n'en visent aucune, et le bouton unique les porte déjà
                // (`.agent/plateau.md`, les trois verbes).
                continue;
            }

            $gestures[$instanceId][] = $this->offered($action);
        }

        foreach ($blocks as $instanceId => $verdict) {
            if ($this->carries($gestures[$instanceId] ?? [], 'play')) {
                // Le moteur l'offre : le verdict porte sur un AUTRE moment (une Location refusée,
                // une fenêtre passée) et le servir ici ferait lire « refusé » à côté de « offert »
                // sur la même carte.
                continue;
            }

            $gestures[$instanceId][] = [
                'kind' => 'play',
                // 353 — la règle du geste et non celle du refus, que `unavailable.rule` porte déjà.
                // Les deux diffèrent presque toujours : « ce que ce clic ferait » et « ce qui
                // l'interdit » sont deux questions, et le menu les affiche à deux endroits.
                'rule' => '353',
                'unavailable' => $verdict,
            ];
        }

        foreach ($restricted as $activation) {
            $gestures[$activation->instanceId][] = $this->restrictedActivation($activation);
        }

        // 144 (task-177) — le troisième producteur de verdict, et le premier qui grise un DÉPLACEMENT :
        // l'entrée « Déplacer » dit pourquoi elle est fermée (`StandardMove` `#grisee-par-sa-restriction`).
        foreach ($restrictedMoves as $instanceId) {
            $gestures[$instanceId][] = [
                'kind' => self::KINDS['move'],
                'rule' => '144',
                'unavailable' => UnplayableHandCard::because($instanceId, UnplayableReason::MoveForbidden)->describe(),
            ];
        }

        return $gestures;
    }

    /**
     * Une activation **grisée** par sa condition d'usage (377.2.b) — voir `#restriction`.
     *
     * <a id="restriction"></a>
     * ## Le second producteur de verdict de ce service, et le premier hors de la main
     *
     * `#jamais-un-verdict-invente` pose la borne : un geste figure ici quand le moteur l'offre, ou
     * quand le moteur a produit un **verdict**. Jusqu'ici il n'existait de verdicts que pour la
     * main et le Chosen Champion, donc une activation absente de l'offre l'était **en silence** —
     * ce qui était exact tant que rien ne distinguait « pas offerte » de « refusée pour une raison
     * qu'un joueur ne peut pas lire sur le plateau ».
     *
     * La 377.2.b a créé cette distinction : « *Play only if not Empowered* » (827.1.c.1) n'est
     * imprimé nulle part — le mot-clef le **déplie**, et deux cartes du corpus abrègent même leur
     * rappel. Un menu qui n'en dirait rien laisserait un joueur chercher pourquoi son `[Empower]` a
     * disparu entre deux rafraîchissements.
     *
     * **`RiftboundActivations::restrictedOn()` garantit que la restriction est le SEUL obstacle** :
     * une capacité impayable et restreinte n'y figure pas, donc le motif servi n'en cache jamais un
     * autre. La règle du geste reste **377** — ce que ce clic ferait — et `unavailable.rule` porte
     * celle du refus, comme pour `play:`.
     *
     * @return array<string, mixed>
     */
    private function restrictedActivation(RiftboundActivation $activation): array
    {
        $restriction = $activation->restriction
            ?? throw new \LogicException(sprintf(
                'Riftbound: activation #%d of "%s" was reported as restricted without carrying a '
                .'restriction. RiftboundActivations::restrictedOn() must only return activations '
                .'whose use restriction (rule 377.2.b) is the reason they are not offered.',
                $activation->abilityIndex,
                $activation->instanceId,
            ));

        return [
            'kind' => self::KINDS['activate'],
            // 377 — la règle du GESTE, celle que porte aussi une activation offerte
            // (`RiftboundTurnActions::activateActionId()`), pour que les deux entrées d'un même
            // menu ne se lisent pas comme deux gestes différents.
            'rule' => '377',
            'unavailable' => UnplayableHandCard::because(
                $activation->instanceId,
                UnplayableReason::forRestriction($restriction),
            )->describe(),
            // L'ORDRE des clefs est celui d'`offered()` — `kind`, `rule`, `unavailable`, puis ce
            // qu'il faut composer — parce qu'un menu affiche les deux entrées côte à côte et qu'un
            // test qui compare une entrée grisée à une entrée offerte doit lire la même forme.
            'abilityIndex' => $activation->abilityIndex,
        ];
    }

    /**
     * Un geste **offert** — `unavailable: null`, et ce que le navigateur doit composer.
     *
     * `destination` et `abilityIndex` sont recopiés de l'offre **quand elle les porte**, jamais
     * fabriqués : une carte de main sans Location (un sort, 355.2 ne visant que les Units) n'en a
     * pas, et lui en poser une ferait composer un `play:{i}:base` que le Process of Play refuserait.
     *
     * @param array<string, mixed> $action
     *
     * @return array<string, mixed>
     */
    private function offered(array $action): array
    {
        $gesture = [
            'kind' => $this->kindOf((string) $action['id']),
            'rule' => (string) $action['rule'],
            'unavailable' => null,
        ];

        if (is_string($action['destination'] ?? null)) {
            $gesture['destination'] = $action['destination'];
        }

        // 356.2.b.1 / 805 — la SECONDE forme d'un même `play:`, que le menu doit pouvoir
        // distinguer de la nue : les deux visent la même carte et la même Location, donc `kind` et
        // `destination` ne suffisent pas à les séparer. Servi par PRÉSENCE et jamais à `false` — la
        // forme nue n'a rien à déclarer, elle n'a donc rien à dire ici, ce qui est la stance
        // d'`abilityIndex` et de `stepIndex` juste à côté.
        //
        // La boucle lit le vocabulaire FERMÉ et jamais un littéral : le jour d'un second optionnel,
        // sa clef est servie parce qu'elle existe, et non parce que quelqu'un a pensé à l'ajouter
        // ici (`RiftboundTurnActions` `#troisieme-segment`).
        foreach (AdditionalCost::cases() as $cost) {
            if (($action[$cost->value] ?? null) === true) {
                $gesture[$cost->value] = true;
            }
        }

        // 356.2.b.1 / 356.1.a (task-206) — la provenance d'une forme, recopiée de l'offre pour composer
        // `play:…@{provenance}` (`RiftboundTurnActions` `#la-provenance`). Aucun écran ne la lit encore (remontée
        // `plateau.md` `#une-seconde-forme-du-geste-de-jeu`).
        if (is_array($action['offeredBy'] ?? null)) {
            $gesture['offeredBy'] = $action['offeredBy'];
        }

        // 820.1.c.2 (task-206) — les instances de `[Repeat]` d'une forme combinée (`repeat.0.2`), pour composer.
        if (is_array($action['repeatInstances'] ?? null)) {
            $gesture['repeatInstances'] = $action['repeatInstances'];
        }

        // 204.2 (task-220) — le X d'une forme à montant choisi (`amount.3`), pour composer. Aucun écran ne le lit encore
        // (remontée `plateau.md` `#un-montant-choisi-au-geste-de-jeu`).
        if (is_int($action['chosenAmount'] ?? null)) {
            $gesture['chosenAmount'] = $action['chosenAmount'];
        }

        if (is_int($action['abilityIndex'] ?? null)) {
            $gesture['abilityIndex'] = $action['abilityIndex'];
        }

        // 479.3 (task-149) — la carte du TEXTE d'une capacité EMPRUNTÉE, recopiée de l'offre pour
        // composer `activate:{i}:borrowed:{cardId}:{n}` (`RiftboundTurnActions` `#emprunte`) ; le
        // menu contextuel la lit et nomme l'entrée par la carte prêteuse (`context-menu.js` `#emprunter`).
        if (is_string($action['borrowedCardId'] ?? null)) {
            $gesture['borrowedCardId'] = $action['borrowedCardId'];
        }

        // <a id="payer-cest-jouer"></a>
        // 383.3.b (task-178) — le PRIX d'un `basecost:pay` qui joue sa source, recopié de l'offre :
        // le menu le lit pour nommer l'entrée (« Jouer — payer [Fury] »), jamais pour le calculer
        // (`RiftboundTurnActions` `#payer-cest-jouer`).
        if (is_array($action['cost'] ?? null)) {
            $gesture['cost'] = $action['cost'];
        }

        if (is_int($action['stepIndex'] ?? null)) {
            // 355.8 — le rang de l'instruction qui demande. Il n'est pas composable depuis ce que
            // l'écran dessine (`.agent/moteur.md`, le coût nommé de la 5.5), donc il est SERVI.
            $gesture['stepIndex'] = $action['stepIndex'];
        }

        return $gesture;
    }

    /**
     * Le `kind` d'un identifiant, par son verbe — voir `#vocabulaire`.
     *
     * La comparaison se fait du préfixe le plus LONG au plus court, parce que `add:exhaust` et
     * `add:ready` partagent leurs quatre premiers caractères : trier par longueur décroissante rend
     * la table indépendante de son ordre d'écriture.
     */
    private function kindOf(string $actionId): string
    {
        $prefixes = array_keys(self::KINDS);
        usort($prefixes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($prefixes as $prefix) {
            if (str_starts_with($actionId, $prefix.':')) {
                return self::KINDS[$prefix];
            }
        }

        throw new \LogicException(sprintf(
            'Riftbound: action "%s" carries an instanceId but no known gesture verb '
            .'(RiftboundSeatGestures::KINDS). Name it there rather than letting a card gesture '
            .'vanish from the context menu in silence.',
            $actionId,
        ));
    }

    /**
     * @param list<array<string, mixed>> $gestures
     */
    private function carries(array $gestures, string $kind): bool
    {
        foreach ($gestures as $gesture) {
            if (($gesture['kind'] ?? null) === $kind) {
                return true;
            }
        }

        return false;
    }
}
