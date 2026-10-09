# Task 02 — Chain, Priority, Focus et états Open/Closed

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Dépend de : 01. Débloque : 03 (premier producteur), puis tout le reste.**

## Objectif

Donner au `Boardgame` le modèle d'état que les règles 309-313 et 325-341 supposent : une
Chain unique avec ses items Pending/Finalized, Priority et Focus comme deux propriétés
distinctes, et l'état Open/Closed **dérivé** de l'existence de la Chain. À la fin de cette
tâche la Chain est encore vide en partie réelle — le premier producteur est la task-03 —
mais le modèle est complet, testé en unitaire, et les invariants lèvent au lieu de se taire.

## Références

- Guideline §39-41 (Chain, Pending, Finalized), §46-47 (Priority, Focus), §43-45
  (Reactions dans les deux sens), RFT-GAME-009/010/015/016/017/018.
- Règles : 309-313 (dont **311** Priority and Focus), 325/327 (Chains), 332 (Handling
  Tasks and Resolving Chain Items), **337-340** (Finalize / Execute / Pass / Resolve),
  400.2, 429.2 (ce qui NE passe PAS par la Chain).
- `.agent/roadmap.md` § « Structure du tour », dernier point : « Lire la chaîne plutôt que
  le tour est le changement à faire, pas un cas particulier à ajouter. »

## Existant

| Quoi | Verdict |
|---|---|
| `Boardgame->chain` (`Zone` publique, vide) | **Mettre à jour.** L'emplacement est bon ; une `Zone` de `CardInstance` ne suffit pas — un Chain Item porte plus qu'une carte (voir spec). |
| `AwaitingKind::Reaction` (309.1.a, sans producteur) | **Conserver** ; cette tâche ne le produit pas encore (il faut un item sur la Chain, task-03), mais elle prépare `awaitedSeat()` à le faire. |
| `RiftboundTurnEngine::awaitedSeat()` — rend le joueur actif parce que 316.5.b et 312.2.a se confondent en Neutral Open | **Mettre à jour** (en fin de tâche) : lire la Chain d'abord, le tour ensuite. C'est LE changement annoncé par la roadmap, pas un cas particulier de plus. |
| `AddAbilities` / `RiftboundActivatedAdds` (capacités `[Add]`, résolution immédiate, 429.2) | **Conserver tel quel.** C'est l'exception documentée : ni Priority ni Focus ne passent. Un test doit désormais prouver qu'elles ne touchent PAS la Chain. |

## Spécification

### 1. Le Chain Item

Un objet dédié (suggestion : `Game/Chain/ChainItem.php`), pas un `CardInstance` nu :

```
ChainItem
├── instanceId          (la carte ou la source de l'ability)
├── controllerIndex
├── kind                (spell | ability — vocabulaire fermé, extensible en task-03)
├── status              (pending | finalized — enum, jamais un booléen)
└── choices             (posé en task-03 : location, modes, targets, coûts optionnels)
```

La Chain elle-même : une liste ordonnée sur `Boardgame`, **au plus une** (327), LIFO à la
résolution. `Boardgame` expose `chainIsEmpty()`, `pushChainItem()`, `topChainItem()`,
`popChainItem()` — et rien qui permette d'en créer une seconde.

### 2. Open/Closed est dérivé, jamais stocké

`turnState()` sur `Boardgame` : Chain non vide → Closed, vide → Open (RFT-GAME-009/010).
Un champ stocké pourrait contredire la Chain ; une dérivation ne le peut pas. Le Showdown
State arrive en task-06 et s'ajoutera à cette dérivation, pas à côté.

### 3. Priority et Focus — deux champs, quatre règles

Deux propriétés distinctes sur `Boardgame` (index de siège nullable chacune), avec les
quatre lois de la 311 encodées dans les mutateurs, pas dans les appelants :

1. gagner Focus donne aussi Priority ;
2. passer Priority ne fait pas perdre Focus ;
3. Focus sans Priority n'autorise aucune Discretionary Action ;
4. en Neutral State, personne n'a Focus.

En Neutral Open, Priority est au Turn Player — c'est ce qui rend `awaitedSeat()` correct
aujourd'hui par coïncidence, et ce que la mise à jour rend explicite : l'attente se lit
`Chain → Priority → tâche du tour`, dans cet ordre.

### 4. Passer Priority est une décision

`PASS_PRIORITY` (RFT-GAME-016) : une Command, donc une ligne `session_decisions`, jamais
une absence de réponse. Le cycle Finalize → Execute → **Pass** → Resolve (337-340) est
implémenté ici sur une Chain à un item : chaque adversaire reçoit son opportunité, un pass
consigné chacun, puis Resolve. La résolution elle-même est un no-op tant que la task-04
n'existe pas — **sauf** pour ce que la task-03 apporte (une Unit entre sur le Board), et
c'est voulu : le cycle est testable avant les effets.

