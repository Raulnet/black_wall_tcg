# ADR 0908 — La « value » se décompose en ressources : un document du Core et un dossier par jeu

**Date** : 2026-12-25
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-25) — rédigé par Fable
**Task** : aucune

## Contexte

Raulnet a écrit une étude de la « value » dans un TCG (`.local/la-value-dans-un-tcg.md`, non suivie) et demandé comment intégrer cette théorie à l'analyse et aux campagnes de simulations. Sa thèse : « value » est un mot du coach, jamais une grandeur du moteur ; le moteur calcule des deltas par ressource, pondérés ailleurs. Fable en a tiré une étude d'intégration (`.local/la-value-integration-de-la-theorie.md`, non suivie), que Raulnet a corrigée quatre fois en cours de route. Fable a ensuite proposé un découpage de la documentation et un vocabulaire, sur une table d'options.

## Décision

1. **Un document du Core porte la théorie et le contrat**, `docs/VALUES.md` ; **un dossier par plugin porte ce qui est propre à un jeu**, `src/Plugin/{Jeu}/document/values/`. « Values » au pluriel : ce qu'on cherche, ce sont les différentes formes de value d'un jeu. Le document du Core renvoie au dossier de chaque jeu. Cyberpunk passe en premier ; Riftbound est en pause.
2. **Le vocabulaire** : « ressource » pour l'ensemble de ce qu'un joueur possède et échange, à la place de « monnaie » ; « ressource de paiement » pour ce qu'on paie pour jouer ; « piste de victoire » pour ce qui décide de la partie.
3. **Quatre principes, posés par Raulnet, que le document du Core écrit :**
   - une ressource a une nature propre à chaque jeu : la même ligne d'un gabarit ne se comporte pas pareil d'un jeu à l'autre ;
   - la règle pose un défaut, et les cartes le modulent : c'est la mécanique centrale de tout TCG ;
   - l'analyse doit se refaire seule, le règlement évoluant tous les trois mois et des cartes s'ajoutant ;
   - une règle ne garde pas forcément son numéro d'une révision à l'autre.

4. **Il n'y a pas une value, il y en a plusieurs, nommées et définies** : `value_resource`, `value_gig`, `value_power`, etc. Chacune appartient au jeu qui la déclare.
5. **Une value se mesure contre deux références** : la ligne de base des règles — ce que le jeu donne sans aucune carte, une ligne constante —, et le deck adverse — comment le deck A gagne en ressource, en Power, etc. face au deck B, ce qui donne ses performances contre un domaine de deck.
6. **Un combo se mesure par ce qu'il apporte contre ce qu'il consomme.**
7. **Une même carte peut monter plusieurs values à la fois, dont une selon le contexte.**

8. **Une value unique, qui agrège toutes les autres en une moyenne, est utile** : sa courbe tour par tour dit le comportement du deck — forte au départ puis ralentie, un deck Aggro ; l'inverse, un deck Late ; maintenue, un deck Contrôle. On entre ensuite dans le détail pour comprendre.
9. **Dans cette moyenne, les values ont le même poids**, chacune ramenée à un pourcentage de sa ligne de base : celle des règles quand elle existe, celle du corpus sinon.

## Conséquences

