# Les limites de l'analyse de deck Cyberpunk TCG

Ce que l'analyse ne voit pas, une limite par ancre. Chacune nomme sa **cause** — une décision de Raulnet et son ADR,
une règle du jeu citée par son numéro (`../RULE_Cyberpunk_TCG_EN_2026.md`), ou une forme que le modèle ne calcule pas
— et les **KPI qu'elle borne**. Les hypothèses sont posées dans le [modèle de jeu](game-model.md) ; ce document dit ce
qu'elles coûtent. Comment chaque nombre se vérifie est dans [`verification.md`](verification.md).

Un **tour** est un tour du siège mesuré, comme dans le [modèle](game-model.md) ; les mesures citées sont celles des
fiches de la famille, sur les huit listes de `Resources/Decks/`.

<a id="choix-du-joueur"></a>
## Ce que le joueur choisit et que l'analyse fixe

<a id="vente-par-tour"></a>
### Une carte vendue à chaque tour : un plafond

Le €$ par tour suppose une carte vendue à chacun des tours où c'est possible, l'action « Sell for Turn » se prenant
une fois par tour (8.11.1) et la carte vendue payant dès son tour (11.12.1.1). La table compte **T** Eddies au tour T
sans condition : elle n'est pas pondérée par la probabilité de pouvoir vendre, que `eddies_on_curve` publie à côté et
qui descend à 0,41 au tour 10 de Relic Smasher ([fiche 2.4](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.4-cyberpunksellkpi.md)).
C'est un **plafond** : il surestime un deck qui joue ses cartes à Sell Tag plutôt que de les vendre, et une carte
supposée vendue reste comptée parmi les cartes vues ([lecture statique](#cartes-vues)).

- **Cause** : [ADR 0580](../../../../../docs/adr/0580-l-analyse-cyberpunk-publie-le-budget-par-tour-sous-l-hypothese-d-une-vente-par-tour.md).
- **KPI bornés** : `budget_by_turn` (ses deux tables), `playability` (`spend_all`, `curve_top`), `attackers`, le
  `first_turn` des Legends `{Go Solo}` d'`attackers`, le `gone_on` de `budget_by_turn.legend_gone`. Se lisent avec
  `eddies_on_curve`.

<a id="appel-non-compte"></a>
### L'appel d'une Legend n'est pas retiré du €$

Appeler une Legend coûte 1 €$ (11.14.1), une fois par tour (11.14.2), aussi pendant le tour adverse (8.12.2). Le €$ par
tour n'en retire rien : il surestime de 1 chaque tour où le joueur appelle. `legend_profile.face_up_after_calls` donne
la probabilité qu'une Legend donnée soit face visible après k appels (k / 3), sans supposer combien d'appels sont faits.
Une Legend `{Go Solo}` peut être appelée puis jouée le même tour (FAQ Q8) : son `first_turn` ne compte que son coût
imprimé.

- **Cause** : [ADR 0583](../../../../../docs/adr/0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md).
- **KPI bornés** : `budget_by_turn`, `playability`, `attackers` (et son `go_solo_legends`).

<a id="de-ramp"></a>
### Le moment du de-ramp et la Legend retenue

Une Legend à coût numérique peut rejoindre le field (4.5, 4.5.3) et cesse alors de payer depuis la zone des Legends.
Le moment est un choix du joueur ; l'analyse publie deux tables côte à côte et, pour la seconde, fixe deux choses
qu'elle ne sait pas : la Legend qui part est **la moins chère** de celles qui ont un coût (la première dans l'ordre du
deck à égalité), et elle part au **premier tour D où son coût tient sous le plafond** « Legends gardées », son €$
comptant encore au tour D (FAQ Q10), une Legend de moins payant à partir de D + 1. Une seule Legend part, jamais deux ;
la table dit le €$ disponible à chaque tour, pas ce qui reste après avoir payé la Legend au tour D. Un deck qui jouerait
une autre Legend, ou plus tard, a une autre table : RareTotem's YYR et YYR retiennent Adam Smasher (9 €$, D = 6), OLA
RRG retient V: Streetkid (5 €$, D = 2) et non Adam Smasher
([fiche 2.5](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md)).

- **Cause** : [ADR 0581](../../../../../docs/adr/0581-une-legend-qui-peut-rejoindre-le-field-fait-perdre-une-ressource-le-de-ramp-est-a-prendre-en-compte.md),
  [ADR 0582](../../../../../docs/adr/0582-le-de-ramp-se-publie-en-deux-tables-cote-a-cote.md) ; le choix de la Legend
  et du tour D est une borne de lecture de la fiche 2.5, pas un choix de jeu.
- **KPI bornés** : `budget_by_turn.legend_gone`. `playability` et `attackers` ne lisent que la table « Legends
  gardées » : le de-ramp ne les touche pas.

<a id="legend-sans-sell-tag"></a>
### Une Legend sans Sell Tag paie dans la table

Une Legend face visible sans Sell Tag ne paie pas (5.7.2.2, 3.12.2) ; face cachée, elle paie (5.7.2). Le modèle
n'appelle aucune Legend : toutes restent face cachée et paient 1 €$ dans la table, avec ou sans Sell Tag. Le plafond
surestime de 1 par Legend sans Sell Tag dès qu'elle est appelée ou révélée ; `legend_profile.legends[].sell_tag` les
nomme.

- **Cause** : la règle 5.7.2.2, laissée hors de la table par [ADR 0583](../../../../../docs/adr/0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md)
  (l'appel n'est pas compté, donc aucune Legend ne se retourne).
- **KPI bornés** : `budget_by_turn`, `playability`, `attackers`.

<a id="mulligan"></a>
### Aucune politique de mulligan

Le joueur a un mulligan au plus (7.9.2), et le prendre est un choix. `mulligan_gain` publie, type par type, ce que la
repioche offre si l'on remélange exactement les mains qui manquent ce type : 1 − (1 − p)², la seconde main étant un
tirage indépendant (7.9.3, 7.9.3.3). Ce n'est pas une politique qui garde ou rejette une main sur plusieurs critères à
la fois. Tous les autres tirages lisent la **première** main, sans mulligan.

- **Cause** : une forme que le modèle ne calcule pas — une politique de mulligan est une stratégie, pas une règle.
- **KPI bornés** : `mulligan_gain` ; `seen_by_turn`, `sell_supply`, `eddies_on_curve`, `playability`, `attackers` et
  chaque probabilité « d'avoir vu » des familles Texte compilé et Gigs.

<a id="effets-de-pioche-et-de-vente"></a>
### La pioche, la recherche et la vente par effet

Les cartes vues au tour T valent 6 + T (7.9.1, 8.6.4) : une pioche (11.8), une recherche ou une vente **par effet**
n'en ajoute aucune, et une vente par effet, que le règlement ne limite pas (5.8.2.3, 11.12.2.2), n'ajoute aucun Eddie à
la table. Les cartes qui le font sont comptées par `verbs` et `effect_groups`, jamais appliquées.

- **Cause** : une forme que le modèle ne calcule pas — le [modèle de tour](game-model.md#tour) ne lit aucun effet.
- **KPI bornés** : tout ce qui lit 6 + T cartes vues, et `budget_by_turn`.

<a id="lectures-statiques"></a>
## Ce qu'une lecture statique ne voit pas

<a id="cartes-vues"></a>
### Les cartes vues ne sont pas la main

`playability` (`reading: cards_seen`), `attackers` (`reading: static_on_cards_seen`) et `reactions` lisent les cartes
**vues** au tour T, pas la main après les tours précédents. Une carte vendue (une par tour sous l'[hypothèse de
vente](#vente-par-tour)), jouée ou défaussée n'est pas retirée, et le €$ d'un tour n'est dépensé nulle part ailleurs :

- `playability` surestime ce qu'il reste à jouer ; une même carte compte comme vendue dans `eddies_on_curve` et comme
  jouable dans `playability` ;
- `attackers` suppose l'Unit payée au tour T − 1 sous le plafond de ce tour (4.7, 11.3.1.1, 11.3.2), même si ce €$ a
  servi à autre chose ;
- `reactions` publie la probabilité d'**avoir vu** un `{Blocker}` (11.28) ou un `{Quick}` (11.30), pas celle de l'avoir
  sur le field ou en main au tour adverse ([fiche 2.7](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md)).

- **Cause** : une forme que le modèle ne calcule pas — il ne joue aucune carte ; ce que la main devient se simule.
- **KPI bornés** : `playability`, `attackers`, `reactions`.

<a id="spend-all"></a>
### `spend_all` ne distingue les decks qu'au premier tour

`playability.spend_all` est la probabilité qu'un sous-ensemble des cartes vues ait des coûts imprimés dont la somme vaut
exactement le plafond. Sous ce plafond et cette lecture statique, elle vaut au moins 0,98 dès le tour 2, pour les deux
sièges et les huit decks ; seul le tour 1 les sépare : 0,744 à 0,992 pour le premier joueur (plafond 2), 0,922 à 0,998
pour le second (plafond 4) ([fiche 2.5](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md)).
Au-delà du premier tour, le nombre est lu, pas comparé ; `curve_top` sépare davantage (5,64 à 7,73 au tour 10).

- **Cause** : une forme que le modèle calcule sans discriminer — le plafond croît de 1 €$ et les cartes vues de 1 carte
  par tour, et rien n'est retiré de la main ([cartes vues](#cartes-vues)).
- **KPI bornés** : `playability.spend_all`.

<a id="legends-jamais-tirees"></a>
### Une Legend qui répond n'entre dans aucune probabilité

Les Legends commencent face cachée dans leur zone (7.7.1 à 7.7.3), cachées à leur propriétaire (5.7.4.1) : elles ne
sont jamais tirées. Une Legend qui pioche, change un Gig ou lit sa valeur est **nommée** à part (`legends`) dans chaque
ligne qui la concerne, jamais comptée dans `copies` ni dans une probabilité ; une Legend `{Go Solo}` est listée à part
dans `attackers`. Ce que son effet demande — être appelée ou face visible — n'est pas modélisé
([appel](#appel-non-compte)).

- **Cause** : les règles 7.7.1 à 7.7.3 et 5.7.4.1 ; [ADR 0583](../../../../../docs/adr/0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md).
- **KPI bornés** : `effect_groups`, `verbs`, `keywords`, `reactions`, `attackers`, `cost_changes`, `gig_changes`,
  `street_cred_conditions`, `gig_conditions`.

<a id="texte-non-applique"></a>
## Ce que le texte compilé dit et que les nombres n'appliquent pas

<a id="couts-modifies"></a>
### Les coûts modifiés sont comptés, jamais appliqués

Tous les coûts lus sont **imprimés** : un effet qui réduit, augmente ou change ce qu'on paie ne change pas la valeur de
coût (3.11.1.2), une réduction ne descend pas sous 1 €$ (11.11.3), une carte jouée « for free » ne paie rien (11.11.4).
`cost_changes` compte les cartes qui en portent un, par genre (`this_card`, `another`, `free`), avec `applied: false` ;
`cost_curve` et `playability` portent `modified_costs_applied: false`. Sur les huit decks, 1 à 9 exemplaires du main
deck changent un coût ([fiche 2.7](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md#mesures-cyberpunk-e5-2-7)).

- **Cause** : la règle 3.11.1.2, et une forme que le modèle ne calcule pas — une réduction dépend de sa condition et de
  la carte qu'elle vise, en partie.
- **KPI bornés** : `cost_curve`, `playability`, `attackers` (et le `first_turn` de `go_solo_legends`),
  `budget_by_turn.legend_gone` (son `gone_on`).

<a id="puissance-imprimee"></a>
### La puissance imprimée seule

La puissance d'une Unit est l'imprimée plus celle de son équipement et des effets (3.17.2) ; l'analyse ne lit que
l'imprimée (`printed_power_only: true`). Les Gigs volés par une Unit (9.20.1.1, 9.20.1.2) se lisent donc sur sa seule
puissance imprimée, et une Gear qui donne un mot-clef ne le donne à aucune Unit : *Adrenaline Converter* compte dans
`keywords`, pas comme attaquant.

- **Cause** : une forme que le modèle ne calcule pas — l'équipement et les effets se jouent en partie.
- **KPI bornés** : `steal_power`, `composition.by_power`, `attackers`.

<a id="des-seuls"></a>
### La Street Cred sur les dés seuls

`street_cred_by_turn` et les probabilités de `street_cred_conditions` et `gig_conditions` se calculent sur les six dés
du joueur seuls (`dice_only: true`), un Gig entrant par tour (8.6.5), sous deux ordres : croissant et décroissant, le
d20 en dernier (8.6.5.1, 8.6.5.1.1). Le joueur choisit son ordre parmi les 120 que ces règles permettent :
l'espérance de la Street Cred de tout ordre tient entre celles des deux ordres publiés, la probabilité d'une lecture
pas forcément. Les cartes qui augmentent, diminuent, fixent, ajustent, échangent ou relancent un Gig (6.4, 6.5, 6.7)
sont comptées par `gig_changes` avec leur montant imprimé, jamais appliquées (`applied: false`,
`changes_applied: false`) : la Street Cred d'un deck qui en joue n'est pas celle des dés.

- **Cause** : [ADR 0587](../../../../../docs/adr/0587-la-street-cred-par-tour-se-publie-en-esperance-les-deux-ordres-de-des-cote-a-cote.md),
  [ADR 0588](../../../../../docs/adr/0588-l-analyse-prend-en-compte-les-cartes-qui-modifient-la-valeur-d-un-gig.md).
- **KPI bornés** : `street_cred_by_turn`, `street_cred_conditions`, `gig_conditions`.

<a id="gigs-voles"></a>
### Les Gigs volés

Une attaque sur une zone de Gigs adverse (9.3.2.2) vole ⌊P / 10⌋ + 1 Gigs (9.20.1.2), et un échange (6.7) change un Gig
de camp : la Street Cred gagne ou perd des dés en partie. Aucun vol n'est compté (`steals: "not_modelled"`), dans un
sens ni dans l'autre. La victoire à 7 Gigs (1.10), qui suppose au moins un vol, n'est calculée par aucun KPI.

- **Cause** : [ADR 0587](../../../../../docs/adr/0587-la-street-cred-par-tour-se-publie-en-esperance-les-deux-ordres-de-des-cote-a-cote.md)
  (les Gigs volés dépendent de la partie) ; voir aussi l'[adversaire](#adversaire).
- **KPI bornés** : `street_cred_by_turn`, `street_cred_conditions`, `gig_conditions`.

<a id="lectures-de-gig-non-calculees"></a>
### Les lectures de Gig qui ne se calculent pas

Chaque lecture d'un Gig ou de la Street Cred que le CardAst porte est publiée ; quatre formes le sont avec
`dice_probability: null` et leur `reason`, parce que les dés seuls ne les décident pas
([fiche 2.8](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.8-cyberpunkgigkpi.md)) :

| `reason` | Forme | Pourquoi | Cartes |
|---|---|---|---|
| `reads_a_gig_designated_by_reference` | `referenced_gig` | le Gig lu est désigné par un pronom que le compilateur n'a pas su rattacher à un antécédent ([`ast/README.md`](../ast/README.md#renvois)) | aucune carte du corpus : chaque pronom a son antécédent |
| `depends_on_a_change_of_the_gig` | `changed_gig` | la lecture porte sur le Gig qu'une instruction vient de changer ; les changements de Gig ne sont pas appliqués ([dés seuls](#des-seuls)) | *Jackie Welles: Pour One Out For Me* |
| `depends_on_a_card_characteristic` | `value_versus_card` | la valeur est comparée au coût ou à la puissance d'une carte que le modèle ne connaît pas (la carte défaussée ou révélée, l'Unit visée) | *Heywood Ripperdoc*, *Caliber: Totentanz's Top Dog*, *The Heist*, *Hanako Arasaka: In a Gilded Cage*, *Over the Edge*, *Rogue Amendiares: Queen of the Afterlife* |
| `a_quantity_not_a_condition` | `value_as_amount` | la valeur est un montant, pas une condition | *El Sombrero N la Venganza Lenta*, dans aucune liste |
| `depends_on_the_rival_gigs` | `rival_gig`, `versus_rival`, `difference_with_rival` | la lecture porte sur les Gigs ou la Street Cred d'un Rival ([adversaire](#adversaire)) | *Gorilla Arms*, *Rogue Amendiares: Preem Solo* (le Gig volé) ; *Towerfall*, *MT0D12 Flathead*, *Minotaur*, *Royce*, *Dexter DeShawn: One Last Chance* |

Deux formes ne sont pas des lectures de valeur et ne sont pas publiées comme telles : l'événement « When a Rival
adjusts or swaps 1 or more friendly Gigs » (*Meredith Stout*), compté nulle part, et `control_more` (« controls at
least 2 more Gigs than you »), qui compte des Gigs ; « When you roll in a Gig » (*Kerry Eurodyne*) est compté comme
`reroll` dans `gig_changes`.

- **Cause** : une forme que le modèle ne calcule pas, nommée par sa `reason`.
- **KPI bornés** : `street_cred_conditions`, `gig_conditions`, `gig_changes`.

<a id="cardast-incomplet"></a>
### Un CardAst lu en partie

Les KPI qui lisent l'effet d'une carte lisent son CardAst compilé en mémoire. Une carte `partial` ou `unparsed` est
comptée pour ce qui est lu et **nommée** dans `unread` et dans `ast_status.not_complete`, jamais ignorée en silence :
ses comptes sont des planchers. Les cartes des huit decks et leurs Legends sont toutes `complete`. L'analyse bouge avec
le compilateur : une carte mieux lue change un compte.

- **Cause** : [ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md).
- **KPI bornés** : `effect_groups`, `verbs`, `keywords`, `ast_status`, `cost_changes`, `attackers` (son
  `{Adrenaline}`), `reactions`, `street_cred_conditions`, `gig_changes`, `gig_conditions`, `legend_profile` (ses
  `keywords`).

<a id="cadre"></a>
## Le cadre de l'analyse

<a id="adversaire"></a>
### L'adversaire n'est pas modélisé

L'analyse lit un deck seul. Aucun KPI ne sait si une attaque trouve une cible (9.3.2.2), si un `{Blocker}` adverse
l'arrête, si un `{Blocker}` ou un `{Quick}` du deck a une attaque à laquelle répondre, ni ce que valent les Gigs d'un
Rival ; l'overtime (1.11.1), qui dépend des deux zones de fixer, et la victoire (1.10, 1.11) ne sont pas calculés.

- **Cause** : une forme que le modèle ne calcule pas — une analyse contre un deck adverse est une simulation de partie.
- **KPI bornés** : `attackers`, `reactions`, `steal_power`, les lectures `depends_on_the_rival_gigs` de
  `street_cred_conditions` et `gig_conditions`.

<a id="sideboard"></a>
### Le sideboard

Le règlement nomme un side deck sans en écrire la taille ni l'usage (1.7.1). L'analyse lit les 3 Legends et le main
deck ; aucune carte du sideboard n'entre dans un calcul, et `cost_curve` comme `composition` le rappellent par
`assumptions: ["adr-0592"]`.

- **Cause** : [ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md).
- **KPI bornés** : tous.

<a id="deck-illegal"></a>
### Un deck illégal est analysé

Tout deck **lisible** — une section Legends de 3 cartes et un main deck non vide — s'analyse, que la checklist de
construction (7.3 à 7.3.6) soit verte ou non ; un deck qui ne l'est pas est refusé avec sa raison (`legends`,
`no_main_deck`). Les nombres d'un deck illégal se calculent sur lui tel qu'il est : un main deck sous 40 cartes
s'épuise plus tôt (`deck_exhaustion`), quatre exemplaires ont leur clef `4` dans `redundancy`, une marge de RAM est
négative (`ram_profile`), une Legend égarée dans le main deck y est tirée comme une carte. Aucun KPI ne le signale :
`legality` recopie la checklist ligne par ligne, sans verdict ajouté, et se lit avant les nombres.

- **Cause** : [ADR 0585](../../../../../docs/adr/0585-l-analyse-cyberpunk-analyse-tout-deck-lisible-meme-illegal.md).
- **KPI bornés** : tous ; `legality` en est la lecture.

<a id="horizon"></a>
### Les tours 1 à 10

Chaque table par tour s'arrête au tour 10 : l'overtime, qui commence en général après 7 tours de chaque joueur
(1.11.1), n'est pas modélisé, et rien n'est calculé au-delà. Une Legend partie au field au tour 10 ne perd son €$
qu'au tour 11, hors de la table ; une Legend qu'aucun tour 1 à 10 ne paie a `gone_on: null`. `deck_exhaustion` publie
un tour (35 pour 40 cartes) très au-delà de l'horizon, sans table entre les deux.

- **Cause** : [ADR 0589](../../../../../docs/adr/0589-l-analyse-cyberpunk-calcule-les-tours-1-a-10.md).
- **KPI bornés** : chaque KPI par tour (`by_turn`) ; `budget_by_turn.legend_gone`.

<a id="graphe"></a>
## Le graphe d'interaction

Ce que le [graphe d'interaction](interactions.md#graphe) d'un deck dit, et ce qu'il ne dit pas. Il est servi par
`GET /api/cyberpunk/decks/{id}/interactions` ; comment chacun de ses comptes se vérifie est dans
[`verification.md#graphe`](verification.md#graphe).

<a id="graphe-non-lu"></a>
### Ce que l'index nomme non lu

Une demande dont le CardAst ne dit pas le côté, ou qu'il ne laisse pas lire, n'entre pas au graphe : elle est nommée
dans `unread`, avec sa carte, la clef qu'elle serait, le texte imprimé et ce qu'il faudrait au compilateur
(`CyberpunkInteractionUnread`). Ses raisons : un renvoi non résolu (« that Unit », « it », « its ») qui porte le côté
d'une cible ou d'une condition, l'allégeance d'une cible d'attaque ou de combat que la règle fait rivale sans que le
CardAst la porte, un Gig désigné par renvoi (« its value is even »), une clef hors du vocabulaire, un nœud `unparsed`.
Rien n'est lu dans le texte anglais, aucune carte n'est réglée par une liste : une demande non lue manque au graphe,
ses arêtes et ses comptes avec elle, et le graphe d'un deck qui en porte une est un plancher.

Le compilateur apprend ces formes ([ADR 0602](../../../../../docs/adr/0602-le-compilateur-cyberpunk-apprend-les-formes-non-lues-aucune-carte-ne-reste-incomplete.md)) : la liste des cartes concernées est une mesure qui baisse, jamais une
liste figée ici. `php bin/console cyberpunk:interactions:report` la publie sur le corpus suivi, sans base ni réseau.

- **Cause** : une forme que le CardAst ne porte pas encore ([ADR 0602](../../../../../docs/adr/0602-le-compilateur-cyberpunk-apprend-les-formes-non-lues-aucune-carte-ne-reste-incomplete.md)).
- **Ce qu'elle borne** : `unread`, les clefs et arêtes du graphe, les comptes de chaque nœud clef.

<a id="graphe-arete"></a>
### Ce qu'une arête dit

Une arête va d'un fournisseur à une clef ou d'une clef à un demandeur, jamais d'une carte à une carte. Elle dit
qu'**une carte peut nourrir une clef** qu'une carte du deck demande — par son texte, par une caractéristique imprimée,
ou parce que la règle la nourrit —, et rien de plus. Elle ne dit jamais que deux cartes « se jouent ensemble » : aucun
niveau de lien, aucune force, aucune probabilité que les deux soient en main au même tour, aucun ordre de jeu, aucun
coût. Deux cartes reliées à la même clef peuvent ne jamais se croiser dans une partie, et une clef nourrie par douze
exemplaires ne l'est pas « plus » qu'une clef nourrie par un. Les comptes d'un nœud clef (cartes et exemplaires de
chaque côté) sont des comptes de la liste, jamais une estimation.

- **Cause** : une forme que le modèle ne calcule pas — la rencontre de deux cartes est une probabilité de tirage, que
  les KPI calculent carte par carte, ou une simulation de partie.
- **Ce qu'elle borne** : chaque arête et chaque nœud clef.

<a id="graphe-regle"></a>
### La règle comme fournisseur

Six clefs sont nourries par le règlement sans aucune carte, chaque règle étant un nœud qui porte son numéro
([ADR 0597](../../../../../docs/adr/0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)) : l'appel d'une Legend (11.14), le vol par une Unit qui attaque (9.20.1.2), le Gig qui entre à chaque
tour (8.6.5), le Program qui part au trash (4.14), le perdant d'un combat (11.4.2.3) ; un `{Blocker}` qui s'active
(11.28.2) ne nourrit qu'une demande de la carte sur elle-même ([ADR 0600](../../../../../docs/adr/0600-une-carte-qui-se-nourrit-elle-meme-est-dans-le-graphe-nourrie-par-la-regle.md)). Une arête depuis une règle dit que le jeu
fournit la chose, pas qu'elle arrive à un tour donné ni au demandeur : une Unit de puissance 0 ne vole pas (9.20.1.2),
une Legend peut ne jamais être appelée.

La **défausse lue par la même capacité** (*Caliber*, *Overwatch*, *Shattered Memories*) n'a pas de règle :
`event:discard` n'en a aucune, et la demande sur soi reste hors du dessin, nommée dans `self_contained`.

- **Cause** : [ADR 0597](../../../../../docs/adr/0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md), [ADR 0600](../../../../../docs/adr/0600-une-carte-qui-se-nourrit-elle-meme-est-dans-le-graphe-nourrie-par-la-regle.md).
- **Ce qu'elle borne** : les nœuds règle, les clefs `call:legend`, `event:steal`, `gig:*`, `zone:trash`,
  `event:defeated`, `keyword:blocker`.

<a id="graphe-caracteristiques"></a>
### Les caractéristiques imprimées

La couleur, les tags et le type imprimés d'une carte nourrissent une demande qui les cite ([ADR 0598](../../../../../docs/adr/0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)). **Une
caractéristique ne nourrit que les types que la demande nomme** : « a BRAINDANCE Program » est nourri par un Program
BRAINDANCE, jamais par une Unit BRAINDANCE ; une demande qui ne nomme aucun type est nourrie par toute carte qui porte
la caractéristique. Le graphe ne lit pas ce que la demande ajoute au type et à la caractéristique (un coût, une
puissance, un état) : il dit qu'une carte du bon type et du bon tag est dans la liste, pas qu'elle remplit la
condition entière. `cyberpunk:interactions:report` compte, lui, toute carte qui porte la caractéristique, sans ce
filtre.

- **Cause** : [ADR 0598](../../../../../docs/adr/0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md).
- **Ce qu'elle borne** : les clefs `tag:*`, `color:*`, `type:*`.

<a id="graphe-gigs"></a>
### Les sous-clefs de Gig

La valeur d'un Gig se lit de huit façons, une sous-clef chacune ([ADR 0599](../../../../../docs/adr/0599-la-valeur-d-un-gig-est-une-sous-clef-par-facon-de-lire-dans-le-graphe-d-interaction.md)) : la Street Cred, une paire, un min ou un
max, une parité, un seuil, des valeurs différentes, une valeur comparée à une carte, un événement de dé. **Chaque carte
qui modifie un Gig nourrit chacune des sous-clefs** que le deck lit, quel que soit son genre de changement (`set`,
`adjust`, `swap`, `reroll`…) : le graphe ne dit pas qu'un `swap` sert une parité ni qu'un `adjust` atteint le seuil
demandé. La règle 8.6.5 nourrit chaque sous-clef, un Gig entrant à chaque tour.

- **Cause** : [ADR 0599](../../../../../docs/adr/0599-la-valeur-d-un-gig-est-une-sous-clef-par-facon-de-lire-dans-le-graphe-d-interaction.md).
- **Ce qu'elle borne** : les huit clefs `gig:*` et leurs arêtes de fournisseur.

<a id="graphe-adversaire"></a>
### La famille « contre l'adversaire »

Une demande que le CardAst dit porter sur l'adversaire (son `{Go Solo}`, ses Gigs, son vol) forme une clef de la
famille `rival`, marquée `rival`, **sans aucun fournisseur** ([ADR 0601](../../../../../docs/adr/0601-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction.md)). Elle dit que la carte lit ce que l'adversaire
fait ou a en jeu ; elle ne dit rien de la liste adverse, qu'aucun graphe ne lit : ni qu'elle la nourrira, ni à quel
tour. Un fournisseur du deck qui agit sur l'adversaire (« A Rival discards 1 ») ne nourrit aucune clef du deck. Une clef
`rival` n'est pas `unfed` : que personne du deck ne la nourrisse est sa définition, pas un manque de la liste.

- **Cause** : [ADR 0601](../../../../../docs/adr/0601-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction.md) ; voir aussi [l'adversaire non modélisé](#adversaire).
- **Ce qu'elle borne** : les clefs `rival:*`.

<a id="graphe-perimetre"></a>
### Les Legends dedans, le sideboard dehors

Le graphe lit la population de l'analyse : les 3 Legends, nœuds de section `legends`, et le main deck, nœuds de section
`main` ; le sideboard n'entre dans aucun nœud ([ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md), [le sideboard](#sideboard)). Une carte qui ne touche aucune
clef n'est pas dessinée. Un deck illisible (une section Legends qui ne porte pas 3 cartes, un main deck vide) est
refusé avec la raison de la population ; un deck illégal mais lisible est dessiné tel qu'il est
([un deck illégal est analysé](#deck-illegal)). Le graphe se recalcule sur l'état courant du deck à chaque lecture :
rien n'est stocké, et il bouge avec le compilateur ([ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md)).

- **Cause** : [ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md), [ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md).
- **Ce qu'elle borne** : tout le graphe.
