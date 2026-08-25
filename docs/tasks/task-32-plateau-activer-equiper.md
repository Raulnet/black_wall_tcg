# Task 32 — plateau : activer une capacité, équiper un gear (398, 818, UX §41)

**Cadrée le 2026-08-25, sur `main` à `042e82f` (plan 24→31 terminé).** Front, **deux tranches**,
zéro `src/` attendu (le moteur est complet des deux côtés depuis les tasks 29 et 30 — un écart se
nomme), zéro CSS tant que le thème n'a pas de composant (remontée au design). Première des suites
du second plan, et la raison est dans sept rapports sur huit : « *personne ne l'a vu dans un
navigateur* ». Le moteur sait activer et attacher ; **un joueur humain ne peut ni l'un ni l'autre**.

## Le fait

Deux gestes que le serveur **offre** et que l'écran ne dessine pas :

| Geste | Identifiant composé | Ce que l'offre porte | Depuis |
|---|---|---|---|
| activer une capacité | `activate:{instance}:{index}` | la source (une carte du Board, Legend Zone comprise — 107.4) et le rang de la capacité | task-29 |
| équiper (`[Equip]`, 818) | le même `activate:` — c'est une capacité activée du gear | le gear source ; la cible « *a friendly unit* » passe par l'attente `target` (355.8) déjà rendue par `target.js` | task-30 |

Et une attente qui a gagné une clef : `awaiting.detail.paidWith` sous `kind: pay` (357.2 — les
coûts non standard payés par la source : `exhaust`, `kill`, `spend_buff`), absente quand il n'y en
a aucun (`.agent/routing.md`).

**Ce que le front ne dérive toujours pas** : aucune légalité. Il compose l'identifiant depuis ce qu'il
dessine (une instance, un rang), `POST /action` vérifie l'appartenance à l'offre. Le `unplayable`
par carte de la main n'a pas d'équivalent pour une **capacité** : c'est un manque à nommer (⚖️ n°2).

## Références

- `.agent/plateau.md` — la reprise « le JS rend et envoie, il ne décide rien », `#touches` (la
  convention : touches de fonction = affichage, lettres = geste sur la carte survolée, `Entrée`/
  `Espace`/`Menu`/`Échap` natifs, toute touche nouvelle entre dans `#help-modal` dans le même commit
  et par `keys.js`), `#modale-sans-fondu`, la discipline « la question ouverte gagne le nœud ».
