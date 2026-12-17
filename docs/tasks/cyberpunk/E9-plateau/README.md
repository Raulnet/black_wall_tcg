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
| [3.4](3.4-le-kit-d-animation-recoit-la-modale-de-reaction-b15.md) | Le kit d'animation reçoit la modale de réaction (B15) | V3 |
| [3.5](3.5-le-kit-d-animation-recoit-la-modale-d-ajustement-d-un-gig.md) | Le kit d'animation reçoit la modale d'ajustement d'un Gig | V3 |
| [5.1](5.1-la-mise-en-place-a-l-ecran.md) | La mise en place à l'écran | V5 |
| [4.1](4.1-la-partie-de-test-du-plateau.md) | La partie de test du plateau | V4 |
| [4.2](4.2-ce-que-la-projection-sert-au-plateau.md) | Ce que la projection sert au plateau | V4 |
| [4.3](4.3-le-journal-masque-par-siege.md) | Le journal masqué par siège | V4 |
| [4.4](4.4-ce-que-la-projection-sert-encore.md) | Ce que la projection sert encore | V4 |
| [5.2](5.2-le-lecteur-de-pas.md) | Le lecteur de pas | V5 |
| [5.3](5.3-le-roll-in.md) | Le roll in | V5 |
| [5.4](5.4-le-menu-d-actions.md) | Le menu d'actions d'une carte | V5 |
| [5.4.1](5.4.1-chaque-action-du-menu-prend-la-forme-d-un-bouton-de-vos-gestes.md) | Chaque action du menu prend la forme d'un bouton de VOS GESTES | V5 |
| [5.4.2](5.4.2-les-entrees-du-menu-sans-symbole-reservent-sa-place.md) | Les entrées du menu sans symbole réservent sa place | V5 |
| [5.5](5.5-sell-for-turn.md) | Sell for Turn | V5 |
| [5.6](5.6-call-a-legend.md) | Call a Legend | V5 |
| [5.6.1](5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md) | Call a Legend au clic droit, avec son bouton et son prix | V5 |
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
| [5.17.1](5.17.1-le-scenario-du-glisser-ne-rougit-plus-sous-charge.md) | Le scénario du glisser ne rougit plus sous charge | V5 |
| [5.17.2](5.17.2-les-trois-scenarios-qui-rougissent-encore-sous-charge.md) | Les trois scénarios qui rougissent encore sous charge | V5 |
| [5.18](5.18-la-partie-jouee-en-entier.md) | La partie jouée en entier, et la clôture du palier B | V5 |
| [5.19](5.19-l-ecran-lit-ce-que-la-projection-sert.md) | L'écran lit ce que la projection sert | V5 |
| [5.20](5.20-l-envoi-qui-n-aboutit-pas.md) | L'envoi qui n'aboutit pas | V5 |
| [5.21](5.21-le-tour-de-l-adversaire.md) | Le tour de l'adversaire | V5 |
| [5.21.1](5.21.1-les-scenarios-du-tour-de-l-adversaire-ne-dependent-plus-de-l-horloge.md) | Les scénarios du tour de l'adversaire ne dépendent plus de l'horloge | V5 |
| [5.22](5.22-les-retouches-de-forme.md) | Les retouches de forme | V5 |
| [5.23](5.23-les-lectures-ajoutees-au-plateau.md) | Les lectures ajoutées au plateau | V5 |
| [5.24](5.24-le-journal-a-l-ecran.md) | Le journal à l'écran | V5 |
| [5.24.1](5.24.1-le-journal-prend-les-specifications-de-celui-de-one-piece.md) | Le journal prend les spécifications de celui de One Piece | V5 |
| [5.24.2](5.24.2-le-journal-suit-one-piece-refus-pas-imposes-nom-du-joueur.md) | Le journal suit One Piece : refus, pas imposés, nom du joueur | V5 |
| [5.25](5.25-la-barre-laterale-en-trois-zones-et-sa-barre-d-outils.md) | La barre latérale en trois zones, et sa barre d'outils | V5 |
| [5.25.1](5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md) | Les gestes servis, et la Demande réduite à « Terminer le tour » | V5 |
| [5.26](5.26-la-file-des-effets-et-l-effet-en-cours.md) | La file des effets et l'effet en cours | V5 |
| [5.27](5.27-ordonner-les-effets-declenches-ensemble.md) | Ordonner les effets déclenchés ensemble | V5 |
| [5.28](5.28-bloquer.md) | Bloquer | V5 |
| [5.29](5.29-les-autres-reponses-de-la-react-step.md) | Les autres réponses de la React Step | V5 |
| [5.30](5.30-jouer-un-program.md) | Jouer un Program | V5 |
| [5.31](5.31-l-effet-facultatif.md) | L'effet facultatif | V5 |
| [5.32](5.32-choisir-une-cible-parmi-des-cartes.md) | Choisir une cible parmi des cartes | V5 |
| [5.33](5.33-choisir-un-gig.md) | Choisir un Gig | V5 |
| [5.34](5.34-choisir-un-nombre.md) | Choisir un nombre | V5 |
| [5.34.1](5.34.1-la-modale-d-ajustement-ecrit-l-arrivee.md) | La modale d'ajustement écrit l'arrivée | V5 |
| [5.35](5.35-choisir-une-option.md) | Choisir une option | V5 |
| [5.36](5.36-la-fenetre-de-consultation.md) | La fenêtre de consultation | V5 |
| [5.37](5.37-activer-un-effet.md) | Activer un effet | V5 |
| [5.38](5.38-une-legend-au-field-et-go-solo.md) | Une Legend au field, et {Go Solo} | V5 |
| [5.39](5.39-les-remplacements.md) | Les remplacements | V5 |
| [5.40](5.40-les-effets-de-l-adversaire.md) | Les effets de l'adversaire | V5 |
| [5.41](5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md) | La partie d'effets jouée en entier, et la clôture du palier C | V5 |
| [5.42](5.42-plus-aucun-identifiant-brut-n-est-montre-au-joueur.md) | Plus aucun identifiant brut n'est montré au joueur | V5 |
| [5.43](5.43-la-source-d-un-effet-partie-en-zone-cachee-est-masquee-partout.md) | La source d'un effet partie en zone cachée est masquée partout | V5 |
| [5.44](5.44-le-texte-et-le-modificateur-d-une-source-cachee-sont-masques.md) | Le texte et le modificateur d'une source cachée sont masqués | V5 |

