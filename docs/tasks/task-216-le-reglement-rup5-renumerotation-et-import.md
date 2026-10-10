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

## Livrée

**Provenance** : dépôt Raulnet, 2026-10-09 — source officielle : <https://cmsassets.rgpub.io/sanity/files/dsfx7636/news_live/bb7eef6a1a8819fc72d77b94c9ef270e970852a0.pdf>, dernière mise à jour 2026-10-09.

Sur `main` `ae634962`, dans l'ordre des tranches :

| Tranche | Commit | Ce qu'elle fait |
|---|---|---|
| T1 | `2d9a2182`, `965e7df2` | **11 585 citations documentaires** renumérotées dans 835 fichiers, plus cinq commentaires de gabarit hors recensement ; les cinq disparues redirigées ; les étiquettes « 3a / 3b » du Cleanup suivent (le Kill est « 3a ») |
| T3 (historique) | `3daa8e4d` | une **note datée** en tête de **192 dossiers de task et 99 ADR** — leur texte ne bouge pas |
| T2 | `f250b7f4` · `1605cb82` · `5106d406` · `fd3e286f` · `81e783e8` · `c1d06531` · `8bd82ebd` · `1cdf7c30` | **2 162 citations structurelles** par famille (Game/Action et le noyau 36, Chain/Play/Effect/Trigger 301, Combat/Layers 47, Decision 7, Service/Command/Query 99, dictionnaires 338, tests 1 334), puis à la main : les bornes des Game Actions, cinq motifs d'exception, cinq étiquettes de gabarit |
| T4 | `e2a7239c` | le document RUP5 installé, l'index, les sections (38, puis 45 après la retouche des sept titres), le recensement ; `make db` / `db-test` / `db-e2e` ; `game.rules_version` = `2026-10-09` ; neuf identifiants des scénarios e2e (JSON) ; six tests qui comptaient le règlement |
| T5 | `7c410135` | `deploy`, `disarm`, `show_off` déclarés (KeywordDictionary 1.2), `Bomb` au vocabulaire (TagDictionary 1.1), CardAst **2.182** ; trois tests de corpus suivent la mesure |
| T6 | `48f33fd4` · `96acd37b` · (suivant) | les sept titres rétablis (décision Raulnet), les cinq assertions e2e, le PDF RUP5 qui **remplace** le PDF suivi et la révision 2026-07-16 (`.pdf` + `.md`) dans `document/history/` |
| T6 | `095c4c2b` | la documentation, l'ADR 0140, le cadrage de la [task-217](task-217-accompagner-rup5.md), le recensement en dernier |
| T6 | (suivant) | les tests Python de l'outillage (`tools/rules/riftbound/test_*.py`) qui lisaient le document suivi : révision, renvoi cassé, 45 sections, 2 445 règles, le bloc décalé du rejeu à blanc, et la fixture d'équivalence de l'index **regelée** sur RUP5 (la preuve de la task-45 portait sur 2026-07-16 ; elle reste dans l'historique git) |

**Comment la renumérotation a été appliquée** : ni par le `sed` de la section 1 (qui aurait renuméroté le diff
lui-même, `docs/rules-diff-2026-10-09.md`, et ne voyait que 707 numéros en blocs), ni ligne à ligne à l'œil. Une
table de correspondance **complète** (`#correspondance`) est appliquée **citation par citation, à la position exacte
que le recensement lui donne** (`cite-rulebook.py` importé tel quel) — ce qui exclut d'office un identifiant de carte,
une date, un code HTTP masqué, une version. Chaque citation structurelle a été listée avec sa ligne et relue avant
d'être appliquée, famille par famille ; **639 citations « ambiguës »** (la seconde d'une suite « 427.3 / 395 », que la
grammaire ne promeut pas) ont été relues une à une et appliquées, **150 laissées** (codes HTTP, comptes, graines, numéros
de ligne, exemples hypothétiques du runbook, ancres `#470`). Trois faux positifs trouvés par la batterie et rendus :
un `422` HTTP dans `.agent/routing.md`, un `403` dans `RiftboundCardGalleryTest`, des règlements synthétiques de
test (`103.2.b`, `441. **Sunder**`) dont l'attente avait suivi la table.

