<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * Les actions qu'un tour ouvre à un siège — le pendant de `RiftboundMulliganActions` pour les
 * **deux** attentes que le tour produit : la 411.1 (`forMainPhase()`) et la fenêtre de Reactions de
 * la 359.3.c (`forReactionWindow()`, `#fenetre`).
 *
 * Deux énumérations et un seul vocabulaire d'identifiants : `play:{id}` désigne le même geste dans
 * l'une et dans l'autre, parce que c'est le même Process of Play (338.1.a.4). Ce qui change est la
 * **règle citée** et la liste des cartes, jamais la forme de l'action.
 *
 * **La liste s'allonge par le bas, et elle vient de le faire une troisième fois.** La Main Phase
 * (316.5) n'a aucune structure définie : un joueur y prend autant d'actions discrétionnaires qu'il
 * en est capable. **Jouer une carte en est enfin une** — le coût (445) et la Chain (325) sont
 * écrits, et le seul cas qui aille jusqu'au bout sans exécuteur d'effets est celui d'une unité
 * sans capacité, dont la résolution est « elle entre sur le Board » (359.2.c).
 *
 * | Identifiant | Ce que c'est |
 * |---|---|
 * | `pass` | 305 — ne rien faire, et finir la phase |
 * | `add:exhaust:{id}` | 430.2 — épuiser une carte, ajouter ce que sa capacité dit |
 * | `add:recycle:{id}` | 164.2.b — recycler une rune, ajouter 1 Power de son domaine |
 * | `add:ready:{id}` | l'ANNULATION de la première |
 * | `add:takeback:{id}` | l'ANNULATION de la seconde |
 * | `play:{id}` | 353 — jouer une carte qui n'entre nulle part : un sort |
 * | `play:{id}:{location}` | 353 + 355.2 — jouer une **unité**, à la Location nommée |
 * | `play:{id}:{location}:{coût}` | 356.2.b.1 — la même, en **déclarant** un coût additionnel optionnel |
 * | `move:{id}:{location}` | 144 — le Standard Move d'une unité vers une Location |
 * | `moves:{id},{id}…:{location}` | 144.3 — le Standard Move SIMULTANÉ de plusieurs unités vers une même Location |
 * | `hide:{id}:battlefield:{n}` | 422 — CACHER une carte face cachée à un Battlefield qu'on contrôle |
 * | `unplay:{id}` | 445.2.a — renoncer à payer, donc **défaire** l'acte de jouer la carte (358.5) |
 * | `basecost:pay:{id}` | 383.3.a — accepter le coût optionnel d'une capacité déclenchée |
 * | `basecost:decline:{id}` | 383.3.a.2 — le décliner, donc **retirer** la capacité de la Chain |
 *
 * <a id="deux-formes"></a>
 * **`play` a DEUX formes, et c'est la 355.2 qui décide laquelle.** « *For Units, choose a valid
 * Location* » : une unité choisit où elle entre, un sort n'entre nulle part (359.3.d l'envoie au
 * Trash). L'identifiant d'une unité porte donc sa destination — une action par couple (unité,
 * Location), exactement comme `move:` en porte une par couple (unité, destination) — et celui d'un
 * sort n'en porte aucune, parce qu'il n'y a aucun choix à nommer.
 *
 * Le vocabulaire est celui de `PlayLocation` (`base`, `battlefield:2`) et pas un second : c'est la
 * même question — *où une unité se trouve* — et deux orthographes pour un concept sont deux
 * occasions de traduire de travers.
 *
 * **`play` ne dit toujours pas le COÛT, et c'est la même raison qu'`exhaust`** : l'action nomme le
 * geste, la carte porte le reste. Le Total Cost vient du corpus (`CardCost` `#source`) ; le mettre
 * dans l'identifiant obligerait le navigateur à savoir ce que coûte une carte, donc à en tenir une
 * seconde définition. Quand le Rune Pool ne couvre pas le coût, c'est une **attente séparée**
 * (`AwaitingKind::Pay`) dont les seules actions sont les `[Add]` du contrôleur — voir
 * `forPayment()`.
 *
 * **La Location, elle, n'est pas une attente**, et la différence est dans le Process of Play : la
 * 355.2 est l'étape **2**, faite à l'annonce, quand la 445 est l'étape 4. Un choix fait à l'annonce
 * se porte par l'action qui annonce (`PlayLocation` `#pas-une-attente`).
 *
 * <a id="troisieme-segment"></a>
 * **ET UN COÛT ADDITIONNEL OPTIONNEL EST UN CHOIX DE LA MÊME ÉTAPE** (356.2.b.1, « *declares their
 * intention to pay the additional cost **in step 2*** ») — donc une **troisième** queue et non une
 * attente de plus, exactement pour la raison ci-dessus (⚖️ n°1 de la task-42, option A). Une
 * `[Accelerate]` (805) posée à sa Base s'écrit `play:{id}:base:accelerate`, et la forme nue reste
 * offerte **à côté** : la 805.2 en fait un coût *optionnel*, donc les deux sont des coups légaux.
 *
 * **L'ORDRE des deux formes est l'aveu de la politique CPU**, et il est le même que celui des
 * Locations (`RiftboundPlayableCard` `#locations`) : la forme **nue** d'abord, l'accélérée ensuite.
 * `FirstPlayThenFirstMovePolicy` prend la première offerte, donc elle ne déclare jamais — ce qui
 * est un aveu et non un jugement, la 378 (« *when and whether* ») demandant exactement le
 * `CardScorer` que ce moteur n'a pas.
 *
 * **Le vocabulaire est celui d'`AdditionalCost`, fermé**, et c'est ce qui rend la découpe sûre :
 * une instance finit toujours par un nombre (`p0:main-3:0`) et une Location par `base` ou
 * `battlefield:{n}`, donc un dernier segment que `tryFrom()` reconnaît ne peut être que ça.
 *
 * **`exhaust` ne dit pas ce qu'il ajoute, et c'est voulu** : une rune donne 1 Energy par la règle
 * (164.2.a), un `Seal of Discord` donne 1 Power Chaos par son texte, `ogs-014-024` donne 2 Energy.
 * L'action nomme le geste, la carte porte le montant — sinon il y aurait une famille d'actions par
 * ressource, et le navigateur finirait par les connaître.
 *
 * Les deux annulations sont énumérées ici parce que le front ne dérive aucune légalité : il
 * rejoue une action que le serveur a listée (`docs/getdesign.md` §12.12). Elles portent le numéro
 * de la capacité qu'elles défont, jamais un numéro qui les autoriserait — voir
 * `AddAbilities`, qui explique pourquoi une annulation n'est pas une règle.
 *
 * C'est pour ça que la classe énumère au lieu de rendre un booléen « le joueur peut passer » :
 * un booléen obligerait le navigateur à connaître le nom de l'action qu'il déclenche.
 *
 * **`pass` et non `main:pass`.** 305 termine « the current phase or step of the turn » : le jour
 * où un Closed State ou un Showdown offre le même geste, c'est la même action à une autre
 * position, pas une seconde. `RiftboundTurnEngine::PASS` porte l'identifiant.
 */