- **La value agrégée est le premier niveau de lecture, les values nommées le second.** Cet ADR a écrit successivement « aucun champ `value` », puis « pas de value unique qui fusionne tout » : Raulnet a écarté les deux. Ce que son étude refuse reste vrai à un autre grain : une note unique pour un coup, hors contexte *(lecture de Fable)*.
- **Le pourcentage est ce qui rend les values comparables** *(mise en forme de Fable sur le point 9)* : on n'additionne pas des €$, des cartes, de la Power et des Gigs, la plus grande échelle écraserait les autres ; 100 % est la ligne de base, à ce tour.
- **Le poids égal est la provenance `neutral` du dépôt** : aucun choix n'a été fait ; des poids mesurés pourront le remplacer *(lecture de Fable)*.
- **La comparaison au deck adverse donne une seconde courbe, à part** : elle change avec l'adversaire, c'est un profil de matchup et non du deck *(lecture de Fable)*.
- **Aggro, Late et Contrôle se lisent sur la forme de la courbe, sans seuil choisi d'avance** : on regarde d'abord comment les listes se répartissent *(proposition de Fable)*. C'est l'étiquette de deck « trouvée à son analyse » que Raulnet attendait.
- **Réserves de Fable, à traiter par la fiche** : un pourcentage n'a pas de sens quand la ligne de base vaut zéro (aucun Gig au premier tour) ; une moyenne cache une value forte qui en compense une faible, d'où le détail ; les derniers tours reposent sur peu de parties.
- Fable avait nommé le fichier du Core `RESOURCES` ; Raulnet a tranché `VALUES`. Le nom `resources` aurait prêté à confusion avec les dossiers `resources/` et `Resources/` du dépôt *(remarque de Fable)*.
- **Ce qu'une value déclare** *(proposition de Fable, non tranchée dans son détail)* : son nom, la ressource, ce qui est mesuré (un état, un écart à la ligne de base, le bilan d'un coup), l'unité, la ligne de base ou le taux de référence avec ses règles et ses hypothèses, sa portée, et ce qu'elle ne dit pas.
- **L'exemple de Raulnet pour la ligne de base** : Cyberpunk commence avec 3 ressources, +1 par tour. Relu par Fable dans le règlement du plugin : les trois Legends paient chacune 1 €$, et une carte se vend par tour ; cette vente coûte une carte, ce qui donne un taux de référence du jeu, une carte pour un €$. Les numéros sont dans le dossier du plugin.
- **Le taux de référence d'une règle sert à lire le bilan d'un combo** *(lecture de Fable)* : un bilan à plusieurs ressources ne se réduit pas à un nombre sans taux de change, et le projet interdit d'en choisir un ; les règles en fournissent.
- **L'exemple de Raulnet pour une carte** : Bootleg Black Sapphire Show ajoute une ressource et fait piocher selon le contexte. Elle vend la carte du dessus du deck, ce qui ajoute un Eddie qui reste, et pioche si une condition sur les Gigs est remplie. *(Lectures de Fable)* : une ressource qui se renouvelle se compte dans le temps, le coup se rembourse sur les tours suivants ; une carte qui déplace la ligne (`sell`) se distingue d'une carte qui rend un €$ ce tour-ci (`ready`), et le CardAst les sépare par le verbe ; la part d'une value qui dépend du contexte se relève avec sa condition, et celle-ci peut porter sur une autre ressource.
- **La synthèse d'une campagne relève aussi l'adversaire** : la seconde référence le demande, et cela ferme une question que cet ADR laissait ouverte. Sa règle « tout se lit du deck étudié » est à reprendre par la fiche qui le fait *(lecture de Fable)*.
- **Toutes les ressources n'ont pas de ligne de base simple** *(réserve de Fable)* : les €$ en ont une ; la Power au field et les Gigs n'ont pas de « ce que la règle donne seule ». Leur référence est à décider ressource par ressource.
- **« Monnaie » est un abus** : l'étude est partie de Cyberpunk, dont la ressource de paiement est les €$ *(raison donnée par Raulnet)*.
- **Le document du Core ne cite aucune ressource d'un jeu ni aucun numéro de règle** : ils vivent dans le dossier du plugin *(lecture de Fable, sur la règle déjà tenue par `CLAUDE.md`)*.
- **Le dossier d'un jeu qui n'est pas écrit est une réponse** : la table du document du Core le dit « pas encore » *(lecture de Fable)*.
- **Exemples donnés par Raulnet** : la ressource de paiement est les €$ pour Cyberpunk, les runes pour Riftbound, les DON!! pour One Piece ; la piste de victoire est les Vies pour One Piece, les points de battlefield pour Riftbound, les Gigs pour Cyberpunk. Seul One Piece a des points de vie au sens où on les perd *(remarque de Fable)*.
- **Une conversion imposée par la règle se déclare comme un défaut, jamais comme une constante** : une Vie perdue dans One Piece rend une carte, sauf quand la carte qui attaque la défausse *(correction de Raulnet ; Fable avait écrit « taux de change fixe »)*. Rien ne se déduit d'une ressource à l'autre ; tout se relève de ce que le moteur a fait.
- **La forme reproductible proposée par Fable, non tranchée dans son détail** : un dictionnaire des ressources écrit à la main par plugin, petit ; les cartes qui modulent un défaut dérivées du CardAst par une commande ; un rapport suivi et sa garde ; une règle citée par son numéro, la révision où elle a été lue et l'empreinte de son texte.
- **Vérifié sur Cyberpunk** *(script jetable de Fable, 156 cartes, non contrôlé marque par marque)* : le CardAst porte déjà la modulation comme une donnée (interdire, permettre, obliger, remplacer, changer ou supprimer un prix, mot-clef), avec son verbe ; il ne dit pas quelle règle est modulée, et le genre d'une ligne ne suffit pas à la trouver. Riftbound et One Piece ne sont pas vérifiés.
- **Un coût à compter** : seul Riftbound a un outil qui compare deux révisions d'un règlement et reconnaît une règle renumérotée ; One Piece et Cyberpunk demandent chacun le leur (ADR 0064).
- **Restent ouverts** : l'étape qui porte ces fiches ; si les conversions d'une carte entrent dans le CardAst ou dans un artefact à côté ; l'étude de Raulnet suivie ou non.
- Les deux documents s'écrivent par une fiche ; cet ADR ne les crée pas.

