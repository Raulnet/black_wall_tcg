# Task 216 — le règlement RUP5 : diff, impact, renumérotation, import — et les trois mots-clefs de Radiance DÉCLARÉS

**Cadrée le 2026-10-09**, hors de la série par rang du plan 32 et **insérée entre la 212 et la 213** (décision Raulnet,
2026-10-09 : « *après la 212, avant la 213* »). Raulnet a déposé le 2026-10-09 la révision **RUP5** du règlement
(`src/Plugin/Riftbound/document/tmp/`, répertoire **ignoré par git** — le PDF n'entre jamais dans le dépôt, runbook de la
[task-46](task-46-ingestion-d-un-nouveau-reglement.md), étape 1). C'est le règlement que les 30 noms de Radiance à
mot-clef neuf attendent ([dossier 210, `#attend-le-reglement`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement)).

**Cette task ne fait entrer aucune carte.** Elle rend le dépôt cohérent avec la révision — numéros, index, recensement,
base — et **déclare** les trois mots-clefs ; leur mécanique vient ensuite, une task par mot-clef (Deploy, Disarm, Show
Off), et c'est la task-217 qui les cadre sur le squelette que `make rules-impact` produit (§ 5 du rapport).

## Le fait — ce que la conversion et le diff disent (2026-10-09)

**Le Markdown déposé n'est pas utilisable tel quel, et c'est mesuré** : converti par l'outil en ligne, il a perdu **tout le
gras** (0 `NNN. **Nom**` contre 161 au document suivi — le défaut qui fait perdre 161 des 227 entrées de l'index,
`tools/rules/riftbound/README.md`) et coupe 36 % des règles sur plusieurs lignes. Le candidat est donc **reconverti depuis
le PDF** par le runbook (étape 2, `@opendocsg/pdf2md`) :

```bash
make rules-convert PDF=src/Plugin/Riftbound/document/tmp/RiftboundCoreRulesRUP5_en_EN.pdf OUT=var/rules-convert/rup5.md
# « Forme OK » : 130 séparateurs de page retirés, 3 continuations recollées, 2 451 règles sur une ligne, index 224 entrées
```

| | suivi (`document/RiftboundCoreRules_en_EN.md`) | candidat (`var/rules-convert/rup5.md`) |
|---|---|---|
| révision déclarée | `2026-07-16` | l'en-tête du PDF dit `2026-06-18`, **périmé** : la source officielle dit « dernière mise à jour : 9 octobre 2026 » (Raulnet, 2026-10-09). **Une retouche manuelle, la seule, nommée** : la ligne 3 du candidat porte `2026-10-09`, la date que `game.rules_version` recevra |
| numéros | 2 381 | 2 493 |
| noms en gras | 161 | 166 |
| mots | 56 484 | 63 415 |
| mots-clefs | 800 → 829 (Flow) | + **830 Deploy**, **831 Disarm**, **832 Show Off** ; le jeton **Bomb 187.12** (`[Deploy]` + `[Deathknell]`) ; la 459.1 (un gear non-unité sans Deploy à un Battlefield) |

`make rules-diff NEW=var/rules-convert/rup5.md` : **499 ajoutés, 387 retirés, 540 modifiés, 1 renommé (415.2 « Ready »
→ « Exhausted »), 1 453 inchangés ; 211 renvois résolus, 1 cassé** (133.7.b cite 103.2.d, devenu 103.3.d — un défaut du
document officiel, pas de la conversion). **Le bloc des actions de jeu est décalé** : +1 de 386 à 445, **+2** de 446 à 491
(deux règles insérées), plus des +1 épars (103, 108.4, 143.2, 191, 323 en −1, 355.17, 805, 811). Sur les « retirés »,
**196 se retrouvent au même texte sous un autre numéro et quatre seulement disparaissent** (323.9.a, 413.4.b, 419.3.b,
419.4.b) — la renumérotation est mécanique pour l'essentiel.

`make rules-impact NEW=var/rules-convert/rup5.md DATE=2026-10-09 SET=RUP5` (`docs/rules-impact-2026-10-09.md`, à côté de `docs/rules-diff-2026-10-09.md` — écrits au cadrage, T0 faite) :

| Ce que la révision fait | Règles | Citations | structurelles (code) | documentaires | historiques |
|---|---|---|---|---|---|
| **décale** un bloc | 707 | 17 201 | 2 044 | 11 207 | 3 950 |
| modifie un texte | 161 | 7 981 | 770 | 5 273 | 1 938 |
| retire | 387 | 6 491 | 672 | 4 272 | 1 547 |
| renomme | 1 | 18 | 3 | 14 | 1 |
| ajoute | 499 | 0 | — | — | — |

