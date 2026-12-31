# Cyberpunk — E18 : Plans de jeu et mulligan

**Chantier :** cyberpunk · **Étape :** E18 · **Source :** [`ROADMAP.md`](../ROADMAP.md#e18) § E18, [ADR 0924](../../../adr/0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md), [ADR 0925](../../../adr/0925-la-decouverte-produit-aussi-les-mains-de-depart-et-le-mulligan-se-decide-par-la-chance-d-une-main-meilleure.md), [ADR 0926](../../../adr/0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md), [ADR 0930](../../../adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md), [ADR 0963](../../../adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

**Cadrée le 2026-12-28** par Fable, sur sept réponses de Raulnet ([ADR 0930](../../../adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md)), **reprise le 2026-12-30** après le premier livre d'E17 ([ADR 0963](../../../adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)). Elle se lance après [E17](../E17-playbook/README.md), dont elle étend le livre.

## Objectif

> un deck de Cyberpunk TCG a des plans de jeu, chacun une suite de plays dans le temps découverte dans le parcours des parties, par adversaire et par position, et son playbook dit pour toute main de départ s'il faut la garder ou la changer, et ce qui a suivi un BREAK.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> une campagne relève le parcours des plays qu'on lui nomme et ce qui suit un BREAK ; un plan de jeu et le poids des cartes en main ont leur contrat dans le playbook, à une version de plus ; les plans d'un deck, plan généraliste compris, se dérivent des campagnes stockées ; chaque carte a son poids en main et ses trois faits ; la valeur d'une main, celle d'une repioche et les chances d'une main ultime et d'une main fonctionnelle se calculent ; une commande dit ce que le livre répond pour une main, main partielle comprise ; la réponse calculée est publiée à côté de l'écart mesuré entre garder et changer ; les plans et les réponses des dix listes sont publiés depuis la série d'E17 rejouée, chaque nombre avec son échantillon.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Vingt tasks : quatorze cadrées le 2026-12-28 et reprises le 2026-12-30, cinq ajoutées le 2026-12-30 (1.5, 2.4, puis 1.6, 2.5 et 2.6 sur [ADR 0966](../../../adr/0966-ce-qu-une-chaine-rapporte-se-releve-en-huit-sommes-et-une-etiquette-pour-l-humain-dit-ce-qu-elle-apporte-et-ce-qu-elle-coute.md)), une le 2026-12-31 (2.7, sur [ADR 0977](../../../adr/0977-les-trois-lectures-de-la-serie-rejouee-sont-validees-les-deux-listes-rejouees-se-derivent-de-leurs-seules-campagnes.md)).

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-contrat-du-parcours.md) | Le contrat du parcours | V1 |
| [1.2](1.2-le-contrat-de-la-suite-d-un-break.md) | Le contrat de la suite d'un BREAK | V1 |
| [1.3](1.3-le-contrat-d-un-plan-de-jeu.md) | Le contrat d'un plan de jeu | V1 |
| [1.4](1.4-le-contrat-de-la-main.md) | Le contrat de la main | V1 |
| [1.5](1.5-le-contrat-de-l-index-des-plays.md) | Le contrat de l'index des plays | V1 |
| [1.6](1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md) | Le contrat de ce qu'une chaîne rapporte | V1 |
| [2.1](2.1-le-releve-du-parcours.md) | Le relevé du parcours | V2 |
| [2.2](2.2-le-releve-de-la-suite-d-un-break.md) | Le relevé de la suite d'un BREAK | V2 |
| [2.3](2.3-le-calcul-du-mulligan.md) | Le calcul du mulligan | V2 |
| [2.4](2.4-l-index-des-plays-derive.md) | L'index des plays, dérivé | V2 |
| [2.5](2.5-le-releve-de-ce-qu-une-chaine-rapporte.md) | Le relevé de ce qu'une chaîne rapporte | V2 |
| [2.6](2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md) | Ce qu'une chaîne rapporte, dans le playbook, et son étiquette | V2 |
| [2.7](2.7-la-derivation-choisit-les-campagnes-d-une-liste.md) | La dérivation choisit les campagnes d'une liste | V2 |
| [3.1](3.1-les-plans-d-un-deck-derives.md) | Les plans d'un deck, dérivés | V3 |
| [3.2](3.2-le-poids-des-cartes-en-main-derive.md) | Le poids des cartes en main, dérivé | V3 |
| [3.3](3.3-la-reponse-au-mulligan-confrontee-a-la-mesure.md) | La réponse au mulligan confrontée à la mesure | V3 |
| [4.1](4.1-la-commande-d-une-main.md) | La commande d'une main | V4 |
| [4.2](4.2-l-api-des-plans.md) | L'API des plans | V4 |
| [4.3](4.3-la-serie-d-e17-rejouee.md) | La série d'E17 rejouée | V4 |
| [5.1](5.1-les-plans-des-dix-listes-publies.md) | Les plans des dix listes publiés | V5 |

