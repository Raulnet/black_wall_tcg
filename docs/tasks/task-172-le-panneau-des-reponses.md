# Task 172 — Le panneau des réponses : toute question posée a un geste

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, première task).** Décision Raulnet du même jour : le plan 27 (SFD)
est en pause après la 166 ; avant de le reprendre, OGS et OGN doivent pouvoir se **jouer en partie
réelle**. Quatre chantiers, dans cet ordre : l'écran des questions (172 → 174), les règles
partielles (175), un CPU qui joue tout (176), l'état des unités (177). Cette décision **lève pour le
plan 28** la règle « jamais de JS dans une task de moteur » : l'écran est ici le travail.

## Le fait

Le moteur pose des questions auxquelles l'écran n'offre **aucun geste**. `plateau.md` en consigne
vingt-cinq, task par task, chacune avec « zéro ligne de JS écrite ». Un joueur humain qui en
rencontre une reste devant, sans pouvoir répondre : c'est ce qui empêche un test en direct.

Elles se rangent en trois familles, et cette task prend la **première** :

| Famille | Ce qui manque | Task |
|---|---|---|
| **une réponse qui ne désigne aucun objet** | garder, s'arrêter, décliner, accepter, payer, un montant, un mode, un joueur, une case | **172** |
| une candidate que l'écran ne sait pas marquer | une unité du Board sous `choice`, un Battlefield, un Legend, une carte du Trash, un lot regardé | 173 |
| une carte que l'écran ne dessine pas | la Facedown Zone, une capacité empruntée | 174 |

## ⚖️ n°1 — l'approche : TRANCHÉ, un panneau générique d'abord (Raulnet, 2026-09-30)

Un seul module rend en **boutons** toute réponse sans objet que l'attente offre. Tout devient
jouable sans attendre une maquette par question. Les gestes dédiés (clic sur la case, tiroir, lot en
surimpression) viendront ensuite, question par question, et le panneau reste le **filet** des
questions que SFD, UNL et VEN apporteront.

## ⚖️ n°2 — le contrat : TRANCHÉ, servir les verbes offerts (Raulnet, 2026-09-30)

`legalActions` n'est plus servi ([ADR 0003](../adr/0003-le-retrait-de-legalactions.md)) et l'écran
compose ses identifiants. Or plusieurs réponses ne sont offertes que **parfois**
(`predict:{rang}:keep` sur un « *You may play one* », absent sur un « *Put 1 into your hand* » ;
`replace:accept:` seulement si le pool couvre) : l'écran ne peut ni les dessiner en dur ni les
deviner.

`awaiting.detail` gagne donc un champ **`answers`** : la liste, en **vocabulaire fermé**, des
réponses sans objet **réellement offertes** à ce siège pour cette attente.

```json
{ "kind": "choice", "rule": "371.2.a",
  "detail": { "replacement": { "…": "…" }, "answers": ["accept", "decline"] } }
```

Ce que le contrat tient, et qu'un ADR écrit :

- **l'ADR 0003 tient** : aucun identifiant n'est servi, l'écran compose toujours
  (`replace:accept:{instance}`) à partir du verbe et de ce que le `detail` porte déjà ;
- **c'est la doctrine existante, pas une exception** : `awaiting.detail` énumère déjà des modes, des
  cases et des joueurs. Un verbe offert dit ce que l'attente **peut entendre**, il ne compose
  aucune réponse pour le joueur — la ligne que `.agent/routing.md` trace entre désigner et payer ;
- **un verbe absent n'est pas dessiné**, et une clef `answers` **absente** dit « cette attente n'a
  aucune réponse sans objet » — jamais `[]` par défaut (une absence et un vide ne disent pas la
  même chose) ;
- **une offre doit être vraie** : `answers` est produit par le **même** site que l'offre que
  `POST /action` valide, jamais recalculé à côté (« un champ ne se calcule jamais deux fois ») ;
- **un montant n'est pas une liste** : `rescost:amount:{X}` sert `amount: {min, max}`, pas N verbes.

## Le vocabulaire fermé des verbes (à confirmer sur l'offre réelle)

