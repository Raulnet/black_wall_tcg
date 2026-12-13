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
| [5.1](5.1-la-mise-en-place-a-l-ecran.md) | La mise en place à l'écran | V5 |
| [5.2](5.2-le-lecteur-de-pas-et-le-debut-du-tour.md) | Le lecteur de pas et le début du tour | V5 |

**Ordre de lancement** : 3.1 ; puis 3.2 ‖ 5.1 ; puis 5.2. Ce sont les fiches du **palier A**, celles qui n'attendent rien de E8.

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — 3.1, 3.2
- **V4** exposants — rien de cadré
- **V5** consommateurs — 5.1, 5.2

### Les paliers

- **Palier A, cadré le 2026-12-13** — la page, la création, la mise en place (B1), le lecteur de pas et le début du tour (B2). Il se joue sur `cyberpunk-setup` et `cyberpunk-turn`, déjà enregistrées.
- **Palier B, à cadrer** — le tour sans effet : jouer une carte (B3, B3b, B5), Sell et Call (B4), l'attaque, le Fight et le Steal (B6, B8), le refus (B9), la fin du tour (B10), la fin de partie et l'overtime (B14), la concession, le menu d'actions et le glisser-déposer, l'unique partie jouée en entier.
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
