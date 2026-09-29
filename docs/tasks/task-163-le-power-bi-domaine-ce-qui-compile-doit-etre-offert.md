# Task 163 — Le Power bi-domaine : ce qui compile doit pouvoir être offert (Siphon Power, Showstopper, Stormbringer)

**Cadrée le 2026-09-25 (plan 26, cinquième et dernière task)**, part au merge de la 162. Ce n'est
pas une task de cartes : c'est un chantier de **coût**, nommé par la 157 (écart n°5) — trois cartes
OGN compilent et ne sont **jamais offertes** en partie, parce qu'elles sont bi-domaine avec un coût
en Power et que `CardCost#domaine` ne représente qu'un domaine. Une couverture qui les compte
jouables alors qu'aucune partie ne peut les jouer ment ; le plan « OGN fini » ne l'est pas tant que
ce chantier n'est pas fait. Règles relues dans le texte, à confirmer au `grep`.

## Le fait

| Carte | Domaines | Coût | État |
|---|---|---|---|
| Siphon Power | deux | E2 / P1 | compile (157), jamais offerte |
| Showstopper | deux | E1 / P1 | compile (157), jamais offerte |
| Stormbringer | deux | E6 / P2 | compile (157), jamais offerte |

**À relever au lancement** : combien de cartes du corpus sont bi-domaine avec une Power > 0, par Set
(`cards.normalized.json` : `domains` de taille 2 et `costs.power` > 0), et combien d'entre elles sont
déjà « jouables avec effet » à la couverture — c'est le nombre de cartes que la couverture surestime
aujourd'hui. Le publier dans `## Mesures` avant toute ligne de code.

## La règle (135.2.e.6, 135.2.e.6.c, 163, 166.2, 357.2, 103.1.b.4)