- `.agent/routing.md` — `awaiting.detail`, `paidWith`, `projection.battlefields[].units[].attachments`.
- `public/js/session/` — `drag.js`/`move.js`/`discard.js`/`target.js` (les gestes existants),
  `turn.js` (le bouton unique et ses verbes), `translate.js` (les lignes d'attente), `keys.js`,
  `help.js`, `chain.js` (la surimpression : un item `ability` porte `source`).
- `tests/js/e2e/_game.js`, `scenarios/*.json` (les plateaux pré-montés de la task-22),
  `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()`.
- `docs/tasks/task-29-…` (⚖️ n°3, hors task : clic droit déjà pris par la reprise 5.3, bouton, ou
  lettre), `task-30-…` tranche 2 (le test d'API de bout en bout : poser, équiper, la Might monte).

## Existant

- L'offre, la validation, le journal, la projection — tout est côté serveur.
- `chain.js` sait déjà nommer un item `ability` par sa `source`.
- `target.js` sait faire désigner une cible : équiper est « activer puis désigner », deux gestes
  que l'écran a déjà à moitié.
- Aucune carte du corpus n'a de capacité **exécutable dans une fenêtre** (task-29, garde daté), donc
  la tranche ne touche que la Main Phase.

## Spécification

### Tranche 1 — activer

1. **Le geste** (⚖️ n°1) sur une carte du Board **ou de la Legend Zone** qui porte au moins un
   `activate:` dans l'offre — l'écran ne sait pas laquelle : il pose le geste sur toute carte du
   Board et laisse le `422 action_not_offered` répondre, **ou** la projection sert la liste des
   capacités activables par carte (⚖️ n°2). Une carte à plusieurs capacités demande un **choix de
   rang** : un menu, jamais un rang deviné.
2. **L'attente `pay` rendue avec `paidWith`** : la ligne d'attente (`translate.js`) dit « *exhaust*,
   *kill* » en identifiants, à côté du reste-à-payer ; le glissé de rune et `unplay:` tiennent tels
   quels.
3. **La surimpression** : l'item `ability` Pending apparaît dans `chain.js` avec sa `source` — déjà
   fait, à **vérifier** par un parcours.
4. **Un plateau pré-monté `capacite-offerte`** (task-22 : `StageE2eScenariosCommand`) avec une carte
   dont une capacité à coût `exhaust:self` est offerte — la task-29 en nomme huit ; et un parcours
   Playwright : offrir → activer → payer → fenêtre → résolution → journal.
5. `#help-modal` gagne sa ligne dans le même commit ; le garde des touches reste vert.

### Tranche 2 — équiper

1. `[Equip]` est un `activate:` du gear dont la résolution pose l'attente `target` : **rien de neuf
   en JS** si la tranche 1 est juste — la tranche le **prouve** par un plateau pré-monté
   `equipement-offert` (un Equipment sur le Board, une unité amie) et un parcours : activer → viser
   → la `might` servie monte → `attachments` porte le gear.
2. `board.js` pose `data-attachments` (par présence, comme `data-buffed`) — aucun pixel, la
   remontée `#unite-blessee` gagne son quatrième état à l'écran (c'est déjà écrit dans
   `.agent/plateau.md`).
3. Un Move d'une unité équipée emporte le gear (719.3.a) : le parcours le constate sur la garnison.

## Décisions ⚖️

### ⚖️ n°1 — le geste d'écran pour « activer »

Le clic gauche tape une rune, le clic droit arme la reprise (5.3), le glissé pose / déplace /
défausse / vise. *(recommandation d'avant l'arbitrage)* **Option A** : une **lettre**, `A`, sur la carte survolée ou focalisée — la
convention `#touches` (« une lettre désigne un geste sur la carte survolée »), et `I` en est le
précédent ; un menu Bootstrap (`dropdown`, du thème) s'ouvre sur la carte quand elle a plus d'une
capacité. **Option B** : un bouton visible sur chaque carte activable — mais l'écran ne sait pas
laquelle sans ⚖️ n°2, et le thème n'a pas ce composant. **Option C** : le clic droit ouvre un menu
contextuel (reprise + activer) — il change un geste livré. **Recommandation : A**, avec le menu
uniquement quand il faut choisir un rang, et la souris par `Menu`/`Maj+F10` déjà lié.

**Tranché (Raulnet, 2026-08-25) : C — le clic droit ouvre un MENU CONTEXTUEL sur toute carte que
le siège tient (main, Base, Battlefield, Legend Zone, Chain), et le menu propose les interactions
de CETTE carte** : activer (une entrée par capacité), jouer / déplacer vers une Location (Base, un
Battlefield), défausser quand une question de la 422.1.a est ouverte, reprendre (`unplay:`) sur la
carte Pending, épuiser / recycler sur une rune — et toujours **Info** (le détail que `I` ouvre).
« Banish » et tout geste sans producteur n'y figurent pas : le menu ne propose que ce que le
serveur offre. L'état des lieux qui a décidé : le clic droit ne fait aujourd'hui quelque chose que
sur une rune (recycler, 164.2.b) et sur la carte Pending (armer la reprise) ; partout ailleurs le
menu natif du navigateur s'ouvre. Ces deux gestes **entrent dans le menu** (une entrée chacun)
plutôt que de rester des clics droits implicites — un seul composant, une seule lecture : « clic
droit = que puis-je faire de cette carte ? ». Le glissé et le clic gauche ne changent pas ; le
menu est une seconde porte vers les mêmes identifiants, jamais une seconde légalité. Composant :
le `dropdown` Bootstrap du thème, ouvert à la position du pointeur ; `Menu`/`Maj+F10` l'ouvre au
clavier sur la carte focalisée. **Conséquence sur le ⚖️ n°2** : un menu qui liste des entrées doit
savoir lesquelles sont offertes — il est reformulé ci-dessous.

### ⚖️ n°2 — d'où le menu sait-il quelles entrées sont OFFERTES ?

Le front compose les identifiants et ne dérive aucune légalité (5.5) ; `legalActions` a été retiré
et ne revient pas. Mais un menu qui listerait « Activer », « Jouer à la Base », « Déplacer vers
Battlefield 2 » sans savoir si le serveur les offre ferait lire un `422` à chaque entrée grisée
qu'on n'a pas pu griser. **Option A** : chaque carte DÉCRITE (main, Base, Battlefields, champion,
Legend, Chain) gagne `gestures` — la liste des gestes que sa **nature** rend possibles (les
Locations de pose pour une carte de main, celles du Move pour une unité, une entrée par capacité,
`unplay` pour une Pending, `exhaust`/`recycle` pour une rune), chacune avec un verdict
`unavailable: null | {layer, reason, rule}` dans la forme exacte d'`unplayable`. C'est une
**projection de la même offre** (le précédent de la 7a : `awaiting.detail.candidates`), calculée
une fois par requête, servie au siège qui regarde, sans `id` composé — le front compose comme
aujourd'hui. Zéro schéma, un travail de projection PHP. **Option B** : le menu liste toutes les
entrées structurelles et grise sur `422` — le retour que la 5.5 refusait déjà pour la main.
**Recommandation : A** — et `unplayable` de la main devient le cas particulier de `gestures`
(gardé tel quel pour ne pas casser ses lecteurs, dit dans le dossier).

**Tranché (Raulnet, 2026-08-25) : A — `gestures` par carte décrite.**

## Prescrit sans arbitrage

- Aucune légalité dérivée à l'écran ; aucune ligne de CSS ; toute touche nouvelle dans
  `#help-modal` et par `keys.js` ; la question ouverte gagne le nœud.
- Deux plateaux pré-montés et deux parcours ; `make js-e2e` est le signal ; `js-e2e-full` au merge.
- Si ⚖️ n°2 = A : un test PHP sur la projection (siège qui regarde / autre siège), zéro schéma.

## Mesure de fin

`js-test` et `js-e2e` en hausse (parcours nommés), `make test` +N pour la projection, `db-e2e`
remonte six plateaux au lieu de quatre, `make test` sinon inchangé, e2e-full vert. Et **une partie
réelle jouée par Raulnet** où il active une capacité et équipe une unité — c'est la recette de fond.

## Hors périmètre — nommé

Les capacités dans une fenêtre de Reactions / Showdown (aucune exécutable au corpus), le rendu des
quatre états (design), le mode MANUAL du §46, `[Quick-Draw]` (819).