| Verbe | Identifiant composé | Attente | Règle | Remontée de `plateau.md` |
|---|---|---|---|---|
| `keep` | `predict:{rang}:keep` | prédiction, lot regardé, « each player may » | 436.1.a, 411.1 | `#predire-au-navigateur`, `#decliner-au-navigateur` |
| `keep` | `choice:{rang}:keep` | « kill any number » en coût | 355.13 | `#arreter-de-tuer-au-navigateur` |
| `keep` | `target:{rang}:keep` | nouveaux choix | 753 | `#les-nouveaux-choix-au-navigateur` |
| `done` | `target:{rang}:done` | « jusqu'à N », « any number » | 355.13 | `#sarreter-de-designer`, `#un-sort-joue-en-resolution-au-navigateur` |
| `pay` / `decline` | `basecost:pay:` / `basecost:decline:` | coût de base optionnel d'une déclenchée | 383.3.a | `#un-cout-de-base-optionnel-au-navigateur` |
| `accept` / `decline` | `rescost:accept:` / `rescost:decline:` | « you may » en résolution, y compris par membre | 383.3.a.3 | idem, `#un-membre-demande`, `#unless-a-lautre-siege` |
| `amount` | `rescost:amount:{X}:{source}` | « pay any amount » | 204.3.b | `#un-montant-au-navigateur` |
| `accept` / `decline` | `replace:accept:` / `replace:decline:` | remplacement optionnel | 371.2.a | `#un-remplacement-optionnel-au-navigateur` |

Trois réponses sans objet sont **déjà énumérées** par le `detail` et n'ont besoin d'aucun verbe —
le panneau les rend à partir de ce qui est servi : les **modes** (`mode:{rang}:{rank}`, y compris
posés à l'autre siège, `#un-mode-a-lautre-siege`), les **cases** (`location:{rang}:{id}`,
`#nommer-une-case-en-resolution`), les **joueurs** (`target:{rang}:player:{siège}`,
`#designer-un-joueur`). La **répartition** (`split:{rang}:{instance}:{montant}`,
`#repartir-un-split-au-navigateur`) porte une carte **et** un nombre : le panneau rend le nombre,
borné par `min` / `max` servis, pour la candidate que le joueur désigne.

## Ce que le panneau est

- **un module** `public/js/session/answers.js`, branché dans `refresh()` comme les autres, qui lit
  `projection.awaiting` et rien d'autre ;
- **il rend et envoie, il ne décide rien** (`main.js` `#le-principe`) : aucun bouton pré-choisi,
  aucune réponse envoyée sans geste ;
- **il ne prend une question que si aucun module ne la prend déjà** — « la question ouverte gagne
  le nœud » : les candidates qui sont des cartes restent marquées là où elles le sont, le panneau
  porte ce qui n'a **pas** de carte ;
- **il imprime ce que le serveur nomme** : le verbe, la règle, la source. Les libellés passent par
  la table existante (`translate.js`, `api.js`), une entrée par verbe, et un verbe sans entrée
  s'affiche en forme brute plutôt que de disparaître ;
- **décliner n'est pas annuler** : « garder », « s'arrêter », « décliner » sont des gestes
  **positifs** que la règle écrit. Aucun n'est lié à `Échap` ;
- **la question posée par un sort adverse le dit** : le panneau nomme la source et son contrôleur
  (`#unless-a-lautre-siege` — accepter y **évite**, il ne débloque rien : le libellé suit le verbe
  servi, pas une supposition) ;
- **il a son chemin clavier** (RFT-UX-006) et ses touches entrent dans `#help-modal` dans le même
  commit (`#touches`) ;