**Ordre de lancement** : 1.5 ; 2.4 ; 1.1 ; 1.2 ; 1.3 ; 1.4 ; 1.6 ; 2.3 ; 2.1 ; 2.2 ; 2.5 ; 2.6 ; 4.3 ; 2.7 ; 3.1 ; 3.2 ; 3.3 ; 4.1 ; 4.2 ; 5.1. Une seule fiche tourne à la fois. Les six contrats ne touchent aucun code. L'index (1.5, 2.4) passe d'abord : le parcours, la main et le calcul s'y appuient, et il ne demande aucune campagne. La 2.3 est pure et n'attend aucune campagne non plus. La 4.3, livrée le 2026-12-31, donne [les commandes de la série rejouée](4.3-la-serie-d-e17-rejouee.md#lancer) ; la 5.1 attend qu'elle soit jouée.

**Ce qui attend Raulnet en route** : ce que l'index écrit sous « intention » (1.5) ; la relecture des lectures du contrat de la main (1.4), dont ce qu'est une main fonctionnelle ; la série rejouée (4.3), qu'il lance lui-même, courte ; la relecture des plans publiés (5.1).

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré : les décisions sont dans l'ADR 0930
- **V1** contrats — 1.1, 1.2, 1.3, 1.4, 1.5, 1.6
- **V2** logique — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.2, 4.3
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

**Tranché par Raulnet le 2026-12-28, une question à la fois** ([ADR 0930](../../../adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md)) : un plan est une suite de plays dans le temps ; il se découvre par un relevé du parcours ; les pièces de la main ultime sont les cartes du plan, pesées par la mesure ; une carte hors plan a trois faits, sans étiquette ; le livre porte les poids et la valeur d'une repioche, la réponse se calcule ; ce qui suit un BREAK se relève — un nouveau plan, le plan recommencé, ou un plan virtuel de retour ; la série d'E17 est rejouée avec les nouveaux relevés, courte pour le moment.

**Repris par Raulnet le 2026-12-30** ([ADR 0963](../../../adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)) : le parcours relève tous les plays, counters compris ; les plays sont indexés par leurs cartes, d'une carte vers des pools de cartes et d'un pool vers ses plays ; une main ouvre un plan quand elle tient, avec le board, le pool de son premier pas ; une main insuffisante et un plan BREAK sont des croyances de plan, calculées par la fonction ; le relevé suit jusqu'à la fin de la partie, sans fenêtre. Pour le moment l'étape vérifie le fonctionnement de base : les mesures et les ajustements viendront plus tard.

**Restent ouvertes** : [les quatre lectures de la 2.7](2.7-la-derivation-choisit-les-campagnes-d-une-liste.md#lectures), [les cinq de la 3.1](3.1-les-plans-d-un-deck-derives.md#lectures), [les six de la 3.2](3.2-le-poids-des-cartes-en-main-derive.md#lectures) [les sept de la 3.3](3.3-la-reponse-au-mulligan-confrontee-a-la-mesure.md#lectures), [les deux de la 4.1](4.1-la-commande-d-une-main.md#lectures) et [les six de la 4.2](4.2-l-api-des-plans.md#lectures), livrées le 2026-12-31. Celles de la 1.5, de la 2.4, de la 1.1, de la 1.2, de la 1.3, de la 1.4, de la 1.6, de la 2.3, de la 2.1, de la 2.2, de la 2.5, de la 2.6 et de la 4.3 sont tranchées (ADR 0964, 0965, 0967, 0968, 0969, 0970, 0971, 0972, 0973, 0974, 0975, 0976, 0977) ; ce qu'une chaîne rapporte est cadré (ADR 0966), relevé (2.5) et écrit dans le playbook avec son étiquette (2.6). **Le livre est redérivé avec les mains** de *yyr_river* et de *hanako_control_bbg* : les deux ont une réponse au mulligan, celle de la première depuis une graine de plus, jouée pour *Gorilla Arms*. **Après la 3.3** : [la commande](3.3-la-reponse-au-mulligan-confrontee-a-la-mesure.md#livree) est à jouer sur la base ; ses poids jugent les mains dont ils sortent, la preuve demande des graines neuves.

## Hors périmètre

Un siège qui se sert de l'index pour décider ou qui cherche une intention avec le livre de croyance (E19). Un siège qui choisit un plan, répond au mulligan en partie, dérive ou revient après un BREAK (E19). Un frein à l'oscillation entre deux plans (E19). La boucle de découverte (E20). La chaîne à quatre étages (E10). L'étiquette d'un deck : l'adversaire se lit par sa signature de domaines. Une croyance sur la main adverse. Une table en base, un écran. Toute série longue : la machine ne la tient pas aujourd'hui. Riftbound et One Piece.