<a id="sept-sections"></a>
## Les sept sections que le PDF ne titre plus — rétablies à la main

Dans la révision 2026-07-16 suivie, 407 *Game Actions*, 445 *Movement*, 459 *Combat*, 463 *The Steps of Combat*, 467
*Scoring*, 473 *Layers* et 481 *Modes of Play* étaient des titres `####`. Le PDF RUP5 les rend `NNN. (^) **Nom**`
(408, 447, 461, 465, 469, 475, 483) : des règles, plus des titres. **Mesuré avant la retouche** : 38 sections au lieu
de 45, `360-abilities.md` à 1 885 lignes (~40 000 tokens), la table « Actions de jeu » de l'index **vide** (34 → 0),
2 452 « règles » en base dont sept titres.

**⚖️ tranché par Raulnet (2026-10-10) : RETOUCHER.** Les sept lignes deviennent `#### 408. Game Actions`,
`#### 447. Movement`, `#### 461. Combat`, `#### 465. The Steps of Combat`, `#### 469. Scoring`, `#### 475. Layers`,
`#### 483. Modes of Play` — exactement la forme qu'avaient leurs prédécesseurs dans la révision 2026-07-16, « (^) » et
gras retirés. C'est la **troisième retouche manuelle** du candidat, après la ligne 3 (la date) et la 490.2 (un titre
devenu règle). Ce qu'elle rend : **45 sections** (le plus gros fichier, `408-game-actions.md`, 857 lignes, ~15 500
tokens ; médiane ~800, 26 sous 1 000), **231 entrées d'index** dont **35 actions de jeu** (les 34 d'avant et la 446
*Copy*), 28 mots-clés, 20 sous-titres, 103 concepts, 45 sections ; en base 4 parties, **45 sections, 2 445 règles**,
toujours 211 renvois résolus et 1 cassé.

<a id="ecarts-216"></a>
## Écarts au cadrage

1. **Sept sections que le PDF ne titre plus** — `#sept-sections`. Retouchées à la main sur décision de Raulnet
   (troisième retouche nommée) : le compte reste à 45, la table des actions passe de 34 à 35 (la 446 *Copy*).
2. **Une seconde retouche manuelle du candidat**, en plus de la ligne 3 : la **490.2** sortait en titre `#### 490.2.`,
   invisible à tous les lecteurs (2 493 numéros au lieu de 2 494). Le `#### ` est retiré ; `make rules-diff` rejoué
   avant la retouche rend **exactement** `docs/rules-diff-2026-10-09.md`, après elle un « ajouté » de plus (500).
3. **La renumérotation n'est pas le `sed` de l'impact** : 818 numéros changent (et non 707), appliqués par position
   (ci-dessus). Les comptes « 11 207 / 2 044 » du cadrage sont ceux des seuls blocs décalés ; les miens sont **11 585 /
   2 162**, plus 639 ambiguës relues. Les **ADR ne sont pas renumérotés** : le cadrage les range à la fois parmi les
   documentaires (étape 2) et parmi les historiques à note datée (étape 5) ; un ADR étant un corps « *mot pour mot* »
   (`docs/adr/0000`), il reçoit la note et son texte ne bouge pas.
4. **Cinq disparues, pas quatre** — `#les-disparues` : 413.4.b, 419.3.b et 419.4.b ne disparaissent pas ; 323.4,
   464.2.d, 477.1.a.1 et 751.1 disparaissent en plus de la 323.9.a. La 415.2 « renommée » est un artefact du décalage.
