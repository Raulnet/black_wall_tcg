# Le plan d'un deck Riftbound

> **Se consulte par ancre, jamais entier** : `grep -n '<a id=' plan-de-deck.md`, puis la section seule.
> Fichier déménagé **en entier et mot pour mot** depuis `.agent/plan-de-deck.md` (commit `a67673e6`) par
> la task-146 ([ADR 0076](../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés. `.agent/plan-de-deck.md` n'en garde que la
> doctrine commune à tout jeu.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
# Le plan d'un deck

**Ce fichier décrit l'INSTANT T du plan d'un deck** — comment il se dérive, ce qui le borne, et ce
qui reste à écrire. Sa doctrine est celle de `.agent/roadmap.md` § « Mis de côté » : écarter est
permis, écarter en silence ne l'est pas, et chaque ligne porte **ce qui la débloquerait**.

Le RÉCIT des dérivations et des confrontations vit dans le dossier de la task qui les a produites
(`docs/tasks/task-NN-*.md`) ; les DÉCISIONS vivent en ADR (`docs/adr/README.md`). Voir
`.agent/conventions.md` § « Où va l'historique ».

### Le plan d'un deck (`deck_plan`, comportement CPU par défaut)

`riftbound:playbook:derive` produit les `.playbook.json`, et **34 decks sur 46** en portent un. Les
12 restants n'ont aucune chaîne `trigger_enabling` retenue et n'obtiennent donc pas de plan — **un
aveu nommé, pas un plan par défaut** —, donc `deck_plan` s'y replie sur une politique nommée. Le repli se
lit dans la **partie** et non dans la colonne : `session_decisions.decided_by` porte
`keeps_for:{critère}` quand un plan a réellement décidé, `unplayable_first_turn` quand il n'y en
avait pas, là où `behaviour` dit `deck_plan` dans les deux cas.

Un playbook est en `formatVersion: 2` : à côté de ses entrées, il déclare ses Plays (`plays`, aucun en E2) et les
sept données du deck (`deckValues`), **toutes des aveux en E2** (⚖️ E2-7) —
[task E2/4.2](../../../../docs/tasks/phase-3/E2-chaine-offline/4.2-playbook-derive-ecrit-la-v2-des-34-listes.md#livrable-4-2).

### Le cycle du plan

**Un plan est DÉRIVÉ de l'étude du deck (KPI, inventaire de chaînes, synergies), puis CONFRONTÉ** —
à la simulation d'abord (`riftbound:mulligan:measure`, `riftbound:mulligan:oracle`), aux parties
réelles ensuite (les snapshots) — et **tout écart corrige l'ÉTUDE**, jamais les résultats. Une
analyse doit être confrontable avant d'être juste ; un plan aussi.
[ADR 0037](../../../../docs/adr/0037-le-cycle-du-plan.md).

Quatre garde-fous, et chacun dit ce qu'un raccourci coûterait :

- **un plan dérivé est une hypothèse, pas un verdict.** La différence est vérifiable : une hypothèse
  cite les mesures qui la fondent et celles qui l'ont validée, un verdict n'en cite aucune ;
- **aucun seuil choisi** : chaque valeur d'un playbook se trace à une mesure (un KPI, une
  distribution de la baseline), jamais à un poids au goût — c'est ce qui rend un écart *imputable* ;
- **la provenance compte** : un plan dérivé bouge quand l'étude bouge, donc le journal dit quel plan
  ET quelle version (`detail.plan = {slug, version}`) a réellement joué ;
- **`ChainCriteriaFactory` résout une chaîne NOMMÉE**, jamais de repli silencieux — ce qui change
  avec la dérivation est *qui nomme*, pas la garde.

**QUELLE chaîne un deck joue est MESURÉ, jamais choisi**
([ADR 0038](../../../../docs/adr/0038-le-critere-qui-nomme-la-chaine.md)) : les candidates sont bornées à la
nature `trigger_enabling`, la retenue est celle au plus haut plafond, l'égalité se départage par la
probabilité d'assemblage du KPI 6, et une chaîne dont **tous** les couples sont `nominal` est
écartée. **Cinq motifs écartent une chaîne, tous mesurés** — et l'ordre va du plus englobant au
plus fin, parce qu'ils ne se corrigent pas de la même façon :

| Motif | Ce qu'il constate |
|---|---|
| nature | ce n'est pas un déclenchement — `zone:` et `resource:` sont des appariements de **coût** |
| `practically_inert` | tous les couples sont `nominal` : les deux bouts partagent un événement sans jamais se déclencher. Les liens `indeterminate` restent **éligibles** — un trou de grammaire ne décide pas d'un plan |
| `inert_in_hand` | la chaîne vit, et **pas par ce qu'une main tire** : toutes les cartes comptées d'une extrémité sont `nominal` dans la table par carte de 14.4, ses seuls couples vivants étant portés par du sideboard. Un deck s'y corrige en pourvoyant son main deck, là où une chaîne inerte ne se corrige pas |
| `out_of_hand` | une extrémité qu'aucune main ne peut tirer (elle n'est qu'en Champion Zone ou en Legend Zone) : le critère mulliganerait à l'infini après une carte qu'aucune pioche ne peut donner |
| `degenerate` | les deux extrémités sont la même carte — le KPI 6 refuse de la chiffrer, ses groupes devenant vides une fois rendus disjoints |

**LE TROISIÈME CROISE UN NIVEAU ET UNE POPULATION, ce qu'aucun autre ne fait** : un niveau se mesure
sur tous les appariements d'une clef, des copies sur le seul main deck, et `inert_in_hand` lit les
deux ensemble. Sa **borne** est nommée — la table par carte résume une extrémité sur *tous* ses
partenaires, comptés ou non, donc le motif refuse **moins** que la matrice exacte des couples
(compté, compté) et jamais plus. `Ornn Fire Below The Mountain` en est le seul occupant du corpus, et
son plan est retiré depuis la task-110
([task-110](../../../../docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md#mesures)).

**Une chaîne à ROLE GARANTI reste chiffrée, et son nombre répond à une AUTRE question** : le KPI 6
demande « ce deck peut-il assembler ? », le critère de mulligan « cette main s'en approche-t-elle ? ».
Le nombre reste juste, il n'est pas la réponse — la commande le marque d'un astérisque plutôt que de
le taire ou de le corriger.

**Le mulligan se sépare en DEUX moitiés qui n'appartiennent pas à la même couche**, et c'est le
point à ne jamais fusionner :

| Qui décide | Quoi | Où |
|---|---|---|
| Le **playbook** | les valeurs visées — quelles statistiques la main d'ouverture doit atteindre pour que le plan tienne | `{slug}.playbook.json` |
| Le **profil d'IA** | jusqu'où creuser pour s'en approcher, donc la prise de risque | `ai_profiles.risk_tolerance` (`.agent/ai.md`) |

Le playbook dit *ce qu'on cherche*, jamais *quand mulliganer*. Deux profils lisant le même plan
doivent pouvoir décider différemment sur la même main, sans quoi le seuil serait écrit dans le plan
et le profil ne servirait à rien.

<a id="la-facette-de-mecanique"></a>
### Chercher une carte par ce qu'elle fait — la facette de mécanique

L'index d'interactions porte, à côté des clefs que les chaînes lisent, **une entrée par nœud porteur d'un verbe** de
chaque carte (`InteractionIndex.json` section `mechanics`, `Ast/Index/MechanicFacet#facette`) : ce qu'elle fait, joue
ou paie, à qui, quoi, depuis et vers quelle zone. C'est l'accès à « *les cartes qui remettent une unité amie en main* »
— le deck builder et `GET /api/riftbound/cards?mechanic=…` le servent
([routing](routing.md#le-filtre-par-mecanique)) — et toute recherche de mécanique passe par lui : un relevé fait à la
main sur les artefacts a déjà perdu six cartes payées en coût. **Elle ne fait pas** : aucun score ni rang, aucune
catégorie saisie, aucun synonyme libre — un verbe que le dictionnaire ne nomme pas n'a pas de facette
([ADR 0157](../../../../docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md)).

### Ce qui reste à écrire

- [ ] **La boucle de confrontation, temps 2 et 3.** Le temps 2 n'est outillé qu'**à MOITIÉ** :
      `riftbound:mulligan:oracle` n'accepte que `keep`, `unplayable_first_turn` ou des positions, et
      son plafond porte sur le seul critère « la main a un coup jouable au tour T » — **qui
      sature** sur les decks mesurés. Il ne sait donc pas donner de plafond à un plan de chaîne, et
      ce qui le débloquerait est un `--criterion` sur l'oracle, qui rejouerait les onze branches en
      notant la distance à la chaîne. **`riftbound:mulligan:measure --chain1` NOTE une chaîne mais
      ne la CHASSE pas**, et c'est mesuré : les quantiles de m d'`unplayable_first_turn` sont
      identiques au caractère près avec et sans l'option — la politique décide sur sa propre
      jouabilité, l'option ne change que ce qui est compté
      ([`limits.md#derivation-contre-guide-ornn-mesure`](../document/deck-analyse/limits.md#derivation-contre-guide-ornn-mesure)).
      Il en faut donc **deux** : le `--criterion` de l'oracle, et une politique de mulligan résolue
      depuis le playbook. Le temps 3 a son lecteur (le tiroir de journal, qui compare
      deux chaînes servies) mais **pas sa mesure agrégée** : le tiroir montre une partie à la fois,
      ce qu'un outil de mise au point doit faire et pas ce qu'une étude demande.
- [ ] **Les critères AUTRES que la chaîne** dans `RiftboundSeatPolicyResolver`. Un plan qui nomme un
      critère de combo se replie en silence aujourd'hui ; seul le critère de chaîne est câblé, parce
      que `DerivedChain` est le seul endroit qui produise le critère *et* la politique depuis une
      dérivation unique.
- [ ] **Un critère qui ne cherche que le bout TIRABLE d'une chaîne dont l'autre est garanti.** C'est
      ce que le refus d'Azir a laissé à instruire, et ce n'est plus une limite du dépôt : le lien
      est mesuré `practical`, et c'est le motif `out_of_hand` qui refuse, la Legend n'ayant aucune
      copie au main deck.
- [ ] **`against` — le plan qu'on CROIT affronter.** Un playbook v2 ne le porte plus : la couche d'inférence en
      partie n'existe pas, et lire le playbook d'en face serait regarder la liste de l'adversaire.
- [ ] **Un `slug` en colonne sur `Deck`.** Il se redérive du nom aujourd'hui
      (`RiftboundDeckListParser::deckSlugFromName()`), ce qui est exact sur les 46 listes actuelles
      — toutes en `_` — et cesserait de l'être au premier fichier nommé avec un tiret, en rendant
      « pas de playbook » : une réponse plausible et fausse.


### Ce qu'une étude externe du playbook a ajouté

Une étude commandée hors du dépôt (`.local/Playbook/playbook_etude.md`, non suivi) a été relue
contre le projet le 2026-08-14 — et la première relecture s'est trompée sur le point principal,
corrigée le jour même par Raulnet. **Son approche est la bonne : dériver le playbook depuis
l'étude du deck, puis le confronter** — c'est « Le cycle du plan » ci-dessus, et la relecture
avait tort de le refuser au nom d'une guideline elle-même fausse. Ce qui reste refusé est le
*comment*, pas le principe : des poids d'évaluation choisis et figés dans le JSON du playbook
(`.agent/ai.md` : jamais de score en dur — les poids vivent dans `HeuristicWeight` et se règlent
contre un taux de victoire mesuré, c'est-à-dire par la même boucle de confrontation), les deux
moitiés du mulligan fusionnées là où le tableau ci-dessus les sépare, des formules qui recouvrent
des KPI existants sans fondement de règle, un modèle du jeu qui n'est pas Riftbound (mana unique,
déplacement, éléments inexistants), un AST qui n'est pas le CardAst réel, et une « implémentation
intégrale » dont les morceaux décisifs sont des stubs. **Deux idées sont du gain net**, reportées
ici parce qu'un fichier hors dépôt ne survit à rien — toutes deux dans la couche `CardKnowledge`
(phase 3, `docs/PROJECT_GUIDELINES.md`), qui est précisément l'étude dont le playbook se dérive :

- [ ] **Le graphe de synergies par appariement événement → écouteur.** « Quelle carte émet ce
      que celle-ci écoute » est devenu un **fait dérivable des artefacts** depuis la task-04
      tranche 2 : `GameEvent` nomme ce qu'un geste émet, `TriggerNode.subject` (schéma 2.150) dit
      ce qu'un déclenchement attend et où. C'est la version rule-grounded du
      `Match(outputs, inputs)` de l'étude : une arête est une correspondance constatée, jamais un
      score choisi — l'étude pondérait les siennes à `0.5`/`0.2`, précisément ce qu'un seuil non
      mesuré n'a pas le droit d'être ici. Ce qui le débloque : rien côté données (les deux champs
      existent) ; c'est le premier morceau de `CardKnowledge` qui soit devenu écrivable, et il ne
      doit pas s'écrire avant que la couche existe.
- [ ] **La détection de combos comme cycle orienté dans un graphe de causalité**, sous condition
      de bilan de ressources ≥ 0 sur le cycle. C'est une formalisation correcte pour donner un
      **producteur à `card_combos`**, table écrite et sans écrivain. Elle suppose le graphe
      ci-dessus *et* un bilan entrées/sorties par carte que le CardAst ne type pas aujourd'hui —
      c'est cette seconde moitié qui manque, pas l'algorithme de cycles. L'« implémentation »
      de l'étude sur ce point est un stub qui retourne un exemple codé en dur : l'idée est
      retenue, pas son code.

      **Où le stocker — tranché d'avance (Raulnet, 2026-08-15, en regardant la task-14 tourner)** :
      un combo est une propriété des **cartes**, pas d'un deck — la même série de cartes se
      retrouve dans plusieurs decks, et le stocker par deck la dupliquerait 34 fois. Il se calcule
      donc une fois au niveau du jeu et s'écrit dans `card_combos` ; l'étude d'un deck n'en stocke
      que l'**intersection** (lesquels ses listes contiennent, en combien d'exemplaires, avec
      quelle probabilité d'assemblage — l'hypergéométrique sur *ses* comptes). L'argument n'est
      pas la performance (tout se recalcule en secondes, et ce dépôt se méfie des optimisations
      non mesurées) mais l'**identité** : un combo en base a un nom stable qu'un playbook, un
      snapshot ou une mesure peuvent citer — indispensable au temps 3 du cycle du plan. La
      discipline sera celle de `game_rules` : table entièrement dérivée, reconstruite idempotente
      par une commande, jamais saisie à la main. Producteur visé : le dériveur de playbook v2,
      quand la couche `CardKnowledge` existera.

### Ce que les études deck-catégories ont ajouté (2026-08-15)

Deux études commandées hors dépôt (`.local/DeckGuide/`, non suivi — d'où ce report : un fichier
hors dépôt ne survit à rien), relues le jour même. La **documentaire**
(`etude-riftbound-taxonomie-decks-RESULTATS.md`, 64 decks sourcés, fenêtre OGN→VEN, chaque terme
avec son décompte de sources) fait foi ; la **théorique** (`deck_type_categorie_etude.md`) garde
deux idées et ses scores sont refusés. Le refus est le même que pour l'étude playbook : un
`GO_WIDE: 0.94` est un seuil choisi — la forme licite est la **position dans une distribution du
corpus** (`deck-baseline` : un rang et son dénominateur, jamais une note).

- [ ] **La taxonomie cible de l'`archetype` dérivé a 5 axes, pas un champ** — le successeur de
      l'aveu `underived` de la task-14. Résultat central de l'étude : la communauté classe par
      **identité** d'abord (Legend / paire de domaines), le comportement est un axe indépendant —
      la même Legend porte des constructions opposées (Kai'Sa « control » ET « aggro », sources
      croisées). Les axes : Identity / Archetype (1 valeur : aggro, tempo, midrange, control-hold,
      combo) / Strategy (0..n : ramp, go-wide, protect-the-carry, engine, mill-burn) / Play Style
      (proactive, reactive, hybrid) / Win Plan. **L'axe Identity est dérivable dès aujourd'hui** :
      Legend, Champions et paire de domaines sont des faits de la liste — et le Primer officiel
      fait de la paire de domaines un **encodage de posture** (Fury→conquer, Calm→hold), donc un
      signal rule-grounded gratuit. Les autres axes attendent leurs fondateurs (CardKnowledge,
      simulation).
- [ ] **Les Win Plans de l'étude s'ancrent sur des faits du moteur**, et c'est ce qui les rendra
      confrontables : Battlefield Hold = la 471.2 (écrite), Deck-out = le chemin Burn Out (le seul
      qui finisse une partie aujourd'hui), Showdown Value et Fast Points Race = task-06, Explosive
      Turn = les cycles de `card_combos` ci-dessus. L'axe natif **Conquer/Hold** (officiel, la
      dichotomie structurante du jeu) est la projection à retenir — « aggro » et « control »
      importés s'y traduisent (conquête rapide / tenue), et le moteur mesure déjà la moitié Hold.
- [ ] **La correspondance stratégie ↔ données existantes**, première étape dérivable : Engine ≈ un
      plan de chaîne `trigger_enabling` (les 25 playbooks d'hier — l'étude confirme le critère :
      avantage **incrémental**, là où Combo est un événement **discret**, c'est-à-dire un cycle de
      `card_combos`) ; Recursion ≈ la nature `replay`, une carte qui change de zone et redevient jouable
      ([ADR 0156](../../../../docs/adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md)) ; Mill/Burn ≈ le
      keyword officiel Burn (VEN) qui alimente la trash — **faux ami à ne jamais reperdre : dans
      Riftbound, Burn n'est PAS des dégâts directs** (pas de total de vie), le dictionnaire
      d'effets du corpus est déjà du bon côté (rule 441).
- [ ] **Le jeu d'étalonnage étiqueté** — l'idée retenue de l'étude théorique : 20-30 listes
      réelles dont l'auteur nomme l'archétype (Piltover Archive, URLs dans l'étude), comme
      **intrants de contrôle** de la future dérivation — le contrat de la task-14 étendu aux
      archétypes : si la dérivation ne retrouve pas l'étiquette de l'auteur, l'écart s'instruit,
      il ne s'écrase pas. Les étiquettes viennent avec leur statut de preuve
      (OFFICIAL/COMMUNITY/INFERRED/CROSS-TCG, décompte de sources) — un vocabulaire fermé se
      construit sur les attestés, et les 0-source de l'étude (Go Tall, Attrition, Toolbox, Burn
      au sens dégâts) n'y entrent pas.
- [ ] **La ban list 1v1 au 24/07/2026 est dans l'étude, sourcée et recoupée** (10 cartes, dont 7
      d'Origins bannies 5-9 mois après sortie). `card_legality` est saisie à la main **par
      design** — c'est exactement la donnée qu'elle attend, avec le format nommé. À saisir en
      rapprochant les noms du corpus ; l'étude rappelle aussi pourquoi la légalité ne se déduit
      jamais du pool (règle déjà écrite dans `.agent/database.md`).