### 5. Codes de refus de la tranche

À créer avec leurs sites (task-01) : au minimum `no_priority`, `chain_not_empty` (une
Discretionary hors Reaction en Closed State), `not_a_reaction`.

## La découpe des pas — TRANCHÉE (Raulnet, 2026-08-12)

Le critère retenu : **un pas se termine là où une fenêtre d'opportunité s'ouvre — jamais
au milieu d'une tâche imposée.** Il remplace le critère « l'état intermédiaire est-il un
état légal ? » de la relecture externe, qui aurait coupé la Channel Phase en deux.

- **Channel 2 runes reste UNE tâche et UN pas**, même en deux mouvements : aucune fenêtre
  ne s'ouvre entre les deux runes. L'animation peut toujours décomposer visuellement.
- **Sur la Chain, l'exemple canonique est `Get Excited!` (ogn-008)** : jouer la carte —
  Chain, choix, paiement du coût, Finalized — est le premier pas ; la fenêtre de
  Reactions s'ouvre ; appliquer sa règle (« Discard 1. Deal its Energy cost as
  damage… ») est le second. La coupure est là parce qu'une Reaction peut s'insérer entre
  les deux et annuler la résolution — c'est la fenêtre qui coupe, pas le nombre
  d'opérations.
- **Chaque Pass de Priority est un pas** : c'est une décision consignée, un humain doit
  pouvoir y être attendu.
- **Conséquence à ne pas subir** : un trigger qui écouterait « quand une rune est
  channelée » entrera en file **après** la tâche complète (les deux runes), jamais entre
  les deux. C'est le prix du verdict, écrit ici pour qu'il soit relu le jour où un tel
  trigger apparaît dans le corpus — le rouvrir sera une conversation, pas un accident.
- **Aucun ajout de ressources n'ouvre jamais de fenêtre** (429.2, précisé par Raulnet le
  2026-08-12) — et le piège à ne pas coder est la carte qui porte `[Reaction]` **sur** sa
  capacité `[Add]` : `Dragonsoul Sage` (unl-093-219, « *Abilities that add resources
  can't be reacted to* », le rappel est imprimé sur la carte). Le keyword dit **quand**
  on peut l'activer — même en Closed State, typiquement pour payer une Reaction ; la
  429.2 dit ce qui se passe **ensuite** : résolution immédiate, hors Chain, personne ne
  peut y réagir, ni Priority ni Focus ne bougent. Les deux sont orthogonaux : implémenter
  « keyword Reaction ⇒ passe par la Chain avec fenêtre » serait faux pour toute cette
  famille (runes, Seals, Dragonsoul Sage). Un `[Add]` n'est donc **jamais** une frontière
  de pas à lui seul, quel que soit son timing d'activation.

## Décisions ouvertes ⚖️

- **`projection.chain`** : exposer la Chain dans la projection dès cette tâche (liste vide
  la plupart du temps) ou avec la task-03 ? Recommandation : avec la task-03, quand elle a
  un producteur — règle « pas de champ sans producteur ».

## Critères d'acceptation

- Unitaires : les quatre lois de la 311 (chacune son test) ; Open↔Closed suit exactement
  la Chain ; une seconde Chain est impossible ; `[Add]` ne crée pas de Chain et ne déplace
  ni Priority ni Focus — **y compris quand la capacité porte le keyword `[Reaction]`**
  (`Dragonsoul Sage`, unl-093-219 : activable en Closed State, résolue immédiatement).
- `awaitedSeat()` : mêmes réponses qu'avant sur Chain vide (aucune régression sur les
  tests du moteur de tour), et le siège prioritaire quand la Chain porte un item.
- Un pass est visible dans `session_decisions` avec son `kind` et son siège.
- `make test`, `make stan` muets.

## Hors périmètre

Poser quoi que ce soit sur la Chain depuis une partie réelle (task-03) ; résoudre un effet
(task-04) ; le Showdown State (task-06) ; `reaction` comme producteur d'`AwaitingKind`
(task-03, quand une carte adverse peut réellement répondre).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Priorité, chaîne, et ce que la Chain attend de ses producteurs — déménagé de `.agent/moteur.md`