- **le thème Neon Rift** (`.local/design/`, `docs/getdesign.md`) : le panneau réutilise les
  composants existants (bouton, bandeau d'attente), sans composant nouveau — ce qu'il faudrait
  inventer est une remontée au design, consignée.

## Et trois manques du même ordre, fermés ici

- **le reste-à-payer d'un Power bi-domaine** : la ligne d'attente lit `energy` et `power` ; elle
  doit lire `powerOneOf: {domains, amount}` (`#le-power-bi-domaine-au-navigateur`) ;
- **les phrases manquantes** de `api.js` : `not_at_a_battlefield`, `source_not_at_a_battlefield`,
  `no_other_card_finalized`, `ability_already_used_this_turn`, `already_used_this_turn` ;
- **un garde** : un test confronte le vocabulaire fermé des verbes et des refus à la table de
  l'écran, dans les deux sens, sur le modèle de
  `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` — un verbe servi
  sans libellé, ou un libellé sans verbe, rougit là.

## Ce qui existe (fichiers)

- `public/js/session/main.js` (`refresh()`), `chrome.js` (`awaiting()`), `turn.js` (`VERBS`),
  `target.js` (`claim()`), `discard.js`, `chain.js`, `api.js`, `translate.js`, `keys.js` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php`, `RiftboundSeatOffer.php`,
  `RiftboundChoiceActions.php`, `RiftboundTargetActions.php`, `RiftboundReplacementChoice.php`,
  `RiftboundResolutionCost.php`, `RiftboundOptionalBaseCost.php`, `RiftboundPredictChoice.php` ;
- `src/Plugin/Riftbound/.agent/routing.md` (`awaiting.detail`), `.agent/plateau.md` (les ancres
  citées), `.agent/frontend.md`, `.agent/routing.md` ;
- `tests/js/` (unitaires), `tests/js/e2e/` (parcours), `app:e2e:stage` (plateaux pré-montés).

## Tranches

- **T1 — le contrat** : `answers` servi par le site de l'offre, vocabulaire fermé, ADR, tests PHP
  sur chaque attente du tableau ; `make test` vert.
- **T2 — le panneau** : `answers.js`, ses tests unitaires JS, son chemin clavier, l'aide.
- **T3 — les réponses énumérées** : modes, cases, joueurs, montant d'une répartition.
- **T4 — le reste-à-payer bi-domaine, les phrases, le garde**.
- **T5 — les parcours** : un plateau pré-monté par famille de question jouable depuis une liste du
  corpus (au minimum : un coût de base optionnel sur `equipement-offert`, un remplacement optionnel,
  un « jusqu'à N » avec `done`, une case nommée), chacun joué par un siège **humain** dans un
  navigateur ; `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T6 — la documentation** : chaque remontée fermée de `plateau.md` est **réécrite au présent** ou
  retirée (un fichier importé décrit l'instant T), `.agent/routing.md` du plugin gagne `answers`,
  Livrée / Mesures / Journal dans ce dossier.

## Sortie attendue

Un joueur humain peut répondre à **toute** question sans objet que le moteur pose. Couverture des
effets **inchangée** (aucune carte n'entre ni ne sort). Un ADR (`answers`). Aucun schéma d'état :
`answers` est une projection, dérivée de l'offre à chaque lecture.

## Livrée

Worktree `agent-task-172`, commits `Task-172 T1` → `T6`, **opus-moteur**, 2026-09-30. **Un joueur humain répond au
bouton à toute question sans objet que le moteur pose** : garder, s'arrêter, payer, accepter, décliner, un montant,
un mode, une case, un joueur, une part d'une répartition. Aucune carte n'entre ni ne sort, aucun schéma ne monte
([ADR 0101](../adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md)).

- **T1 — le contrat.** `AnswerVerb` (`keep`, `done`, `pay`, `accept`, `decline`, `amount`) projette la liste que
  `POST /action` valide : `RiftboundApplySessionAction::answers()` lit `alternatives()`, la même offre que le journal
  consigne et que chaque exécuteur vérifie (`#les-reponses-sans-objet`). La projection la pose dans le `detail` du
  **seul siège attendu**, clef absente sinon ; un montant sert UN verbe et `amount: {min, max}`.
- **T2-T3 — le panneau** (`public/js/session/answers.js`), branché après `turn.render()` dans `refresh()` et dans
  `onIdle` : un bouton par verbe servi et par entrée que le `detail` énumère, l'identifiant composé à l'écran, la
  source et son contrôleur nommés quand la carte est adverse. `ANSWER_LABELS` dans `translate.js`. Aucune touche
  nouvelle : `Tab` puis `Entrée` / `Espace`, décrits dans `#help-modal`.
- **T4 — le reste-à-payer bi-domaine** (« 1 Mind ou Order »), **les phrases** (sept refus, un retiré), **le garde**
  `SessionScreenVocabularyTest` (`RefusalCode` ↔ `REFUSALS`, `AnswerVerb` ↔ `ANSWER_LABELS`, dans les deux sens).
- **T5 — les parcours.** Trois plateaux pré-montés neufs, nés de parties réelles (les décisions d'un siège CPU,
  rejouées une à une par le siège 0 humain) : `reponse-arreter` (`Lux Proving Grounds` / `Garen Proving Grounds`,
  graine 38101, `Singularity` — 355.13), `case-nommee` (`Garen Proving Grounds` / `Zed Champion Deck`, graine 38111,
  `Recruit the Vanguard` — 449.1), `remplacement-optionnel` (`Endless Jinx` / `Garen Proving Grounds`, graine 38126,
  `Traveling Merchant` sous `Unlicensed Armory` — 371.2.a). Et `equipement-offert` (383.3.a, `Grand Duelist`). Cinq
  parcours : `session-answers.spec.js` (trois) et `session-equip.spec.js`
  `#la-question-de-la-legend-a-ses-boutons` (deux, « Payer » et « Décliner »).
- **T6 — la documentation** : `plateau.md` réécrit au présent (dix-sept remontées fermées ou réduites à ce qui reste
  ouvert, une remontée neuve `#le-panneau-des-reponses`), `routing.md` du plugin (`#les-reponses-sans-objet`).

### Le vocabulaire relevé sur l'offre réelle — ce qui différait du tableau du cadrage

| Verbe | Identifiant composé | Attente | Règle servie par l'offre |
|---|---|---|---|
| `keep` | `predict:{rang}:keep` | prédiction, lot regardé (436.1.a) ; « *each player may* » (411.1) ; « *kill any number* » d'un coût (355.13) | 436.1.a / 411.1 / 355.13 |
| `keep` | `target:{rang}:keep` | nouveaux choix | 753 |
| `done` | `target:{rang}:done` | « *up to N* », « *any number* » | 355.13 |
| `pay` / `decline` | `basecost:pay:{item}` / `basecost:decline:{item}` | coût de base optionnel | 383.3.a / 383.3.a.2 |
| `accept` / `decline` | `rescost:accept:{s}` / `rescost:decline:{s}` | « *you may* » en résolution ; `{s}` = le MEMBRE d'un « *for each* » | 383.3.a.3 (702.2.b pour un membre) / 359.3.e.6 |
| `amount` / `decline` | `rescost:amount:{X}:{source}` / `rescost:decline:{source}` | « *pay any amount* » | 204.3.b / 444.2 |
| `accept` / `decline` | `replace:accept:{objet}` / `replace:decline:{objet}` | remplacement optionnel | 371.2.a |

Quatre écarts au tableau, nommés :

1. **`choice:{rang}:keep` n'existe pas.** « *Kill any number* » (`Commander Ledros`) offre `predict:{rang}:keep`
   sous la règle 355.13 (`RiftboundActivationCostChoice`), comme la prédiction et le « *each player may* » :
   un seul identifiant pour trois questions. `plateau.md#arreter-de-tuer-au-navigateur` le disait faux ; réécrit.
2. **Un montant offre aussi `decline`** (444.2, « *the instruction is ignored* ») et jamais `accept` : `answers` vaut
   `["amount", "decline"]` avec `amount: {min: 1, max: N}` — `min` vaut 1, un X nul étant le refus.
3. **Les règles des déclins** sont 359.3.e.6 (`rescost:`), 383.3.a.2 (`basecost:`) et 444.2 (montant), pas celle de
   l'acceptation — `answers` ne les sert pas : le bouton porte la règle de l'ATTENTE (`awaiting.rule`).
4. **Sur les cinq « phrases manquantes », deux ne sont pas des refus** : `not_at_a_battlefield` et
   `already_used_this_turn` sont des `UnplayableReason`, que l'écran **imprime** sans les traduire
   (`UnplayableReason` `#ferme`, `.agent/routing.md`) — le menu contextuel les écrit tels quels. Les trois autres
   (`source_not_at_a_battlefield`, `no_other_card_finalized`, `ability_already_used_this_turn`) ont leur phrase, et
   le garde en a trouvé **quatre de plus** sans phrase (`additional_cost_not_offered`, `not_during_showdown`,
   `not_playable_from_trash`, `unit_not_controlled`) et **une sans code** (`listener_event_unemitted`, retirée).

### Écarts au cadrage, nommés

- **T2 et T3 sont un seul commit** : les réponses énumérées (modes, cases, joueurs, parts) passent par le même
  rendu que les verbes, et les séparer aurait écrit deux fois la boucle de boutons. Le reste-à-payer bi-domaine de
  T4 est entré avec lui (`translate.js`, un fichier pour deux tranches).
- **`answers` n'est servi qu'au siège ATTENDU**, là où le cadrage disait « à ce siège » : c'est son offre, et la
  clef absente dit « pas ta question » à l'autre, la stance d'`unplayable`.
- **Le panneau prend le bandeau d'attente** (`[data-turn-actions]`) et non un hôte neuf : c'est le composant existant
  que le cadrage nommait, et une remontée au design dit ce qu'il faudrait de plus (`plateau.md#le-panneau-des-reponses`).
- **`make db-e2e` passe `--no-debug` à `app:e2e:stage`** : onze scénarios, dont `reponse-arreter` (316 pas), ont
  épuisé les 512 Mo du conteneur en mode debug (le `#memoire` de `riftbound:game:measure`). Sans debug, la base se
  monte entière en 51 s.
- **Aucun parcours d'un mode, d'un joueur, d'un montant ni d'une répartition** : aucun plateau pré-monté n'y mène un
  siège humain aujourd'hui (aucune liste ne porte `Party Favors`, `Bullet Time` ni `Volibear, Furious` du côté
  humain d'une paire mesurée). Le rendu est éprouvé par `make js-test` (`session-answers.test.js`), l'offre par les
  tests PHP de T1.

### Ce qui reste ouvert — la 173 et la 174

- **désigner une carte que l'écran ne marque pas** (173) : une unité du Board sous `choice` (le kill d'un coût,
  « *each player kills* »), un Battlefield ou un Legend en cible, une carte du Trash, le dessus d'un deck prédit ou
  un lot regardé — le panneau porte leur « garder », pas leurs candidates ; l'unité en suspens d'un remplacement et
  le membre d'un « *for each* » ne sont pas marqués ;
- **la Facedown Zone et la capacité empruntée** (174) ;
- **la place du panneau** : sur l'item de la Chain pour un coût de capacité, un contrôle de nombre pour un montant
  (`plateau.md#le-panneau-des-reponses`).

## Mesures

<a id="releve-172"></a>
### Le relevé d'entrée — `main` `ea9f5c08`

Couverture 173 / 735 / 272 ; refusées OGN 0 / OGS 0 / SFD 58 / UNL 117 / VEN 97. 3 898 tests PHP, 234 tests JS
unitaires, js-e2e 68. Schéma d'état 1.69, dernier ADR 0100.

<a id="couverture-172"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`), rejouées avant et après

| | avant (`ea9f5c08`, le contrat retiré) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 173 / 735 / 272 | 173 / 735 / 272 |
| refusées OGN · OGS · SFD · UNL · VEN | 0 · 0 · 58 · 117 · 97 | 0 · 0 · 58 · 117 · 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **aucune carte ne change** (écart nul, attendu —
aucune ligne du compilateur n'est touchée).

<a id="cpu-172"></a>
### La paire de référence — `riftbound:game:measure`, 30 parties, graines 1..30, `APP_DEBUG=0`

| | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 pas | **12-18 / 21 614 pas** |
| par graine | identique | identique |

Écart nul, et c'est le résultat attendu : `answers` est un champ de projection, qu'aucune politique CPU ne lit.

<a id="gardes-172"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | 3 922 tests (3 898 + 24), vert |
| `make js-test` | 247 tests (234 + 13), vert |
| `make db-e2e` puis `make js-e2e-full` | 11 scénarios montés en 51 s (`--no-debug`) ; **74 passed** (25,5 min), dont les 5 parcours neufs |
| `make stan`, `make cs-check`, `make js-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check`, `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | verts — 3 922 tests dans exactement une suite, 1 834 renvois `.md#ancre` et 0 cassé, `MOTEUR_INDEX.md` à jour, `rules-check` vert après le recensement régénéré en dernier |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/routing.md` — `#les-reponses-sans-objet` (neuf) : le champ `answers`, son site, son
  vocabulaire, et ce que le navigateur compose ; le paragraphe « *cette ligne de front n'est pas écrite* » des quatre
  entrées sans `instanceId` réécrit au présent ; la liste des identifiants composés complétée (`amount`, `replace:`,
  `split:`).
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-panneau-des-reponses` (neuf, avec sa remontée au design) ;
  réécrits au présent : `#predire-au-navigateur`, `#nommer-une-case-en-resolution`, `#designer-un-joueur`,
  `#un-cout-de-base-optionnel-au-navigateur`, `#sarreter-de-designer`, `#repartir-un-split-au-navigateur`,
  `#unless-a-lautre-siege`, `#un-mode-a-lautre-siege`, `#un-membre-demande`, `#decliner-au-navigateur`,
  `#arreter-de-tuer-au-navigateur`, `#un-remplacement-optionnel-au-navigateur`, `#un-montant-au-navigateur`,
  `#decliner-une-defausse-de-base-au-navigateur`, `#un-sort-joue-en-resolution-au-navigateur`,
  `#les-nouveaux-choix-au-navigateur`, `#le-power-bi-domaine-au-navigateur`, `#une-fois-par-tour-au-navigateur` —
  chacun ne garde que ce qui reste ouvert, et le nomme.