- **Complété et corrigé le 2026-12-26 par l'[ADR 0909](0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md)** : deux réserves ci-dessus sur les Gigs (« aucun Gig au premier tour », pas de ligne de base des règles) sont fausses. Fausse aussi, relevée à la review de la fiche E16/0.1 : « seul Riftbound a un outil qui compare deux révisions d'un règlement » — Cyberpunk a le sien, `tools/rules/cyberpunk/diff-rulebook.py`.

## Corps

Raulnet, 2026-12-25, mot pour mot, dans l'ordre :

> « j'ai fais une étude de la "value" dans un TCG dands .local, je voudrais intégrer ces valuers dans l'analyse/campagne. peux tu en faire un études ? »

> « Oui, l'études est générale au jeux TCG, pas uniquement centrer sur Cyberpunk. Il faut comprendre comment intégrer la Theroy »

> « Le term monnaies serais plutôt resource les €$ pour cyberpunk, les rune pour riftbound, les DON! pour Onepiece et les point de vie. One piece En a, Lpoint de BF pour riftbound et les Gigs pour Cyberpunk ? »

> « l'étude es important à bien comprendre avant de commencer. Example: Magic ou Flesh&Blood (non intégré) on des point de vie classic, OnePiece ses Point de vie sont des Cartes près tirer qu'on pioche lorsqu'on perd une vie, Donc dans OnePiece on perd de la value en Pv mais on en gange en récupérant une carte. C'est une disctintion importante »

> « Attention, tu prend des Racourssi, Dans OnePiece parfois lorsqu'on perd une vie on récupère la carte en question, mais certaine carte Attack et trash automatiquement la carte de vie »

> « Une rêgle/mecanique importante de "TOUT" TCG, si la rêgle dit X il y auras surement une carte pour Dire avec cette carte X devient Y, la mecanique des carte c'est de moduler/influencer el règlements. Donc tu doit souvent avoir une rêgles et une carte qui fait le contraire »

> « Attention les Rêgles évolue tout les 3 mois et de nouvelle cartes sont ajouté, çà veux dire que cette analyse doit être reproductible »

> « Important quand le reglement évolue, les rêgle ne suive pas forcement le même numéro »

> « Oui fais la vérification sur Cyberpunk (moins de cartes) »

> « Riftbound est toujours en pause. Je pense qu'il faut faire un Doc Core pour l'etude des values d'un jeux et ensuite une doc dédier par Jeux/Plugin (le core référence cette doc) ? »

> « Oui on prend ce découpage et ce vocabulaire, écris l'ADR »

Puis, sur le nom des documents :

> « pourquoi resources et pas Values ? »

> « Alors il faut clarifications. VALUES et pas VALUE, ce qu'on cherche c'est les différentes forme de Value d'un jeux, et "ressources" remplace "monaies". Monaies est un abus car l'étude et parties de Cyberpunk dont la resource est €$ »

Puis, sur ce qu'est une value :

> « Alors on pourrais très bien avoir plusieurs values et leur définitions example: value_resource, value_gig, value_power, etc... »

> « Ensuite une value peut être mesuré face au au rêgle de base. Example cyberpunk commence avec 3 ressource +1 par tours. On à une ligne constante, ensuite on mesure la vlaue du Deck Vs la ligne de base, même chose pour un combo. combien de value il aporte Vs çà conosmation »

> « Et la carte qui ajoute un €$ c'est bootleg, De plus une value peut être comparer au cycle de base rules mais aussi Vs le Deck Adverse. Comment le deck A gagne en ressource,power, etc... Vs le Deck B, Et ainsi on à une idée des performance Vs un domain de deck »

> « Oui amend l'ADR, de plus Bootleg fait 2 chose ajoute une ressource, mais aussi fait piocher une carte en fonction du Context (2 values sont up) »

Puis, sur la value agrégée :

> « ALors justement non la value unique qui aggrege/average tout est Utile. Elle nous donne une info sur le comportement du deck, Si ma moyenne de donne une courbe Grosse vaue au depart puis ralentissment, mon Deck est un deck Aggro, si c'est l'inverse c'est un deck Late, si il maintient sa moyenne c'est undeck contrôle. Ensuite on rentre de le details pour comprendre »

> « Oui; il faut que les value ai le même point; perso j'aurais fait des %, mais je n'ai jamais fait ce genre d'analyse »