- [x] Priorité et chaîne (309-313, 325-331) — **le modèle d'état, et `awaitedSeat()` avec lui**.
      Le changement annoncé ici est fait et il a bien été un changement de *lecture* :
      `Chain → Priority → tâche du tour`, dans cet ordre, au lieu de « rend le joueur actif parce
      que 316.5.b et 312.2.a se confondent en Neutral Open ». La Chain est une liste ordonnée de
      `ChainItem` (statut Pending/Finalized, 329) sur `Boardgame`, unique par construction (330.1) ;
      Open/Closed s'en **dérive** (`TurnState`, 310) et n'est jamais stocké ; Priority et Focus sont
      deux droits distincts dont les quatre lois de la 311 vivent dans les mutateurs de
      `PriorityAndFocus` (313.2 à 313.5), et le cycle FEPR (337-340) tourne sur `ChainProcess`.

      **La Chain a désormais un producteur** : le Process of Play (353, task-03) y pose la carte
      qu'un siège joue. Elle reste vide la plupart du temps et ne porte un item que le temps d'un
      pas — ou le temps d'un paiement (444), ou toute la fenêtre de Reactions depuis la task-04.
      `projection.chain` la sert depuis cette tranche (l'arbitrage de la task-02 renvoyait ce champ
      à son producteur) : items, statut, contrôleur, choix, et la carte décrite — publique, parce
      que la 328 pose le carton face visible.

