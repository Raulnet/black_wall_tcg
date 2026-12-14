# Cyberpunk — E9 : Plateau

**Chantier :** cyberpunk · **Étape :** E9 · **Source :** [roadmap du chantier](../ROADMAP.md) ; demande de Raulnet du 2026-12-13, en conversation ([ADR 0708](../../../adr/0708-le-plateau-cyberpunk-est-repris-de-zero-en-night-city-dans-le-dossier-du-jeu.md)) ; le design déposé dans `.local/design/cyberpunk/` (hors dépôt)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session du Core.

*Repris de la roadmap du chantier.*

## Critère de sortie

> une `VALIDATION.md` du chantier cochée par Raulnet ; `make js-e2e-full` vert.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [3.1](3.1-la-page-de-partie-et-ses-zones.md) | La page de partie et ses zones, à la place du plateau de Mistral | V3 |
| [3.2](3.2-les-ecrans-de-creation.md) | Les écrans de création d'une partie Cyberpunk | V3 |
| [3.3](3.3-les-trois-legends-en-vignettes.md) | Les trois Legends en vignettes | V3 |
| [5.1](5.1-la-mise-en-place-a-l-ecran.md) | La mise en place à l'écran | V5 |
| [4.1](4.1-la-partie-de-test-du-plateau.md) | La partie de test du plateau | V4 |
| [4.2](4.2-ce-que-la-projection-sert-au-plateau.md) | Ce que la projection sert au plateau | V4 |
| [4.3](4.3-le-journal-masque-par-siege.md) | Le journal masqué par siège | V4 |
| [4.4](4.4-ce-que-la-projection-sert-encore.md) | Ce que la projection sert encore | V4 |
| [5.2](5.2-le-lecteur-de-pas.md) | Le lecteur de pas | V5 |
| [5.3](5.3-le-roll-in.md) | Le roll in | V5 |
| [5.4](5.4-le-menu-d-actions.md) | Le menu d'actions d'une carte | V5 |
| [5.5](5.5-sell-for-turn.md) | Sell for Turn | V5 |
| [5.6](5.6-call-a-legend.md) | Call a Legend | V5 |
| [5.7](5.7-jouer-une-unit.md) | Jouer une Unit | V5 |
| [5.8](5.8-jouer-un-gear.md) | Jouer un Gear | V5 |
| [5.9](5.9-attaquer-une-unit.md) | Attaquer une Unit : le Fight | V5 |
| [5.10](5.10-attaquer-un-gig.md) | Attaquer un Gig : le Steal | V5 |
| [5.11](5.11-la-react-step.md) | La React Step, sans réponse | V5 |
| [5.12](5.12-passer-le-tour.md) | Passer le tour et la fin du tour | V5 |
| [5.13](5.13-le-refus.md) | Le refus | V5 |
| [5.14](5.14-la-fin-de-partie.md) | La fin de partie | V5 |
| [5.15](5.15-l-overtime.md) | L'overtime | V5 |
| [5.16](5.16-la-concession.md) | La concession | V5 |
| [5.17](5.17-le-glisser-deposer.md) | Le glisser-déposer | V5 |
| [5.18](5.18-la-partie-jouee-en-entier.md) | La partie jouée en entier, et la clôture du palier B | V5 |
| [5.19](5.19-l-ecran-lit-ce-que-la-projection-sert.md) | L'écran lit ce que la projection sert | V5 |
| [5.20](5.20-l-envoi-qui-n-aboutit-pas.md) | L'envoi qui n'aboutit pas | V5 |
| [5.21](5.21-le-tour-de-l-adversaire.md) | Le tour de l'adversaire | V5 |
| [5.21.1](5.21.1-les-scenarios-du-tour-de-l-adversaire-ne-dependent-plus-de-l-horloge.md) | Les scénarios du tour de l'adversaire ne dépendent plus de l'horloge | V5 |
| [5.22](5.22-les-retouches-de-forme.md) | Les retouches de forme | V5 |
| [5.23](5.23-les-lectures-ajoutees-au-plateau.md) | Les lectures ajoutées au plateau | V5 |
| [5.24](5.24-le-journal-a-l-ecran.md) | Le journal à l'écran | V5 |
| [5.25](5.25-la-barre-laterale-en-trois-zones-et-sa-barre-d-outils.md) | La barre latérale en trois zones, et sa barre d'outils | V5 |