Section 1 : **78 couples `sed`** proposés, non appliqués. Section 1 bis : les citations structurelles du bloc dans **40
fichiers** (`match`, enums, dictionnaires, docblocks de `Game/Action/*`, `ChainItem`, `Combat*`, `Boardgame`…). Section 2 :
40 règles au texte changé que le code cite (411.1 : 69 citations ; 340.1 : 49 ; 419.3 : 30 ; 355.9.a : 26…). Section 4 :
40 règles retirées encore citées (422.1.a : 473 citations ; 477.2 : 221 ; 444.2.c : 169 ; 390.2 : 163…) — presque toutes
déplacées, pas disparues.

## Ce que la task fait — les sept étapes du runbook, et ce que chacune ajoute ici

0. **La date et la source** (étape 1) — **faite au cadrage** : Raulnet a vérifié la source (« dernière mise à jour : 9 octobre
   2026 »), le candidat porte `2026-10-09` en ligne 3 ; le lien vers la source officielle va dans le message de commit de
   l'étape 6 (le demander si absent).
1. **Le diff et l'impact dans `docs/`** (étapes 4-5) — **faits au cadrage** : `docs/rules-diff-2026-10-09.md` et
   `docs/rules-impact-2026-10-09.md`, commités tels quels ; ils se **traitent ligne à ligne** par les tranches suivantes :
   chaque ligne finit cochée, renumérotée ou ouverte en task.
2. **La renumérotation documentaire** (section 1) : les 78 couples `sed`, relus un par un (un couple qui recouvre un
   numéro d'une autre nature — un numéro de task, une version — ne s'applique pas), appliqués aux citations
   **documentaires** seules (docblocks narratifs, `.agent/`, ADR), **commités à part** : « *renumérotation 386–491
   (RUP5)* ». Un `git diff --stat` à côté du compte attendu (11 207) est la preuve.
3. **Les citations structurelles** (section 1 bis, 2 044 dans 40 fichiers) : **jamais par `sed`** — chaque numéro dans un
   `match`, un enum, un dictionnaire (`EffectEventMap.json`, `Lexicon`…) ou un test nommé par sa règle se relit avec ce
   que le code en fait, et se renumérote à la main, fichier par fichier, un commit par famille (`Game/Action/`, `Chain/`,
   `Combat/`, `Decision/`, dictionnaires, tests).
4. **Les retirées, la renommée, les textes changés** (sections 4, renommé, 2) : les quatre règles vraiment disparues
   (323.9.a, 413.4.b, 419.3.b, 419.4.b) — ce que le code en faisait, et par quoi la révision le remplace ; 415.2 « Ready »
   → « Exhausted » (la section renommée, à relire avec `Exhaust` de la 211) ; les 40 règles au texte changé que le code
   cite : **une ligne chacune**, « le comportement change / ne change pas », et une tranche ouverte dans la task-217
   quand il change. Rien d'autre n'est écrit ici.
5. **L'historique** (section 3) : une **note datée en tête** des dossiers `docs/tasks/` et ADR touchés — « *numéros de la
   révision 2026-07-16 ; voir la table de la task-216* » — le texte ne bouge pas (règle de `.agent/conventions.md`).
6. **Installer** (étape 6) : le candidat remplace `document/RiftboundCoreRules_en_EN.md`, `make rules-index GAME=riftbound`
   régénère l'index, les 45 sections (le compte peut changer) et le recensement ; `make rules-check` vert ; le lien de la
   source dans le message de commit. La traduction `fr_FR` reste à sa révision (translation-only, non câblée).
7. **Importer** (étape 7) : `riftbound:rules:import --dry-run` (« N renvois résolus, 0 cassé » — le renvoi 133.7.b →
   103.2.d sera le **1 cassé** attendu, à nommer, pas à corriger dans le document), `make db`, `make db-test`, `make
   db-e2e` ; `game.rules_version` porte la date vérifiée ([ADR 0085](../adr/0085-la-revision-du-reglement-est-sur-game.md)).