- [ ] Ce que la Chain attend de ses producteurs, nommé pendant l'écriture pour ne pas le
      redécouvrir :
      - **337.2** — **écrite (task-03)** : un Unit ou un Gear résout dès sa finalisation, donc
        `ChainProcess::finalize()` n'accorde Priority à personne dans ce cas et l'appelant enchaîne
        sur `resolve()`. C'est ce qui prive une unité de fenêtre de Reaction. La troisième moitié de
        la règle, la capacité qui `[Add]`, n'atteint toujours jamais la Chain — la 429.2 la fait
        résoudre à côté (`AddAbilities` docblock `#chain`).
      - **338.1.a** — jouer une carte ou une capacité légalement timée depuis l'étape Execute. Il
        n'y a donc toujours pas de méthode `execute()` sur `ChainProcess` : elle ne saurait faire
        que la moitié de sa règle, l'autre moitié étant le Process of Play lui-même. Le code de
        refus `not_a_reaction` (338.1.a.2), lui, **a désormais son site** : `PlayCard::begin()`
        refuse une seconde carte tant que l'état est Closed.
      - **340.1** — **écrite (task-04)** : `EffectExecutor` exécute les effets de l'item qui
        résout, « *in their entirety* », sans jamais rendre la main au moteur de pas — c'est
        l'atomicité de §52/RFT-GAME-012, garantie par la structure de la boucle plutôt que par une
        vérification. Deux « résolutions » qui ne sont pas des effets l'encadrent : la catégorie de
        Play d'un permanent (359.2, task-03) et le passage au Trash d'un sort (359.3.d).
      - **419.3 — la résolution suspendable, et `Death from Below` (unl-186-219) est le cas
        canonique** (trouvé par Raulnet, 2026-08-14). La Signature de Pyke lit « *Kill a unit at a
        battlefield. Then, if it had 3 [M] or less, you may play this from your trash for
        [rainbow].* » — un choix optionnel **et** un paiement au milieu d'une résolution, ce que
        l'atomicité de la 340.1 ci-dessus ne sait pas faire : les producteurs `pay`/`choice` prévus
        sont tous pré-résolution, et `EffectExecutor` ne rend jamais la main. Le mécanisme de règle
        est la 419.3 (« *Game effects may result in cards being played as part of their
        resolution. This treats Play as a Limited Action. Treat all steps of Play as normal* ») :
        le rejeu est un **nouveau** Chain item, donc une **seconde** fenêtre de Reactions
        (359.3.c) — et pas borné à deux temps, la seconde résolution portant le même texte, la
        boucle continue tant qu'un kill ≤ 3 might et un Power à payer existent. **Deux des trois
        dépendances sont tombées avec la task-16** — le handler `kill` (428.1.a.1) et le ciblage
        (355.8) sont écrits — et la troisième reste : une zone d'origine Trash dans
        `PlayCard::begin()`, distincte du trigger actif au Trash d'Immortal Phoenix (383.2.c.1) et
        de la passive `[Flow]` (829). **L'avertissement en devient plus urgent, pas moins** : la
        carte est plus près d'être jouable, et `EffectExecutor` ne sait toujours pas suspendre.
        `Death from Below` reste d'ailleurs refusée par son `conditional` et son `optional`
        (`unsupported_node`), donc rien ne la joue à moitié aujourd'hui.

        > **LA PREMIÈRE BRIQUE EST POSÉE — tranche 7b de la task-19, 2026-08-24** (⚖️ n°2, Raulnet
        > 2026-08-22 : le mécanisme **minimal**, pas la machinerie). `EffectExecutor` sait
        > s'ARRÊTER : une instruction qui fait choisir dans une main (422.1.a) rend son rang au lieu
        > de s'exécuter, `PlayCard::resolveTopItem()` en fait un état du plateau
        > (`SuspendedResolution`, schéma **1.15** — l'item, le siège, le rang, et combien de
        > désignations restent dues), et `resumeResolution()` reprend au rang **suivant**. L'avis
        > que ce paragraphe donnait — « à connaître avant d'étendre `EffectExecutor`, pas après » —
        > est donc honoré : la suspension existe avant que la 419.3 n'ait besoin d'elle.
        >
        > **Ce qui reste NON payé, et qui est le gros de la 419.3** : le **paiement** en cours de
        > résolution et le **rejeu depuis une zone** (la zone d'origine Trash de `PlayCard::begin()`).
        > Les deux demanderaient une pile de continuations, c'est-à-dire de la généralité qu'aucune
        > carte exécutable ne consomme — ce que la task-04 a déjà payé une fois en écrivant puis
        > retirant une machinerie sans entrée. La brique posée est **bornée à une question par
        > instruction, répondue par le contrôleur, consommée sur place**.
        >
        > Deux subtilités à ne pas reperdre : le
        « it **had** » n'est lisible que par le *look-back* de la 359.3.e.13 (l'unité est déjà au
        Trash, son might vaudrait `null` par la 359.3.e.12 — c'est aussi ce qui fait qu'une
        Reaction qui invalide la cible éteint le rejeu), et l'artefact CardAst — par ailleurs
        complet, `sequence` → `conditional` → `optional` `play` `fromZone: trash` — encode le
        :rb_rune_rainbow: en `alternateCost {power: 1, domain: null}`, où `null` ne distingue pas
        « n'importe quel domaine » (Universal, 163.2.b) d'un domaine non dit. **À connaître avant
        d'étendre `EffectExecutor`**, pas après : une résolution devra pouvoir suspendre.
      - **340.2.a** — le Focus passe au joueur suivant si la résolution a lieu pendant un Showdown.
        **Le Focus a désormais son producteur** (task-06 : 345/464.2.d, `Boardgame::grantFocus()`
        n'est plus refusé par la 313.5), donc l'obstacle a changé de nature : ce qui manque est un
        item de Chain qui résolve **pendant** un Showdown, ce qui suppose qu'on y joue une carte —
        et aucune carte exécutable du corpus ne porte `[Action]`. La 346.1 est la subtilité à ne pas
        perdre le jour où ce sera possible : le Focus **ne passe pas** si la Chain s'est ouverte sur
        un déclenchement ou une capacité `[Add]`, et elle nomme la Combat Chain comme exemple.

        **✅ ÉCRITE LE 2026-08-27 — task-40, tranche 3, et la condition de levée était celle-ci mot
        pour mot.** « *Ce qui manque est un item de Chain qui résolve **pendant** un Showdown* » :
        la cible d'une capacité **déclenchée** (355.5.b) en produit un à **chaque** Attack Trigger,
        donc le trou a cessé d'être théorique — et il ne s'est pas manifesté comme une règle
        manquante mais comme un **gel**.

        La 340.2 retire Priority à tout le monde quand la Chain se vide ; le Showdown, lui, reste
        ouvert, et son détenteur du Focus n'a plus Priority. `awaitedSeat()` rend donc `null` sur un
        plateau que **personne ne peut plus faire avancer**. **Mesuré : 10 parties sur 30 gelaient**,
        sans qu'une seule ligne ne plante — le même comportement que
        `#long-etait-vert-sur-un-gel` avait payé une fois.

        `ChainProcess::returnToAnOpenState()` `#346` l'écrit, appelée par les **deux** sorties d'item
        (`resolve()` et `resolveImmediate()`). Deux choses valent d'être retenues :

        - **le « *chain opened as a result of* » de la 346.1 se DÉRIVE**, sans champ de plus : la
          Chain est une pile, donc le dernier item retiré est le premier posé, c'est-à-dire
          l'opener. Le stocker aurait été une seconde vérité à tenir d'accord avec l'ordre de la
### Ce qu'une relecture externe du tour a ajouté

Une guideline « tour et contrôleur » rédigée hors du dépôt (`.local/`, non suivi) a été relue
contre le moteur le 2026-08-11. L'essentiel confirme ce qui est déjà écrit — un aller-retour = un
pas, pas de mode « phase automatique », les exceptions de premier tour en drapeaux d'état — ou le
redit sous d'autres noms, dont un vocabulaire d'événements que §12.12 interdit et un `TurnEngine`
à collaborateurs de persistance qui casserait la fonction pure. **Quatre points sont du gain net**,
et ils sont reportés ici parce qu'un fichier hors dépôt ne survit à rien.