**Ordre de lancement** : 3.1 ; puis 3.2 ‖ 5.1 ; puis 5.2 ; puis 5.3 — le palier A. Puis 4.1 ; 5.4 ; puis les actions 5.5 à 5.16, deux de front au plus, chacune validée sur son seul spec ; puis 5.17 ; puis 5.19 (après la 4.2) et 5.20, ajoutées le 2026-12-13 ; puis les retouches cadrées le même jour sur les réponses de Raulnet (ADR 0727 à 0794) : 5.22 ‖ 4.4 ; puis 5.21 ‖ 4.3 ; puis 5.23 ; puis 5.24 ; puis 3.3 ; la 5.21.1, cadrée le 2026-12-14 sur un rouge instable, avant la 5.18 ; la 5.18 ferme le palier B.

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.2, 4.3, 4.4
- **V5** consommateurs — 5.1 à 5.25

### Les paliers

- **Palier A, cadré le 2026-12-13** — la page, la création, la mise en place (B1), le lecteur de pas, le roll in (B2) : 3.1, 3.2, 5.1, 5.2, 5.3. Il se joue sur `cyberpunk-setup` et `cyberpunk-turn`, déjà enregistrées.
- **Palier B, cadré le 2026-12-13** — le tour sans effet, une task par action, sur **une seule** partie de test (4.1) : 4.1, 4.2 (ce que la projection doit encore servir), 5.4 à 5.20, et les retouches 3.3, 4.3, 4.4, 5.21 à 5.25. `play_program`, `play_legend`, `activate`, `go_solo`, `block` et les réponses de la React Step sont au palier C.
- **Palier C, à cadrer après E8/4.8 et 4.9** — les demandes d'effet : la file et l'effet en cours, B7, B11, B12, B13, `choose_option`, l'ordre de la file, la fenêtre de consultation.

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-12-13 (ADR 0708) : le plateau de Mistral est supprimé et le plateau repris de zéro ; le thème est Night City ; ses fichiers vivent dans un dossier du jeu ; le contrôleur peut être repris.

Ouverts, à trancher à la fiche qui les rencontre : le glisser-déposer au-delà de la main, le menu d'actions sur le field, la file d'effets à deux joueurs, le choix de l'ordre de ses effets, le sélecteur de valeur d'un dé, le son (guide du design, §8) ; le journal non masqué (E8/4.6, doute 1), avant d'ouvrir son tiroir ; lequel des deux comptes d'Eddies l'écran montre (E8/4.6, doute 3).

### Ce que l'étape hérite

- **Le JS rend et envoie, il ne décide rien** : un rang, un compte, une action offerte sont servis, jamais calculés par l'écran ; l'écran lit la projection du siège, jamais l'état brut.
- **Ses tests, dès la première task** ([ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) : une cible e2e propre à Cyberpunk, à plusieurs workers ; une seule partie jouée en entier ; tout autre scénario part d'un point d'une partie de fixture.
- **Une task par action, avec son contexte et son snapshot de test** ([ADR 0725](../../../adr/0725-l-ordre-cyberpunk-moteur-php-plateau-migration-rust-action-par-action-comparaison.md)) : chaque fiche des paliers B et C porte une seule action et nomme le point de fixture d'où son test part.
- **Le kit fait foi** : `cp-anim-kit.html` pour chaque geste, `cp-board-kit.html` et `cp-board-zones.md` pour la disposition ; la couche du design se recopie et ne s'édite pas.
- **Les écarts au kit notés par E8** (fiches 1.8, 2.3.1, 2.7, 2.12 à 2.23, 4.6, 4.7, 5.1) se relisent à la fiche du geste concerné.

## Hors périmètre

- Le moteur et ses routes : une demande au serveur se rapporte, elle ne se contourne pas à l'écran.
- L'IA (E10) : le siège CPU joue `baseline`.
- Le thème 2077.