final readonly class RiftboundTurnActions
{
    public const TYPE = AwaitingKind::Discretionary->value;

    /**
     * Ce qu'on inscrit dans `decided_by` quand un siège CPU passe sa Main Phase.
     *
     * **Ce n'est pas le nom d'une stratégie, et c'est délibéré.** La colonne dit « ce qui a
     * répondu » (`.agent/database.md`) ; avec une seule action légale, rien n'a répondu — il n'y
     * avait pas de choix à faire. Y écrire un nom de politique laisserait croire qu'une décision a
     * été prise, et une mesure comparerait des stratégies là où elle ne compare rien. Le jour où la
     * Main Phase ouvrira une deuxième action, c'est le profil d'IA qui remplira ce champ, et cette
     * valeur disparaîtra d'elle-même du corpus des parties.
     */
    public const FORCED = 'only_legal_action';

    /**
     * Le préfixe des actions portées par une carte du plateau qui **ajoute des ressources**.
     *
     * `add` et non `rune` : la 430.2 parle des capacités `[Add]`, et un `Seal of Discord` est un
     * **Gear** qui fait exactement la même chose. Le préfixe a porté `rune` le temps d'un commit,
     * et c'était déjà un nom faux — voir `AddAbilities`.
     */
    public const ADD = 'add';

    /** 204.3.a / 430.2 (task-171) — le verbe d'un `[Add]` à montant choisi (`#un-add-a-montant`). */
    public const AMOUNT_VERB = 'amount';

    /**
     * Le préfixe de « jouer cette carte de ma main » (353).
     *
     * Distinct d'`ADD` parce que ce sont deux règles : la 430.2 active une capacité d'une carte
     * **déjà sur le plateau** et ne touche jamais la Chain ; la 353 fait passer une carte de la
     * main à la Chain puis au plateau. Les confondre sous un verbe commun aurait fait porter à
     * l'écran la distinction que le serveur doit tenir.
     */
    public const PLAY = 'play';

    /** `#la-provenance` — le séparateur de la provenance d'une forme, qu'aucune instance ni Location n'écrit. */
    public const PROVENANCE_SEPARATOR = '@';

    /**
     * Le préfixe du **Standard Move** (144).
     *
     * **Il porte une destination pour la même raison que `play:` en porte une** (`#deux-formes`) :
     * la 144.4 en offre plusieurs par construction — sa Base et chaque Battlefield — comme la
     * 355.2.a. Ne pas la porter obligerait à une seconde attente (« vers où ? ») pour un choix que
     * l'énumération sait déjà déplier, ou pire, à laisser le navigateur la choisir.
     *
     * Les deux préfixes restent distincts parce que ce sont deux règles : la 144 déplace un objet
     * **déjà sur le plateau** sans toucher la Chain (448.3.c), la 355.2 dit où une carte de la main
     * arrivera au bout du Process of Play.
     */
    public const MOVE = 'move';

    /**
     * <a id="moves"></a>
     * **144.3 — le préfixe du Standard Move SIMULTANÉ** (task-232) : « *treated as one game action performed on
     * multiple Units* », donc UN identifiant qui porte les instances, séparées par `,` (aucun identifiant d'instance
     * n'en contient), et la destination commune (144.3.a). Distinct de `move:` parce que la règle en fait une seule
     * action et non N : le préfixe dit le genre ({@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind::MoveGroup}),
     * et `parseMove()` ne le lit jamais comme un Move d'une unité (`moves:` ne commence pas par `move:`).
     */
    public const MOVES = 'moves';

    /** `#moves` — le séparateur des instances d'un Move simultané. */
    private const INSTANCE_SEPARATOR = ',';

    /**
     * Le préfixe de « **activer** cette capacité » (377, 402.1).
     *
     * <a id="activate"></a>
     * ## Un quatrième préfixe, et il ne pouvait être aucun des trois autres
     *
     * | Confusion possible | Ce qui l'interdit |
     * |---|---|
     * | `add:` | la 430.2 fait résoudre une capacité `[Add]` **hors** de la Chain ; celle-ci y pose un item (402.1) et ouvre une fenêtre (407.4) |
     * | `play:` | la 353 fait passer une carte de la main à la Chain ; ici **rien ne bouge** (377.3.a.1) et la source reste sur le Board (380) |
     * | `move:` | la 144 déplace un objet sans toucher la Chain |
     *
     * **Il porte un INDEX là où `play:` et `move:` portent une destination**, et c'est la même
     * raison lue à l'envers : ces deux-là déplient un choix que la règle offre (355.2, 144.4), et
     * celui-ci déplie une **ambiguïté** que la carte porte — la 377.1 autorise plusieurs « : » sur
     * un même carton, et `Renata Glasc, Mastermind` en écrit deux. Sans l'index, deux gestes
     * distincts auraient le même identifiant, donc la même ligne de journal.
     *
     * **L'index est celui de l'artefact** (`ChainItem` `#quelle-capacite`), donc le même entier que
     * `sourceAbilityIndex` retiendra. Il n'est pas re-numéroté pour l'écran : un rang qui
     * ne compterait que les capacités *activables* changerait de valeur le jour où la tranche
     * suivante en ouvre une, et un journal ancien se relirait sur la mauvaise.
     */
    public const ACTIVATE = 'activate';

    /** 479.3 — le segment d'une capacité EMPRUNTÉE (`#emprunte`). */
    private const BORROWED = 'borrowed';

    /**
     * Le préfixe de « **cacher** cette carte » (422, 811.1.b).
     *
     * <a id="hide"></a>
     * ## Un cinquième préfixe, et il ne pouvait être aucun des quatre autres
     *
     * | Confusion possible | Ce qui l'interdit |
     * |---|---|
     * | `play:` | la 811.1.c.1 en toutes lettres — « *Hide is not a subset of Play* ». Aucun Chain Item n'est posé (811.1.c.2), aucun `card_played` n'est crié (420.4.a) |
     * | `move:` | la 144 déplace un objet **déjà sur le plateau** ; ici la carte vient d'une main ou d'une Champion Zone (422.2.a) |
     * | `activate:` | la 377 pose un item et ouvre une fenêtre ; cacher est UN pas |
     * | `add:` | une ressource, pas une carte |
     *
     * **Il porte une destination comme `play:` et `move:`**, et pour la même raison : la 811.1.b en
     * offre plusieurs par construction — chaque Battlefield contrôlé dont la zone est libre —, donc
     * ne pas la déplier demanderait une attente de plus pour une question que l'énumération sait
     * trancher ({@see RiftboundHideView} `#une-action-par-couple`).
     *
     * **Le vocabulaire de la destination est celui de `PlayLocation`**, borné à `battlefield:{n}` :
     * la 107.3.a associe une Facedown Zone à **chaque Battlefield** et à rien d'autre, donc la Base
     * n'en a aucune et n'est jamais offerte. Une seconde orthographe pour « le Battlefield 2 »
     * serait deux occasions de traduire de travers.
     */
    public const HIDE = 'hide';

    /**
     * 347.2 — passer le **Focus** pendant un Showdown.
     *
     * Trois passes distinctes dans ce moteur, et les confondre serait une faute de règle : `pass`
     * finit une phase (305), `chain:pass_priority` rend la parole sur la Chain (339), et celle-ci
     * fait tourner le Focus — c'est elle, et elle seule, que la 347.2.a compte pour fermer la
     * fenêtre.
     */
    public const PASS_FOCUS = 'showdown:pass_focus';

    /**
     * **445.2.a → 358.5** — la REPRISE : renoncer à payer, et défaire l'acte de jouer la carte.
     *
     * <a id="unplay"></a>
     * **`unplay` et pas `cancel` ni `withdraw`**, parce que c'est l'inverse exact de `play:` — la
     * 358.5 défait le **Process of Play** et non un paiement — et qu'un identifiant se lit à côté
     * de son contraire dans un journal. Il porte l'instance pour la même raison que `play:` la
     * porte : le pas nomme la carte sur laquelle il agit.
     *
     * **Il ne porte AUCUNE destination**, là où `play:` en porte une pour une unité
     * (`#deux-formes`) : la 355.2 est un choix qu'on fait en annonçant, et défaire l'annonce défait
     * le choix avec elle.
     */
    public const UNPLAY = 'unplay';

    /**
     * **383.3.a — les DEUX réponses au « *you may* » d'une capacité déclenchée** (task-52).
     *
     * <a id="ni-play-ni-unplay"></a>
     * ## Un préfixe à eux, et c'est une règle plutôt qu'un rangement
     *
     * `basecost:pay:` n'est pas un `add:` : taper une rune **remplit** le pool (164.2), accepter le
     * coût le **vide** (445.1), et les deux sont offerts en même temps sous la même attente. Et
     * `basecost:decline:` n'est surtout pas un `unplay:` — la 445.2.a défait un **acte de jeu**
     * (358.5 : la carte revient, les runes reviennent), là où la 383.3.a.2 **retire** une capacité
     * que personne n'a jouée ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#pas-une-reprise`).
     * Leur prêter `unplay:` leur prêterait une reprise, donc la promesse que quelque chose revient.
     *
     * **Ils portent l'instance de la SOURCE**, comme `unplay:` porte celle de la carte : c'est ce
     * que `chain.items[].source` nomme déjà à l'écran (401), et un pas de journal doit dire sur
     * quoi il a agi. Le rang de la capacité n'y figure pas — la 337.1 ne fait finir que le **plus
     * ancien** item Pending, donc l'instance suffit à le désigner sans ambiguïté.
     */
    public const BASE_COST = 'basecost';

    /** Une Base vide : le défaut de `forMainPhase()`, écrit une fois. */
    public const NOTHING = ['runes' => [], 'floating' => [], 'adds' => []];

    /**
     * Ce que le siège attendu peut faire, dans l'ordre stable que le journal et l'écran lisent.
     *
     * `pass` reste **en tête** : c'est la seule action qui existe indépendamment du plateau, et
     * un ordre qui dépendrait du nombre de runes rendrait deux journaux incomparables.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<RiftboundPlayableCard> $plays 353 — les cartes de la main dont un paiement existe
     * @param list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}> $moves 144 — les unités qui peuvent bouger, et vers où
     * @param list<RiftboundActivation> $activations 377/381 — les capacités activées du Board dont un paiement existe
     * @param list<array{instanceId: string, cardId: string, battlefieldIndex: int}> $hides 422 — les cartes `[Hidden]` cachables, et où
     * @param list<array{instanceIds: list<string>, destination: string}> $simultaneous 144.3 — les Moves simultanés, par destination
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, destination?: string, abilityIndex?: int, instanceIds?: list<string>}>
     */
    public function forMainPhase(
        array $base = self::NOTHING,
        array $plays = [],
        array $moves = [],
        array $activations = [],
        array $hides = [],
        array $simultaneous = [],
    ): array {
        $actions = [[
            'id' => RiftboundTurnEngine::PASS,
            'type' => self::TYPE,
            // Portée par l'action et pas seulement par l'attente : l'écran affiche une puce
            // `.rb-ruleref` à côté du bouton, donc ce que la règle 305 autorise doit être lisible
            // sur le bouton lui-même et pas seulement sur l'en-tête de la phase.
            'rule' => '305',
        ]];

        // Les quatre gestes que le plateau porte (164.2, 430.2), énumérés par le seul émetteur qui
        // les connaisse — voir `#un-seul-emetteur-add` pour pourquoi la 445 emprunte le même.
        foreach ($this->addActions($base, self::TYPE, '430.2', '164.2.b') as $action) {
            $actions[] = $action;
        }

        // 353 — en dernier, et l'ordre est aussi délibéré que la place de `pass` : les actions
        // portées par le plateau sont stables d'un tour à l'autre, la main ne l'est pas.
        foreach ($this->playActions($plays, self::TYPE, '353') as $action) {
            $actions[] = $action;
        }

        // 144 — **une action par couple (unité, destination)**, et pas une action « bouger » dont
        // la destination serait un paramètre. Le front ne dérive aucune légalité (§12.12) : c'est
        // ce qui lui permet de dessiner exactement les cases où CETTE unité peut aller, sans savoir
        // ce qu'est un Battlefield valide. En dernier comme `play`, et pour la même raison — ce que
        // le plateau offre bouge d'un tour à l'autre, ce qu'il porte non.
        foreach ($moves as $move) {
            foreach ($move['destinations'] as $destination) {
                $actions[] = [
                    'id' => self::moveActionId($move['instanceId'], $destination),
                    'type' => self::TYPE,
                    'rule' => '144',
                    'instanceId' => $move['instanceId'],
                    'cardId' => $move['cardId'],
                    'destination' => $destination,
                ];
            }
        }

        // 144.3 (task-232) — **une action par destination**, le groupe que `StandardMove` `#le-move-simultane` offre.
        foreach ($simultaneous as $group) {
            $actions[] = [
                'id' => self::simultaneousMoveActionId($group['instanceIds'], $group['destination']),
                'type' => self::TYPE,
                'rule' => '144.3',
                'instanceIds' => $group['instanceIds'],
                'destination' => $group['destination'],
            ];
        }

        // 377 / 381 — voir `#un-seul-emetteur-activate`. En dernier, avec `play:` et `move:`,
        // parce que ce que la main et le plateau offrent bouge d'un tour à l'autre là où les runes
        // ne bougent pas.
        foreach ($this->activateActions($activations, self::TYPE, '377') as $action) {
            $actions[] = $action;
        }

        // 422 / 811.1.b — **une action par couple (carte, Battlefield)**, la forme de `move:`
        // (`#hide`). En DERNIER de la liste, et ce n'est pas indifférent : les politiques d'aveu
        // prennent la première entrée de leur genre, donc un `hide:` posé plus haut ferait cacher
        // un siège CPU — ce que l'[ADR 0065](../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)
        // réserve au plan de jeu. Aucune politique ne le lit aujourd'hui, et la place le redit.
        foreach ($hides as $hide) {
            // Le vocabulaire FERMÉ de `PlayLocation` et jamais une chaîne composée ici : deux
            // orthographes pour « le Battlefield 2 » seraient deux occasions de traduire de travers.
            $destination = PlayLocation::battlefield($hide['battlefieldIndex'])->id();

            $actions[] = [
                'id' => self::hideActionId($hide['instanceId'], $destination),
                'type' => self::TYPE,
                'rule' => '422',
                'instanceId' => $hide['instanceId'],
                'cardId' => $hide['cardId'],
                'destination' => $destination,
            ];
        }

        return $actions;
    }

    /**
     * **377 — les actions d'activation d'une liste de capacités, une par capacité.**
     *
     * <a id="un-seul-emetteur-activate"></a>
     * ## Un seul émetteur pour les trois fenêtres, comme `playActions()`
     *
     * La Main Phase (381), l'étape Execute (338.1.a) et le Showdown (347.1) offrent le **même**
     * geste : la 400 dit que « *Playing or activating Abilities follows the same steps of playing
     * cards* », et les 338.1.a / 347.1 écrivent « *Play a Card **or Activated Ability*** » dans la
     * même phrase. Ce qui change est la **règle citée** et la liste, jamais la forme de l'action —
     * exactement le contrat que `#un-seul-emetteur` tient déjà pour `play:`.
     *
     * **Une action par CAPACITÉ et pas une par source** : la 377.1 en autorise plusieurs sur un
     * carton, et la 378 laisse le contrôleur choisir laquelle.
     *
     * @param list<RiftboundActivation> $activations
     *
     * @return list<array{id: string, type: string, rule: string, instanceId: string, cardId: string, abilityIndex: int, borrowedCardId?: string}>
     */
    private function activateActions(array $activations, string $type, string $rule): array
    {
        $actions = [];

        foreach ($activations as $activation) {
            $action = [
                'id' => self::activateActionId(
                    $activation->instanceId,
                    $activation->abilityIndex,
                    $activation->borrowed ? $activation->cardId : null,
                    $activation->form,
                ),
                'type' => $type,
                // La règle du GESTE : la 377 le définit, le moment dit quand. C'est la règle de la
                // FENÊTRE qui est citée hors de la Main Phase, pour la raison qui fait citer
                // `338.1.a` à un `play:` de Reaction — la puce `.rb-ruleref` dit ce qui autorise ce
                // clic ICI, et « 377 » y laisserait croire que la 381 suffit.
                'rule' => $rule,
                'instanceId' => $activation->instanceId,
                'cardId' => $activation->cardId,
                'abilityIndex' => $activation->abilityIndex,
            ];

            // 479.3 — le TEXTE emprunté, ABSENT sur une capacité de la source (`#emprunte`).
            if ($activation->borrowed) {
                $action['borrowedCardId'] = $activation->cardId;
            }

            $actions[] = $action;
        }

        return $actions;
    }

    /**
     * **445.2.c / 357.1.a** — ce que le contrôleur d'un item **Pending** peut activer pendant qu'on
     * lui demande de payer.
     *
     * <a id="payer"></a>
     * ## La règle, mot pour mot, et ce qu'elle change
     *
     * ```
     * 357.1.a. During this step, the card's controller can use activated abilities with the
     *          Reaction tag that Add resources to add Energy and Power to pay the card's costs.
     * 445.2.c. Players may activate abilities that Add resources with the Reaction keyword at any
     *          time that they are instructed to Pay resources. Those abilities finalize and
     *          resolve immediately, ignoring normal restrictions.
     * ```
     *
     * Les **deux** capacités de la 164.2 portent `[Reaction]` (164.2.a, 164.2.b), donc la règle les
     * vise nommément : un joueur à qui l'on demande de payer tape ses runes, exactement comme un
     * siège CPU le fait depuis la sous-tranche 5.1.1 (`RiftboundDiscretionaryAction`
     * `#tape-puis-pose`). C'est la **seule** réponse à l'attente `pay` depuis la sous-tranche
     * 5.1.3, qui a retiré les rangs `pay:{n}` — un rang était une combinaison de runes composée par
     * le serveur, donc un choix pré-fait (`RiftboundSeatOffer` `#plus-de-rangs`).
     *
     * <a id="qui-peut"></a>
     * **Elle n'est offerte qu'au CONTRÔLEUR de l'item**, et pas parce que la liste le filtre : le
     * refus inter-sièges est pris en amont par `awaitedSeat()` (337.1), et il est juste — pendant
     * une finalisation, **personne** ne détient Priority (312.1.b), donc l'adversaire n'a aucun
     * droit d'agir. La 312.1.b.1 ne l'ouvre pas non plus : elle réserve son exception aux Limited
     * Actions « *when instructed* », et personne n'instruit l'adversaire de quoi que ce soit ici.
     *
     * <a id="type-et-regle"></a>
     * ## Le `type` change, et la règle citée aussi — comme pour la fenêtre de Reactions
     *
     * `type` vaut `pay` et non `discretionary`, parce qu'en état Closed **ce n'est plus une
     * Discretionary Action** : la 312.1 en fait le droit exclusif que Priority accorde, et la 445.3
     * range le paiement parmi les **Limited Actions**. Le garder à `discretionary` dirait au front
     * qu'une Main Phase est ouverte alors qu'elle ne l'est pas.
     *
     * La règle citée suit la même logique que `#fenetre` (`338.1.a` au lieu de `353`) : les deux
     * **activations** citent la permission qui les ouvre ici, la 445.2.c. Les deux **annulations**
     * gardent le numéro de la capacité qu'elles défont, parce qu'aucune règle ne les autorise
     * (`AddAbilities` `#undo`) — leur prêter la 445.2.c leur prêterait une règle.
     *
     * <a id="deux-reponses"></a>
     * ## Deux réponses depuis la sous-tranche 5.1.5, et la seconde est la porte de sortie
     *
     * ```
     * 445.2.a. If the instruction to Pay resources is part of paying costs for a card or ability,
     *          choosing not to pay those resources will cause the act of playing the card or
     *          ability to be undone.
     * ```
     *
     * La 445.2 dit « *may* » : payer est un droit, donc y renoncer en est un autre, et il a sa
     * propre porte. `unplay:{instance}` la porte, **en dernier** — l'ordre des actions est stable
     * et ce qui vient du plateau ne bouge pas d'un tour à l'autre, comme `play:` en Main Phase.
     *
     * **Elle ne nomme que l'instance et pas la carte**, là où un tap sert `cardId` à côté de son
     * identifiant : ce qu'un tap désigne est sur la **Base**, que cette vue décrit ; ce que la
     * reprise désigne est sur la **Chain**, que `projection.chain` décrit déjà, carte comprise
     * (328 en fait une zone publique). Le recopier ici en ferait une seconde description.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param ChainItem|null $pending 337.1 — l'item que CE siège doit finir de jouer, déjà filtré
     *                                par `RiftboundSeatOffer::of()` : une capacité déclenchée et
     *                                l'item d'en face n'en sont jamais
     * @param PendingOptionalCost|null $optionalCost 383.3.a — la question ouverte d'un « you may »,
     *                                               déjà filtrée par siège et par sorte d'arrêt
     *                                               ({@see RiftboundOptionalBaseCost::pendingOn()})
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, cost?: array{energy: int, power: array<string, int>}}>
     */
    public function forPayment(
        array $base = self::NOTHING,
        ?ChainItem $pending = null,
        ?PendingOptionalCost $optionalCost = null,
    ): array {
        $actions = $this->addActions($base, AwaitingKind::Pay->value, '445.2.c', '445.2.c');

        if ($pending !== null) {
            $actions[] = [
                'id' => self::unplayActionId($pending->sourceInstanceId()),
                'type' => AwaitingKind::Pay->value,
                // La règle du GESTE et non celle de l'attente : c'est la 445.2.a qui autorise à
                // renoncer, quand la 445.2.c autorise à taper. L'écran affiche la puce.
                'rule' => '445.2.a',
                'instanceId' => $pending->sourceInstanceId(),
            ];
        }

        // <a id="deux-reponses-de-plus"></a>
        // **383.3.a — la DEUXIÈME question que cette attente peut poser** (task-52). Elle n'arrive
        // jamais en même temps que la reprise ci-dessus : `pendingOf()` écarte une capacité
        // déclenchée (`#pending-activation`), et c'est exactement ce que celle-ci concerne.
        //
        // **`pay` n'est offert que si le pool couvre** ({@see PendingOptionalCost}
        // `#couvert-nest-pas-paye`) : une offre doit être vraie, et un geste qui échouerait serait
        // un `422` promis. `decline` l'est toujours — la 383.3.a laisse renoncer quel que soit le
        // pool, et c'est même la seule sortie quand rien ne peut plus payer.
        //
        // <a id="pas-un-geste-de-carte"></a>
        // **⚠️ ET NI L'UNE NI L'AUTRE NE PORTE D'`instanceId`, alors que leur IDENTIFIANT en
        // contient un** — c'est la seule entrée de ce fichier dans ce cas, et c'est une décision.
        // La clef `instanceId` d'une entrée d'offre dit « *ce geste se fait SUR cette carte* » :
        // c'est ce que {@see RiftboundSeatGestures} `#vocabulaire` en tire pour poser le menu
        // contextuel, et c'est vrai des neuf verbes qu'il connaît — `play:`, `move:`, `activate:`,
        // `unplay:`, `target:` et les quatre `add:` agissent tous sur la carte qu'ils nomment.
        //
        // Ici, non : la carte est la **source** d'une capacité (401), et ce que le contrôleur
        // décide porte sur la CAPACITÉ — la 383.3.a.2 la retire de la Chain sans que la carte
        // bouge d'un pouce (377.3.a.1). La poser en geste de carte ferait apparaître « Décliner »
        // dans le menu d'une unité qui est au Battlefield en train de se battre, ce qui est
        // exactement le genre d'entrée qu'un menu ne doit pas faire croire.
        //
        // **Le navigateur ne perd rien** : l'identifiant se compose depuis `chain.items[]`, là où
        // la surimpression de §12.13 dessine déjà l'item Pending et où `unplay:` est composé depuis
        // la sous-tranche 5.3. C'est l'asymétrie de `choice` (423.1.a) relue d'un cran :
        // `RiftboundSeatGestures` `#deux-questions-hors-offre` la range hors du menu parce que ses
        // candidates sont une main ; celle-ci en sort parce que sa cible n'est pas une carte.
        //
        // <a id="payer-cest-jouer"></a>
        // **420.3 — sauf quand payer, c'est JOUER la source** (task-178, « *you may pay [Fury] to
        // play me* ») : la carte n'est pas au Battlefield, elle attend au Trash que son contrôleur
        // la joue, et la réponse `pay` la déplace. Là — et là seulement — `pay` porte l'instance et
        // le PRIX (le coût de base, 383.3.b), ce qui en fait l'entrée « Jouer » du menu de la carte
        // ({@see RiftboundSeatGestures} `#payer-cest-jouer`). `decline` reste sans objet.
        if ($optionalCost !== null) {
            $instanceId = $optionalCost->item->sourceInstanceId();

            if ($optionalCost->covered) {
                $pay = [
                    'id' => self::payBaseCostActionId($instanceId),
                    'type' => AwaitingKind::Pay->value,
                    'rule' => '383.3.a',
                ];

                if ($optionalCost->playsItsSource) {
                    $resources = $optionalCost->cost->resources;
                    $domain = $resources->powerDomain();
                    $power = $domain !== null && $resources->power > 0 ? [$domain => $resources->power] : [];
                    $pay['instanceId'] = $instanceId;
                    $pay['cost'] = ['energy' => $resources->energy, 'power' => $power];
                }

                $actions[] = $pay;
            }

            $actions[] = [
                'id' => self::declineBaseCostActionId($instanceId),
                'type' => AwaitingKind::Pay->value,
                // La règle du GESTE, comme pour la reprise : la 383.3.a autorise à payer, la
                // 383.3.a.2 dit ce que devient la capacité qu'on décline.
                'rule' => '383.3.a.2',
            ];
        }

        return $actions;
    }

    /** Voir `#unplay` — l'instance suffit, et elle contient elle-même des deux-points. */
    public static function unplayActionId(string $instanceId): string
    {
        return sprintf('%s:%s', self::UNPLAY, $instanceId);
    }

    /** Voir `#ni-play-ni-unplay` — 383.3.a, le contrôleur accepte le coût optionnel. */
    public static function payBaseCostActionId(string $instanceId): string
    {
        return sprintf('%s:pay:%s', self::BASE_COST, $instanceId);
    }

    /** Voir `#ni-play-ni-unplay` — 383.3.a.2, le contrôleur le décline. */
    public static function declineBaseCostActionId(string $instanceId): string
    {
        return sprintf('%s:decline:%s', self::BASE_COST, $instanceId);
    }

    /**
     * L'instance et le verbe qu'une réponse à la 383.3.a désigne, ou `null` si ce n'en est pas une.
     *
     * **Aucune découpe par la droite** (`#decoupe`), pour la raison de `parseUnplay()` : tout ce qui
     * suit le second deux-points est l'instance, deux-points compris.
     *
     * @return array{verb: 'pay'|'decline', instanceId: string}|null
     */
    public static function parseBaseCost(string $actionId): ?array
    {
        foreach (['pay', 'decline'] as $verb) {
            $prefix = self::BASE_COST . ':' . $verb . ':';

            if (str_starts_with($actionId, $prefix) && $actionId !== $prefix) {
                return ['verb' => $verb, 'instanceId' => substr($actionId, strlen($prefix))];
            }
        }

        return null;
    }

    /**
     * L'instance qu'une reprise désigne, ou `null` si ce n'en est pas une.
     *
     * **Aucune découpe par la droite ici** (`#decoupe`), parce qu'il n'y a rien à séparer : cet
     * identifiant n'a qu'un champ variable et tout ce qui suit le préfixe est l'instance, points
     * compris.
     */
    public static function parseUnplay(string $actionId): ?string
    {
        $prefix = self::UNPLAY.':';

        if (!str_starts_with($actionId, $prefix) || $actionId === $prefix) {
            return null;
        }

        return substr($actionId, strlen($prefix));
    }

    /**
     * Les quatre gestes que porte le plateau d'un siège — épuiser, recycler, et les deux
     * annulations.
     *
     * <a id="un-seul-emetteur-add"></a>
     * **Un seul émetteur pour les deux moments**, et c'est le pendant exact de `#un-seul-emetteur`
     * pour les cartes jouées : la Main Phase (411.1) et l'attente de paiement (445.2.c) offrent le
     * **même** geste sur le **même** plateau, donc une seconde boucle finirait par en oublier une
     * des quatre d'un côté. Ce qui change d'un moment à l'autre est le `type` et la règle des deux
     * activations, jamais la forme ni l'ordre (`#type-et-regle`).
     *
     * <a id="undoable-requis"></a>
     * **Les deux ANNULATIONS ne sont offertes que si la ressource est encore là** (task-33,
     * 2026-08-26). Elles l'étaient inconditionnellement, donc l'offre promettait un geste que
     * `AddAbilities` `#undo` refuse dès que le produit du `[Add]` a servi — un `422` au clic pour
     * un joueur, et une ligne d'`alternatives` qui comptait comme « déclinée » une annulation que
     * rien n'autorisait. La garde est **la même fonction** que celle de l'exécution
     * (`RiftboundSeatOffer` `#annulation-offerte`), lue ici sous forme de verdict déjà calculé.
     *
     * **La clef `undoable` est REQUISE sur toute carte de `adds` et de `floating`, et son absence
     * LÈVE** : un `?? true` réoffrirait le geste faux le jour où un appelant oublierait de la
     * poser, un `?? false` ferait disparaître un geste légitime en silence, et les deux sont pires
     * qu'un plantage. C'est la stance du `default` de `performEngineStep()` et de celui de
     * `RiftboundSeatGestures::KINDS` — un vocabulaire fermé se garde par une exception, pas par un
     * défaut. `self::NOTHING` reste valide : ses trois listes sont vides.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>, permanents?: list<array<string, mixed>>} $base
     * @param string $exhaustRule la règle citée par l'activation de la 164.2.a / 430.2
     * @param string $recycleRule la règle citée par l'activation de la 164.2.b
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId: string, amount?: int}>
     */
    private function addActions(array $base, string $type, string $exhaustRule, string $recycleRule): array
    {
        $actions = [];

        // Tout ce qui donne quelque chose quand on l'épuise : une rune par la règle (164.2.a),
        // un Gear par son texte. Une carte prête s'épuise, une carte épuisée ne se ré-épuise pas
        // — elle se reprend, et seulement tant que ce qu'elle a ajouté est encore au pool. Les
        // deux ne sont donc jamais offertes ensemble, ce qui est ce qui rend le clic gauche
        // unique : l'écran n'a pas à choisir laquelle envoyer.
        foreach ($base['adds'] as $card) {
            if ($card['exhausted'] !== true) {
                $actions[] = $this->cardAction($card, 'exhaust', $exhaustRule, $type);

                continue;
            }

            if ($this->undoable($card)) {
                $actions[] = $this->cardAction($card, 'ready', '430.2', $type);
            }
        }

        // <a id="un-add-a-montant"></a>
        // 204.3.a / 430.2 (task-171) — `add:amount:{X}:{instance}`, un geste par montant de 1 au
        // pool d'Energy (`RiftboundActivatedAdds` `#un-montant-choisi`). Le montant est AVANT
        // l'instance parce qu'un identifiant d'instance porte des deux-points (`#troisieme-segment`).
        // **Servi SANS `instanceId`**, et c'est nommé : le menu contextuel lève sur un geste de
        // carte qu'il ne sait pas composer (`context-menu.js` `actionIdFor`), et composer un
        // montant demande un écran que cette task n'écrit pas (`.agent/plateau.md`
        // `#le-montant-dun-add`). Le moteur l'offre, un siège CPU peut le jouer, l'écran ne le
        // dessine pas encore. Aucune annulation : ce qui a été payé n'est pas un `[Add]` à reprendre.
        foreach ($base['permanents'] ?? [] as $card) {
            $anyAmount = is_array($card['addsAnyAmount'] ?? null) ? $card['addsAnyAmount'] : null;

            if ($anyAmount === null || ($card['exhausted'] ?? null) === true) {
                continue;
            }

            for ($amount = 1; $amount <= (int) $anyAmount['max']; ++$amount) {
                $actions[] = [
                    'id' => self::actionId(self::AMOUNT_VERB . ':' . $amount, (string) $card['instanceId']),
                    'type' => $type,
                    'rule' => $exhaustRule,
                    'cardId' => (string) $card['cardId'],
                    'amount' => $amount,
                ];
            }
        }

        // Le Recycle, lui, est bien propre aux runes : 164.2.b est une des deux capacités que la
        // règle donne à toute rune de base, et aucune autre carte du plateau ne l'a.
        foreach ($base['runes'] as $rune) {
            $actions[] = $this->cardAction($rune, 'recycle', $recycleRule, $type);
        }

        foreach ($base['floating'] as $rune) {
            if ($this->undoable($rune)) {
                $actions[] = $this->cardAction($rune, 'takeback', '164.2.b', $type);
            }
        }

        return $actions;
    }

    /**
     * Le verdict que `RiftboundSeatOffer` a posé — voir `#undoable-requis` pour pourquoi il lève.
     *
     * @param array<string, mixed> $card
     */
    private function undoable(array $card): bool
    {
        if (!isset($card['undoable']) || !is_bool($card['undoable'])) {
            throw new \LogicException(sprintf(
                'Card "%s" reached the add-action enumerator without an `undoable` verdict; '
                .'see RiftboundSeatOffer #annulation-offerte.',
                is_string($card['instanceId'] ?? null) ? $card['instanceId'] : '?',
            ));
        }

        return $card['undoable'];
    }

    /**
     * **338.1 / 359.3.c** — ce que le siège prioritaire peut faire pendant la fenêtre de Reactions.
     *
     * <a id="fenetre"></a>
     * ## Les deux gestes de la 338.1, et l'ordre inverse de celui de la Main Phase
     *
     * ```
     * 338.1.a. Play a Card or Activated Ability that is legally timed.
     * 338.1.b. Pass Priority
     * ```
     *
     * Les deux sont ici depuis la task-12. La première l'est **filtrée par la 813.1.c.1** — « *This
     * can be played during Closed States on any player's turn* » — et le filtre vit une couche plus
     * haut (`RiftboundSeatOffer` `#filtre`) parce que c'est une question de corpus. Ce qui reste
     * dehors est nommé : les **capacités activées** de la 338.1.a, faute d'une carte du corpus dont
     * l'artefact en porte une d'exécutable, et les exceptions de la 338.1.a.3, qu'aucun effet ne
     * crée.
     *
     * **`pass` reste en tête, et ce n'est pas le même argument qu'en Main Phase.** Là-bas c'est la
     * stabilité du journal ; ici c'est que passer est le seul geste **toujours** ouvert : la 339
     * fait de la passe la sortie garantie de la fenêtre, et une liste dont la première entrée
     * dépendrait de la main rendrait deux fenêtres incomparables.
     *
     * `chain:pass_priority` et non `pass` : ce sont deux règles différentes, ce que
     * `ChainProcess::PASS_PRIORITY` dit depuis la task-02 — l'une finit une phase (305), l'autre
     * rend la parole à l'adversaire (339).
     *
     * `play:{id}` et non un troisième préfixe : jouer une Reaction **est** le Process of Play
     * (338.1.a.4 : « *following the steps of playing a card* »), pas un geste voisin. Un préfixe de
     * plus aurait fait croire à l'écran, au journal et au moteur qu'il y a deux façons de jouer
     * une carte.
     *
     * **Les `[Add]` du plateau y sont offerts**, après la passe et avant les cartes, par le même
     * émetteur que la Main Phase et le Showdown, et sous la 338.1.a qui les ouvre : la fenêtre de
     * Reactions est la seconde fenêtre de `#les-taps-du-showdown`, qui dit pourquoi un tap est
     * légal (164.2.a, 430.3) et pourquoi il n'est pas une réponse (430.2.a).
     *
     * @param list<RiftboundPlayableCard> $reactions   813.1.c.1 — celles que l'état Closed autorise
     * @param list<RiftboundActivation>   $activations 813.1.c.2 — et les capacités, que la 338.1.a nomme
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return non-empty-list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}>
     */
    public function forReactionWindow(array $reactions = [], array $activations = [], array $base = self::NOTHING): array
    {
        $actions = [[
            'id' => ChainProcess::PASS_PRIORITY,
            'type' => AwaitingKind::Reaction->value,
            'rule' => '338.1.b',
        ]];

        // 164.2 / 430.3 — `#les-taps-du-showdown` : le plateau avant la main, comme en Main Phase.
        foreach ($this->addActions($base, AwaitingKind::Reaction->value, '338.1.a', '338.1.a') as $action) {
            $actions[] = $action;
        }

        // 338.1.a et non 353 : c'est le même Process of Play, offert par une autre règle. L'écran
        // affiche ce numéro dans sa puce `.rb-ruleref`, et « 353 » y dirait que la Main Phase
        // autorise ce clic, ce qui est faux en Closed State.
        foreach ($this->playActions($reactions, AwaitingKind::Reaction->value, '338.1.a') as $action) {
            $actions[] = $action;
        }

        // 338.1.a — « *Play a Card **or Activated Ability** that is legally timed* », la seconde
        // moitié d'une phrase que la task-12 n'avait pu tenir qu'à moitié faute de processus.
        foreach ($this->activateActions($activations, AwaitingKind::Reaction->value, '338.1.a') as $action) {
            $actions[] = $action;
        }

        return $actions;
    }

    /**
     * **347 / 308.1.a** — ce que le siège qui a le **Focus** peut faire pendant un Showdown.
     *
     * <a id="showdown"></a>
     * ```
     * 347.   During a Showdown, the player with Focus may do one of the following:
     * 347.1. Play a Card or Activated Ability that is legally timed.
     * 347.2. Pass.
     * ```
     *
     * La troisième fenêtre de ce moteur, et elle a la même forme que les deux autres pour une
     * raison qui n'est pas l'élégance : c'est **le même Process of Play** (347.1.a — « *The card or
     * activated ability will start a Chain as normal* »), donc le même `play:{id}`. Ce qui change
     * est le filtre — la 308.1.a n'ouvre qu'`[Action]` et `[Reaction]` — et la règle citée.
     *
     * **`showdown:pass_focus` et non `pass` ni `chain:pass_priority`**, parce que ce sont trois
     * règles et trois conséquences : la 305 finit une phase, la 339 rend la parole sur la Chain, et
     * la 347.2 fait tourner le **Focus**, dont la 347.2.a compte les tours pour fermer la fenêtre.
     * Les confondre ferait qu'une passe de Priority pendant un Showdown fermerait le Showdown.
     *
     * <a id="les-taps-du-showdown"></a>
     * ## Les `[Add]` du plateau y sont offerts, et ils ne sont pas un « Play » de la 347.1.b
     *
     * ```
     * 164.2.a. [E]: [Reaction] — Add [1].
     * 164.2.b. Recycle this: [Reaction] — Add [C].
     * 430.2.   Triggered and activated abilities that Add resources resolve as soon as they are finalized.
     * 430.2.a. Priority and Focus will not pass from Add abilities being finalized or resolving, [...]
     * 430.3.   Activated abilities that Add resources and have the Reaction tag can be activated at any
     *          time that spells or abilities require resources be paid. Example: A player can add
     *          Energy and Power through any means before initiating the process of playing a spell.
     * ```
     *
     * Les deux capacités d'une rune sont `[Reaction]`, donc « *legally timed* » au sens de la 347.1 :
     * le siège qui a le Focus peut taper **avant** d'annoncer sa carte, l'ordre de la Main Phase
     * (task-178, entrée 2 — la session 303 refusait les deux taps puis Gust). Ils viennent du
     * **même** émetteur que la Main Phase et le paiement (`#un-seul-emetteur-add`), juste après la
     * passe et avant les cartes, l'ordre de `forMainPhase()`, et citent la 347.1 comme `play:` —
     * la permission qui les ouvre ici ; les deux annulations gardent le numéro de la capacité
     * qu'elles défont (`#type-et-regle`).
     *
     * **Un tap n'est ni une carte jouée ni une Chain ouverte** : la 430.2 le résout dès sa
     * finalisation et la 430.2.a dit que le Focus ne passe pas. Il ne remet donc pas à zéro la
     * suite de passes de la 347.2.a (`RiftboundShowdownAction` `#un-tap-nest-pas-un-play`), et il
     * n'est pas une RÉPONSE à la fenêtre : `answersIn()` l'écarte du compte que le Smart Pass et
     * `only_legal_action` lisent.
     *
     * @param list<RiftboundPlayableCard> $actions     308.1.a — celles que le Showdown State autorise
     * @param list<RiftboundActivation>   $activations 308.1.a — et les capacités, que la 347.1 nomme
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @return non-empty-list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}>
     */
    public function forShowdown(array $actions = [], array $activations = [], array $base = self::NOTHING): array
    {
        $offered = [[
            'id' => self::PASS_FOCUS,
            'type' => AwaitingKind::Showdown->value,
            'rule' => '347.2',
        ]];

        // 164.2 / 430.3 — `#les-taps-du-showdown` : le plateau avant la main, comme en Main Phase.
        foreach ($this->addActions($base, AwaitingKind::Showdown->value, '347.1', '347.1') as $offer) {
            $offered[] = $offer;
        }

        // 347.1 et non 353 : c'est le même geste, offert par la règle du Showdown.
        foreach ($this->playActions($actions, AwaitingKind::Showdown->value, '347.1') as $offer) {
            $offered[] = $offer;
        }

        // 347.1 — « *Play a Card **or Activated Ability** that is legally timed* », et la 347.1.a
        // ajoute que « *The card **or activated ability** will start a Chain as normal* ». Les deux
        // moitiés de la phrase sont enfin offertes.
        foreach ($this->activateActions($activations, AwaitingKind::Showdown->value, '347.1') as $offer) {
            $offered[] = $offer;
        }

        return $offered;
    }

    /**
     * @param list<RiftboundPlayableCard> $actions
     * @param list<RiftboundActivation>   $activations
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegalInShowdown(
        string $actionId,
        array $actions = [],
        array $activations = [],
        array $base = self::NOTHING,
    ): void {
        foreach ($this->forShowdown($actions, $activations, $base) as $action) {
            if ($action['id'] === $actionId) {
                return;
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal action during a Showdown.', $actionId),
            '347',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * Vérifie qu'un identifiant figure dans l'énumération de la fenêtre — même stance
     * qu'`assertLegal()` : appartenance, pas revalidation.
     *
     * Le refus cite la **338.1** et non la 316.5.a, parce que ce n'est pas la Main Phase qui
     * refuse : la carte peut être parfaitement jouable et simplement ne pas porter `[Reaction]`,
     * auquel cas c'est la 338.1.a.2 qui la refuse — et `PlayCard::assertTiming()` le redit avec le
     * code `not_a_reaction` pour qui contournerait cette liste.
     *
     * @param list<RiftboundPlayableCard> $reactions
     * @param list<RiftboundActivation>   $activations
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegalInReactionWindow(
        string $actionId,
        array $reactions = [],
        array $activations = [],
        array $base = self::NOTHING,
    ): void {
        foreach ($this->forReactionWindow($reactions, $activations, $base) as $action) {
            if ($action['id'] === $actionId) {
                return;
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal action while a Chain is resolving.', $actionId),
            '338.1',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * **353 + 355.2** — les actions de jeu d'une liste de cartes, une par Location valide.
     *
     * <a id="un-seul-emetteur"></a>
     * **Un seul émetteur pour les trois fenêtres**, et c'est ce qui rend la 355.2 impossible à
     * oublier dans l'une d'elles. La Main Phase (353), l'étape Execute (338.1.a) et le Showdown
     * (347.1) offrent le **même** geste — la 338.1.a.4 dit « *following the steps of playing a
     * card* » et la 347.1.a « *will start a Chain as normal* » — donc une unité `[Reaction]` doit y
     * choisir sa Location comme partout ailleurs. Trois boucles auraient fini par n'en déplier que
     * deux ; la 813.3.a prend d'ailleurs soin de rappeler que « *Playing **Units** with Reaction
     * still has the inherent restrictions of playing Units without Reaction* ».
     *
     * Ce qui change d'une fenêtre à l'autre est le `type` et la **règle citée**, jamais la forme.
     *
     * <a id="une-action-par-forme"></a>
     * **Une action par couple (Location, coût déclaré)**, la forme **nue d'abord** (`#troisieme-segment`).
     * L'entrelacement est délibéré — pour chaque Location, la forme nue puis l'accélérée — plutôt
     * que « toutes les nues, puis toutes les accélérées » : un menu contextuel groupe par
     * destination, et la première offerte reste `play:{id}:base`, ce que la politique d'aveu prend.
     *
     * @param list<RiftboundPlayableCard> $plays
     *
     * @return list<array{id: string, type: string, rule: string, instanceId: string, cardId: string, destination?: string, accelerate?: bool}>
     */
    private function playActions(array $plays, string $type, string $rule): array
    {
        $actions = [];

        foreach ($plays as $play) {
            // Une carte qui n'entre nulle part (un sort) n'a aucune Location à nommer : elle rend
            // UNE action sans destination — voir `#deux-formes`.
            $locations = $play->locations() ?: [null];
            $printed = array_map(static fn (?PlayLocation $location): ?string => $location?->id(), $locations);

            // 355.2.b (task-206) — une Location qu'un coût OFFERT impose et que la 355.2.a ne donnait pas
            // (`RiftboundPlayableCards` `#le-cout-dun-lieu`) : elle ne porte que la forme qui l'impose.
            foreach ($play->offeredLocations() as $offered) {
                if (!in_array($offered->id(), $printed, true)) {
                    $locations[] = $offered;
                }
            }

            foreach ($locations as $location) {
                // 356.2.b — la forme nue, puis une par coût additionnel déclarable. `null` en tête
                // parce que ne rien déclarer est toujours légal (805.2 : « *Optional* »).
                // `RiftboundPlayableCards` `#la-forme-declaree-seule` — une forme nue impayable
                // n'est pas énumérée (`options` vide) ; seules ses formes déclarées le sont.
                // 820.1.c.2 (task-206) — une forme est une CLEF : la valeur d'un coût, ou une combinaison de
                // `[Repeat]` (`AdditionalCost` `#les-combinaisons`).
                $forms = $play->optionsFor(null) === []
                    ? $play->declarableForms()
                    : [null, ...$play->declarableForms()];

                if (!in_array($location?->id(), $printed, true)) {
                    $forms = [];
                }

                if ($location !== null && in_array(AdditionalCost::Offered, $play->declarableCostsAt($location), true)) {
                    $forms[] = AdditionalCost::Offered->value;
                }

                foreach ($forms as $form) {
                    $declared = $form === null ? null : AdditionalCost::ofForm($form);
                    // 356.2.b.1 / 356.1.a (task-206) — d'OÙ vient la forme, quand ce n'est pas de la carte
                    // ({@see RiftboundPlayableCard} `#les-provenances-dune-forme`).
                    $provenances = $play->provenancesFor($form, $location?->id());
                    $action = [
                        'id' => self::playActionId($play->instanceId, $location?->id(), $form, $provenances),
                        'type' => $type,
                        'rule' => $rule,
                        // Servis à côté de l'identifiant et jamais découpés dedans : un identifiant
                        // d'instance contient lui-même des deux-points (`#decoupe`).
                        'instanceId' => $play->instanceId,
                        'cardId' => $play->cardId,
                    ];

                    if ($location !== null) {
                        $action['destination'] = $location->id();
                    }

                    if ($declared !== null) {
                        // Servi à côté de `destination` et pour la même raison : le navigateur
                        // COMPOSE l'identifiant (`RiftboundSeatGestures` `#pourquoi`), donc il a
                        // besoin de ce qui le distingue de la forme nue et de rien d'autre.
                        //
                        // La clef est le coût LUI-MÊME (`accelerate` aujourd'hui) et jamais un
                        // littéral : un second optionnel écrirait la sienne plutôt que de se faire
                        // passer pour celui-là (`RiftboundPlayableCard` `#au-plus-un`).
                        $action[$declared->value] = true;
                    }

                    // 820.1.c.2 (task-206) — les instances de `[Repeat]` que la forme déclare, servies pour composer.
                    $ranks = $form === null ? null : AdditionalCost::instancesOfForm($form);

                    if ($ranks !== null) {
                        $action['repeatInstances'] = $ranks;
                    }

                    // 204.2 (task-220) — le X qu'une forme à montant choisi déclare, servi pour composer (`AdditionalCost`
                    // `#un-montant-par-forme`).
                    $amount = $form === null ? null : AdditionalCost::amountOfForm($form);

                    if ($amount !== null) {
                        $action['chosenAmount'] = $amount;
                    }

                    if ($provenances !== []) {
                        // `#la-provenance` — servie à côté de l'identifiant, pour la raison qui y sert déjà
                        // `destination` : le navigateur compose, il ne découpe pas.
                        $action['offeredBy'] = array_map(static fn (FormProvenance $provenance): string => $provenance->id(), $provenances);
                    }

                    $actions[] = $action;
                }
            }
        }

        return $actions;
    }

    /**
     * `play:{instance}`, `play:{instance}:{location}` quand la 355.2 donne un choix, et
     * `play:{instance}:{location}:{coût}` quand la 356.2.b en déclare un.
     *
     * `null` et non `'base'` par défaut : « cette carte n'entre nulle part » et « elle entre à la
     * Base » sont deux choses différentes, et un sort dont l'action dirait `:base` porterait une
     * destination où il n'ira jamais.
     *
     * **Un coût d'UNITÉ sans Location est refusé, et c'est une règle** : la 805.1.a fait
     * d'`[Accelerate]` une capacité d'**unité**, et la 355.2 donne une Location à toute unité —
     * donc `play:{id}:accelerate` décrirait une carte qui déclare un surcoût sans entrer nulle
     * part. Le refus est bruyant plutôt qu'un identifiant que `parsePlay()` relirait de travers.
     *
     * **`[Repeat]` (820) n'y tombe pas**, et la borne est celle du COÛT (`AdditionalCost::
     * unitsOnly()`) plutôt qu'une règle de la famille : la 820 ne réserve rien aux unités, et la
     * majorité des 20 nœuds du corpus sont des **sorts**, qui n'entrent nulle part (359.3.d). La
     * forme `play:{id}:repeat` à deux segments est donc légitime, et `parsePlay()` la relit par la
     * même queue reconnue.
     *
     * <a id="la-provenance"></a>
     * **356.2.b.1 / 356.1.a (task-206) — la provenance d'une forme s'écrit EN QUEUE, après un `@`** :
     * `play:{id}:battlefield:1:offered@{instance du lieu}`, `play:{id}:base@turn`. Une forme imprimée n'en a
     * aucune ({@see FormProvenance} `#trois-provenances`), donc tout identifiant d'avant reste identique. Le
     * séparateur est un caractère qu'aucune instance ni aucune Location n'écrit, et c'est ce qui permet de le
     * détacher avant toute découpe par la droite (`#decoupe`).
     *
     * @param list<FormProvenance> $provenances
     */
    public static function playActionId(
        string $instanceId,
        ?string $destination = null,
        ?string $additionalCost = null,
        array $provenances = [],
    ): string {
        $suffix = implode('', array_map(
            static fn (FormProvenance $provenance): string => self::PROVENANCE_SEPARATOR . $provenance->id(),
            $provenances,
        ));

        return self::bareActionId($instanceId, $destination, $additionalCost) . $suffix;
    }

    /** `play:` sans provenance — la forme d'avant la task-206, inchangée. */
    private static function bareActionId(string $instanceId, ?string $destination, ?string $additionalCost): string
    {
        if ($destination === null) {
            if ($additionalCost !== null && AdditionalCost::ofForm($additionalCost)?->unitsOnly() === true) {
                throw new \LogicException(sprintf(
                    'Rule 805.1.a: "%s" declares the "%s" additional cost without a Location, which only a Unit can have.',
                    $instanceId,
                    $additionalCost,
                ));
            }

            return $additionalCost === null
                ? sprintf('%s:%s', self::PLAY, $instanceId)
                : sprintf('%s:%s:%s', self::PLAY, $instanceId, $additionalCost);
        }

        return $additionalCost === null
            ? sprintf('%s:%s:%s', self::PLAY, $instanceId, $destination)
            : sprintf('%s:%s:%s:%s', self::PLAY, $instanceId, $destination, $additionalCost);
    }

    public static function moveActionId(string $instanceId, string $destination): string
    {
        return sprintf('%s:%s:%s', self::MOVE, $instanceId, $destination);
    }

    /**
     * `#moves` — l'identifiant d'un Move simultané (144.3).
     *
     * @param list<string> $instanceIds
     */
    public static function simultaneousMoveActionId(array $instanceIds, string $destination): string
    {
        foreach ($instanceIds as $instanceId) {
            if (str_contains($instanceId, self::INSTANCE_SEPARATOR)) {
                throw new \LogicException(sprintf('Rule 144.3: instance "%s" cannot be named in a simultaneous Move.', $instanceId));
            }
        }

        return sprintf('%s:%s:%s', self::MOVES, implode(self::INSTANCE_SEPARATOR, $instanceIds), $destination);
    }

    /**
     * `#moves` — les unités et la destination qu'un `moves:` désigne, ou `null` si ce n'en est pas un. La découpe est
     * celle de `parseMove()` (`#decoupe`), par la droite.
     *
     * @return array{instanceIds: list<string>, destination: string}|null
     */
    public static function parseSimultaneousMove(string $actionId): ?array
    {
        $prefix = self::MOVES.':';

        if (!str_starts_with($actionId, $prefix)) {
            return null;
        }

        $single = self::parseMove(self::MOVE.':'.substr($actionId, strlen($prefix)));

        if ($single === null || $single['instanceId'] === '') {
            return null;
        }

        return [
            'instanceIds' => explode(self::INSTANCE_SEPARATOR, $single['instanceId']),
            'destination' => $single['destination'],
        ];
    }

    /**
     * **422 / 811.1.b — l'identifiant d'un Hide**, une carte et le Battlefield qui la recevra.
     *
     * La destination est **toujours** un `battlefield:{n}` (`#hide`) : la 107.3.a n'associe de
     * Facedown Zone qu'à un Battlefield, donc la Base n'est jamais une réponse — d'où la découpe
     * plus simple de `parseHide()`, qui n'a pas les deux formes de `parseMove()` à essayer.
     */
    public static function hideActionId(string $instanceId, string $destination): string
    {
        return sprintf('%s:%s:%s', self::HIDE, $instanceId, $destination);
    }

    /**
     * La carte et le Battlefield qu'un `hide:` désigne, ou `null` si ce n'en est pas un.
     *
     * **La découpe se fait par la DROITE**, la leçon de `parseMove()` `#decoupe` : un identifiant
     * d'instance contient lui-même des deux-points (`p0:main-3:0`). Ici la queue est **de longueur
     * fixe** — deux segments, `battlefield` et son index — parce que la 107.3.a ne met de Facedown
     * Zone qu'aux Battlefields, donc il n'y a pas deux formes de Location à essayer.
     *
     * @return array{instanceId: string, battlefieldIndex: int}|null
     */
    public static function parseHide(string $actionId): ?array
    {
        $prefix = self::HIDE.':';
        if (!str_starts_with($actionId, $prefix)) {
            return null;
        }

        $segments = explode(':', substr($actionId, strlen($prefix)));
        if (count($segments) < 3) {
            return null;
        }

        $destination = implode(':', array_slice($segments, -2));
        $instanceId = implode(':', array_slice($segments, 0, -2));

        if ($instanceId === '') {
            return null;
        }

        try {
            $index = PlayLocation::fromId($destination)->battlefieldIndex();
        } catch (\InvalidArgumentException) {
            return null;
        }

        // 107.3.a — une Facedown Zone est associée à un BATTLEFIELD et à rien d'autre, donc `base`
        // n'est jamais une réponse ici (`#hide`).
        return $index === null ? null : ['instanceId' => $instanceId, 'battlefieldIndex' => $index];
    }

    /**
     * Voir `#activate` — la source, puis le rang de sa capacité dans l'artefact.
     *
     * <a id="emprunte"></a>
     * **479.3 — une capacité EMPRUNTÉE gagne un segment** (task-149, `Heimerdinger, Inventor`) :
     * `activate:{instance}:borrowed:{cardId}:{index}`, le rang se lisant dans la liste de la carte
     * du TEXTE ({@see RiftboundActivation} `#empruntee`). Un identifiant composé de plus, jamais
     * servi tout fait.
     */
    public static function activateActionId(
        string $instanceId,
        int $abilityIndex,
        ?string $borrowedCardId = null,
        // 818.1.c.3 (task-219) — `#la-forme-dun-cout`.
        ?int $form = null,
    ): string {
        $id = $borrowedCardId === null
            ? sprintf('%s:%s:%d', self::ACTIVATE, $instanceId, $abilityIndex)
            : sprintf('%s:%s:%s:%s:%d', self::ACTIVATE, $instanceId, self::BORROWED, $borrowedCardId, $abilityIndex);

        // <a id="la-forme-dun-cout"></a>
        // 818.1.c.3 (task-219) — la FORME d'un coût à alternatives (`RiftboundActivation` `#deux-formes`), en queue
        // derrière le séparateur de la provenance d'un `play:` : `activate:{instance}:{index}@{forme}`. Un coût à une
        // forme n'en écrit aucune, donc tout identifiant d'avant reste identique.
        return $form === null ? $id : $id . self::PROVENANCE_SEPARATOR . $form;
    }

    /**
     * La source et le rang qu'un `activate:` désigne, ou `null` si ce n'en est pas un.
     *
     * <a id="queue-obligatoire"></a>
     * **La découpe se fait par la DROITE comme les deux autres (`#decoupe`), et c'est la plus
     * simple des trois parce que sa queue est OBLIGATOIRE.** `parseMove()` doit essayer deux
     * longueurs (une Location fait un segment ou deux) et `parsePlay()` doit accepter de n'en
     * trouver aucune ; un rang de capacité fait **toujours** exactement un segment, donc le dernier
     * est l'index et tout ce qui précède est l'instance.
     *
     * **Cette forme lève l'ambiguïté que `parsePlay()` doit écarter par une invariante.** Une
     * instance finit elle aussi par un nombre (`p0:base-1:0`), donc « le dernier segment est un
     * entier » ne distinguerait pas les deux si la queue était optionnelle : `activate:p0:base-1:0`
     * se lirait aussi bien « instance `p0:base-1:0` sans rang » que « instance `p0:base-1`, rang
     * 0 ». Rendre le rang obligatoire est ce qui rend la question sans objet — il n'y a pas de
     * capacité sans rang, la 377.1 en numérotant autant qu'il y a de « : ».
     *
     * @return array{instanceId: string, abilityIndex: int, borrowedCardId: string|null, form: int|null}|null
     */
    public static function parseActivate(string $actionId): ?array
    {
        $prefix = self::ACTIVATE.':';
        if (!str_starts_with($actionId, $prefix)) {
            return null;
        }

        // `#la-forme-dun-cout` (task-219) — la forme en queue, détachée avant la découpe par la droite.
        $body = substr($actionId, strlen($prefix));
        $form = null;
        $at = strrpos($body, self::PROVENANCE_SEPARATOR);

        if ($at !== false) {
            if (!ctype_digit(substr($body, $at + 1))) {
                return null;
            }

            $form = (int) substr($body, $at + 1);
            $body = substr($body, 0, $at);
        }

        $segments = explode(':', $body);
        // `explode` rend toujours au moins un élément, donc `array_pop` ne peut pas rendre `null`.
        $index = (string) array_pop($segments);

        // Il faut un rang ET une instance : `activate:0` ne désigne aucune source.
        if ($segments === [] || !ctype_digit($index)) {
            return null;
        }

        // `#emprunte` — `…:borrowed:{cardId}:{index}` : les deux segments avant le rang, lus par la
        // droite comme le reste. Une instance ne contient jamais ce mot.
        $borrowedCardId = null;
        $count = count($segments);

        if ($count >= 3 && $segments[$count - 2] === self::BORROWED) {
            $borrowedCardId = (string) array_pop($segments);
            array_pop($segments);
        }

        return [
            'instanceId' => implode(':', $segments),
            'abilityIndex' => (int) $index,
            'borrowedCardId' => $borrowedCardId,
            'form' => $form,
        ];
    }

    /**
     * L'unité et la destination qu'un `move:` désigne, ou `null` si ce n'en est pas un.
     *
     * <a id="decoupe"></a>
     * **La découpe se fait par la DROITE**, et c'est la seule chose délicate de ce fichier. Un
     * identifiant d'instance contient lui-même des deux-points (`p0:main-3:0`) et une Location aussi
     * (`battlefield:2`), donc ni `explode(':', $id, 3)` ni une découpe par la gauche ne peuvent
     * séparer les deux : `move:p0:main-3:0:battlefield:2` rendrait `p0` et `main-3:0:battlefield:2`.
     * La Location, elle, est **d'un vocabulaire fermé** (`PlayLocation::fromId()` le refuse sinon),
     * donc c'est par elle qu'on entre — on essaie les deux formes qu'elle peut prendre, et
     * l'instance est tout ce qui reste au milieu.
     *
     * `parse()` s'en tire avec un `explode` borné parce que son identifiant n'a qu'un champ
     * variable ; celui-ci en a deux, et un séparateur ne suffit plus à les distinguer.
     * `parsePlay()` emprunte la même découpe depuis que la 355.2 a un producteur, avec une queue
     * **optionnelle** — voir `#queue-optionnelle` pour ce que ça exige en plus.
     *
     * @return array{instanceId: string, destination: string}|null
     */
    public static function parseMove(string $actionId): ?array
    {
        $prefix = self::MOVE.':';
        if (!str_starts_with($actionId, $prefix)) {
            return null;
        }

        $rest = substr($actionId, strlen($prefix));
        $segments = explode(':', $rest);

        // Une Location fait un segment (`base`) ou deux (`battlefield:2`) — jamais plus, la 355.2
        // n'en connaissant que deux formes. On essaie donc la plus longue d'abord, ce qui rend la
        // découpe déterministe sans avoir à deviner où finit l'instance.
        foreach ([2, 1] as $tail) {
            if (count($segments) <= $tail) {
                continue;
            }

            $destination = implode(':', array_slice($segments, -$tail));
            if (!self::namesALocation($destination)) {
                continue;
            }

            return [
                'instanceId' => implode(':', array_slice($segments, 0, -$tail)),
                'destination' => $destination,
            ];
        }

        return null;
    }

    /** `PlayLocation::fromId()` sans l'exception : la Location est un vocabulaire fermé (355.2). */
    private static function namesALocation(string $candidate): bool
    {
        try {
            PlayLocation::fromId($candidate);

            return true;
        } catch (\InvalidArgumentException) {
            return false;
        }
    }

    /**
     * L'instance et la Location que « jouer » désigne, ou `null` si ce n'est pas une action de jeu.
     *
     * <a id="queue-optionnelle"></a>
     * **La découpe se fait par la DROITE comme celle de `parseMove()` (`#decoupe`), à une différence
     * près qui vaut d'être lue : ici la queue est OPTIONNELLE.** Un `move:` porte toujours une
     * destination, donc n'en trouver aucune est une erreur ; un `play:` n'en porte une que pour une
     * unité (`#deux-formes`), donc n'en trouver aucune est la réponse « ce sort n'entre nulle part ».
     *
     * Ce que ça exige, et qui tient : **aucun identifiant d'instance ne doit pouvoir se terminer par
     * ce qui ressemble à une Location.** Une instance s'écrit `{siège}:{zone}-{rang}:{copie}` et
     * finit donc toujours par un nombre, quand une Location finit par `base` ou par
     * `battlefield:{n}` — dont le premier segment est le mot lui-même. `p0:main-3:0` ne peut pas se
     * lire comme une Location, et c'est `PlayLocation::fromId()` qui le décide plutôt qu'une
     * comparaison écrite ici.
     *
     * <a id="le-cout-en-premier"></a>
     * **Le coût additionnel se détache AVANT la Location**, et l'ordre n'est pas un détail : il est
     * en **queue** de l'identifiant (`#troisieme-segment`), donc le laisser en place ferait essayer
     * `battlefield:accelerate` comme Location — que `fromId()` refuserait, et la découpe retomberait
     * silencieusement sur la forme sans destination. Le retirer d'abord rend les deux longueurs de
     * Location relisables telles quelles.
     *
     * **La même invariante que ci-dessus le rend sûr** : le vocabulaire d'`AdditionalCost` est
     * fermé, aucune instance ne finit par un de ses mots (elles finissent par un nombre) et aucune
     * Location non plus (`base`, `battlefield:{n}`).
     *
     * **La provenance se détache EN PREMIER** (`#la-provenance`), avant le coût et la Location : elle est
     * après eux, derrière un séparateur qu'aucun autre segment n'écrit.
     *
     * @return array{instanceId: string, destination: ?string, additionalCost: ?string, provenances: list<string>}|null
     */
    public static function parsePlay(string $actionId): ?array
    {
        $prefix = self::PLAY.':';
        if (!str_starts_with($actionId, $prefix)) {
            return null;
        }

        $parts = explode(self::PROVENANCE_SEPARATOR, substr($actionId, strlen($prefix)));
        $rest = array_shift($parts);
        if ($rest === '' || in_array('', $parts, true)) {
            return null;
        }

        $parsed = self::parseBarePlay($rest);

        return $parsed === null ? null : [...$parsed, 'provenances' => $parts];
    }

    /**
     * La découpe d'un `play:` sans sa provenance (`#queue-optionnelle`, `#le-cout-en-premier`).
     *
     * @return array{instanceId: string, destination: ?string, additionalCost: ?string}|null
     */
    private static function parseBarePlay(string $rest): ?array
    {

        $segments = explode(':', $rest);
        $additionalCost = null;

        if (count($segments) > 1 && AdditionalCost::ofForm(end($segments)) !== null) {
            $additionalCost = (string) array_pop($segments);
        }

        // Une Location fait un segment (`base`) ou deux (`battlefield:2`) — la plus longue d'abord,
        // ce qui rend la découpe déterministe. `count($segments) > $tail` garantit qu'il reste au
        // moins un segment d'instance : `play:base` ne désigne aucune carte.
        foreach ([2, 1] as $tail) {
            if (count($segments) <= $tail) {
                continue;
            }

            $destination = implode(':', array_slice($segments, -$tail));
            if (!self::namesALocation($destination)) {
                continue;
            }

            return [
                'instanceId' => implode(':', array_slice($segments, 0, -$tail)),
                'destination' => $destination,
                'additionalCost' => $additionalCost,
            ];
        }

        // 805.1.a — un coût d'UNITÉ déclaré sans Location ne désigne rien : `playActionId()` refuse
        // de l'écrire, donc le relire serait relire un identifiant que ce moteur n'émet pas. La
        // 820, elle, n'exige aucune Location, et `play:{id}:repeat` se relit sans destination.
        if ($additionalCost !== null && AdditionalCost::ofForm($additionalCost)?->unitsOnly() === true) {
            return null;
        }

        return [
            'instanceId' => implode(':', $segments),
            'destination' => null,
            'additionalCost' => $additionalCost,
        ];
    }

    /**
     * @param array<string, mixed> $rune
     *
     * @return array{id: string, type: string, rule: string, instanceId: string, cardId: string}
     */
    private function cardAction(array $rune, string $verb, string $rule, string $type = self::TYPE): array
    {
        return [
            'id' => self::actionId($verb, (string) $rune['instanceId']),
            'type' => $type,
            'rule' => $rule,
            // Servis à côté de l'identifiant plutôt que déduits de lui : l'écran doit pouvoir
            // relier une action à la carte qu'il dessine sans découper une chaîne, et un
            // identifiant d'instance en contient déjà, des deux-points.
            'instanceId' => (string) $rune['instanceId'],
            'cardId' => (string) $rune['cardId'],
        ];
    }

    public static function actionId(string $verb, string $instanceId): string
    {
        return sprintf('%s:%s:%s', self::ADD, $verb, $instanceId);
    }

    /**
     * **Les RÉPONSES d'une fenêtre** — son offre moins les `[Add]` du plateau.
     *
     * <a id="un-tap-nest-pas-une-reponse"></a>
     * La 430.2.a dit que le Focus et la Priority ne passent pas sur un `[Add]` : taper une rune
     * prépare une réponse, il n'en est pas une. Une fenêtre qui n'offre que sa passe et des taps
     * n'a donc **rien à répondre**, et c'est ce que le Smart Pass (`RiftboundSeatOffer`
     * `#la-liste-entiere`) et `only_legal_action` comptent (`#les-taps-du-showdown`).
     *
     * @template T of array{id: string}
     *
     * @param list<T> $actions
     *
     * @return list<T>
     */
    public static function answersIn(array $actions): array
    {
        return array_values(array_filter(
            $actions,
            static fn (array $action): bool => self::parse($action['id']) === null,
        ));
    }

    /**
     * Le verbe et l'instance d'une action portée par une carte, ou `null` si ce n'en est pas une.
     *
     * `explode` **borné à trois**, et c'est la raison d'être de cette méthode : un identifiant
     * d'instance vaut `p0:rune-3:0`, il contient lui-même des deux-points, et une découpe non
     * bornée rendrait `p0` en croyant rendre l'instance entière.
     *
     * @return array{verb: string, instanceId: string}|null
     */
    public static function parse(string $actionId): ?array
    {
        $parts = explode(':', $actionId, 3);

        if (count($parts) !== 3 || $parts[0] !== self::ADD) {
            return null;
        }

        // `#un-add-a-montant` — `add:amount:{X}:{instance}` : le verbe garde son montant
        // (`amount:{X}`), l'instance reste entière.
        if ($parts[1] === self::AMOUNT_VERB) {
            $amount = explode(':', $parts[2], 2);

            return count($amount) === 2 && ctype_digit($amount[0])
                ? ['verb' => self::AMOUNT_VERB . ':' . $amount[0], 'instanceId' => $amount[1]]
                : null;
        }

        return ['verb' => $parts[1], 'instanceId' => $parts[2]];
    }

    /**
     * Vérifie qu'un identifiant figure dans l'énumération — **appartenance, pas revalidation**.
     *
     * Même stance que `RiftboundMulliganActions::decisionFor()` : la légalité a été établie une
     * fois en construisant la liste, et la recontrôler ici produirait une seconde implémentation
     * de la 305 qui finirait par diverger. Le moteur revérifie derrière, mais il vérifie autre
     * chose — que le tour est bien à cette position-là.
     *
     * @param array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base
     * @param list<RiftboundPlayableCard> $plays
     * @param list<array{instanceId: string, cardId: string, name: string, origin: string, destinations: list<string>}> $moves
     * @param list<RiftboundActivation> $activations
     * @param list<array{instanceId: string, cardId: string, battlefieldIndex: int}> $hides
     * @param list<array{instanceIds: list<string>, destination: string}> $simultaneous
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegal(
        string $actionId,
        array $base = self::NOTHING,
        array $plays = [],
        array $moves = [],
        array $activations = [],
        array $hides = [],
        array $simultaneous = [],
    ): void {
        foreach ($this->forMainPhase($base, $plays, $moves, $activations, $hides, $simultaneous) as $action) {
            if ($action['id'] === $actionId) {
                return;
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a legal action in a Main Phase.', $actionId),
            '316.5.a',
            RefusalCode::ActionNotOffered->value,
        );
    }
}