8. **Déclarer les trois mots-clefs** : `KeywordDictionary.json` gagne `deploy` (830, Passive + Triggered, sur Gear),
   `disarm` (831, Triggered, Attack Trigger, « Disarm X », X omis = 1, sommé 831.2) et `show_off` (832, Passive, « [Show
   Off] [Object] », décidé à la finalisation 832.1.c.2) **avec leur numéro et leur forme, sans aucune mécanique** ; le jeton
   Bomb (187.12) au vocabulaire des jetons ; `make keywords-discover` → **0 terme inconnu** ; `make keywords-long-forms`
   relu (le rappel de Disarm est imprimé en toutes lettres sur `Clanging Sentry`). Mesure : `make ast-generate`,
   `make ast-report` avant/après (les 38 impressions en attente changent d'artefact — de `unresolved` vers un refus
   nommé par mot-clef — et **aucune n'entre**), `make effects-coverage` et `var/set-coverage.php` : RAD inchangé en
   compte de refusées, les cinq Sets publiés à zéro.
9. **La batterie et la mesure** : `make test`, `make stan`, `make cs`, `make docs-check`, `make rules-check`,
   `make check-anchors`, `make moteur-check GAME=riftbound` ; Lux / Garen 30 parties graine par graine, **identique attendu**
   (aucune ligne de moteur ne change de comportement dans cette task — un déplacement serait un défaut) ; 0 gel.
10. **La documentation** : ce dossier (Livrée, écarts, Mesures : les comptes du diff et de l'impact, ce qui a été
    renuméroté par `sed`, à la main, laissé ; Journal des .agent — `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une
    règle » (227 entrées → le nouveau compte), `.agent/database.md` (le tableau des règlements chargés : 2 332 règles →
    le nouveau compte, la révision), `tools/rules/riftbound/README.md` (**une reconversion de plus, mesurée** : ce que
    RUP5 a coûté), **le cadrage de la task-217** (accompagner RUP5 : les 499 règles nouvelles par famille, d'abord Deploy /
    Disarm / Show Off, puis le reste à tarifer ou à écarter nommément).

## Ce qui existe (fichiers)

- le runbook : `src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement » ; `tools/rules/riftbound/` (les huit
  scripts, `rules.mk`), `docs/rules-citations.md` (le recensement, 57 627 citations) ;
- le précédent : [task-46](task-46-ingestion-d-un-nouveau-reglement.md) (le runbook, écrit en ingérant la révision
  2026-07-16), [task-47](task-47-impact-d-un-diff-de-regles.md) (l'impact, ses cinq sections, « traité » défini) ;
- `KeywordDictionary.json` (26 mots-clefs, version 1.1), `riftbound:keywords:discover` / `long-forms` (78) ;
- `RiftboundRulebookParser`, `riftbound:rules:import`, `game.rules_version` (ADR 0085) ;
- le candidat : `var/rules-convert/rup5.md` (+ `.raw.md`, `.index.md`), **non suivi** — à reconvertir si perdu.

## Tranches

- **T0** — relevé d'entrée : reconvertir le candidat dans le worktree (ou le recopier depuis `var/rules-convert/rup5.md` de
  l'arbre principal, ligne 3 à `2026-10-09`), rejouer `rules-diff` et vérifier qu'il rend les mêmes comptes que `docs/`.
- **T1** — la renumérotation documentaire par `sed` (78 couples relus), un commit à part.
- **T2** — les citations structurelles à la main (40 fichiers, un commit par famille) ; les quatre disparues et la renommée.
- **T3** — les 40 textes changés cités par le code : une ligne chacune ; les notes datées de l'historique.
- **T4** — installer, index, recensement, import, `make db` / `db-test` / `db-e2e`, `rules-check` vert.
- **T5** — les trois mots-clefs déclarés, le jeton Bomb, `keywords-discover` à zéro, la mesure CardAst et couverture.
- **T6** — la batterie, Lux / Garen identique, la documentation, le cadrage de la 217.

## Sortie attendue

Aucune carte n'entre ; RAD reste à son compte de refusées (18 · 72 · 87 au cadrage, ou ce que la 212 aura laissé), les
cinq Sets publiés à zéro. `make rules-check` vert sur la révision RUP5, `docs/rules-citations.md` régénéré sur les
nouveaux numéros, `game.rules_version` à `2026-10-09`, `keywords-discover` à zéro. CardAst **2.181 ou suivant** (le
dictionnaire change de version : 1.2). Aucun schéma d'état. **Un ADR** (la révision installée, ses décalages, ce que les
quatre règles disparues deviennent — le prochain numéro au lancement). **Un ⚖️, tranché d'avance** : les trois mots-clefs
sont *déclarés* ici et *interprétés* dans trois tasks à part (une par mot-clef), jamais dans celle-ci.
