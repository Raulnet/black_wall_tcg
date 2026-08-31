# Task 53 — `return` et le `move` D'EFFET (449), les deux handlers de zone

**Cadrée le 2026-08-31, troisième task du plan 4 — affectée à SONNET** : les deux mécanismes
existent (`CardInstance::moveTo()` et la ligne Board/Non-Board de la 124.1 ; `StandardMove` et tout
ce que la 450-453 lui fait faire). **Règle transverse : rejoue la mesure d'entrée ; si elle
contredit ce cadrage sur un point qui change le périmètre, tu t'arrêtes et tu rapportes.**
Zéro schéma attendu, zéro CSS, zéro JS.

## Le fait

```
449.  Spells, Abilities, or other effects may cause a Move to occur.
450.  The Destination becomes Contested if it is an Uncontested Battlefield not controlled by …
451.  Units may cause a Non-Combat Showdown when they Move.
452.  Units may cause Combat when they Move.
453.  When a Move action is complete, perform a Cleanup.   [et move_completed est crié — task-37]
455.  A Recall is when a Permanent is relocated from anywhere to its Base WITHOUT it being a Move.
```

Deux motifs du rapport : `unsupported_effect: return` (**~21** cartes en premier obstacle) et
`unsupported_effect: move` (**~12**) — à re-mesurer en entrée, les chiffres datent d'avant la 52.

## Mesure d'entrée (2026-08-31, sondes rejouables — à REJOUER)

- **`return` : 40 nœuds / 38 cartes.** `toZone` = `hand` avec `owner` par rôle de binding
  (`owner_of_binding` — la 108.7 : la main du PROPRIÉTAIRE, jamais du contrôleur). Determiners :
  `a` ×24, `self` ×9, `each` ×3, `up_to` ×2, `any` ×1. Les `targetTypes` du dictionnaire incluent
  `spell` — un « return a spell » (depuis la Chain) n'est PAS un déplacement de Board, à refuser
  par son nom.
- **`move` : 81 nœuds / 69 cartes.** `toZone` = `battlefield` avec une `location` LIÉE (un binding,
  ou `reference role: self` — « to MY location ») ou `base` avec `owner`/`controller` d'un binding ;
  `fromZone` parfois. Determiners : `a` ×47, `self` ×22, `any` ×6, `up_to`/`each` ×4.
- **`returned` est dans les déclencheurs NEUTRALISÉS** (`inert.no_producer`) : des cartes sont
  jouables aujourd'hui PARCE QUE rien ne produit ce fait. Écrire le handler produit le fait.

## Références

`StandardMove` (`#ganking`, `relocate()` — 719.3.a les attachés suivent, l'émetteur
`move_completed`), `CardInstance::moveTo()` (la ligne 124.1 : dégâts, buff, statuts, attaches
tombent), `Kill`/`Discard` (le modèle d'un handler qui traverse `ExecutableEffect`),
`GameEvent`/`UnemittedEvent` (`#vacuite`), `.agent/moteur.md#grain-action` (le compte des
neutralisés, « le seul chiffre dont une remontée est une bonne nouvelle »), la 359.3.e (cibles
invalides à la résolution — le mistargeting s'applique tel quel), `flattenInto()` `#liaisons`
(359.3.e.14 — les destinations par binding la consomment). Règles par `grep` : 449-455, 124.1,
108.7, 141.1.a.1.

## Spécification — une tranche, quatre ⚖️ tranchés

1. **Le handler `return`** (formes sûres : determiner `a`/`self`, cible sur le Board, `toZone:
   hand` du propriétaire). Il passe par `moveTo()` — la 124.1 fait tomber dégâts/buff/statuts/
   attaches sans une ligne de plus, et un test le constate. **⚖️ n°3 : l'émetteur naît AVEC le
   handler** (le précédent `buff`/`unit_buffed`, mot pour mot) : nommer l'événement selon le
   vocabulaire du corpus (`returned`), le crier sur le GESTE accompli, et re-mesurer les
   déclencheurs neutralisés — les écoutantes de `returned` REVIENNENT au refus, c'est le
   comportement voulu et il se publie comme tel.
2. **Le handler `move` d'effet** : **⚖️ n°1 — la MÊME machinerie que le Standard Move, jamais une
   seconde** : Contested (450), Showdown/Combat (451-452), le Cleanup (453), les attachés
   (719.3.a) et le cri `move_completed` sont GRATUITS si l'effet passe par `StandardMove`/sa
   relocalisation — une seconde implémentation les perdrait un par un en silence. Ce qui diffère
   est la PERMISSION : la 144.4 (destinations d'un geste discrétionnaire) ne borne PAS un Move
   d'effet — la 449 est l'autorité, la destination est celle que l'instruction écrit. Vérifier ce
   que `StandardMove` suppose de son appelant (Main Phase ? le siège actif ?) et nommer chaque
   garde qu'il faut contourner PAR LA RÈGLE plutôt que par un booléen anonyme.
3. **⚖️ n°2 — destinations ouvertes** : `hand` (return) et `base` ; un `battlefield` à Location
   LIÉE (binding ou `role: self`) s'ouvre SEULEMENT si la table de liaisons existante
   (`flattenInto()` `#liaisons`) la résout sans invention — sinon refus par nom
   (`move:to:battlefield:reference`). Les determiners `each`/`up_to`/`any` restent refusés (la
   forme de cible, `requirement()` — vérifier qu'ils tombent déjà là et n'écrivent rien).
4. **⚖️ n°4 — `recall` reste DEHORS** (455 : « without it being a Move » — pas de Contested, pas
   de Showdown, pas de `move_completed`) : un autre effet, une autre task. Le refus par nom si un
   nœud `recall` se présentait sur ce chemin.
5. **Scinder ce qui reste** : les formes refusées de `return` et `move` sortent sous des lignes
   nommées à somme close (le mouvement des six refus opaques précédents).

### Mesures de fin

Coverage avant/après (sommes closes, entrantes listées — attendu : plusieurs sorts, donc la
PREMIÈRE colonne peut bouger pour la première fois depuis la task-35 —, plus-profond comptés),
les deux listes de corpus, **les déclencheurs neutralisés re-mesurés** (la remontée attendue),
`game:measure` Lux/Garen graine par graine + une paire choisie sur ce que le deck JOUE (un bounce
change des issues : σ et victoires peuvent bouger — publier tel quel) ; `make test`/
`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` ; documentation (dossier,
`.agent/moteur.md` `#duree-cpu-53` + `#grain-action` si le compte des neutralisés bouge, bloc
`effects:coverage` du `CLAUDE.md` racine, vocabulaire du rapport).

## Hors périmètre — nommé

`recall` (455) ; « return a spell » (la Chain n'est pas une zone de départ ici) ; les determiners
`each`/`up_to`/`any` ; `place_in_zone`/`play` depuis une zone ; toute politique CPU nouvelle (un
Move d'effet est résolu par l'instruction, pas choisi — et sa CIBLE passe par `first_legal_target`
comme les autres) ; le front (un Move d'effet se voit par la projection existante).
