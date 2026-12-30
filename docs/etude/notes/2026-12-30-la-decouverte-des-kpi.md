# La découverte des KPI — quand le système apprend ce qu'il faut regarder

*Étude de conception, 2e édition, 30 décembre 2026 (conversation Fable). Entrée dans le dépôt le même jour, à la demande de Raulnet, pour être gardée. La 1re édition (Vibe, 29-12) n'y est pas : cette édition en reprend ce qui tient et dit ce qu'elle corrige. Ce que Raulnet a décidé est dans l'[ADR 0955](../../adr/0955-un-kpi-se-decouvre-par-le-moteur-se-stocke-en-base-sous-un-nom-par-defaut-puis-se-definit-par-une-etude-une-task-et-un-adr.md), et l'étape qui le portera est [E21](../../tasks/cyberpunk/ROADMAP.md#e21), décrite et non cadrée. Tout le reste, sauf ce qui est marqué « vérifié », est une proposition à arbitrer à ce cadrage.*

*Ce qui change depuis la 1re édition : le but est reprécisé (§0), le récit du cas fondateur est corrigé (§1), trois prérequis que la 1re édition traversait sans les voir sont posés (§2), la source principale de découverte devient l'écoute du MCTS (§3 à §5), et le code Rust et les campagnes stockées ont été lus (§6, §7).*

---

## 0. Le but, redit par Raulnet

Raulnet, 2026-12-30 : ce qu'il faut mettre en évidence, ce n'est pas le KPI des Units, qu'il a trouvé lui-même. Ce sont **des KPI qu'il n'a pas définis et que rien ne mesure**. Une fois découverts, ils donnent de nouvelles mesures pour les PLAY, donc une meilleure lecture du WORLD, donc une meilleure décision.

Deux conséquences pour toute l'étude :

- **Le KPI des Units est un étalon.** C'est une réponse connue qui sert à vérifier que l'instrument entend quelque chose. Il n'est pas l'objet.
- **L'écoute doit être sans hypothèse.** Relever un nombre qu'on soupçonne confirme un KPI connu. Pour en trouver un inconnu, ni les capteurs ni le juge ne doivent venir d'une idée humaine.

## 1. Le cas fondateur, corrigé

La 1re édition écrit que le système a « mesuré l'écart » et que les positions égales en Power mais inégales en Units « se résolvaient systématiquement contre la value ». Rien de tel n'a été mesuré (vérifié dans les ADR) :

- **ADR 0948** : c'est un calcul sur la règle 9.20.1.2 (trois Units de Power 2 volent trois Gigs, une Unit de Power 9 en vole un). Ses conséquences y sont notées « lecture de Fable, pas encore validée ».
- **ADR 0952** : ce sont les campagnes de la fiche E17/4.3 qui diront combien de chaînes posent des Units sans creuser de value.
- **Le relevé** : le nombre d'Units n'était pas « déjà dans le journal ». C'est l'objet de la fiche E17/2.10, en cours le 29-12 et livrée depuis.

Le KPI est donc né d'une **déduction sur la forme d'une règle**, pas d'une anomalie mesurée. Il n'appuie pas l'audit par divergence que la 1re édition présentait comme le cœur.

Une référence de la 1re édition est aussi à corriger : l'ADR 0887 porte sur la circularité et l'arrêt par empreinte des playbooks. La boucle de découverte est E20, décrite par l'ADR 0926.

## 2. Trois prérequis que la 1re édition ne voyait pas

### 2.1 La value n'est pas un pronostic

La 1re édition définit l'anomalie comme « la value dit A devant, l'issue dit B gagne ». Or la value de Cyberpunk est un pourcentage contre une référence, moyenné à poids égal sur quatre courbes (vérifié dans `document/values/README.md`). Elle décrit une forme de courbe. Elle ne dit pas qui est devant. Parler de divergence demanderait d'abord de décider qu'elle prédit la victoire, ce qui est un changement de doctrine.

La 2e édition contourne ce point : le pronostic vient du MCTS, qui en a déjà un (§3.2).

### 2.2 « Rien de brut » bloque l'atelier sur les synthèses

L'audit demande, pour chaque position, la value, les observables et l'issue. Une campagne ne garde qu'une synthèse (ADR 0897). Chercher « en atelier, sur les synthèses existantes » ne marche donc pas. Il reste deux voies : rejouer des parties par graine avec leur trace, ce qui est lent, ou faire compter le moteur pendant la campagne. La 2e édition prend la seconde (§4).

### 2.3 Le règlement n'est pas lisible par une machine

La 1re édition dit que les règles sont « déjà structurées (CardAst…) ». Le CardAst compile le texte des cartes. La règle 9.20.1.2 est de la prose numérotée, codée à la main dans le moteur Rust. Un « relevé systématique des mécaniques rémunératrices » est donc aujourd'hui une lecture humaine, c'est-à-dire le cas zéro à nouveau.

## 3. L'écoute sans hypothèse

Elle tient en trois conditions.

### 3.1 Les capteurs se tirent de l'état, personne ne les choisit

L'état d'une partie est une structure typée que le moteur exporte déjà. Chaque nombre qu'elle porte est un capteur : par joueur, par zone, par carte. Pour les cartes, quatre opérateurs s'ajoutent (compter, sommer, max, min), sur les filtres que le moteur connaît déjà (peut attaquer, épuisée, type).

L'espace des candidats devient le schéma de l'état et le journal des faits. Ce n'est plus une liste qu'un humain écrit. La limite est nette : un KPI qui dépend d'un fait que l'état ne porte pas ne sera jamais trouvé. Dans cet espace, le système n'a besoin de personne.

### 3.2 Un juge qui ne connaît aucun KPI : le MCTS

Le MCTS n'a ni plan ni value. Un tirage ne rend que l'issue de sa partie (ADR 0912). Ses préférences ne peuvent donc pas répéter ce qu'on lui a appris. C'est aussi l'usage que l'ADR 0887 lui donne : il joue sans plan, donc il découvre.

À chaque décision, il compare plusieurs actions depuis le même état : même partie, même tour, mêmes decks. Cette comparaison par paires élimine d'office les confusions par le deck, le matchup et le tour. Elle ne dépend pas non plus de `baseline`, qui n'exploite pas ce qu'il ne connaît pas.

### 3.3 Chercher dans ce que rien n'explique

C'est ici que l'inconnu apparaît. On ne garde que les décisions où le MCTS a une préférence nette alors que toutes les mesures existantes (values, Power, Units, vols possibles) sont égales ou vont dans l'autre sens. Ce résidu est la part du jeu que rien ne mesure.

Le capteur, ou la paire de capteurs, qui sépare le mieux ces décisions est un KPI candidat que personne n'a défini.

Le résidu se réduit à mesure qu'on trouve. Chaque KPI entré au livre retire ses décisions du lot, et l'écoute suivante porte sur ce qui reste inexpliqué. C'est la mesure de convergence que cette édition propose, à la place du « taux de divergence » de la 1re. Elle a un plancher, dû au hasard et à l'information cachée, qu'il faut estimer.

## 4. Comment le moteur compte

Pour chaque capteur, le moteur tient une petite table au fil de la campagne : le sens de la différence entre l'action préférée et l'action écartée, et l'écart d'estimation entre les deux. La table est de taille fixe, elle s'additionne d'une partie à l'autre et se rejoue par graine. C'est un ajout compatible à la synthèse (ADR 0911), et rien de brut n'est stocké.

Un capteur « parle » quand le signe de la différence est stable et l'effet net, sur beaucoup de décisions.

### Les agrégats, par étages

Combiner tous les capteurs explose. La proposition est de procéder en trois temps :

1. garder les capteurs seuls qui parlent ;
2. ne combiner par paires (différence, ratio) que ces survivants ;
3. fixer une profondeur maximale et la publier.

### La courbe de réponse, pour choisir la forme

Le cas des Units a une structure généralisable : la récompense est une fonction non linéaire par objet (⌊P÷10⌋+1), donc la somme des Power ne suffit pas. Le moteur peut apprendre cette forme de l'expérience, sans lire le règlement :

1. remonter depuis la piste de victoire par les faits du journal : les Gigs viennent des vols, les vols des attaques, les attaques des Units qui peuvent attaquer ;
2. relever à chaque maillon la courbe de réponse, par exemple les Gigs volés selon la Power de l'attaquant.

Si le gain par objet est une marche, on compte. S'il est une droite, on somme. S'il y a un seuil, on compte au-dessus du seuil. On obtient ainsi la mécanique et non le marqueur. C'est ce qui remplace la « source par les règles » de la 1re édition (§2.2 de celle-ci).

## 5. La validation

La 1re édition nomme les comparaisons multiples et propose Bonferroni. Avec des millions de décisions, tout candidat passe un seuil, corrigé ou non. Les vrais pièges sont ailleurs :

- **La causalité inverse** : celui qui gagne a plus de tout parce qu'il gagne. La comparaison par paires du §3.2 la retire en grande partie, puisqu'elle compare deux actions depuis le même état.
- **La dépendance au juge** : voir §8.
- **L'unité d'analyse** : les décisions d'une même partie ne sont pas indépendantes. On compte par partie.
- **Le plancher de sélection** : voir §7.

Le test est donc une taille d'effet, pas un seuil. Ce qui reste de la 1re édition et qui tient :

- un candidat se re-teste sur des graines fraîches avant d'entrer au livre ;
- si doubler les graines ne sort pas l'effet de sa marge, c'est un artefact.

**La preuve finale est une intervention** : un siège qui lit le KPI contre le même siège qui ne le lit pas, à graines égales. C'est le sens de `measured` dans ce dépôt.

## 6. Ce que le Rust expose déjà (vérifié le 2026-12-30)

Lu : `native/cyberpunk/src/search/mcts.rs`, `search/tree.rs`, `policy/searched.rs`, `count/search.rs`.

**Ce qui existe :**

- **Les taux à la racine, pour chaque action offerte.** `decide` rend un `Decision.tried[]` : une ligne par action, avec ses victoires, nulles et défaites. Le siège `mcts` les passe dans sa réponse, en `scores`.
- **Le crochet en campagne.** `SeatSearch::take_in` reçoit l'état de la demande, l'offre, la réponse et les notes (appelé depuis `count/mod.rs`). C'est là qu'une écoute se brancherait.
- **Une première comparaison.** La synthèse porte déjà `choices` : l'action choisie contre la meilleure écartée, par tour, genre d'action et carte.
- **Le rejeu.** La graine d'une recherche est une fonction pure de la graine de la partie et de la vue du siège.

**Ce qui manque :**

1. **L'arbre ne garde aucun état.** Un nœud est une suite de clefs d'actions, partagé entre tous les mondes tirés. On ne peut pas lire un capteur « sur le fils ». Il faudrait appliquer l'action choisie et l'action écartée à une copie de l'état réel, puis avancer jusqu'à la demande suivante pour que l'effet soit résolu. Cela coûte deux pas d'arbitre par décision, peu face aux tirages.
2. **Les mesures existantes ne se lisent pas à mi-tour.** Les values se relèvent à la fin du tour (`count/values.rs`). Pour dire « à mesures égales » au moment d'une décision, il faut soit comparer leurs capteurs bruts (même Power, mêmes €$), soit ouvrir cette lecture à mi-tour.
3. **L'écartée n'est pas nommée** dans `choices`, et rien n'y dit l'état du field.

## 7. Ce que les campagnes stockées disent (lu le 2026-12-30)

Six campagnes `mcts / mcts` finies (12, 14, 16, 17, 18, 19) : 1 936 parties à 200 tirages, sur deux paires (`yyr_river` contre `hanako_control_bbg`, `yyr` contre `bbg_meta_2026`).

**Le plancher de sélection.** L'écart d'estimation entre l'action choisie et la meilleure écartée est positif pour toutes les cartes, de +3 à +9 points, Gears et Programs compris. C'est un effet de construction : l'action choisie est la plus essayée, donc celle dont l'estimation est sortie haute. Ce plancher, d'environ +4 points ici, doit être retranché de toute écoute.

**L'étalon, lu dans `actions`.** Le tableau donne le taux de sélection quand la carte est offerte, puis la part de parties gagnées quand elle est jouée. Les deux paires sont séparées par une barre ; un tiret dit que la carte n'est pas dans cette paire.

| Unit | Coût | Power | Jouée quand offerte | Parties gagnées quand jouée |
|---|---|---|---|---|
| Meredith Stout | 4 | 5 | 24,5 % / 32,7 % | 49 % / 51 % |
| 6th Street Recruits | 4 | 6 | 23,8 % / 22,8 % | 52 % / 48 % |
| Dexter DeShawn | 3 | 4 | 20,9 % / 25,3 % | 48 % / 55 % |
| Royce | 5 | 4 | 27,2 % / — | 49 % / — |
| Rock'n Rockerboy | 5 | 8 | — / 27,8 % | — / 50 % |
| Johnny Silverhand | 6 | 8 | 25,3 % / 26,4 % | 40 % / 40 % |
| Heywood Ripperdoc | 6 | 8 | 18,1 % / — | 39 % / — |
| Secondhand Bombus | 2 | 0 | 14,7 % / 15,8 % | 44 % / 49 % |
| Sketchy Ripper | 2 | 0 | 14,1 % / 15,5 % | 46 % / 45 % |

Trois indices, qui vont dans le sens de l'étalon :

1. Les Units de Power 4 à 6 sont jouées autant ou plus que celles de Power 8. Dans ces listes toutes les Units ont moins de 10 de Power, donc chacune vole exactement un Gig.
2. Les Units de Power 0 sont les moins jouées et celles qui attaquent le moins (33 à 39 % quand l'attaque est offerte, contre 43 à 54 % pour les autres). La règle 9.20.1.1 dit qu'elles volent 0 Gig.
3. Les Units à 6 €$ pour 8 de Power sont associées à moins de victoires (39 à 40 %) que celles à 3 ou 4 €$ (48 à 55 %).

**Ce que ces indices ne prouvent pas :**

- le taux de victoire par carte est confondu : une carte à 6 €$ se joue plus tard, et les tours ont été additionnés alors qu'une même partie peut y figurer plusieurs fois ;
- le taux de sélection dépend des autres actions offertes et des capacités de chaque carte, pas seulement de sa Power ;
- l'échantillon est étroit : deux paires, la même famille de deck étudié, un seul budget.

**La leçon pour l'étude** : le MCTS semble entendre la mécanique du vol, mais le grain de la synthèse (tour, genre, carte) ne permet pas de le démontrer. Il manque exactement la pièce du §6 : les capteurs de l'état pour l'action choisie et pour l'écartée.

## 8. Les limites, écrites d'avance

- **L'observable absent de l'état ne sera jamais trouvé.** Gardé de la 1re édition.
- **Un candidat peut être illisible.** Une combinaison de trois capteurs peut séparer très bien sans que personne ne comprenne pourquoi. La règle de la 1re édition tient : un marqueur sans mécanique reste un marqueur, publié comme tel. La proposition est qu'il n'entre pas dans la décision tant qu'aucune règle ou courbe de réponse ne l'explique.
- **Le juge a un plafond.** Après la sortie de l'arbre, les deux sièges jouent une action légale tirée au sort (vérifié dans `mcts.rs`). L'estimation dit « cette position gagne plus souvent quand tout le monde joue au hasard ensuite ». Un KPI qui demande trois tours de jeu précis pour payer ne sera pas entendu à 200 tirages. Ce que l'écoute ne trouve pas n'est donc pas prouvé absent.
- **Le bruit par décision est fort.** Le budget se partage entre les actions, et l'écartée a moins de tirages que la choisie. Un capteur ne parle que sur beaucoup de décisions additionnées. `Estimate.estimates` le permet déjà : chaque décision y pèse autant qu'une autre.
- **Le coût.** L'écoute tourne sur des parties MCTS, donc chères. Raulnet lance ces campagnes, sur un budget à cadrer.
- **La grammaire reste fermée.** Le système choisit parmi les capteurs que le schéma de l'état lui donne ; il ne les invente pas. C'est compatible avec les vocabulaires fermés du projet, et c'est moins que la thèse 4 de la 1re édition (« construire ses catégories de perception »).

## 9. Ce que le système rend, et ce qui suit

Le système ne rend pas un nom. Il rend une fiche : « ce nombre, à ce moment du tour, sépare les choix du MCTS que rien d'autre n'explique, sur tant de décisions, avec tel effet ». Raulnet le nomme et dit ce qu'il devient.

Le cycle de vie de la 1re édition tient (observable, mécanique ou marqueur, provenance, budget de preuve, statut), avec une source de plus dans la provenance : l'écoute du MCTS. Ensuite :

1. le KPI devient une mesure sur la ligne d'un PLAY, comme la fiche 2.10 le fait pour les Units ;
2. les PLAY se classent autrement ;
3. le siège lit ce nombre dans le WORLD pour choisir (livre de croyance, ADR 0942) ;
4. le siège qui le lit joue contre celui qui ne le lit pas, ce qui prouve ou non le gain.

## 10. La boucle

```
les campagnes MCTS tournent
        ▼
à chaque décision cherchée : l'action préférée et l'action écartée
        sont appliquées à une copie de l'état, les capteurs lus sur les deux
        ▼
le moteur compte, par capteur, le sens de la différence et l'écart d'estimation
        (plancher de sélection retranché)
        ▼
on ne garde que les décisions que les mesures existantes n'expliquent pas
        ▼
le capteur ou la paire qui sépare ce résidu → candidat
        (forme choisie par la courbe de réponse)
        ▼
graines fraîches → fiche rendue à Raulnet → nom, statut
        ▼
mesure sur la ligne d'un PLAY → siège qui le lit contre siège qui ne le lit pas
        ▼
le résidu inexpliqué se réduit → on recommence sur ce qui reste
```

## 11. Avant tout cadrage : l'étalon

Si l'écoute sans hypothèse ne retrouve pas toute seule le nombre d'Units ou les vols possibles, elle ne trouvera rien d'autre, et on le sait avant d'y croire. C'est le seul usage du KPI des Units dans cette étude.

Un premier test ne demande aucun code neuf : la 2.10 étant livrée, une fois les campagnes de la 4.3 jouées, regarder si, à Power égale, les vols possibles séparent les vainqueurs.

<a id="questions"></a>
## 12. Questions ouvertes

- **Q-kpi-1** (remplace celle de la 1re édition) : quelle taille d'effet fait un candidat, une fois le plancher de sélection retranché ? Recommandation : la fixer sur l'étalon, en regardant l'effet que les vols possibles obtiennent.
- **Q-kpi-2** (inversée) : les capteurs se comptent dans le moteur, pendant la campagne. L'atelier sur les synthèses ne peut pas les retrouver après coup.
- **Q-kpi-3** : le budget de tirages de l'écoute. À 200, le juge joue presque au hasard ; à 1 000, cinq fois plus cher. À mesurer sur l'étalon avant de choisir.
- **Q-kpi-4** (gardée) : le relevé Units/vols entre-t-il un jour dans la value ? À trancher à la mesure (ADR 0952).
- **Q-kpi-5** (gardée) : la lecture humaine reste une source admissible. Ce qui compte est la preuve.
- **Q-kpi-6** (gardée) : E20 ou une étape propre. Raulnet a demandé une étape, décrite comme E21 (ADR 0955) ; ce qui reste ouvert est son partage avec E20, qui mesure déjà le tempo, autre KPI trouvé par un humain (ADR 0954).
- **Q-kpi-7** (nouvelle) : un marqueur sans mécanique peut-il entrer dans la décision du siège, ou seulement dans les mesures publiées ? Recommandation : les mesures seulement.
- **Q-kpi-8** (nouvelle) : comment dire « à mesures égales » à mi-tour, quand les values se relèvent à la fin du tour ? Recommandation : comparer leurs capteurs bruts, sans ouvrir une lecture des values à mi-tour.

<a id="vue"></a>
## 13. Une vue des KPI découverts (idée de Raulnet, 2026-12-30)

Un KPI découvert doit être défini à la main : nommé, expliqué, rangé. Raulnet propose une vue qui les liste, sous `/games` ou sous les simulations. Propositions de Fable, non validées :

- **Où** : sous `/games/{id}/simulations`, qui existe déjà. Les candidats sortent des campagnes et sont propres à un jeu ; le contrat optionnel `SimulationScreenInterface` porte déjà ce qu'un jeu apporte à ces écrans.
- **Ce qu'elle liste** : trois groupes sur le même écran. Les candidats (la fiche du §9, avec leur preuve et les campagnes qui les ont trouvés), les KPI nommés (avec leur statut : mesuré à côté, entré dans la value, remplacé), et les mesures déjà connues, pour qu'on voie ce que le résidu exclut.
- **Le résidu à l'écran** : la part des décisions que rien n'explique, campagne par campagne. C'est la courbe qui dit si la découverte avance.

<a id="parcours"></a>
### Le parcours d'un KPI découvert (Raulnet, 2026-12-30)

Raulnet a tranché le parcours, en deux temps :

1. **Le KPI est stocké en base, avec son analyse et son index remontés par le moteur**, sous un nom par défaut du genre `new_kpi_game_1`.
2. **Ensuite vient le travail humain** : une étude, puis une définition et une intégration, portées par une task et un ADR.

La base garde donc ce que le moteur a trouvé, et le dépôt garde ce que l'humain en décide. C'est le partage déjà en place pour les campagnes : `simulation_campaigns` est une mesure non dérivée d'un fichier, qui se refait avec sa graine.

Trois points que ce parcours laisse à cadrer (lecture de Fable) :

- **L'identité d'un KPI n'est pas son nom.** Le même capteur retrouvé par une seconde campagne doit retomber sur la même ligne, et `new_kpi_game_1` renaît à 1 après un `make db`. La clef serait l'écriture canonique du capteur (opérateur, filtre, champ, moment du tour), et le nom une étiquette.
- **Un KPI intégré ne remonte plus** (remarque de Raulnet). Il fait partie des mesures connues, et l'écoute ne garde que ce qu'elles n'expliquent pas (§3.3). Cela suppose qu'« intégré » veuille dire que le moteur le compte parmi les mesures que le filtre du résidu lit ; défini dans un document seulement, il remonterait à chaque campagne.
- **La clef sert donc dans deux cas.** Entre la découverte et l'intégration, chaque campagne retrouve le KPI, qui doit retomber sur la même ligne au lieu d'en créer une nouvelle. Et pour les voisins : deux capteurs corrélés peuvent sortir ensemble, et l'un peut encore remonter après l'intégration de l'autre s'il explique un petit reste ; Raulnet dit s'il s'agit du même KPI.
- **Ce qu'une ligne garde de sa preuve.** Les campagnes qui l'ont trouvé, leur graine, le nombre de décisions et l'effet : de quoi le refaire, comme `optimizer_runs` fonde un poids mesuré.

---

*Sources internes vérifiées pour cette édition : ADR 0887, 0897, 0910, 0926, 0948, 0951, 0952, 0954 ; `src/Plugin/CyberpunkTCG/document/values/README.md` ; `src/Plugin/CyberpunkTCG/document/engine/synthesis.md` (sections `actions` et `search`) ; `native/cyberpunk/src/search/mcts.rs`, `search/tree.rs`, `policy/searched.rs`, `count/search.rs` ; règles 9.20.1.1 et 9.20.1.2 de Cyberpunk TCG ; les synthèses des campagnes 12, 14, 16, 17, 18 et 19. Citées sans relecture, d'après la 1re édition ou d'autres documents : ADR 0884, 0908, 0911, 0912, 0942. Étude rédigée par Fable le 2026-12-30, à arbitrer par Raulnet.*
