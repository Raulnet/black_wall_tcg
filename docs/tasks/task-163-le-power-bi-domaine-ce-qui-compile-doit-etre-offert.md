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
