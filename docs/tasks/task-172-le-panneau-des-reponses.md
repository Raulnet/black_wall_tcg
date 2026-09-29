# Task 172 — Le panneau des réponses : toute question posée a un geste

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
