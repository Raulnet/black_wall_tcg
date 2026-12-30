# Cyberpunk — E17 : Playbook

**Chantier :** cyberpunk · **Étape :** E17 · **Source :** [`ROADMAP.md`](../ROADMAP.md#e17) § E17, [ADR 0923](../../../adr/0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md), [ADR 0926](../../../adr/0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md), [ADR 0927](../../../adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md), [ADR 0928](../../../adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

**Cadrée le 2026-12-27** par Fable, sur six réponses de Raulnet ([ADR 0928](../../../adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)) et son vocabulaire ([ADR 0927](../../../adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md)).

## Objectif

> chaque liste de Cyberpunk TCG a un playbook suivi : ses plays, tirés des combos que des campagnes jouées par `mcts` découvrent, chacun avec sa ligne, ses dérives, ce qui l'interrompt, sa provenance et son poids par adversaire et par position.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> un play et un playbook ont chacun un schéma versionné ; une chaîne est une suite de cartes qui ont réellement agi l'une sur l'autre, et une campagne en relève les liens ; une campagne relève, pour un début, s'il a tenu sa ligne, dérivé ou été interrompu, et ce que l'adversaire a joué avant ; le nombre de combos gardées est un réglage ; une campagne ne garde que ses combos les plus fortes, par siège et par position, aucune sans value, et leurs résultats s'indexent par combo ; la commande qui lance une campagne affiche la mémoire qu'elle a prise ; une campagne écrit toujours la ligne des plays qu'on lui nomme ; la bibliothèque et les playbooks se dérivent des campagnes stockées par une commande, s'écrivent dans des fichiers suivis avec leur empreinte, et ont leur garde ; un play écarté le reste d'une dérivation à l'autre ; le livre se lit par l'API, un play à travers les decks qui ont ses cartes ; le premier livre des dix listes est publié depuis les campagnes d'E17.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Vingt-deux tasks : quatorze cadrées le 2026-12-27, la 2.5 et la 2.6 le 2026-12-28 ([ADR 0933](../../../adr/0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)), la 2.7 le même jour ([ADR 0934](../../../adr/0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md)). La 1.4 et la 2.8 le 2026-12-28 ([ADR 0936](../../../adr/0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md)). La 1.5 et la 2.9 le 2026-12-29 ([ADR 0945](../../../adr/0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)). La 2.10 le même jour ([ADR 0952](../../../adr/0952-le-nombre-d-units-et-les-vols-possibles-se-relevent-a-cote-de-la-value-qui-ne-change-pas.md)).

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-contrat-des-issues-d-un-debut.md) | Le contrat des issues d'un début | V1 |
| [1.2](1.2-le-contrat-d-un-play.md) | Le contrat d'un play | V1 |
| [1.3](1.3-le-contrat-d-un-playbook.md) | Le contrat d'un playbook | V1 |
| [1.4](1.4-le-contrat-d-une-chaine.md) | Le contrat d'une chaîne | V1 |
| [1.5](1.5-le-contrat-d-un-counter.md) | Le contrat d'un counter | V1 |
| [2.1](2.1-le-releve-des-issues-d-un-debut.md) | Le relevé des issues d'un début | V2 |
| [2.2](2.2-le-releve-du-contre.md) | Le relevé du contre | V2 |
| [2.3](2.3-le-nombre-de-combos-gardees-un-reglage.md) | Le nombre de combos gardées, un réglage | V2 |
| [2.4](2.4-les-plays-nommes-a-une-campagne.md) | Les plays nommés à une campagne | V2 |
| [2.5](2.5-la-coupe-des-combos-reprise.md) | La coupe des combos reprise | V2 |
| [2.6](2.6-les-resultats-indexes-par-combo.md) | Les résultats indexés par combo | V2 |
| [2.7](2.7-la-memoire-d-une-campagne-affichee.md) | La mémoire d'une campagne, affichée | V2 |
| [2.8](2.8-le-releve-des-liens-reels.md) | Le relevé des liens réels | V2 |
| [2.9](2.9-le-releve-des-counters.md) | Le relevé des counters | V2 |
| [2.10](2.10-le-releve-des-units-et-des-vols-possibles.md) | Le relevé des Units et des vols possibles | V2 |
| [3.1](3.1-la-bibliotheque-des-plays-derivee.md) | La bibliothèque des plays, dérivée | V3 |
| [3.2](3.2-le-playbook-d-un-deck-derive.md) | Le playbook d'un deck, dérivé | V3 |
| [3.3](3.3-un-play-ecarte.md) | Un play écarté | V3 |
| [4.1](4.1-la-commande-qui-derive-le-livre.md) | La commande qui dérive le livre | V4 |
| [4.2](4.2-l-api-du-livre.md) | L'API du livre | V4 |
| [4.3](4.3-les-campagnes-d-e17.md) | Les campagnes d'E17 | V4 |
| [5.1](5.1-le-premier-livre-publie.md) | Le premier livre publié | V5 |

