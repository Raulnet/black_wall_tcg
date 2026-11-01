# ADR 0165 — Profondeur 1 par défaut ; une recherche plus profonde n'entre qu'après la confrontation et par une fiche

**Date** : 2026-11-01
**Statut** : acceptée
**Décideur** : Raulnet (Q35 et Q38 tranchées le 2026-11-01, les fiches de l'étude validées le même jour ; ⚖️ n°1 de la task-239 confirmé le 2026-11-01 sur sa recommandation)
**Task** : `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` (T3)

## Contexte

`docs/PROJECT_GUIDELINES.md` §7 décrivait un moteur de recherche Maxn, déterminisé par PIMC et complété par
Expectiminimax aux nœuds de hasard ; la guideline `docs/guideline-ia-coach.md` §11.2 nomme ce passage comme le troisième
des trois que l'étude a écartés. Ce qui y était vrai — l'inventaire des quatre sources de hasard, `rngSeed` et
`rngDrawCount` — l'est toujours et reste. La section, **telle qu'elle était** (`docs/PROJECT_GUIDELINES.md`, commit
`f917ec14`, lignes 208-254), mot pour mot :

````markdown
## 7. Couche 3 — Moteur de décision runtime

### 7.1 Pipeline

`Inputs (AST + état de jeu)` → `Features` → `Evaluation (score pondéré)` →
`Search engine (action + trace)`.

### 7.2 Choix de l'algorithme de recherche

- Fonction d'évaluation = somme pondérée de features lisibles, jamais une boîte noire.
- Riftbound est **2 à 4 joueurs** → Minimax classique ne s'applique pas directement ;
  utiliser **Maxn** (chaque joueur maximise son propre vecteur de score).
- Riftbound a de **l'information cachée** (ordre du Main/Rune Deck, main adverse) →
  Minimax/Maxn seuls supposent l'information parfaite ; utiliser une **détermination**
  (PIMC — échantillonner une configuration plausible de l'information cachée, résoudre en
  info parfaite, répéter, agréger). Reste déterministe/reproductible si la seed
  d'échantillonnage est fixée.
- Le jeu a des composantes RNG explicites, **toutes liées au mélange/ordre, jamais à un
  choix de résultat** (vérifié contre le texte des ~950 cartes du corpus : aucune carte
  n'introduit de hasard dans son propre effet) :
    1. **Ordre des joueurs** (rule 116) — méthode aléatoire équitable pour déterminer qui
       commence.
    2. **Sélection du Battlefield en setup** (rule 480.5) — chaque joueur choisit
       aléatoirement 1 de ses 3 Battlefields apportés en deck-building.
    3. **Mélange initial des decks** (rule 115) — Main Deck et Rune Deck, séparément.
    4. **Recycle multiple** (rule 417.5) — quand 2+ cartes sont Recycled simultanément,
       elles vont au fond du Main Deck dans un ordre aléatoire *entre elles* (pas un
       mélange complet du deck).

  Utiliser **Expectiminimax** aux nœuds concernés, identifiés via le flag
  `isDeterministic()` posé sur les nœuds AST dès la conception initiale.

  **`rngSeed`** : la graine de départ d'un générateur pseudo-aléatoire (PRNG) — un nombre
  qui détermine entièrement la suite de tirages qu'il produira. Même seed → même séquence,
  à chaque exécution. C'est ce qui rend les 4 sources de hasard ci-dessus **reproductibles**
  plutôt qu'aléatoires au sens propre : sans seed fixée et stockée, un replay depuis un
  snapshot (§9) ré-échantillonnerait un déroulement différent à chaque fois, cassant à la
  fois le debug (rejouer une partie exacte pour comprendre une décision de l'IA) et le
  self-play comparatif (§8 — deux versions de l'IA ne sont comparables que si elles
  affrontent les mêmes conditions de hasard). `Boardgame` stocke `rngSeed` (fixée à la
  création de la partie) et `rngDrawCount` (nombre de tirages déjà effectués) plutôt que
  l'état interne du moteur PRNG lui-même (non trivialement sérialisable en PHP) — un
  nouveau tirage reconstruit un générateur à partir de la seed et le fait avancer de
  `rngDrawCount` tirages à vide avant de servir la valeur suivante, ce qui reste
  déterministe mais devient coûteux si `rngDrawCount` grandit beaucoup (à surveiller si le
  volume de self-play devient important).
````

## Décision

La décision regarde à profondeur 1 par défaut ; seul le balayage terminal des portes descend dans un arbre, borné par
le but et par le budget du tour ; une recherche plus profonde (la profondeur épistémique 2) n'entre qu'après la
confrontation et par une fiche.

## Conséquences

- `docs/PROJECT_GUIDELINES.md` §7.1 : le pipeline devient celui de la guideline §7 (portes, espace de décision,
  comparaison en cinq étages puis tirage à graine, profil de qualité), une ligne.
- `docs/PROJECT_GUIDELINES.md` §7.2 s'intitule « Ce que la décision parcourt » : les points Maxn et PIMC sont remplacés
  par un paragraphe (profondeur 1, balayage terminal borné, graine, profondeur 2 après la confrontation — guideline §15).
- L'inventaire des quatre sources de hasard et le paragraphe `rngSeed` / `rngDrawCount` **restent mot pour mot** (⚖️ n°1) ;
  seule la phrase « Utiliser **Expectiminimax** aux nœuds concernés » tombe, le flag `isDeterministic()` restant nommé
  pour ce qu'il sert, le replay.
- `docs/PROJECT_GUIDELINES.md` §7.3 (`LayersResolver`) ne change pas ; le `SearchEngine` que §12 nomme encore est hors
  du périmètre de cette décision et n'est pas réécrit ici.

## Corps

`docs/guideline-ia-coach.md` (commit `fb461062`), §11.2, la ligne 3 de la table, mot pour mot :

| Doctrine écrite | Ce que l'étude décide | Fiche |
|---|---|---|
| `docs/PROJECT_GUIDELINES.md` §7 : un moteur de recherche Maxn / Expectiminimax / PIMC | **profondeur 1 par défaut**, le balayage terminal borné par le but et le budget ; une recherche plus profonde n'entre qu'après la confrontation et par une fiche | `09-7-5`, `12-9-17` §8 |

`docs/etude/fiches/09-7-5-profondeur-epistemique-et-levier.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot
pour mot :


**Décision proposée :**
1. **Trois profondeurs au plus.** Profondeur 0 : faits (`K`) ; profondeur 1 : ce que je crois de sa main et de ses lignes (la plage, `06-4-3`) ; profondeur 2 : ce que **lui** croit de **ma** main ou de mes lignes. **v1 : profondeur 1**, profondeur 2 seulement quand la règle d'arrêt la justifie.
2. **Règle d'arrêt calculable.** Le moteur calcule l'option préférée à la profondeur `k`, puis à `k+1` **seulement si l'option dépend d'une croyance de l'adversaire** (rune ouverte, carte représentée) ; il s'arrête dès que les deux coïncident. Cela borne le coût (comme pour `A(S)`, Q14).
3. **Faits et croyances séparés** dans le Snapshot : les cases d'information (public / main / inféré) sont déjà cette séparation ; la profondeur 2 ajoute une case « croyance attribuée à l'adversaire sur nous », enregistrée uniquement quand elle a servi.
4. **Les futurs précieux `Ω` sont les lignes viables de la plage** (les nôtres : portefeuille de plans ; les siennes : plage de lignes). Leur rétrécissement est **la pression** de `07-5-2` (|D| avant/après) : même idée, deux notations. On ne crée pas de structure.
5. **Le levier d'interprétation est une composante finale**, évaluée **après** les portes techniques et la comparaison par dominance/alignement (Q13, Q34). Il n'entre jamais dans la valeur d'une ligne qui échoue à un test technique. En revue, il s'exprime en classes : nul / faible / net.
6. **Format de justification du coach pour « pression »** : trois prémisses écrites (ligne normale adverse `L` ; effet de l'action sur `L` ; valeur de la continuation `L'`). Chaque prémisse a un test ; si une tombe, le verdict s'inverse. C'est aussi le **format de scénario** pour les tests.
7. **Bluff : proposé non décidé (Q35).** Jouer une ligne dont la valeur vient surtout de la croyance adverse (la passe d'une rune qui *représente* l'interaction) exige la profondeur 2. Proposition : en v1 l'IA ne choisit une telle ligne que si elle est déjà la meilleure à la profondeur 1 (« représenter » comme effet de bord, jamais comme but) ; le bluff délibéré vient plus tard.

**Pourquoi :** la règle d'arrêt est exactement une règle de calcul bornée ; elle évite l'explosion des « il croit que je crois… ». Le levier en dernier protège contre le jeu « malin » qui perd sur la technique.

**Alternatives considérées :** *profondeur fixe 2 partout* : refusée (coût, aucune valeur quand l'option ne change pas) ; *ignorer les croyances* : refusée (le livre ; perd les lignes de représentation) ; *levier chiffré* : refusé (pas de calibration).

**Ce qui ferait changer la décision :** des scénarios où la profondeur 1 choisit systématiquement une ligne que l'adversaire exploite parce qu'il lit notre représentation.

Et son § « 8. Réponse à Q35 (2026-11-01, Raulnet) », qui renvoie le pari de profondeur 2 après la confrontation, mot pour
mot :


**Tranché : en première version, l'IA ne choisit une ligne de bluff que si elle est déjà la meilleure à la profondeur 1.**

1. La **valeur de croyance** (ce que l'adversaire croira que je représente, profondeur 2) n'est **jamais la raison du choix** en v1 : la ligne est retenue par la chaîne de comparaison ordinaire (`08-6-2` §8), à profondeur 1.
2. Le bluff est alors une **couche attachée** à la ligne retenue (Q20 : statut, confiance), un **gain gratuit** et non un pari : si l'adversaire y croit, tant mieux ; s'il n'y croit pas, la ligne valait déjà d'être jouée.
3. Le **coach le nomme** : « cette ligne représente aussi X », en jeu comme en revue ; et en revue il reconnaît les bluffs du joueur et de l'adversaire, y compris ceux qui n'étaient pas la meilleure ligne à profondeur 1 (classe d'erreur ou coup délibéré, `09-7-4`).
4. Le **pari de profondeur 2** (choisir une ligne moins bonne à profondeur 1 pour sa valeur de croyance) attend la confrontation : il demande que la plage adverse et la plage représentée (`06-4-7`) existent dans le code et qu'on mesure si la règle d'arrêt justifie jamais la profondeur 2 sur des positions réelles.

**Alternatives écartées :** *profondeur 2 autorisée sous règle d'arrêt dès la v1* (un pari sur une croyance non calibrée, avant toute mesure) ; *jamais en jeu* (priverait la v1 d'un gain gratuit que la couche Q20 sait déjà porter) ; *reporter* (la règle v1 ne dépend de rien qui n'existe pas).

**Ce qui la renverserait :** si, en confrontation, des positions réelles montrent des bluffs gagnants que la règle v1 interdit, et que la plage représentée les lit de façon stable, la profondeur 2 s'ouvre sous la règle d'arrêt de la section 4, avec son aveu dans le journal des décisions.

`docs/etude/fiches/12-9-17-priorite-a-l-etat-terminal.md` (commit `f34bcdba`), § « 8. Réponse à Q38 (2026-11-01,
Raulnet) », mot pour mot :


**(a) Bornes du balayage terminal : le but et le budget du tour, aucun nombre de nœuds choisi.**
1. La recherche ne regarde que le **tour courant** (porte 1) ou le prochain tour adverse (porte 2) ; jamais au-delà.
2. Elle ne génère que les actions qui **rapprochent du but** : marquer un champ de bataille, retirer ou déplacer ce qui l'empêche, libérer les ressources qui le permettent. Une action qui ne touche ni à un lieu de score ni aux ressources du tour n'entre pas dans l'arbre : c'est l'**élagage par but**.
3. Chaque branche s'arrête quand le **vecteur de réservations du tour** (`04-2-2`) est épuisé : runes, cartes, actions disponibles. Le budget du tour est la borne ; il est fini par règle, donc le balayage termine sans plafond artificiel.
4. La porte répond *trouvé* (avec la séquence) ou *non trouvé* ; elle ne répond jamais « interrompu ».

*Écartées :* un plafond de nœuds mesuré (figé avec sa provenance, admissible ailleurs, mais une porte 1 qui s'arrête avant d'avoir fini contredit « aucune valeur ne bat un état terminal ») ; l'exhaustif sans élagage (temps non borné sur les mains larges, pour des séquences qui ne peuvent pas marquer).

**(b) L'audit de réponse (porte 4) gagne la classe « incertain »**, à côté des trois degrés du point 5 (*aucune réponse possible* / *réponse possible mais limitée* / *réponse ouverte*) : les trois degrés disent **combien** l'adversaire peut répondre, « incertain » dit qu'on **ne sait pas s'il peut** ; ce n'est pas un degré de plus mais un aveu. « Incertain » quand l'adversaire n'a **aucune rune prête** mais que sa plage de lignes (`06-4-3`) contient des cartes à coût nul lisibles dans l'index général (Q31), ou que **notre propre séquence déclenche** un de ses effets publics (unités, gear, légende). La porte **ne bloque pas** sur incertain : la victoire forcée est jouée, et le coach dit « sous réserve d'une réponse gratuite », avec les cartes candidates au niveau 2. *Écartées :* pas de classe incertain (les cartes gratuites comptées en « réponse limitée » bloqueraient des victoires réelles) ; incertain bloquant (on redescendrait à la comparaison de futurs devant une victoire presque sûre, l'erreur de hiérarchie que le cas dénonce).

**Ce qui la renverserait :** si, sur les scénarios, des victoires annoncées « sous réserve » sont contrées souvent par des réponses gratuites, la classe incertain gagne une lecture de plausibilité (par la plage), toujours sans bloquer.

Le ⚖️ n°1 de la task-239 tel qu'il était posé, confirmé par Raulnet le 2026-11-01 sur sa recommandation, mot pour mot :

1. **L'inventaire RNG et `rngSeed` de §7.2** : garder mot pour mot, ou réduire puisque le moteur les tient (`Boardgame`
   stocke la graine). **Recommandation : garder mot pour mot.** C'est vrai, cité par règle, et c'est ce qui fonde le
   déterminisme que la guideline §9 exige ; seul le choix d'algorithme était faux.

## Origine

`docs/guideline-ia-coach.md` §11.2 (commit `fb461062`) ; `docs/etude/fiches/` (commit `f34bcdba`) ;
`docs/PROJECT_GUIDELINES.md` avant réécriture (commit `f917ec14`) ; la task-239 (T3), consignée le 2026-11-01.
