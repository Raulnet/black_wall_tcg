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

<a id="correspondance"></a>
## Table de correspondance — révision 2026-07-16 → 2026-10-09

**818 numéros** de la révision 2026-07-16 changent de numéro ; tout autre numéro est inchangé. Une ligne `NNN.*` dit
que la règle de tête ET toutes ses sous-règles suivent (`422.1.a` → `423.1.a`) ; la dernière colonne porte les seules
exceptions. Elle est **alignée par le texte** (`difflib` sur les deux documents, puis vingt appariements relus à la main)
et non sur les seuls blocs décalés du diff : `422.1.a` (473 citations) est « retirée » pour `make rules-diff` parce que
sa voisine a changé, et elle est simplement devenue `423.1.a`. Les **cinq disparues** sont redirigées vers la règle qui
porte aujourd'hui ce qu'elles disaient — voir [`#les-disparues`](#les-disparues).

| Ancien | Nouveau | Exceptions |
|---|---|---|
| 103 | — | 103.1 → 103.2, 103.1.a → 103.2.a, 103.1.b → 103.2.b, 103.1.b.1 → 103.2.b.1, 103.1.b.2 → 103.2.b.2, 103.1.b.3 → 103.2.b.3, 103.1.b.4 → 103.2.b.4, 103.1.b.5 → 103.2.b.6, 103.2 → 103.3, 103.2.a → 103.3.a, 103.2.a.1 → 103.3.a.1, 103.2.a.2 → 103.3.a.2, 103.2.a.3 → 103.3.a.3, 103.2.b → 103.3.b, 103.2.b.1 → 103.3.b.1, 103.2.b.2 → 103.3.b.2, 103.2.c → 103.3.c, 103.2.d → 103.3.d, 103.2.d.1 → 103.3.d.1, 103.2.d.2 → 103.3.d.2, 103.2.d.3 → 103.3.d.3, 103.2.e → 103.3.e, 103.3 → 103.4, 103.3.a → 103.4.a, 103.3.a.1 → 103.4.a.1, 103.3.b → 103.4.b, 103.4 → 103.5, 103.4.a → 103.5.a, 103.4.b → 103.5.b, 103.4.c → 103.5.c |
| 108 | — | 108.4.d → 108.4.e |
| 143 | — | 143.2.a → 143.2.b, 143.2.b → 143.2.c, 143.2.b.1 → 143.2.c.1 |
| 191 | — | 191.1 → 191.2, 191.2 → 191.3, 191.2.a → 191.3.a, 191.2.b → 191.3.b, 191.2.c → 191.3.c, 191.3 → 191.4, 191.3.a → 191.4.a, 191.3.b → 191.4.b, 191.3.c → 191.4.c, 191.3.d → 191.4.d, 191.4 → 191.5, 191.4.a → 191.5.a, 191.4.a.1 → 191.5.a.1, 191.4.b → 191.5.b, 191.4.c → 191.5.c, 191.4.d → 191.5.d, 191.4.e → 191.5.e |
| 204 | — | 204.3.a → 204.1.c, 204.3.b → 204.3.a |
| 323 | — | 323.4 → 808.1.d.2 *(disparue)*, 323.5 → 323.4, 323.6 → 323.5, 323.7 → 323.6, 323.8 → 323.7, 323.8.a → 323.7.a, 323.9 → 323.8, 323.9.a → 323.9 *(disparue)*, 323.10 → 323.9, 323.11 → 323.10, 323.11.a → 323.10.a, 323.12 → 323.11, 323.13 → 323.12, 323.14 → 323.13 |
| 355 | — | 355.17 → 355.18 |
| 386.* | 387.* | — |
| 387.* | 388.* | — |
| 388.* | 389.* | — |
| 389.* | 390.* | — |
| 390.* | 391.* | — |
| 391.* | 392.* | — |
| 392.* | 393.* | — |
| 393.* | 394.* | — |
| 394.* | 395.* | — |
| 395.* | 396.* | — |
| 396.* | 397.* | — |
| 397.* | 398.* | — |
| 398.* | 399.* | — |
| 399.* | 400.* | — |
| 400.* | 401.* | — |
| 401.* | 402.* | — |
| 402.* | 403.* | — |
| 403.* | 404.* | — |
| 404.* | 405.* | — |
| 405.* | 406.* | — |
| 406.* | 407.* | — |
| 407.* | 408.* | — |
| 408.* | 409.* | — |
| 409.* | 410.* | — |
| 410.* | 411.* | — |
| 411.* | 412.* | — |
| 412.* | 413.* | — |
| 413.* | 414.* | — |
| 414.* | 415.* | — |
| 415.* | 416.* | — |
| 416.* | 417.* | — |
| 417.* | 418.* | — |
| 418.* | 419.* | — |
| 419.* | 420.* | — |
| 420.* | 421.* | — |
| 421.* | 422.* | — |
| 422.* | 423.* | — |
| 423.* | 424.* | — |
| 424.* | 425.* | — |
| 425.* | 426.* | — |
| 426.* | 427.* | — |
| 427.* | 428.* | — |
| 428.* | 429.* | — |
| 429.* | 430.* | 429.3.a → 430.2 |
| 430.* | 431.* | — |
| 431.* | 432.* | — |
| 432.* | 433.* | — |
| 433.* | 434.* | — |
| 434.* | 435.* | 434.1.h → 435.1.i |
| 435.* | 436.* | — |
| 436.* | 437.* | — |
| 437.* | 438.* | — |
| 438.* | 439.* | — |
| 439.* | 440.* | — |
| 440.* | 441.* | — |
| 441.* | 442.* | — |
| 442.* | 443.* | — |
| 443.* | 444.* | — |
| 444.* | 445.* | — |
| 445.* | 447.* | — |
| 446.* | 448.* | — |
| 447.* | 449.* | — |
| 448.* | 450.* | — |
| 449.* | 451.* | — |
| 450.* | 452.* | — |
| 451.* | 453.* | — |
| 452.* | 454.* | — |
| 453.* | 455.* | — |
| 454.* | 456.* | — |
| 455.* | 457.* | — |
| 456.* | 458.* | — |
| 457.* | 459.* | — |
| 458.* | 460.* | — |
| 459.* | 461.* | — |
| 460.* | 462.* | — |
| 461.* | 463.* | — |
| 462.* | 464.* | — |
| 463.* | 465.* | — |
| 464.* | 466.* | 464.2.d → 466.2.c.1.a *(disparue)*, 464.2.e → 466.2.d, 464.2.e.1 → 466.2.d.1, 464.2.f → 466.2.e, 464.2.f.1 → 466.2.e.1, 464.2.g → 466.2.f |
| 465.* | 467.* | — |
| 466.* | 468.* | — |
| 467.* | 469.* | — |
| 468.* | 470.* | — |
| 469.* | 471.* | — |
| 470.* | 472.* | — |
| 471.* | 473.* | — |
| 472.* | 474.* | — |
| 473.* | 475.* | — |
| 474.* | 476.* | — |
| 475.* | 477.* | — |
| 476.* | 478.* | 476.1 → 478.2, 476.2 → 478.3, 476.3 → 478.4 |
| 477.* | 479.* | 477.1 → 479.2, 477.1.a → 479.2.a, 477.1.a.1 → 479.2.a *(disparue)*, 477.1.b → 479.1, 477.1.b.1 → 479.1.b, 477.1.b.1.a → 479.1.b.1, 477.1.b.1.b → 479.1.c, 477.1.b.2 → 479.1.b, 477.1.c → 479.2.b, 477.2 → 479.3, 477.2.a → 479.3.a, 477.2.b → 479.3.b, 477.2.c → 479.3.c, 477.3 → 479.4, 477.3.a → 479.4.a, 477.3.b → 479.4.b, 477.3.c → 479.4.c, 477.3.d → 479.4.d, 477.3.e → 479.4.e, 477.3.e.1 → 479.4.e.1, 477.3.e.1.a → 479.4.e.1.a, 477.3.e.1.b → 479.4.e.1.b, 477.3.e.2 → 479.4.e.2, 477.3.e.2.a → 479.4.e.2.a, 477.3.e.2.b → 479.4.e.2.b |
| 478.* | 480.* | — |
| 479.* | 481.* | — |
| 480.* | 482.* | — |
| 481.* | 483.* | — |
| 482.* | 484.* | — |
| 483.* | 485.* | — |
| 484.* | 486.* | — |
| 485.* | 487.* | — |
| 486.* | 488.* | — |
| 487.* | 489.* | — |
| 488.* | 490.* | — |
| 489.* | 491.* | 489.8.b → 491.8.b.1 |
| 751 | — | 751.1 → 753 *(disparue)* |
| 805 | — | 805.1 → 805.1.a, 805.1.a → 805.1.b, 805.1.a.1 → 805.1.b.1, 805.1.a.2 → 805.1.b.2 |
| 811 | — | 811.1.d.2.a → 811.1.d.4, 811.1.d.3 → 811.1.d.5 |

<a id="les-disparues"></a>
## Les règles qui disparaissent — cinq, et non les quatre du diff

`make rules-diff` en nommait quatre (323.9.a, 413.4.b, 419.3.b, 419.4.b) parce qu'il apparie par numéro puis par texte
identique. L'alignement par texte en trouve **cinq autres** pour trois des siennes : 413.4.b, 419.3.b et 419.4.b ne
disparaissent pas, elles sont **414.4.b, 420.3.b et 420.4.b** à un mot près (« *creating* » → « *instructing* », « *and
conditional clauses* », le renvoi 431 → 432). Les vraies disparues, et ce que le code en faisait :

| Ancien | Ce qu'il disait | Ce que la révision met à la place | Le code | Redirigé vers |
|---|---|---|---|---|
| 323.4 | « *3a. All Units that have Lethal Damage … and that have Deathknell … will trigger such abilities now* » | l'étape disparaît de la 323 ; le Kill devient « 3a » (323.4) et la 808.1.d.2 (inchangée) dit toujours que le déclenchement part **avant** que la carte ne bouge | `Cleanup::deathTriggers()` reste, son fondement est la 808.1.d.2 — **comportement inchangé** | 808.1.d.2 |
| 323.9.a | « *The Combat remains Staged … as long as there are Units present from two opposing players* » | la 323.8 gagne « *and that has no ongoing Combat* », la 323.9 (7a) dit quand le Staged tombe | `Battlefield::combatStaged()` dérive déjà le Staged de la présence — **inchangé** | 323.9 |
| 464.2.d | « *3. The Attacker gains Focus.* » | l'étape disparaît ; la 466.2.c.1.a (« *If a showdown opens as part of combat, this player gains Focus* ») et la 466.2.c.1.b (« *If a showdown was already ongoing … the player who has Focus maintains their Focus* ») restent | `CombatProcess` donne le Focus à l'Attacker à l'ouverture — **à relire** : la 466.2.c.1.b le refuse si un Showdown était en cours, tranche [217 n°3](task-217-accompagner-rup5.md#t3-focus) | 466.2.c.1.a |
| 477.1.a.1 | « *Assignment of Might is dealt with in this layer* » (couche Trait) | la 479.2.a énumère « *Base Might, Base Might Bonus* » parmi les traits de la couche Trait | `ModifierOperation::SetTrait` — **inchangé** | 479.2.a |
| 751.1 | « *Making new choices … requires a player to choose … that were previously not being chosen* » | la 753 dit le **contraire** : « *a player must choose to remake all choices … even if they choose to make the same* » | aucune citation structurelle ; tranche [217 n°4](task-217-accompagner-rup5.md#t4-nouveaux-choix) | 753 |

La **415.2 « renommée »** (« *Ready* » → « *Exhausted* ») est un **artefact du décalage**, pas un renommage : le numéro
415.2 portait l'état « *Ready* » (aujourd'hui 416.2) et porte désormais l'état « *Exhausted* » (anciennement 414.2),
chacun sous sa section d'action — `Exhaust` (415, la 211) et `Ready` (416). Aucun nom de règle ne change ;
`TargetState` cite `415.1` pour Exhausted et `416.2` pour Ready, les deux justes dans la révision.
