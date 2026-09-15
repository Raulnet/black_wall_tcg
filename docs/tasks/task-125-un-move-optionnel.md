# Task 125 — un MOVE optionnel (383.3.a.3, 449.1) : « *When I move, you may move an enemy unit here to a different battlefield* » — deux questions au même rang, l'une après l'autre

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : les deux arrêts existent
(`ResolutionCost` 1.37, `Location` 1.34) et la 88 a déjà écrit qu'un pas peut poser deux questions
séquentielles au même rang.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

`unsupported_effect:optional:move` — **5 cartes à obstacle unique** :

| Carte | Le texte | Ce que le move demande |
|---|---|---|
| `Imposing Challenger` (unl-105-219) | *When I move, you may move an enemy unit here with less Might than me to a different battlefield.* | oui/non, une CIBLE (355.12, `mightBound` 101), une DESTINATION (449.1) |
| `Irresistible Faefolk` (unl-112-219) | *When I move to a battlefield, you may move an enemy unit to that battlefield.* | oui/non, une cible, destination DÉRIVÉE (« *that battlefield* », `ref:location_of_binding` — la 73 la nomme refusée) |
| `Loyal Pup` (sfd-126-221) | *When you defend at a battlefield, you may move me there.* | oui/non, la source, destination dérivée (« *there* ») |
| `Vex, Mocking` (unl-055-219, -a) | *When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield.* | oui/non, la source, destination dérivée |

Le refus est `optional:…:suspends` de la 83 : « *un « you may » dont le pas s'arrête déjà pour sa
propre question (une main ou une case) n'a nulle part où s'écrire* ». La 88 l'a levé pour `play`
(`LimitedPlay` `#deux-questions-un-rang`) : deux questions au même rang, séquentielles, la seconde
remplaçant la première une fois répondue. Un `move` est le même pas avec une case au lieu d'une
carte — et la 73 a écrit la case (`RiftboundLocationChoice`, `destinationsByInstruction()`).

## Ce qui existe, `fichier:ligne`

- `Game/Play/LimitedPlay.php` `#deux-questions-un-rang` (88) — le modèle exact ; `SuspensionStage::
  ResolutionCost` (83, le oui/non nu, `rescost:accept/decline`), `SuspensionStage::Location` (73) ;
- `Game/Effect/EffectStep::$optional` (83) — un pas marqué « you may » ; `EffectExecutor
  ::destinationsForStep()` (73, `#la-destination-dun-move`) ; `StandardMove::destinationsByInstruction()`
  (446.1) ;
- le refus `optional:…:suspends` (`RiftboundEffectCompiler`, 83) ; `ref:location_of_binding`,
  `ref:self_before_move` (73 T2 — les destinations DÉRIVÉES refusées par famille, « *aucune carte au
  premier refus* » à l'époque) ;
- `EmittedEvent.facts` (98) — « *that battlefield* » d'Irresistible Faefolk est le lieu du fait
  `move_completed` (la destination de la source, lisible sur le plateau après le Move) ;
  « *there* » de Loyal Pup est le lieu de la défense (464) ; « *that battlefield* » de Vex est celui
  de la cible stunnée.

## Spécification — deux tranches, un commit chacune

### T1 — le pas

1. **⚖️ n°1 — un `move` optionnel pose ses questions l'une après l'autre** : **option A** — le
   compilateur accepte `optional` sur un `move` (le refus `:suspends` tombe pour ce genre) ; à
   l'exécution, le oui/non de la 383.3.a.3 d'abord (`ResolutionCost` nu) ; accepter ouvre la
   question suivante AU MÊME RANG — la destination (449.1, `Location`) quand elle est choisie —,
   décliner saute le pas (359.3.e.6). La cible d'Imposing Challenger est désignée à la finalisation
   (355.12, la 117). **Option B** — un dixième stage « optional_move » : redirait ce que deux stages
   disent déjà.
2. **⚖️ n°2 — la destination DÉRIVÉE** : **option A** — trois des quatre textes n'ont pas de choix de
   case : « *that battlefield* » (le lieu où la source vient d'arriver — relu sur le plateau,
   `Boardgame::locationOf(source)` après le Move ; ou le lieu de la cible stunnée — relu sur la
   cible liée), « *there* » (le lieu de la défense — `SourceIsInShowdown`/le Battlefield du
   Showdown). Ce sont des LECTURES (359.3.f.1), pas des questions : `ref:location_of_binding`
   gagne un lecteur pour « le lieu d'un objet lié » et « le lieu du fait courant », les deux formes
   qui ont un occupant ; `ref:self_before_move` (l'origine d'avant le Move, que rien ne stocke)
   reste refusée. Aucune question de plus n'est posée pour ces trois. **Option B** — faire choisir
   la case même quand la carte la nomme : offrir PLUS que la carte.
3. Tests : Imposing Challenger — oui puis la case, l'ennemi plus faible déplacé ; non → rien ;
   Irresistible Faefolk — l'ennemi rejoint le lieu d'arrivée sans question ; Loyal Pup — arrive là
   où on défend ; Vex — rejoint la cible stunnée ; un CPU décline (`declines_optional_costs`) — et
   c'est l'aveu à publier.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des cinq, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Vex Mocking, Loyal Pup ou Imposing Challenger.
   0 gel. Le compte de `rescost:decline:` sur ces cartes.
5. Documentation : ce dossier ; `.agent/moteur.md#la-destination-dun-move` (la destination
   dérivée, une phrase) ; `#le-cout-en-resolution` (`optional:…:suspends` perd `move`) ;
   `make measures-index`.

## Hors périmètre — nommé

- **`ref:self_before_move`** (l'origine d'avant le Move) — rien ne la stocke ;
- **une politique CPU qui accepte** — ADR 0065.
