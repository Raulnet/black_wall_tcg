# ADR 0211 — Le lexique du compilateur One Piece porte les connecteurs, la négation et les valeurs

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.4.1 (cinq points, « un seul ADR » par la règle 3 du découpage) — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.4.1-le-lexique-apres-le-lexeur-le-segmenteur-et-les-selecteurs.md`

## Contexte

Les trois premiers étages du compilateur (E4/2.1 lexeur, E4/2.2 segmenteur, E4/2.3 parseur de sélecteurs) ont dit ce
qui leur manquait sans l'écrire dans une classe : les connecteurs lus d'un fichier provisoire
(`lexicon.en.segmenter.json`) sous un dictionnaire qui n'existait pas, la coordination « or » lue par un détour (le mot
qu'imprime la forme `{type} or {type} type`), `any` seul, la négation d'un filtre, `with a` / `and a` devant un mot-clef,
une couleur et un attribut reconnus sans leur valeur, quatre compositions de catégories non déclarées, le tiret imprimé
pour une puce rendu `unknown`, et les chiffres cerclés lus par leurs plages Unicode. La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR.

## Décision

Chaque fichier changé monte de version ; un fichier de la version précédente signifie ce qui suit :

- **`connectors.json` et `Connectors.schema.json` 1.0** (nouveaux) — cinq entrées sur la forme des dictionnaires de
  l'[ADR 0209](0209-les-dictionnaires-du-compilateur-one-piece-se-referent-aux-mots-clefs-par-role.md) : `then` (4.10.2),
  `if` (4.10.1), `and` et `or` (`rule: null`, le règlement ne les définit pas), `according_to_rules` (8.1.3.3.3),
  chacune avec les lignes du recensement qu'elle couvre (famille `connectors`, et `residue` pour « according to the
  rules »). Ce sont les identifiants que le fichier provisoire nommait sous `segmenter`.
- **`lexicon.en.json` et `Lexicon.schema.json` 1.2** — `connectors` entre dans la liste fermée des dictionnaires et ses
  six formes dans le lexique (`then`, `if`, `and`, `or`, `according to the rules`, `under the rules of this game`, les
  cartes du fichier provisoire) ; `lexicon.en.segmenter.json` est **retiré**. `selector:any_number` gagne `any`
  (OP13-003, EB03-024, OP13-061) ; `selector:has_keyword` gagne `with a {name}` (EB03-059) et `and a {name}` (EB04-027)
  et quitte `unprinted`. Le schéma gagne trois champs :
  - **`values` / `unprintedValues` d'une variable** : `color` mène `red`, `green`, `blue`, `purple`, `black`, `yellow` à
    `rouge`, `vert`, `bleu`, `violet`, `noir`, `jaune` (`OnePieceColor`) ; `attribute` mène `Slash`, `Strike`,
    `Special`, `Wisdom` à `tranche`, `frappe`, `special`, `sagesse` (`OnePieceAttribute`), chaque mot avec ses cartes ;
    `distance` et `interrogation` sont listées sans forme imprimée — aucune carte anglaise ne les imprime dans un texte
    d'effet. Les valeurs des enums restent françaises ;
  - **`position` d'un repli** : le repli `option_dash` (`["•", "-"]`, `position: line_start`) lit le tiret comme la
    puce en tête de ligne seulement (ST07-010, ST07-015) ; un repli positionné n'entre jamais dans le repli global des
    caractères, si bien que le tiret reste un signe moins partout ailleurs ;
  - **`value` d'une forme** : les six chiffres cerclés de `don-symbols:don_rest_symbol` portent leur valeur (`①` 1, `②`
    2, `③` 3, `➀` 1, `➁` 2, `➃` 4) ; le lexeur les lit de là, et seulement eux.

  Un repli `negation` (`read`, marqueurs `without an`, `without a`, `without`, dictionnaire `selector`) dit la négation
  d'un filtre : **un repli et non une entrée** (le nœud porte `negated`, aucun identifiant de dictionnaire ne la nomme)
  **ni une forme d'un filtre** (elle s'imprime devant `Counter`, `[Blocker]`, `[On Play] effect` : une forme par filtre
  la recopierait). Un lexique 1.1 n'a ni connecteurs, ni valeurs, ni tiret, ni chiffres valués : ses lecteurs les
  prenaient ailleurs.
- **`selector.json` et `Selector.schema.json` 1.2** — quatre compositions : `leader` + `character` (« Leader or
  Characters », EB05-001), `don_card` + `character` (EB03-061), `character` + `don_card` (OP06-035, OP07-026),
  `character` + `stage` (OP14-021). Le recensement ne les compte sur aucune ligne à elles (il compte « Leader » et
  « Characters » chacun de son côté) : une composition porte désormais `evidence` (des lignes du recensement) **ou**
  `cards` (les cartes qui l'impriment, vérifiées contre le corpus). Un `selector.json` 1.1 n'a que les quatre
  compositions de l'ADR 0210.
- **`CardAst.schema.json` reste en 1.1** : ni ses `enum` ni sa structure ne changent. Son `Link` (`then`, `if`, `and`)
  reste un vocabulaire du schéma : un lien dit comment une instruction tient à la précédente, et `or` (une
  coordination) et `according_to_rules` (un marqueur d'effet permanent) sont des connecteurs qui ne lient aucune
  instruction ; chacune de ses trois valeurs est une entrée de `connectors.json` de même règle, ce que
  `CompilerDictionariesTest` tient.

## Conséquences

- Les trois étages lisent tout du lexique : le segmenteur ses connecteurs (`connectors.json` par identifiant), le parseur
  de sélecteurs sa coordination (la forme d'un mot de `connectors:or`) et sa négation (le repli `negation`, qu'il ne lit
  que devant un filtre), le lexeur ses chiffres cerclés et son tiret de puce. Aucune signature publique ne change.
- Le tiret imprimé pour une puce est un jeton `bullet` (texte `-`, vue `•`) : 4 `unknown` → 0 sur le corpus.
- Une couleur et un attribut sortent résolus avec leur valeur ; un attribut que la récolte a perdu (« your  attribute
  Characters », OP04-042) reste non résolu.
- Deux sélecteurs des fixtures (`OP13-003 t0.c.object`, `EB01-001 t0.i0.target`) sont lus comme la fixture les écrit ;
  aucune fixture ne change.
- Aucun artefact n'a été produit par un compilateur : rien à migrer.

## Origine

Fiche 1.4.1 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
