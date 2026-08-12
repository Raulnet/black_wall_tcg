# Task 02 — Chain, Priority, Focus et états Open/Closed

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