135.2.e.6.c : « *A [C] shorthand on a card with multiple Domains is processed as any power of that
card's Domains* » — la Power d'une carte bi-domaine se paie avec une rune de **l'un ou l'autre** de
ses domaines. 103.1.b.4 : une carte à plusieurs domaines n'est permise que dans une identité qui les
contient tous — donc le deck a des runes des deux. 166.2 : la Rune Pool porte de l'Énergie et de la
Power typée. Ce qui manque : `CardCost#domaine` doit devenir **un ensemble de domaines acceptés**
pour chaque point de Power, et `#le-total-cost` (moteur 15, le site unique) doit répondre « payable »
si la Rune Pool couvre la Power avec n'importe quelle combinaison des domaines acceptés ; le
paiement (`RiftboundPaymentSources`, 357.2 : les coûts non standard dans l'ordre du joueur) doit
laisser le siège **choisir** la rune quand deux conviennent — ou trancher sans question quand une
seule combinaison couvre (une question à réponse unique ne se pose pas, `.agent/moteur.md`).

## Ce qui existe (fichiers)

- `Game/Play/CardCost.php` (`#domaine`), `Service/GameSetup/CostResolver` / `#le-total-cost`,
  `RiftboundPaymentSources.php`, `RiftboundPaymentAction.php`, `RiftboundOptionalBaseCost.php`,
  `Game/Rune/RunePool` (ou équivalent), `RiftboundPrintedCharacteristics.php` (les domaines) ;
- `Service/DeckBuild/RiftboundDomainIdentity.php` (103.1.b) ; les vues d'offre
  (`RiftboundPlayableCards.php`, `RiftboundHandView.php`) qui affichent un coût.

## Tranches

- **T1** — le relevé, puis `CardCost` et le Total Cost : « payable » vrai pour une bi-domaine dès que la
  Pool couvre par l'un ou l'autre domaine ; tests sur les trois cartes et sur une bi-domaine d'un autre
  Set.
- **T2** — le paiement : la source choisie quand deux runes conviennent, tranchée sans question quand
  une seule combinaison couvre ; le journal dit avec quoi (`paidWith`, `.agent/routing.md`).
- **T3** — la mesure : couverture (inchangée par construction — le dire), le relevé « bi-domaine
  offertes » avant/après par Set, Lux/Garen (référence lue sur `main`), `Voilbear Dragon Storm` /
  `Orn Power Nexus 9 Seals` (Stormbringer enfin offert : dire s'il est joué), une paire qui porte
  une bi-domaine d'un autre Set, 30 parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.

## Sortie attendue

Zéro carte de plus à la couverture, N cartes de plus **offertes** (N relevé en T1) ; aucun schéma
attendu (un coût est imprimé, jamais stocké) ; le plan 26 fermé, OGN fini en couverture **et** en
partie ; le plan 27 (SFD) cadré au merge sur le relevé de la 162.

## Mesures

<a id="releve-bi-domaine-163"></a>
### Le relevé d'entrée — les cartes bi-domaine à Power non nul (`main` `2cce5537`, avant toute ligne de code)

Source : `cards.normalized.json` (`domains` de taille 2, `costs.power` > 0), croisé avec `var/set-coverage.json`
(`docker compose exec -T php php var/set-coverage.php`). **41 cartes** — le « 41 » que `CardCost` `#domaine` et
`UnplayableReason::CostNotRepresentable` citaient déjà —, toutes refusées à l'offre par `cost_not_representable`
avant cette task : aucune n'était jamais offerte en partie. Le corpus n'a aucune carte à trois domaines ou plus
(1 012 mono, 168 bi, dont 127 à Power nul).

| Set | bi-domaine à Power > 0 | dont comptées « jouables avec effet » | dont exécutables sans effet | refusées par le compilateur |
|---|---|---|---|---|
| OGN | 10 | 10 | 0 | 0 |
| OGS | 2 | 1 | 1 (`Tibbers`, une unité) | 0 |
| SFD | 14 | 5 | 1 (`Spinning Axe`, un gear) | 8 |
| UNL | 9 | 4 | 0 | 5 |
| VEN | 6 | 4 | 0 | 2 |
| **Total** | **41** | **24** | **2** | **15** |

**La couverture surestimait donc 26 cartes** : 24 « jouables avec effet » et 2 « exécutables sans effet » que le
compilateur sait jouer et que l'offre ne présentait jamais. Les 15 autres sont refusées en amont par leur texte et le
restent — cette task ne les touche pas.

- OGN (10, toutes exécutables) : `Dragon's Rage`, `Guerilla Warfare`, `Icathian Rain`, `Last Breath`,
  `Noxian Guillotine`, `Showstopper`, `Siphon Power`, `Stormbringer`, `Super Mega Death Rocket!`, `Zenith Blade`.
- OGS : `Decisive Strike` ; `Tibbers` (sans effet).
- SFD exécutables : `Arcane Shift`, `Defiant Dance`, `Hostile Takeover`, `On the Hunt`, `Void Rush` ; `Spinning Axe`
  (sans effet). Refusées : `Arise!`, `Counter Strike`, `Danger Zone`, `Forgefire Cape`, `Rabadon's Deathcrown`,
  `Relentless Pursuit`, `Riposte`, `Shurelya's Requiem`.
- UNL exécutables : `Keeper's Verdict`, `Lilting Lullaby`, `Thrill of the Hunt`, `Void Assault`. Refusées :
  `Alpha Strike`, `Daisy!`, `Death from Below`, `Mirror Image`, `Moonfall`.
- VEN exécutables : `Acceleration Gate`, `Death Mark`, `Public Execution`, `Shuriken Flip`. Refusées : `Rebuttal`,
  `Shadow Dash`.

<a id="couverture-163"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `2cce5537`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 168 / 696 / 316 | **168 / 696 / 316** |
| OGN / OGS / SFD / UNL / VEN (avec effet · sans effet · refusées) | 84·269·0 / 9·15·0 / 29·163·95 / 25·144·119 / 21·105·102 | **identique** |

**Écart nul, par construction, et nommé** : la couverture mesure ce que le COMPILATEUR sait jouer, jamais le coût.
Aucune carte ne change de verdict ni de détail (comparaison carte à carte des deux `var/set-coverage.json`). Ce qui
bouge est l'OFFRE, mesurée ci-dessous.

<a id="offertes-163"></a>
### Les bi-domaine OFFERTES — `var/t163-offer.php`, avant et après

Chaque carte bi-domaine à Power > 0, seule en main, sur un plateau qui porte une unité amie à la Base, une amie et
une ennemie à un Battlefield (`Altar to Unity`), 12 Energy et 3 Power d'**un** de ses domaines au pool — deux
passes, une par domaine. Le « avant » est mesuré sur le code de `main` (`git checkout 2cce5537 -- src/Plugin/Riftbound`
le temps de la mesure), pas supposé.

| Set | bi-domaine à Power > 0 | offertes avant | offertes après (par l'un ET par l'autre domaine) | refus restant |
|---|---|---|---|---|
| OGN | 10 | 0 | **10** | — |
| OGS | 2 | 0 | **2** (`Tibbers` compris) | — |
| SFD | 14 | 0 | **6** (`Spinning Axe` compris) | 8 refusées par le compilateur |
| UNL | 9 | 0 | **3** | `Lilting Lullaby` : `no_legal_target` (elle contre un sort, aucun sur ce plateau) ; 5 refusées par le compilateur |
| VEN | 6 | 0 | **3** | `Public Execution` : `no_legal_target` (« *an enemy unit with less Might than it* », les deux unités du plateau sont égales) ; 2 refusées par le compilateur |
| **Total** | **41** | **0** | **24** | 2 faute de cible sur CE plateau, 15 par le compilateur |

Avant : les 26 cartes que le compilateur sait jouer tombaient **toutes** sous `cost_not_representable`, les 15 autres
sous leur refus de compilation. Après : **plus aucune** sous `cost_not_representable` ; les 26 sont payables, 24
offertes sur ce plateau et 2 qui attendent leur cible (la couche 355.8, qui s'ouvre avec le plateau). **N = 26 cartes
de plus offertes**, la sortie que le cadrage attendait.

<a id="cpu-163"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

Le « avant » est **rejoué** sur le code de `main` dans ce worktree (et retrouve les références du cadrage à l'unité près
pour les deux paires qui en avaient une). Les jeux de cartes bi-domaine se comptent dans `session_decisions`
(`play:` acceptés, `var/t163-measure.sh`).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | bi-domaine jouée après (fois / parties) | graines qui bougent |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 21 111 / 0 | **12-18 / 21 614 / 0** | `Decisive Strike` (OGS, Garen) 21 / 18 | 6 (1, 4, 5, 10, 22, 27) |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 17-13 / 23 894 / 0 | **15-15 / 24 970 / 0** | `Stormbringer` (OGN, Voilbear) 35 / 26 | 17 |
| `Zed Champion Deck` / `Ambessa Fox And Wolf` | 4-26 / 15 360 / 0 | **3-27 / 15 641 / 0** | `Death Mark` (VEN, Zed) 33 / 18 — avant 13 / 13 | 6 (3, 8, 13, 14, 20, 27) |
| `Endless Jinx` / `Garen Proving Grounds` | 11-19 / 20 373 / 0 | **10-20 / 20 763 / 0** | `Super Mega Death Rocket!` (OGN, Jinx) 33 / 25, `Decisive Strike` 19 / 16 | 16 |

**Chaque déplacement a sa carte, et c'est vérifié graine par graine** : sur les quatre paires, **toute** graine dont le
nombre de demi-tours change est une partie où la bi-domaine du deck a été jouée après ; les graines où
elle ne l'est pas restent identiques. `Decisive Strike` (« *Give friendly units +2 Might this turn* ») renforce
Garen : Lux perd deux parties (14-16 → 12-18). `Stormbringer` est **enfin joué** — 35 fois en 26 parties sur 30 — et
Voilbear, qui menait 17-13, finit à 15-15 : le sort coûte 6 Energy + 2 Power, et la politique le joue dès qu'il est
payable, au prix de ce qu'elle aurait posé à la place. `Death Mark` était déjà jouée **avant**, mais seulement depuis
le Trash par son `[Flow]` (« *[1][A][A]* », un coût sans domaine, donc lisible) après un `[Burn 3]` ; elle se joue
désormais aussi depuis la main. **0 gel sur 240 parties** (120 avant, 120 après).

**La référence Lux/Garen du plan change donc** : 14-16 / 21 111 → **12-18 / 21 614**, et la cause en est nommée
(`Decisive Strike`, OGS, offerte pour la première fois). Idem Endless Jinx / Garen : 11-19 / 20 373 → **10-20 /
20 763**.
