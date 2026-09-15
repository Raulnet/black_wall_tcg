# Task 132 — deux FORMES de ciblage (355.9.b, 355.13) : « *another unit* » et « *up to three units* » — huit cartes, deux champs de `TargetRequirement`

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : une restriction de cible est un champ de plus sur `TargetRequirement` (la table de
`RiftboundEffectCompiler:10067-10068` le nomme depuis la 40), et « zéro à N » est une réponse de
plus dans la même offre — la stance de `predict:{rang}:keep` (436.1.a).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

### `targeting_effect:modifier:filter:excludes` — 4 cartes à obstacle unique

| Carte | Le texte | Le nœud (`target.filter.excludes`) |
|---|---|---|
| `Ribbon Dancer` (sfd-038-221) | *When I move to a battlefield, give **another** friendly unit +1 [M] this turn.* | `{a, unit, friendly, excludes {role: self}}` — la SOURCE est exclue |
| `Undertitan` (sfd-175-221) | *When you play me, give your **other** units +2 [M] this turn.* | `{each, unit, friendly, excludes {role: self}}` — un `each` qui exclut la source |
| `Yuumi, Magical Cat` (unl-056-219) | *When I attack or defend, give one of your **other** units here +3 [M] and [Tank] this turn.* | `{a, unit, friendly, is_at_my_battlefield, excludes {role: self}}` — deux pas, même cible |
| `Defiant Dance` (sfd-196-221) | *[Reaction] Give a unit +2 [M] this turn and **another** unit −2 [M] this turn.* | `{a, unit, excludes {role: target_binding, compound_grant_first}}` — la cible du PAS PRÉCÉDENT est exclue |

