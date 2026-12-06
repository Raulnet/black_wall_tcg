# Analyse de deck Cyberpunk TCG

L'analyse mesure un deck hors ligne : chaque KPI se fonde sur une règle du jeu, lue dans
`../RULE_Cyberpunk_TCG_EN_2026.md` et citée par son numéro, ou dans la FAQ officielle `../FAQ_Cyberpunk_TCG_EN.md`,
qui fait foi ([ADR 0562](../../../../../docs/adr/0562-la-faq-officielle-fait-foi-pour-le-compilateur-cyberpunk.md)).
Chaque KPI est pur et déterministe, ne porte aucun seuil choisi, et se calcule par `Hypergeometric` du Core quand il
tire des cartes ; une valeur se lit en rang dans la ligne de base du corpus de decks. Le contrat générique est dans
[`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) ; ce dossier ne porte que ce qui est propre à ce jeu, et
rien n'y est repris d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

<a id="documents"></a>
## Les documents

| Document | Ce qu'il porte |
|---|---|
| [`corpus-baseline.md`](corpus-baseline.md) | la ligne de base du corpus de decks : ce qu'elle distribue, ce qu'elle ne sait pas distribuer, le bruit nommé |
| [`game-model.md`](game-model.md) | le modèle de jeu : population, RAM, sièges, mise en place, main de départ et mulligan, pioche, horizon, €$ et sa table par tour, appel, de-ramp, Lag, Gigs et Street Cred, vol, victoire et défaite, ce qui se lit du texte compilé |
| [`interactions.md`](interactions.md) | le graphe d'interaction d'un deck : le vocabulaire fermé des clefs, leurs familles, les règles qui fournissent, ce que le graphe compte |
| [`limits.md`](limits.md) | ce que l'analyse ne voit pas : une limite par ancre, sa cause et les KPI qu'elle borne |
| [`verification.md`](verification.md) | comment chaque KPI se vérifie : sa valeur de contrôle, le test qui tient sa propriété, ce que rien ne tient |

<a id="hypotheses"></a>
## Les hypothèses

Ce que le règlement laisse au joueur, l'analyse le fixe par une hypothèse nommée, jamais en silence :

| Hypothèse | Modèle | Décision |
|---|---|---|
| une carte vendue à chaque tour où c'est possible | [€$ par tour](game-model.md#budget) | [ADR 0580](../../../../../docs/adr/0580-l-analyse-cyberpunk-publie-le-budget-par-tour-sous-l-hypothese-d-une-vente-par-tour.md) |
| une Legend qui a un coût part au field, ou non : deux tables | [de-ramp](game-model.md#de-ramp) | [ADR 0581](../../../../../docs/adr/0581-une-legend-qui-peut-rejoindre-le-field-fait-perdre-une-ressource-le-de-ramp-est-a-prendre-en-compte.md), [ADR 0582](../../../../../docs/adr/0582-le-de-ramp-se-publie-en-deux-tables-cote-a-cote.md) |
| aucun appel de Legend n'est retiré du €$ | [appel](game-model.md#appel) | [ADR 0583](../../../../../docs/adr/0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md) |
| les dés entrent dans l'ordre croissant ou décroissant, le d20 en dernier | [Gigs](game-model.md#gigs) | [ADR 0587](../../../../../docs/adr/0587-la-street-cred-par-tour-se-publie-en-esperance-les-deux-ordres-de-des-cote-a-cote.md), [ADR 0588](../../../../../docs/adr/0588-l-analyse-prend-en-compte-les-cartes-qui-modifient-la-valeur-d-un-gig.md) |
| le premier joueur pioche à son premier tour | [pioche](game-model.md#pioche) | [ADR 0593](../../../../../docs/adr/0593-le-premier-joueur-pioche-a-son-premier-tour.md) |

Et le cadre de chaque calcul : les deux sièges côte à côte
([ADR 0591](../../../../../docs/adr/0591-l-analyse-cyberpunk-publie-les-deux-sieges-cote-a-cote.md)), les tours 1 à 10
([ADR 0589](../../../../../docs/adr/0589-l-analyse-cyberpunk-calcule-les-tours-1-a-10.md)), tout deck lisible analysé
même illégal ([ADR 0585](../../../../../docs/adr/0585-l-analyse-cyberpunk-analyse-tout-deck-lisible-meme-illegal.md)),
le sideboard hors de l'analyse
([ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md)), le CardAst complet
recompilé en mémoire ([ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md)),
et l'analyse lue dans le tiroir du constructeur seul
([ADR 0586](../../../../../docs/adr/0586-l-analyse-cyberpunk-se-montre-dans-le-tiroir-de-son-constructeur-seul.md)).

<a id="kpi"></a>
## Les KPI, par famille

Le code vit sous `src/Plugin/CyberpunkTCG/Deck/Analysis/`. Chaque famille a sa fiche ; son document s'ajoute à
[la table des documents](#documents) avec son code.

| Famille | KPI | Règles | Modèle | Fiche |
|---|---|---|---|---|
| Population | — | 7.3, 7.3.2, 1.7.1 | [population](game-model.md#population) | [2.1](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.1-cyberpunkdeckpopulation.md) |
| Tour | — | 7.7.4, 7.9.1, 8.6.3, 8.6.4, 5.7.2 | [pioche](game-model.md#pioche), [€$](game-model.md#budget) | [2.2](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.2-cyberpunkturnmodel.md) |
| Pioche | `opening_hand`, `mulligan_gain`, `seen_by_turn`, `redundancy`, `deck_exhaustion` | 7.9.1, 7.9.3, 8.6.4, 7.3.3, 1.14 | [main de départ](game-model.md#main-de-depart), [victoire et défaite](game-model.md#victoire) | [2.3](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.3-cyberpunkdrawkpi.md) |
| Vente | `sell_supply`, `eddies_on_curve` | 3.12.1, 8.11.1, 11.12.1.1 | [€$](game-model.md#eddies) | [2.4](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.4-cyberpunksellkpi.md) |
| €$ et coût | `budget_by_turn`, `cost_curve`, `playability` (ses tables `spend_all` et `curve_top`) | 11.11.1, 3.11.1, 5.7.2, 7.7.4, 4.5, 4.5.3 | [€$ par tour](game-model.md#budget), [de-ramp](game-model.md#de-ramp) | [2.5](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md) |
| Legends et composition | `legend_profile`, `ram_profile`, `composition`, `legality` | 4.5.3, 5.7.4.1, 3.20.3 à 3.20.6.1, 7.3 à 7.3.6 | [appel](game-model.md#appel), [RAM](game-model.md#ram) | [2.6](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.6-cyberpunklegendkpi-et-cyberpunkcompositionkpi.md) |
| Texte compilé | `effect_groups`, `verbs`, `keywords`, `ast_status`, `cost_changes`, `attackers`, `steal_power`, `reactions` | 4.7, 11.3, 11.27, 11.29, 9.20.1.2, 11.28, 11.30 | [Lag](game-model.md#lag), [vol](game-model.md#vol), [texte compilé](game-model.md#texte-compile) | [2.7](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md) |
| Gigs et Street Cred | `street_cred_by_turn`, `street_cred_conditions`, `gig_changes`, `gig_conditions` | 6.1.1, 6.3, 8.6.5.1.1, 11.2.1 | [Gigs](game-model.md#gigs) | [2.8](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.8-cyberpunkgigkpi.md) |