**Ordre de lancement** : 3.1 ; puis 3.2 ‖ 5.1 ; puis 5.2 ; puis 5.3 — le palier A. Puis 4.1 ; 5.4 ; puis les actions 5.5 à 5.16, deux de front au plus, chacune validée sur son seul spec ; puis 5.17 ; puis 5.19 (après la 4.2) et 5.20, ajoutées le 2026-12-13 ; puis les retouches cadrées le même jour sur les réponses de Raulnet (ADR 0727 à 0794) : 5.22 ‖ 4.4 ; puis 5.21 ‖ 4.3 ; puis 5.23 ; puis 5.24 ; puis 3.3 ; la 5.21.1, cadrée le 2026-12-14 sur un rouge instable, avant la 5.18 ; la 5.18 ferme le palier B.

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — 3.1, 3.2, 3.3, 3.4
- **V4** exposants — 4.1, 4.2, 4.3, 4.4
- **V5** consommateurs — 5.1 à 5.44

### Les paliers

- **Palier A, cadré le 2026-12-13** — la page, la création, la mise en place (B1), le lecteur de pas, le roll in (B2) : 3.1, 3.2, 5.1, 5.2, 5.3. Il se joue sur `cyberpunk-setup` et `cyberpunk-turn`, déjà enregistrées.
- **Palier B, cadré le 2026-12-13** — le tour sans effet, une task par action, sur **une seule** partie de test (4.1) : 4.1, 4.2 (ce que la projection doit encore servir), 5.4 à 5.20, et les retouches 3.3, 4.3, 4.4, 5.21 à 5.25. `play_program`, `play_legend`, `activate`, `go_solo`, `block` et les réponses de la React Step sont au palier C.
  **Fermé le 2026-12-17** : `make js-e2e-full` joué une fois sur `main` (`a69a7ce28`, après la 5.18 et la 5.42), 402 verts sur 404 en 1,8 h, à un worker, tous les scénarios Cyberpunk verts, la partie entière (5.18) comprise. Deux rouges hors Cyberpunk : `e2e/session-drag.spec.js:272` (Riftbound), ignoré ([ADR 0871](../../../adr/0871-un-rouge-riftbound-de-la-suite-complete-ne-retient-pas-une-fermeture-cyberpunk.md)) ; `e2e/session-onepiece-detail.spec.js:163` (One Piece), vert dans la suite complète de la veille et vert rejoué seul (5 sur 5 du fichier), noté instable, non instruit.
- **Palier C, cadré le 2026-12-14** — les demandes d'effet et les réponses de la React Step, une task par demande, sur la partie de test `cyberpunk-effects` et ses points nommés : 3.4 (le kit reçoit la modale de réaction, B15 — ADR 0829), puis 5.26 à 5.41, dans l'ordre, après la clôture du palier B (5.18). La barre latérale de la 5.25 montre la file et ce qui est en jeu ; chaque demande se répond dans une modale qui revient tant qu'il reste un déclenchement (ADR 0825, ADR 0828).
  **Fermé le 2026-12-16** : `make js-e2e-full` joué une fois sur `main` (`c35144d2e`), 402 verts sur 403 en 1,8 h, à un worker ; le seul rouge est un scénario Riftbound, `e2e/session-drag.spec.js:272`, ignoré ([ADR 0871](../../../adr/0871-un-rouge-riftbound-de-la-suite-complete-ne-retient-pas-une-fermeture-cyberpunk.md)). La partie d'effets entière (5.41) part du rang 17, sa mise en place n'étant pas jouée ([ADR 0867](../../../adr/0867-la-partie-d-effets-jouee-en-entier-part-du-premier-point-nomme-pas-de-la-mise-en-place.md)). La 5.18, qui ferme le palier B, reste à livrer.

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