5. **Le renvoi cassé n'est pas seul** : outre 133.7.b → 103.2.d (le cassé attendu, 1 à l'import), le document officiel
   écrit « *rule 103.2.a. Chosen Champion* » (devenue 103.3.a) et « *rule 103.3. Rune Deck* » (devenue 103.4) — deux
   renvois qui **résolvent** vers la mauvaise règle, donc qu'aucun garde ne voit. Nommés, non corrigés : le document est
   officiel. Et une coquille, 313.5 « *neutderal* ».
6. **Les 38 impressions en attente ne passent pas toutes à un refus nommé par leur mot-clef** : 20 oui, 8 vers un autre
   refus nommé que la déclaration ouvre, 10 inchangées (`#rup5-mots-clefs`). **Aucune n'entre**, ce qui est le critère.
7. **Le JS et cinq assertions e2e** gardaient des numéros de la révision 2026-07-16 : les étiquettes JS restent
   (remontée d'écran), les cinq assertions sont corrigées — `#le-js-et-le-e2e`.
8. **La source officielle** n'était pas dans le commit d'installation (`e2a7239c`) ; elle est donnée par Raulnet le
   2026-10-10 et portée par le commit de la retouche des sept titres et la section Livrée.
9. **Le PDF RUP5 était déjà suivi, à tort** : `d7013a8a` (le cadrage) l'avait fait entrer dans
   `document/tmp/` — stagé dans l'index alors que le répertoire est ignoré — et la règle « *le PDF n'entre pas dans
   git* » du runbook n'a jamais décrit l'état réel (le PDF 2026-07-16 est suivi depuis `11da7309`). Régularisé (décision
   Raulnet, 2026-10-10) : le PDF RUP5 remplace le PDF suivi, la révision précédente va dans `document/history/`, et
   l'étape 1 du runbook le dit.

<a id="textes-changes"></a>
## Les textes changés que le code cite — une ligne chacun

100 règles citées de façon **structurelle** ont un texte différent dans RUP5 (relu sur la table de correspondance, pas
sur le numéro). **32** ne changent que par leurs renvois internes renumérotés (« *see rule 338* » → « *339* ») ; les
**68** autres sont ci-dessous. **20 changent un comportement** — chacune ouvre une ancre de la
[task-217](task-217-accompagner-rup5.md), rien n'est écrit ici.

| Ancien → nouveau | Citations structurelles | Comportement | Parce que | Tranche |
|---|---|---|---|---|
| 411.1 → 412.1 | 70 | ne change pas | l'exemple dit « *picks* » au lieu de « *chooses* » ; la responsabilité d'une action est la même | — |
| 355.9.a → 355.9.a | 26 | **change** | seul un sort ou une capacité **finalisé** de la Chain se cible désormais, et un objet « *specified … in some other zone* » est un Game Object ; à relire contre `TargetRequirement` et le contre (426) | [217 `#cibler-un-item-finalise`](task-217-accompagner-rup5.md#cibler-un-item-finalise) |
| 359.3.e.6 → 359.3.e.6 | 24 | **change** | « *ignored* » se scinde en **ignorée** (cible illégale, information indisponible) et **niée** (tout autre empêchement) ; la distinction pilote les instructions liées (359.3.e.14) | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 164.2.a → 164.2.a | 22 | ne change pas | la notation de la capacité de rune devient `[Reaction][>] [E]: Add [1]` ; la capacité est la même | — |
| 355.10.d → 355.10.d | 20 | ne change pas | un exemple remplacé ; la règle est la même | — |
| 429.2 → 430.2 | 19 | ne change pas | une capacité Add se finalise dès qu'elle est jouée, même pendant une tâche ou une résolution — ce que `AddAbilities` fait déjà (et que disait la 429.3.a, absorbée) | — |
| 358.5 → 358.5 | 18 | ne change pas | les effets d'une action défaite sont réputés n'avoir jamais eu lieu ; le moteur n'offre que des gestes légaux et ne défait rien | — |
| 206 → 206 | 17 | ne change pas | « *card or token* », « *printed — or if a copy effect is applied, copied* » : le moteur lit déjà le coût imprimé ou copié | — |
| 164.2.b → 164.2.b | 16 | ne change pas | notation, comme la 164.2.a | — |
| 355.11.b → 355.11.b | 16 | **change** | le contrôleur **doit** choisir un sous-ensemble **légal** (il « *pouvait* ») ; à relire avec `Fox-Fire` | [217 `#un-sous-ensemble-legal`](task-217-accompagner-rup5.md#un-sous-ensemble-legal) |
| 328 → 328 | 15 | ne change pas | une capacité est « *played* » comme une carte ; vocabulaire | — |
| 477.2.a → 479.3.a | 14 | ne change pas | « *effect text* » rejoint la liste de la couche Ability, que la 479.3.c écrivait déjà | — |
| 355.9.a.2 → 355.9.a.2 | 12 | **change** | même lecture que la 355.9.a : « *spell* » et « *ability* » désignent des objets **finalisés** | [217 `#cibler-un-item-finalise`](task-217-accompagner-rup5.md#cibler-un-item-finalise) |
| 477.3 → 479.4 | 11 | ne change pas | la couche devient la **quatrième** (« *Arithmetic Effects* ») ; son contenu ne bouge pas | — |
| 381 → 381 | 11 | ne change pas | « *appropriate player* » au lieu de « *controlling player* » ; les permissions de temps (Reaction, Action) décident déjà | — |
| 477.1.b → 479.1 | 9 | **change** | la **copie** devient une couche à part, la première (479.1), avant les traits | [217 `#la-couche-copie`](task-217-accompagner-rup5.md#la-couche-copie) |
| 429.2.a → 430.2.a | 8 | ne change pas | une tâche ou un pas en cours est suspendu pendant l'Add ; l'Add du moteur est synchrone | — |
| 441.1.c.1 → 442.1.c.1 | 7 | ne change pas | « *Empowered* » devient un statut qui s'empile pour ces objets ; le moteur le compte déjà (schéma 1.88) | — |
| 323.5 → 323.4 | 7 | ne change pas | l'étiquette « 3b » devient « 3a » ; le Kill est le même | — |
| 472 → 474 | 7 | ne change pas | « *more points than every opponent* » : en Duel, « *any* » et « *every* » désignent le même adversaire | — |
| 753 → 753 | 7 | **change** | refaire de nouveaux choix, c'est **tous** les refaire (même identiques), là où la révision 2026-07-16 laissait choisir un sous-ensemble ; `Mystic Reversal` | [217 `#t4-nouveaux-choix`](task-217-accompagner-rup5.md#t4-nouveaux-choix) |
| 419.4.b → 420.4.b | 6 | ne change pas | « *and conditional clauses* » : le moteur lit déjà les cartes finalisées pour une condition | — |
| 359.3.e.11 → 359.3.e.11 | 6 | **change** | « *ignored* » → « *negated* » pour une instruction suivie en partie | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 422.4 → 423.4 | 5 | **change** | la défausse impossible est **niée** et non ignorée | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 477.1.a → 479.2.a | 5 | ne change pas | « *Base Might* » et « *Base Might Bonus* » rejoignent la couche Trait, où le moteur pose déjà la Might | — |
| 476 → 478 | 4 | ne change pas | « *on an object* » ; la 478.1 (nouvelle) dit la dépendance au niveau de l'objet — règle nouvelle, voir la 217 | — |
| 468.1 → 470.1 | 4 | **change** | le **Scoring** n'est plus un gain de points : il « *peut* » en produire ; à relire avec `ReplacedProcedure` | [217 `#scorer-nest-pas-gagner`](task-217-accompagner-rup5.md#scorer-nest-pas-gagner) |
| 444.2 → 445.2 | 4 | **change** | refuser de payer **nie** l'instruction (elle était ignorée) | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 359.3.e.14.a → 359.3.e.14.a | 4 | **change** | une instruction liée s'exécute si la précédente a été exécutée **ou niée** ; une cible ignorée l'est pour les suivantes | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 313.5 → 313.5 | 3 | ne change pas | « *neutderal* » : une coquille du document officiel, nommée et non corrigée | — |
| 477.1.a.1 → 479.2.a | 3 | ne change pas | disparue, redirigée vers la 479.2.a (`#les-disparues`) | — |
| 811.1.d.2 → 811.1.d.2 | 3 | ne change pas | scindée en 811.1.d.2 (sort) et 811.1.d.3 (effet de pose) ; même contrainte de Battlefield | — |
| 149.3 → 149.3 | 3 | ne change pas | un gear « *in another player's base* » est rappelé ; la 323.6 (ex-323.7) le disait déjà et le Cleanup le fait | — |
| 323.7 → 323.6 | 3 | **change** | le rappel du Cleanup gagne « *unless an effect would indicate otherwise* » — la porte de `[Deploy]` (830.1.b.3) | [217 `#t1-deploy`](task-217-accompagner-rup5.md#t1-deploy) |
| 330.2 → 330.2 | 3 | ne change pas | « *card, token, or ability* » ; vocabulaire | — |
| 419.3.b → 420.3.b | 3 | ne change pas | « *instructing* » au lieu de « *creating* » | — |
| 811.6 → 811.6 | 3 | **change** | une carte cachée ne gagne `[Reaction]` que **le tour suivant** celui où elle a été cachée | [217 `#reaction-le-tour-suivant`](task-217-accompagner-rup5.md#reaction-le-tour-suivant) |
| 477.1.b.1.a → 479.1.b.1 | 3 | **change** | les traits copiables s'étendent (Effect Text, Might, Might Bonus, flavor, art) et ceux d'un jeton sont ceux de sa création | [217 `#la-couche-copie`](task-217-accompagner-rup5.md#la-couche-copie) |
| 348 → 348 | 2 | ne change pas | « *playing a card* » au lieu de « *a spell* » ; vocabulaire | — |
| 359.3.e.9.a → 359.3.e.9.a | 2 | ne change pas | le compte d'une cible mal visée se borne à la zone de l'instruction ; le moteur lit les cibles du Board | — |
| 317.1.a → 317.1.a | 2 | ne change pas | « *at the end of this turn* » et « *at the end of turn* » ; même expiration | — |
| 323.1 → 323.1 | 2 | ne change pas | « *every opponent* », comme la 474 | — |
| 351.2 → 351.2 | 2 | ne change pas | le sort part au trash **après** sa résolution — ce que le moteur fait déjà | — |
| 323.8 → 323.7 | 2 | ne change pas | « *and that has no ongoing Combat* » ; le moteur ne pose pas de second Showdown pendant un Combat | — |
| 437.2 → 438.2 | 2 | ne change pas | « *the source of the damage* » ; même prévention | — |
| 204.2.a → 204.2.a | 2 | ne change pas | « *card or ability* » ; vocabulaire | — |
| 753.2 → 753.2 | 2 | **change** | faute de choix légaux, l'instruction est **niée** | [217 `#t4-nouveaux-choix`](task-217-accompagner-rup5.md#t4-nouveaux-choix) |
| 359.3.e.14.b → 359.3.e.14.b | 2 | **change** | « *replaced* » → « *negated* » et la définition de « *negated* » | [217 `#ignoree-ou-niee`](task-217-accompagner-rup5.md#ignoree-ou-niee) |
| 477.1.b.1.b → 479.1.c | 2 | **change** | les traits copiables sont distincts des traits réels, que les couches suivantes modifient | [217 `#la-couche-copie`](task-217-accompagner-rup5.md#la-couche-copie) |
| 439.3 → 440.3 | 1 | ne change pas | le caret orphelin du document suivi disparaît (`tools/rules/riftbound/README.md#lellipse-et-le-caret`) | — |
| 356.4.c.1 → 356.4.c.1 | 1 | ne change pas | une remise « *apply only to that component* » ; `CostResolver` l'applique déjà par composante | — |
| 468 → 470 | 1 | ne change pas | le Scoring se définit par « *they have not yet Scored this turn* » ; le moteur l'interdit déjà (472, ex-470) | — |
| 355.7 → 355.7 | 1 | **change** | les joueurs et les zones sont ciblés aussi, et ce qu'une carte « *picks* » n'est **pas** ciblé — le vocabulaire de `[Show Off]` | [217 `#t3-show-off`](task-217-accompagner-rup5.md#t3-show-off) |
| 805.1 → 805.1.a | 1 | ne change pas | « *present on Units* » ; la 805.1 dit maintenant « *Optional Additional Cost keyword* » | — |
| 323.9 → 323.8 | 1 | ne change pas | « *and that has no ongoing Combat* », comme la 323.7 | — |
| 429.3.a → 430.2 | 1 | ne change pas | absorbée dans la 430.2 | — |
| 323.4 → 808.1.d.2 | 1 | ne change pas | disparue, redirigée vers la 808.1.d.2 (`#les-disparues`) | — |
| 464.2.d → 466.2.c.1.a | 1 | **change** | disparue : l'Attacker ne « *gagne* » plus le Focus à l'ouverture du Combat | [217 `#t3-focus`](task-217-accompagner-rup5.md#t3-focus) |
| 347.2.b → 347.2.b | 1 | ne change pas | « *the next player gains Focus* » ; même passage | — |
| 347.1.b → 347.1.b | 1 | ne change pas | idem | — |
| 465.2.c.3 → 467.2.c.3 | 1 | ne change pas | un exemple reformulé | — |
| 466.3.c → 468.3.c | 1 | ne change pas | un point final | — |
| 763.1 → 763.1 | 1 | ne change pas | la liste des tags gagne `Bomb`, `Graves`, `Jarvan IV`, `K'Sante`… ; `TagDictionary.json` gagne `Bomb` (T5) | — |
| 204.3.a → 204.1.c | 1 | ne change pas | déplacée en 204.1.c (le coût de base d'une déclenchée) | — |
| 383.4.d.2.b → 383.4.d.2.b | 1 | **change** | une capacité de **Hold** se met en attente sur le Hold, sans « *gained 1 victory point* » | [217 `#scorer-nest-pas-gagner`](task-217-accompagner-rup5.md#scorer-nest-pas-gagner) |
| 158.2 → 158.2 | 1 | ne change pas | « *ignored* » → « *negated* » dans un exemple ; la règle du Replacement tardif est la même | — |
| 359.3.f.2 → 359.3.f.2 | 1 | ne change pas | « *unless specified otherwise by the effect* » et « *facedown* » ; vocabulaire | — |
| 811.1.d.2.a → 811.1.d.4 | 1 | ne change pas | devenue 811.1.d.4, « *facedown* » au lieu de « *hidden* » | — |

<a id="le-js-et-le-e2e"></a>
## Ce que le JS et l'e2e citent encore à l'ancienne

**Le JS ne se sert d'aucun numéro pour décider** (`rule` n'y est qu'une étiquette `.rb-ruleref`), donc rien ne casse
au jeu ; mais ces étiquettes en dur montrent la révision 2026-07-16 : `public/js/session/chain.js` (`'419.3'` → 420.3,
`'444'` → 445), `context-menu.js` (`'422.1.a'` → 423.1.a), `mulligan.js` (`'485.5'` → 487.5, `'416.5'` → 417.5),
`reading.js` (`'423.1.b'` → 424.1.b, `'441.1.a'` → 442.1.a, `'437.3'` → 438.3). Elles sont consignées comme remontée d'écran (`src/Plugin/Riftbound/.agent/plateau.md#les-etiquettes-de-regle-en-dur`).
**Cinq assertions e2e** attendaient un identifiant que le serveur sert désormais renuméroté ; ce sont des tests et non du
JS de plateau, donc corrigées (décision Raulnet, 2026-10-10) : `session-merchant.spec.js:91` `422.1.a` → `423.1.a`,
`session-runes.spec.js:188` `429.2` → `430.2`, `session-chain.spec.js:227` `444.2.a` → `445.2.a`,
`session-reading.spec.js:87` `424.1` → `425.1`, `session-turn.spec.js:49` `410.1` → `411.1` — non jouées ici.
Les scénarios
`tests/js/e2e/scenarios/*.json`, eux, sont des données et suivent la table (T4) — sans quoi `make db-e2e` refusait.

<a id="mesures"></a>
## Mesures

<a id="rup5-renumerotation"></a>
### La renumérotation — ce qui a été renuméroté, par qui, et ce qui est laissé

| | Citations | Fichiers | Comment |
|---|---|---|---|
| documentaires | **11 585** (dont 639 ambiguës relues) | 835 | table appliquée par position (T1) |
| structurelles | **2 162** | 366 | par famille, listées et relues (T2) |
| à la main | 3 bornes, 5 motifs, 10 étiquettes de gabarit, 9 identifiants e2e, 6 comptes de tests | — | T2, T4 |
| laissées | 150 ambiguës (non-citations), 4 261 historiques (`docs/tasks/`), 551 des ADR, 398 de `docs/rules-diff-2026-10-09.md` | 291 dossiers et ADR reçoivent une note | par construction |

<a id="rup5-recensement"></a>
### Le recensement — `docs/rules-citations.md`

| | `ae634962` (révision 2026-07-16 suivie) | après la 216 (révision 2026-10-09) |
|---|---|---|
| citations retenues | 58 367 | **55 331** |
| règles distinctes citées | 2 276 | **1 928** |
| vers un numéro inexistant | **1 006** | **2 360** : **1 770 historiques** (`docs/tasks/` sous note datée, dont 130 dans ce dossier et 7 dans le cadrage de la 217, qui citent l'ancien côté de la table), **258** dans `docs/rules-diff-2026-10-09.md` (l'ancien côté du diff), **220** dans les ADR (notes datées ; l'ADR 0140 nomme les disparues) et **112** ailleurs : 106 déjà inexistants avant la révision (les citations fausses que `tools/rules/riftbound/README.md` liste), 3 dans l'index généré `.agent/mesures.md`, 1 dans `src/Plugin/Riftbound/CLAUDE.md`, qui nomme le renvoi cassé du document officiel, et 2 dans `src/Plugin/Riftbound/.agent/plateau.md`, qui nomme les anciens numéros des étiquettes JS |

Les 1 006 de `ae634962` étaient surtout les numéros RUP5 que le diff et l'impact citaient déjà contre un document
qui ne les portait pas. **Aucune citation documentaire ou structurelle hors historique ne pointe vers un numéro
disparu** : les 109 qui restent sont celles d'avant.

<a id="rup5-import"></a>
### Le diff, l'index et l'import

`make rules-diff` sur le candidat d'origine = `docs/rules-diff-2026-10-09.md` à l'octet près ; après la retouche de la
490.2 : 2 494 numéros, 500 ajoutés, le bloc `487.7 → 488.2` à 4 numéros. `make rules-index GAME=riftbound` (après la
retouche des sept titres) : **231 entrées** (227), **45 sections** (45). `riftbound:rules:import` : **2 494 entrées** —
4 parties, 45 sections, 2 445 règles —, **211 renvois résolus, 1 cassé** (133.7.b → 103.2.d), révision `2026-10-09` ; Magic inchangé (3 309, 1 033,
0 cassé). `make db`, `make db-test`, `make db-e2e` verts.

<a id="rup5-mots-clefs"></a>
### Les trois mots-clefs déclarés — CardAst, couverture

| | avant (T0) | après (T5) |
|---|---|---|
| `make keywords-discover` | 3 termes déclarés nulle part (Deploy, Disarm, Show Off) | **0** |
| `make keywords-long-forms` | 3 mécaniques, 4 cartes, 6 artefacts | **identique** (le rappel de Disarm de `Clanging Sentry` porte le crochet, ce n'est pas une forme longue) ; la plage des actions va de 408 à 447 et compte la 446 *Copy* |
| `make ast-report` unresolved / unparsed / cas | 74 / 11 / 91 | **51 / 10 / 67** |
| artefacts qui changent (hors `bindingId`) | — | **31** (28 RAD + 3 sp) |
| `make effects-coverage` | 255 / 1 036 / 76 | **255 / 1 036 / 76** |
| par Set (`var/set-coverage.php`) | OGS 9·15·0, OGN 84·269·0, SFD 45·243·0, UNL 54·234·0, VEN 41·196·0, RAD 22·79·76 | **identique** |

Les 38 impressions qui attendaient le règlement : **20** refusent par leur mot-clef (`unsupported_keyword:deploy` ×11 :
Banner of Conquest, Blossoming Dreamroot, Concert Poster, Demacian Standard, Detonation Amplifier, Dockside Lock-Up,
Gravity Field, Pillaged Armory, Portable Portal, The Ball, The Good Stuff ; `:disarm` ×8 : Ahri ×2, Evelynn, In
Control ×3, Kai'Sa sp, Mysterious Chronomancer, Siren of the Shallows ; `:grant_keyword:disarm` : Clanging Sentry) ;
**8** changent pour un autre refus nommé (Jarvan IV ×2 `grant_keyword:action`, Command: Attack
`targeting_effect:move:filter:hasKeywordIds`, Exemplar of Demacia ×2 `unsupported_trigger:filter.hasKeywordIds`,
Hexplosive Minefield `unparsed_context:kill`, Primordial Roar et Rousing Display `unsupported_ability:unresolved`) ;
**10** ne bougent pas (Amateur Demolitionist, Satchel Charge, Ziggs ×2, Hexplosives Expert ×2 —
`create_token:destination:battlefield:non_unit`, le jeton Bomb — ; The Empyrean, Kai'Sa rad-063, Disposal Expert,
Overloaded Traveler). **Aucune n'entre.**

<a id="rup5-lux-garen"></a>
### Lux Proving Grounds / Garen Proving Grounds, `deck_plan`, 30 parties, graines 1..30

| | avant (`ae634962`, mesuré dans ce worktree avant la première écriture) | après (`7c410135`) |
|---|---|---|
| victoires | 12 / 18 | **12 / 18** |
| pas | 21 614 | **21 614** |
| cartes jouées | 1 284 | **1 284** |
| terminées / gel | 30 / 0 | **30 / 0** |
| par graine | 21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23 | **identique** |

Écart nul, graine par graine : aucune ligne de moteur n'a changé de comportement. Le « avant » est pris dans le worktree
de la task, sur `ae634962` et avant toute écriture, plutôt que dans un worktree de base détaché : même commit, même
pile, et un worktree de moins.

<a id="rup5-batterie"></a>
### La batterie

`make test` **4 403** verts (4 403 à l'entrée) ; `make stan` 0 erreur ; `make cs` 0 fichier modifié ;
`make test-suites-check`, `make docs-check`, `make check-anchors`, `make moteur-check GAME=riftbound`,
`make rules-check` verts après le dernier commit.

## Journal des .agent

- `CLAUDE.md` (racine) — la ligne Riftbound du tableau des règlements (5 075 l., 45 f.) et le coût d'un `Read`.
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » — 231 entrées, 45 sections, le plus gros fichier, l'import
  (2 494 entrées, 211 renvois, 1 cassé).
- `.agent/database.md` — le tableau des règlements chargés gagne la colonne « Révision » ; Riftbound 4 / 45 / 2 445 / 211.
- `tools/rules/riftbound/README.md` — `#rup5` : ce qu'une reconversion de plus a coûté.
- Les `.agent/` du plugin ne reçoivent que la renumérotation (T1) : aucune doctrine n'y change.
- [ADR 0140](../adr/0140-la-revision-rup5-du-reglement-est-installee.md) ; `docs/adr/README.md`, `MOTEUR_INDEX.md`,
  `.agent/mesures.md` et `docs/rules-citations.md` régénérés.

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