Le sujet d'un DÉCLENCHEMENT lit déjà `excludes {role: self}` depuis la 80 (« *another friendly
unit* » du sujet, `RiftboundEffectCompiler:3857` `excludesTheSource()`) ; ce qui manque est la même
lecture sur une CIBLE — la 355.9.b (« *restrictions on targets* »). Deux formes : la source (740.1.a
lue à l'envers) et une liaison antérieure (359.3.e.14, un RANG).

### `targeting_effect:deal_damage:determiner:up_to` — 4 cartes à obstacle unique

| Carte | Le texte | Le nœud (`target.determiner: up_to, quantity`) |
|---|---|---|
| `Singularity` (ogn-105-298) | *Deal 6 to each of up to two units.* | `up_to 2`, `{unit}` |
| `Bellows Breath` (sfd-080-221) | *[Repeat] … Deal 1 to up to three units at the same location.* | `up_to 3`, `{unit, is_at_same_location}` — une contrainte de GROUPE (355.11) |
| `Shuriken Flip` (ven-140-166) | *Deal 2 to up to one enemy unit at a battlefield, then move a friendly unit.* | `up_to 1`, `{unit, enemy}` |
| `Piercing Light` (sfd-023-221) | *[Repeat] Deal 2 to a unit at a battlefield, then deal 2 to up to one **other** unit.* | `up_to 1`, `{unit, excludes {role: self}}` — la 355.13 ET la première famille (ici « other » devrait exclure la cible du pas précédent : **vérifier la grammaire**, un `role: self` sur un sort n'a pas de référent) |

```
355.13. If a card specifies that a player chooses "any number" or "up to" some number of Game
        Objects to be affected, they may choose any number of available targets, including zero.
        If they choose zero, the spell or ability can be played without any targets.
```

## Ce qui existe, `fichier:ligne`

- `Game/Play/TargetRequirement.php:98-397` — huit champs, `describe()`, `admits*()` ;
  `RiftboundTargetView::admits()` (le lecteur unique d'une candidate, `#jamais-deux-listes`) ;
  `RiftboundTargetChoice` (355.5, 355.8 `satisfiable()`, 355.10.d.2 la réponse unique) ;
  `RiftboundTargetActions` (`target:{rang}:{instance}`) ; `ChainItem::$choices['target:{rang}']`
  (355.15) ;
- `RiftboundEffectCompiler:3857` `excludesTheSource()` (le sujet, 80), `:7338` `referencedBinding()`
  (`excludes` par liaison dans une EXISTENCE, 84 `#deux-formes-dans-lartefact`), `:10067-10068` (la
  table « nommé, non écrit » : `determiner:up_to` / `:any` = 355.13 / 355.11, « *un choix multiple,
  donc un min/max sur l'attente* » ; `filter:excludes` = « *un champ de plus, mesuré* ») ;
- `RiftboundPredictChoice:25,121` — `predict:{rang}:keep`, « *la sortie : `remaining` tombe à zéro,
  ça OU keep* » (436.1.a, zéro est une réponse) ; `awaiting.detail {remaining}` (422.5) ;
- la politique `first_legal_target` (ADR 0065) ; `EffectExecutor` `each` (un pas sur N objets,
  `#lu-par-cible`).

## Spécification — deux tranches, un commit chacune

### T1 — les deux champs

1. **⚖️ n°1 — « *another* » est une EXCLUSION sur la contrainte, par source ou par rang** :
   **option A** — `TargetRequirement` gagne `excludes: ?TargetExclusion` (le NEUVIÈME champ), un
   vocabulaire fermé de deux formes : `source` (740.1.a lue à l'envers — la candidate n'est pas
   l'instance source, ce que `excludesTheSource()` lit déjà pour un sujet) et `step(rang)` (359.3.e.14
   — la candidate n'est pas l'objet figé dans `choices['target:{rang}']` du pas cité) ; lu par
   `RiftboundTargetView::admits()` en dernier, comme `state`. Un `each` qui exclut (Undertitan)
   est la population moins la source. **Aucun schéma** : rien n'est stocké, la contrainte se
   recompile. **Option B** — deux champs (`excludesSource`, `excludesStep`) : une exclusion est
   une, et un troisième cas demain (« *another Dragon* ») ne doit pas ajouter un champ.
2. **⚖️ n°2 — « *up to N* » est une réponse de plus dans la MÊME offre** : **option A** — la
   contrainte gagne `maximum: ?int` (355.13, « *any number* » = sans borne — `null` — et
   `up_to N` = N) ; l'attente `target` pose jusqu'à N questions successives (`remaining`, la forme
   de la 422.5 servie dans `detail`), et l'offre porte **`target:{rang}:done`** dès la première
   question — zéro est une réponse (355.13, « *including zero* »), exactement `predict:{rang}:keep`
   (436.1.a) ; `done` referme le rang avec les cibles déjà désignées, et un sort à `up_to` est
   JOUABLE sans cible légale (355.13, dernière phrase — la 355.8 ne s'applique pas). La contrainte
   de GROUPE de Bellows Breath (« *at the same location* », 355.11) se lit comme un filtre relatif
   à la PREMIÈRE désignée (les suivantes doivent partager sa Location), sans quoi refus par son nom
   (`up_to:group:same_location`). L'exécution est celle d'un `each` sur les N désignées. **La
   politique CPU désigne les premières candidates jusqu'à N puis `done`** — un aveu nommé, jamais
   « zéro » (une politique qui dirait non à un sort qu'elle a payé) — ADR 0065, publié par la
   mesure. **Option B** — un dixième `AwaitingKind` « multi-cible » : une source de plus n'est pas
   un genre de plus.
3. Piercing Light : si son « *other* » est écrit `excludes {role: self}` par la grammaire sur un
   SORT (aucune source sur le Board), le lire comme `step(rang précédent)` est une SUPPOSITION —
   refuser par son nom (`excludes:self:on_spell`) et le nommer comme trou de grammaire, sauf si
   `compound_grant_first` (Defiant Dance) montre que la grammaire sait écrire la liaison et qu'ici
   elle l'a perdue : mesurer sur l'artefact.
4. Tests : Ribbon Dancer n'offre jamais la source ; Undertitan +2 sur toutes les amies SAUF
   elle-même ; Defiant Dance — la seconde cible ne peut pas être la première (les deux offres
   servies, la seconde sans la première) ; Singularity — 0, 1 ou 2 cibles, `done` à chaque rang,
   6 dégâts à chacune, jouable sur un plateau vide ; Bellows Breath — trois cibles au même lieu,
   une candidate d'un autre lieu retirée après la première ; Shuriken Flip — 0 cible puis le move
   s'exécute quand même (359.3.d) ; un CPU désigne N puis `done`.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des huit, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Singularity, Undertitan ou Yuumi. 0 gel. Le compte
   de `target:…:done` et de cibles désignées par rang. **`make db-e2e` dans la batterie.**
6. Documentation : ce dossier ; `.agent/routing.md` (la ligne `target` du tableau `awaiting.detail`
   gagne `remaining` et la réponse `done`, et la liste des identifiants composés) ;
   `.agent/moteur.md` (le genre `target`, `#plus-de-legalactions`) ; `.agent/plateau.md` — **la
   porte navigateur d'un `done` n'existe pas** (zéro JS), nommée sur le modèle de
   `#predire-au-navigateur` ; `make measures-index`.

## Hors périmètre — nommé

- **`determiner:any` / « *any number* »** avec une contrainte de groupe à somme (355.11, `Fox-Fire`,
  « *total Might 4 or less* ») — un `maximum` sans borne se lit, la somme non ;
- **`choose:determiner:up_to`** (un `choose` de zone hors Board, `:5936`) — même champ, autre
  énumérateur, hors périmètre sauf gratuité mesurée ;
- **une politique CPU qui juge combien** — ADR 0065.