**Ordre de lancement** : 1.1 ; 1.2 ; 1.3 ; 2.3 ; 2.5 ; 2.6 ; 2.7 ; 1.4 ; 2.8 ; 2.1 ; 1.5 ; 2.9 ; 2.2 ; 2.4 ; 2.10 ; 4.3 ; 3.1 ; 3.2 ; 3.3 ; 4.1 ; 4.2 ; 5.1. Une seule fiche tourne à la fois. Les trois contrats ne touchent aucun code et se relisent avant d'ouvrir la vague 2. La 4.3 passe dès que les relevés existent : c'est elle qui donne à Raulnet les commandes à lancer, et la 5.1 attend ses campagnes. Les fiches 3.1 à 4.2 se développent sur une campagne courte, sans attendre.

**Ce qui attend Raulnet en route** : la relecture des lectures du contrat des issues (1.1) ; le volume d'une vraie mesure (4.3), la première série étant un essai (ADR 0956) ; [la relecture du premier livre](../VALIDATION.md) et [ses lectures](5.1-le-premier-livre-publie.md#lectures) (5.1).

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré : les décisions sont dans les ADR 0927 et 0928
- **V1** contrats — 1.1, 1.2, 1.3, 1.4, 1.5
- **V2** logique — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.2, 4.3
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

**Tranché par Raulnet le 2026-12-27, une question à la fois** ([ADR 0928](../../../adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)) : un play prend la logique du Play de Riftbound ; sa ligne est la suite qui creuse le plus de value ; il vit dans une bibliothèque, par ses cartes, et son poids s'écrit dans le playbook de chaque deck, par adversaire ; entrent au livre les plays qui ont le plus de value, leur nombre étant un réglage ; la découverte suffit, Raulnet peut écarter ; le livre sort de campagnes propres à E17, jouées par `mcts` ; le contre et le BREAK sont dans E17, le retour dans E18.

**Décidé par Raulnet le 2026-12-27** ([ADR 0927](../../../adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md)) : un play qui change en route est un DRIFT, la dérive du contrat des combos ; sans chemin valide, c'est un BREAK.

**Décidé par Raulnet le 2026-12-28** ([ADR 0929](../../../adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)) : deux plays de même première carte sont des DRIFT mutuels, donc un début peut être une seule carte ; un DRIFT peut être choisi, quand le contexte ouvre une meilleure value.

**Décidé par Raulnet le 2026-12-28** ([ADR 0934](../../../adr/0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md)) : la commande qui lance une campagne affiche la mémoire qu'elle a prise, et rien n'en est stocké.

**Décidé par Raulnet le 2026-12-28** ([ADR 0936](../../../adr/0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md)) : une chaîne est une suite où chaque carte a réellement agi sur une carte d'avant ou grâce à elle, le lien sur le papier ne suffisant plus ; sa première carte est la racine d'un arbre, dont elle suit une branche et peut dériver sur une autre.

**Décidé par Raulnet le 2026-12-29** ([ADR 0939](../../../adr/0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)) : une carte jouée pendant le tour adverse est un play et peut commencer une chaîne ; ce tour est un nœud de DRIFT.

**Décidé par Raulnet le 2026-12-29** ([ADR 0945](../../../adr/0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)) : un counter stoppe ou réduit un KPI de l'adversaire ; il défend, attaque ou contrôle ; un play relatif reste hors du livre.

**Validées par Raulnet le 2026-12-30**, les cinquante-six lectures des fiches 4.3, 3.1, 3.2, 3.3, 4.1 et 4.2 : [ADR 0956](../../../adr/0956-les-huit-lectures-des-campagnes-d-e17-sont-validees-leurs-volumes-servent-aux-tests.md) à [ADR 0961](../../../adr/0961-les-neuf-lectures-de-l-api-du-livre-sont-validees-le-livre-d-un-jeu-est-un-contrat-optionnel-du-core.md). Les volumes joués servent aux tests ; un counter se classe par ce qu'il a pris, et ne se limite pas à un vol de Gig.

**Restent ouvertes** : [les sept lectures de la 5.1](5.1-le-premier-livre-publie.md#lectures), et [la relecture des lignes](../VALIDATION.md).

## Hors périmètre

Le plan de jeu, le rang d'une main, la réponse au mulligan et le retour après un BREAK (E18). Un siège qui joue son livre et retient le play décidé (E19). La boucle de découverte (E20). La chaîne à quatre étages (E10). Une table en base et la racine `deck_plan` de l'ADR 0883. Un écran du livre. L'étiquette d'un deck. La courbe de values d'une combo. L'étude du siège MCTS d'E15, qui reste à jouer. Riftbound et One Piece.
