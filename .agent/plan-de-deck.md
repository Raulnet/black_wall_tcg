# Le plan d'un deck

Ce fichier est la section « Mis de côté — nommé, pas oublié » de `.agent/roadmap.md`,
déménagée le 2026-08-20 (décision Raulnet) — un déménagement mot pour mot, sans réécriture.
Sa doctrine reste énoncée là-bas : écarter est permis, écarter en silence ne l'est pas, et
chaque ligne porte **ce qui la débloquerait**.

### Le plan d'un deck (`deck_plan`, comportement CPU par défaut)

Le mécanisme est écrit et **a ses données sur la majorité du corpus** : depuis la task-14
(2026-08-15), `riftbound:playbook:derive` produit les `.playbook.json` et **26 decks sur 36** en
portent un. Les 10 restants n'ont aucune chaîne `trigger_enabling` et n'obtiennent donc pas de plan
— un aveu nommé, pas un plan par défaut. Le repli sur `unplayable_first_turn` n'est plus le chemin
majoritaire, et `decidedBy` distingue réellement un plan suivi d'un plan absent.

**Le cycle du plan — guideline corrigée le 2026-08-14 (décision Raulnet, énoncée plusieurs fois
avant d'être enfin écrite ici).** La formule qui vivait dans cette section — « un plan est
déclaré, jamais dérivé » — contredisait la stratégie de validation du projet, et c'est la
guideline qui cède, pas la stratégie. Le plan d'un deck est **dérivé de son étude** (KPI,
inventaire de chaînes, synergies), puis **confronté** dans l'ordre des trois temps : à la
simulation d'abord (`riftbound:mulligan:measure`, `riftbound:mulligan:oracle`), aux parties
réelles ensuite (les snapshots) — et **tout écart corrige l'étude**, jamais les résultats. Une
analyse doit être confrontable avant d'être juste ; un plan aussi.

Ce que l'ancienne formule protégeait ne disparaît pas, il change de gardien :

- **un plan dérivé est une hypothèse, pas un verdict.** Choisir « la meilleure chaîne » *sans
  boucle de confrontation* reste interdit ; la choisir et la confronter est le projet lui-même.
  La différence est vérifiable : une hypothèse cite les mesures qui la fondent et celles qui
  l'ont validée, un verdict n'en cite aucune ;
- **aucun seuil choisi**, inchangé : chaque valeur d'un playbook dérivé se trace à une mesure
  (un KPI, une distribution de la baseline), jamais à un poids au goût — c'est ce qui rend un
  écart *imputable* quand la confrontation le montre ;
- **la provenance devient plus importante, pas moins** : un plan dérivé bouge quand l'étude
  bouge, donc le snapshot doit dire quel plan — et quelle version de l'étude — a réellement
  joué. Le contrat « le repli se lit dans la partie » (`.agent/database.md`) s'étend à la
  version du plan ;
- **`ChainCriteriaFactory` garde son contrat** : résoudre une chaîne nommée, jamais de repli
  silencieux. Ce qui change est *qui nomme* — la dérivation en amont, plus une main humaine.
  Son docblock cite l'ancienne doctrine et sera repris avec le dériveur.

- [x] Écrire le **dériveur de playbook** — **tranche 1 livrée (2026-08-14)**, `riftbound:playbook:
      derive`. Produit `Resources/Decks/{slug}.playbook.json` depuis l'étude du deck : l'inventaire
      de l'étape 12 nomme la chaîne, le critère est le point `d0` de sa courbe, et le bloc
      `derivedFrom` cite la mesure de **chaque** valeur — un test le vérifie sur la structure du
      fichier, pas sur un exemple. Format inchangé (celui que `DeckPlaybookLoader` lisait déjà),
      fichiers suivis dans git, deux passages sans diff.

      **Trois choses trouvées en l'écrivant, et deux d'entre elles bornent ce qu'une chaîne peut
      être** — toutes trois nées du même endroit : le KPI 6 et `ChainDistanceCriterion` ne posent
      pas la même question, et rien ne le disait.

      - **une chaîne peut être hors de portée de toute main.** Le critère cherche ses rôles EN
        MAIN ; quand une extrémité n'a aucun exemplaire tirable (elle n'est qu'en Champion Zone ou
        en Legend Zone), il reste à distance ≥ 1 pour toujours et `KeepsForPlanPolicy`
        mulliganerait **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne
        peut donner. Écartée sous le motif `out_of_hand` ;
      - **une « chaîne » peut n'avoir qu'un bout** : quand une extrémité est entièrement contenue
        dans l'autre, les deux rôles sont la même carte. Le KPI 6 le diagnostique en **refusant de
        chiffrer** (ses groupes deviennent vides une fois rendus disjoints) là où le critère aurait
        mesuré la présence d'UNE carte — ce que son propre docblock renvoie au KPI 3. Motif
        `degenerate`. **27 chaînes du corpus** tombent sous l'un des deux motifs ;
      - **44 chaînes portent un rôle garanti**, et pour celles-là le chiffre d'assemblage répond à
        la question du KPI (« ce deck peut-il assembler ? ») et non à celle du mulligan (« cette
        main s'en approche-t-elle ? »). Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et
        le Chosen Champion de l'autre : le KPI publie **1,0000**, ce qui est vrai de SA question.
        Le nombre reste juste, il n'est pas la réponse — la commande le marque d'un astérisque
        plutôt que de le taire ou de le corriger.

      La probabilité d'assemblage n'est pas une formule neuve : c'est le **KPI 6 posé sur les deux
      extrémités**, en main d'ouverture (tour 0 — `cardsSeen()` ajoute une pioche par tour, donc le
      tour 1 en verrait cinq et répondrait à autre chose). Recoupée contre un chiffre déjà publié :
      `Zed Lex 1` / `event:move_completed` rend **0,1354**, exactement la forme close que
      l'[étape 10](../src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-10-criteres)
      publie pour `chain_distance:…:d0`.

- [x] **Le ⚖️ n°1 — le critère qui nomme LA chaîne — tranché (Raulnet, 2026-08-15)**, sur la
      comparaison chiffrée que le dériveur a produite **en refusant**. Deux temps :

      1. **les candidates sont bornées à la nature `trigger_enabling`** — ce que les étapes 10 et 12
         appellent une chaîne ; `zone:` et `resource:` sont `cost_enabling` et sortent ;
      2. **la retenue est celle au plus haut plafond** (étape 12), départagée par la **probabilité
         d'assemblage** du KPI 6.

      Le premier temps fait disparaître le reproche qu'on faisait au second : hors des clefs
      `event:` le plafond n'existait pas, donc il ne triait pas — borné, il est toujours défini. Et
      il écarte `zone:self:hand`, qui gagnait la colonne assemblage sur plusieurs decks **par sa
      largeur** et non par ce qu'il décrit.

      **Le contrôle qui valide la décision** : sur `Zed Lex 1` le critère désigne
      `event:move_completed` — la chaîne que l'étape 10 avait étudiée à la main. La dérivation
      retrouve le plan qu'un humain avait nommé, sans qu'on le lui ait dit.

      **Corpus** : 9 decks sans chaîne (aveu, pas de playbook), 11 à chaîne unique, 14 tranchés par
      le critère → **25 playbooks sur 34**. L'oracle est écarté nommément comme critère de
      sélection (un plafond n'est jamais une stratégie). Une égalité sur les **deux** mesures reste
      un refus bruyant ; aucun deck n'y tombe aujourd'hui.

      > **Ce décompte date du jour de la décision et n'est pas retouché** — le corpus est passé à
      > **35 listes / 26 playbooks** avec l'arrivée de `kennen_miracle_yt`, tranché par le critère
      > comme les 14 autres (deux candidates, `event:move_completed` gagne au plafond). Un chiffre
      > remplacé en silence ne dirait pas ce qui l'a déplacé.

      **Un défaut trouvé en appliquant la décision, et il valait la tranche** : le bornage a fait
      perdre leur chaîne à **quatre** decks qui en avaient une avant, et leurs `.playbook.json`
      seraient restés sur le disque — `DeckPlaybookLoader` les aurait lus sans rien remarquer, et
      `deck_plan` aurait suivi un plan que la dérivation courante **refuse**. Un fichier généré qui
      survit à sa dérivation se lit exactement comme un fichier courant. Le dériveur **retire**
      désormais ce qu'il ne dérive plus, pendant de l'idempotence.

      **AMENDÉ le 2026-08-16 (Raulnet) — un TROISIÈME temps, et c'est la mesure de lien de
      l'étape 14.1 qui l'a rendu nécessaire** : les candidates dont **tous** les couples sont
      `nominal` sortent, sous un quatrième motif mesuré, `practically_inert`. Le critère ci-dessus
      retenait sur un deck une chaîne que la mesure démontre **inerte** — `Kai'Sa` suivait
      `event:permanent_killed`, dont les fournisseurs tuent du **gear** et les écouteurs sont des
      **unités** qui écoutent leur propre mort. Un plafond plus haut sur une chaîne qui ne se
      déclenche jamais n'est pas un plan.

      **Les chaînes `indeterminate` restent éligibles**, et c'est la borne du motif : `nominal` est
      une **démonstration**, `indeterminate` un trou de grammaire (`unrecorded`, tarifé dans
      `report-gaps`). Un plan ne se décide pas sur ce que le corpus n'a pas su lire — `Vex Champion
      Deck` garde donc son `event:unit_stunned` indéterminé 7/7.

      **Mesuré** : **25 playbooks** avant comme après, **un seul** change de plan (`Kai'Sa` →
      `event:card_played`, plafond ≤1, assemblage 0,0821, lien pratique 4/4). Les 25 fichiers
      bougent quand même, et c'est correct : le critère a changé pour tout le monde, donc une
      provenance qui ne bougerait pas serait fausse — `contentFingerprint` suit, ce que la task-15
      lui demande. Confronté dans le même geste (20 000 parties par case) : le nouveau plan **double
      sa colonne** (0,1695 / 0,1726 contre 0,0825 / 0,0822 pour `keep`) et coûte 0,0413 / 0,0045 de
      jouabilité T1, plus cher que les deux decks de l'étape 13 — publié tel quel.
      `document/deck-analyse/roadmap.md#etape-14-amendement`.

- [x] **La confrontation du plan dérivé (temps 2) — livrée (2026-08-15)**, et publiée dans le
      dossier deck-analyse (`document/deck-analyse/roadmap.md#etape-13`). 20 000 parties par case,
      les quatre blocs, sur les deux decks de référence — désormais couverts par la dérivation.

      **Le plan dérivé domine, et il n'a fait pire qu'`unplayable_first_turn` sur aucune colonne
      des deux decks** — ce qui n'était pas acquis, puisqu'il jette des cartes parfaitement
      jouables. Colonne du critère de chaîne `d0`, en premier / en second :

      | Deck | plan dérivé | `unplayable_first_turn` | coût sur le critère générique |
      |---|---|---|---|
      | `Zed Lex 1` (`event:move_completed`) | **0,2733 / 0,2674** | 0,2426 / 0,1923 | 0,0003 / 0,0003 |
      | `Lux Infinite Combo` (`event:permanent_killed`) | **0,5691 / 0,5685** | 0,4083 / 0,3702 | 0,0024 / 0,0016 |

      **Une limite est publiée plutôt que contournée** : `riftbound:mulligan:oracle` n'accepte que
      `keep`, `unplayable_first_turn` ou des positions, et son plafond porte sur le seul critère
      « la main a un coup jouable au tour T » — qui **sature** sur les deux decks (+0,0000 pour
      `Zed Lex 1`). Il ne sait donc pas donner de plafond à un plan de chaîne : le temps 2 n'est
      outillé qu'**à moitié**. Ce qui le débloquerait est un `--criterion` sur l'oracle, qui
      rejouerait les onze branches en notant la distance à la chaîne — un outil de mesure de plus,
      pas une correction de celui-ci.

      **Le mulligan est la première section à prévoir**, et elle se sépare en deux moitiés qui
      n'appartiennent pas à la même couche :

      | Qui décide | Quoi | Où |
      |---|---|---|
      | Le **playbook** | les valeurs visées — quelles statistiques la main d'ouverture doit atteindre pour que le plan tienne | `{slug}.playbook.json` |
      | Le **profil d'IA** | jusqu'où creuser pour s'en approcher, donc la prise de risque | `ai_profiles.risk_tolerance` (`.agent/ai.md`) |

      Le playbook dit *ce qu'on cherche*, jamais *quand mulliganer*. Deux profils lisant le même
      plan doivent pouvoir décider différemment sur la même main — un profil prudent garde une
      main qui n'atteint pas la cible, un profil agressif la creuse — sans quoi le seuil serait
      écrit dans le plan et le profil ne servirait à rien. C'est aussi ce qui rend la mesure
      lisible : `riftbound:mulligan:oracle` chiffre déjà l'écart d'une politique à son plafond, et
      cet écart devient l'axe sur lequel une prise de risque se compare.

      **Aucun seuil n'est choisi**, ici comme partout : un seuil de ce projet est mesuré ou
      n'existe pas (`resources/deck-baseline/`). La valeur visée d'un plan est donc une cible
      lue dans les KPI du deck, et la tolérance du profil se règle contre l'oracle, pas au goût.
- [x] **La confrontation « dérivation contre guide » — exercée (2026-08-15).** Le contrat que le
      dériveur portait depuis son cadrage (« *un guide de deck lu reste un intrant de contrôle : si
      la dérivation ne retrouve pas le plan que le guide décrit, c'est un écart à instruire, pas à
      écraser* ») a enfin eu son intrant : `kennen_miracle_yt`, 35e liste du corpus, déposée **avec**
      la transcription du guide vidéo de son auteur.

      **La dérivation retrouve le plan.** Elle retient `event:move_completed`, dont les deux
      extrémités sont exactement les cartes dont le guide fait son ouverture idéale, et le mulligan
      que l'auteur décrit à voix haute **est** le critère `d0` sans le nommer. C'est le second
      contrôle du genre après `Zed Lex 1`, et le premier contre une source qui **ignore ce projet** —
      ce qui écarte le biais du lecteur que le premier ne pouvait pas écarter.

      **Trois pertes ont été tarifées plutôt qu'écrasées**, chacune d'une cause différente : l'index
      d'interactions ne lisait jamais `fromZone` (**68 cartes**, dont **41** sur `zone:self:trash`
      contre 5 demandeurs) — **corrigé le 2026-08-16**, voir ci-dessous ; le lien
      `predict → card_seen_while_looking` est
      **délibérément** absent faute d'une règle qui nomme le moment, et son refus cesse d'être
      gratuit maintenant qu'un deck réel en fait un moteur ; et un coût réduit par la **taille**
      d'une zone n'a aucun rôle dans un index qui n'en connaît que deux, produire et consommer.
      Aucun KPI n'a bougé, aucun dictionnaire n'a été complété, `predict` n'a pas été câblé.
      L'instruction complète, avec ce qui débloque chacune :
      `document/deck-analyse/limits.md#derivation-contre-guide`.

      **La première des trois est fermée (2026-08-16), et la prédiction qui l'accompagnait est
      VÉRIFIÉE.** `InteractionIndexBuilder` lit `fromZone` à côté de `target.zone` :
      `zone:self:trash` passe de **5 demandeurs à 47**, **65 cartes** changent d'entrée, et les
      appariements de coût du corpus montent de 77 à 91. La perte annonçait qu'un index qui gagne
      des cartes « déplace des plafonds, donc des plans, donc les `.playbook.json` suivis » et
      pariait dans le même souffle que non, parce que `zone:` est une clef `cost_enabling` hors des
      candidates par le ⚖️ n°1. **C'est le second qui est vrai, et il est mesuré** : les
      appariements `trigger` du corpus sont **inchangés** (58 → 58), la re-dérivation rend
      *0 écrit, 26 inchangés, 9 sans chaîne*, et aucun playbook ne bouge. Aucun KPI ne bouge non
      plus (384 valeurs, 0 écart) — les KPI lisent les artefacts et le profileur, jamais cet index.

      **Deux décisions ont été prises en écrivant**, toutes deux instruites sur des cartes réelles
      et vérifiées par un test qui rougit sans le correctif : la zone écrite **remplace** celle que
      la table donne au verbe et ne s'y ajoute pas (`play` vide la *main* d'après `EffectZoneMap`,
      ce qui est faux d'un sort joué depuis la défausse — `Fizz, Trickster` passe de
      `zone:self:hand` à `zone:self:trash` au lieu de demander les deux) ; et un `fromZone` **sans
      propriétaire** retombe sur le côté du verbe plutôt que sur `either`, sans quoi `Here to Help`
      (« *play a unit from hand* », 353) aurait perdu une précision que l'index tenait déjà.
- [ ] **La confrontation « dérivation contre guide », SECONDE fois — et c'est un REFUS (2026-08-17).**
      `azir_emperor_of_the_sands_germany_rocklho`, 36e liste, déposée par Raulnet **avec** la
      transcription du débrief vidéo qui la commente — le deck vainqueur du premier tournoi
      européen. La dérivation ne lui trouve **aucune** chaîne `trigger_enabling` (une seule clef,
      `zone:self:battlefield`, de coût : les tokens nourrissent `Deathgrip`), donc pas de playbook,
      là où le guide décrit trois moteurs et un mulligan en toutes lettres. C'est le premier deck à
      plan décrit ailleurs qui tombe dans les « sans chaîne » (9 → 10), et exactement le cas que le
      contrat existe pour attraper.

      **La première cause n'est PAS la dérivation, c'est le corpus normalisé** :
      `RiftboundCardNormalizer` ne lit ni `effect` ni `mightBonus`, les deux champs de la source qui
      portent l'**Effect Text** (règle 136) et le **Might Bonus** (137) des Equipment (150.2). Mesuré :
      **40 cartes** — la totalité des Equipment du corpus —, 32 Effect Texts absents du texte
      normalisé sur 32, 15 decks sur 36 concernés, et sur ce deck **16 exemplaires sur 39**
      (+19 de Might Bonus, 9 par les trois B.F. Sword ; `Brutalizer`, `Doran's Shield [Tank]`, et surtout
      `Eye of the Herald` — « *When I move, play a Recruit token* » — l'**écouteur** de la seule
      chaîne `event:move_completed` que ce deck aurait, `Azir, Sovereign` la fournissant déjà).
      Trois autres causes, plus bas dans la pile : une condition `event_occurred` (« *use only if
      you've played an Equipment this turn* », la Legend) n'entre jamais en `requires` — 14 cartes,
      18 occurrences, la colonne `condition_enabling` toujours vide ; `keyword:` n'est **écrit par
      personne** (112 nœuds `grant_keyword` sur 92 cartes, la lecture est placée après un
      `continue` qui l'écarte — et l'étape 12 affirmait le contraire) ; et « *pour chaque Equipment
      que vous contrôlez* » (`Arise!`) est le troisième rôle déjà tarifé sur Rhasa.

      **Le point 1 est un chantier à cadrer, avec un ⚖️ avant une ligne de code** : où vont l'Effect
      Text et le Might Bonus dans l'artefact. Pas dans `rules.text` — la 136.2.c en fait les
      capacités de la carte **porteuse**, inactives autrement (136.2.b), et « *this* » y désigne
      l'attachement (136.2.d) : concaténé, « *When I move* » se lirait comme le Move du gear, et la
      grammaire produirait 40 artefacts structurellement valides et sémantiquement faux. La forme
      rule-grounded est une **section à part** de la carte normalisée et de l'artefact, analysée par
      la même grammaire, plus un champ numérique nullable pour le bonus, fondé sur la 137. Ensuite
      seulement l'index a sa question : ces capacités produisent et écoutent **sous condition
      d'attachement**, donc derrière un `event:attach` — l'`[Equip]` de la carte, ou le
      `[Weaponmaster]` que la Legend de ce deck donne à ses tokens (821.1.b).

      Rien n'a été écrasé : `remeasure` 384 valeurs / 0 écart, aucun dictionnaire complété, le
      normaliseur intact, aucun playbook écrit à la main. La moitié mesurable est publiée avec — le
      critère générique **sature** sur cette liste (0,9923 de mains jouables T1 sans mulligan, 15
      cartes à 1 sur 39) et `unplayable_first_turn` y mulligane trois mains sur quatre en écartant
      précisément les 3+ que le guide nomme (`Arise!`, `B.F. Sword`). L'instruction complète :
      `document/deck-analyse/limits.md#derivation-contre-guide-azir`.

      **RÉPONDU LE MÊME JOUR PAR LA TASK-20, ET LE REFUS TIENT — sous un motif plus précis.**
      Les points **1 et 3** sont fermés : l'Effect Text (136) et le Might Bonus (137) entrent dans
      le corpus, avec la forme que le ⚖️ avait tranchée — carte normalisée, deux colonnes
      d'entité, fiche de carte, et une **section à part** de l'artefact (`effectTextAbilities`,
      schéma **2.151**) analysée par la même grammaire ; et `keyword:` est enfin écrit (la lecture
      de `grantedKeywordId` était placée après un `continue` qui la rendait inatteignable,
      `provides` 55 → **67 clefs**). Les points **2 et 4** restent ouverts, délibérément.

      **La chaîne du guide apparaît, et c'est le seul mouvement du corpus** :
      `riftbound:deck:interactions` ne déplace **qu'Azir** sur les 36 decks (trigger 0 → 1), et
      `--detail` publie `event:move_completed`, `sfd-177-221 → sfd-153-221`. Trois playbooks sur 26
      bougent, tous par une seule carte (`Last Rites`), **aucun ne change de plan**. Le corpus reste
      à **26 playbooks sur 36**.

      **Et la dérivation refuse encore, sous `practically_inert`** : le lien de l'étape 14.1 mesure
      `nominal(2/2)`. Deux choses sont **instruites et non tranchées**, avec leurs règles, dans
      `document/deck-analyse/limits.md#derivation-contre-guide-azir-task20` — ce sont deux ⚖️ pour
      Raulnet :

      - **ce `nominal` est douteux.** `ChainLink` confronte les types de la **carte** ; or dans une
        section d'Effect Text « *I* » désigne le **porteur** (136.2.d, et 718.3/719.1 depuis
        l'autre bout), donc l'unité sur laquelle le gear est équipé — jamais le gear, qui « *cannot
        be moved separately from the Top-Most Card* » (718.5.c). Corrigé, le lien serait
        `practical`. Le faire en passant aurait déplacé la mesure de lien de tout le corpus dans le
        commit qui fait entrer la donnée ;
      - **la chaîne a 0 exemplaire fournisseur au main deck** (`Azir, Sovereign` est la Legend),
        donc elle retomberait de toute façon sur le cas à **bout garanti** que l'instruction du
        matin nommait comme la chose à ne pas reperdre le jour où cette chaîne existerait
        (`#derivation-contre-guide-azir-garanti`). Ce jour est arrivé.

      Aucune confrontation en simulation n'a été faite, et c'est une conséquence : `mulligan:measure`
      en croisé demande un `keeps_for:…`, donc un playbook. Ce qui a changé est qu'il existe
      désormais une clef à passer à `--chain1`, ce que l'instruction du matin donnait comme
      impossible.

      **✅ LES DEUX ⚖️ SONT FERMÉS — task-30, tranche 3 (2026-08-25), et par des réponses
      OPPOSÉES.** Le premier disait vrai, le second aussi, et leur conjonction laisse le refus
      debout sous un **troisième** motif.

      Le `nominal` **était** douteux : `ChainLink` sait désormais de quelle section vient un sujet,
      et confronte un sujet de la section 136 aux types du **porteur** (136.2.d, 718.3) lus sur le
      filtre `attachTo` de l'`[Equip]` (818.1.b.2). La chaîne d'Azir passe à `practical(1/2)`, et
      **un seul couple du corpus bouge** — 42 → 41 nominal, 280 → 281 practical.

      Le bout garanti **était** réel, et c'est lui qui refuse maintenant : `Azir, Sovereign` est la
      **Legend**, donc `0/3` copies fournisseur au main deck et le motif devient **`out_of_hand`**.
      L'instruction de la task-20 l'avait prédit mot pour mot.

      **Ce que ça laisse à instruire est nommé et n'est plus une limite du dépôt** : un critère qui
      ne cherche que le bout **tirable** d'une chaîne dont l'autre est garanti. Aucun playbook ne
      bouge (0 écrit, 26 inchangé, 10 sans chaîne), `remeasure` 429 / 0 écart, et Azir reste dans
      les dix sans plan. Détail :
      `document/deck-analyse/limits.md#derivation-contre-guide-azir-task30`.
- [ ] **La boucle de confrontation du plan**, temps 2 et 3 du cycle. En simulation, l'outillage
      existe déjà pour le mulligan (`measure` chiffre la politique du plan, `oracle` son écart au
      plafond) ; il manque son équivalent pour le reste du plan à mesure que le moteur sait jouer
      plus de cartes. **Le troisième temps a désormais sa donnée** : « Persister le
      `MulliganOutcome` » (ci-dessous) est livré, et une partie jouée dit maintenant quel plan —
      et quelle **version** de ce plan — l'a fait décider, à côté des cartes qu'elle a écartées.
      L'écart entre le plan dérivé et ce qui a été joué est donc observable ; ce qui manquait était
      **le lecteur**, c'est-à-dire la requête ou l'écran qui rapproche `detail.plan` du playbook
      courant et chiffre la dérive. Un écart documenté **rouvre l'étude** ; on ne retouche jamais
      un résultat pour qu'il colle.

      **LE LECTEUR EXISTE DEPUIS LE 2026-08-24** — tranche 8 de la task-19, ⚖️ n°1. C'est bien le
      tiroir de journal de la vue de partie, celui que le paragraphe suivant nommait « nommé et non
      rendu », et il lit exactement ce qui était demandé : « a écarté 2, sous le plan *X* version
      *V* », plus un avertissement quand cette version n'est plus celle du dépôt.

      **Ce qui manquait n'était pas l'écran mais la SECONDE moitié de la comparaison.** `detail.plan`
      dit ce qui a décidé ; il fallait ce que le dépôt **dérive aujourd'hui**, et le journal ne
      pouvait pas le fournir — il est Core, il ne traverse aucun plugin, et « quelle version ce deck
      dérive maintenant » demande de lire un fichier que seul le plugin connaît. C'est la
      **projection** qui le sert désormais (`seats[i].plan = {slug, version}`,
      `RiftboundSeatPlanView`), et le tiroir compare **l'égalité de deux chaînes servies** : une
      composition, jamais une dérivation. Il ne lit aucun `.playbook.json` et ne recalcule aucune
      empreinte.

      **Trois issues et non deux**, parce que deux mentiraient : `aligned`, `drifted` — versions
      différentes, plans différents, **ou** siège qui ne suit plus aucun plan (le cas des quatre
      decks que le bornage du ⚖️ n°1 a déplacés sous des listes inchangées) — et `unknown`, quand
      une version manque : un playbook antérieur à la task-15 n'a pas d'empreinte, et affirmer un
      écart entre une absence et une chaîne serait inventer une mesure.

      **Ce qui reste à faire de cette entrée**, et qui n'est plus un écran : la boucle en
      **simulation** pour le reste du plan à mesure que le moteur sait jouer plus de cartes, et une
      mesure agrégée de la dérive sur le corpus — le tiroir montre une partie à la fois, ce qui est
      ce qu'un outil de mise au point doit faire et pas ce qu'une étude demande.

      **Le champ `RiftboundSeatPlanView` répond à « que dérive le dépôt » et jamais à « qui a
      décidé »**, et la nuance est écrite dans son docblock : les deux réponses peuvent différer —
      un playbook dont le critère ne se construit plus laisse le siège se replier (`decided_by` le
      dit) alors que le fichier existe toujours. Les confondre ferait de la dérive du plan une
      question qu'on ne pourrait plus poser.
- [ ] Construire les critères **autres que la chaîne** dans `RiftboundSeatPolicyResolver`. Un plan
      qui nomme un critère de combo se replie en silence aujourd'hui ; seul le critère de chaîne
      est câblé, parce que `DerivedChain` est le seul endroit qui produise le critère *et* la
      politique depuis une dérivation unique.
- [x] **Persister le `MulliganOutcome` — livré (task-15, 2026-08-15), et l'item était faux aux
      trois quarts.** Il affirmait que « les deux chemins HTTP jettent ce retour » ; la
      vérification en base sur une partie réelle dit le contraire, et depuis longtemps :
      `session_decisions.detail` porte `setAside` et `drawn` (chemin humain depuis `2dfd3d3`,
      chemin CPU depuis `6190ce5`) et `decided_by` porte la politique qui a **réellement** répondu.
      L'item s'était fermé tout seul par la task-14, exactement là où son propre énoncé le
      conditionnait — « tant que `deck_plan` se replie sur tout le corpus ».

      **Trois textes cherchaient l'information dans le SNAPSHOT et concluaient de son absence là
      qu'elle n'existait nulle part** : cet item, le docblock `#repli` de
      `RiftboundSeatPolicyResolver` (qui citait en prime une méthode `::decideFor()` inexistante)
      et `.agent/database.md`. Les trois sont corrigés. La leçon se garde : l'état est dans le
      snapshot, le **choix** est dans le journal, et chercher l'un à la place de l'autre fait
      conclure à un trou qui n'est pas là.

      **Ce que la task a réellement ajouté est la VERSION du plan**, la seule chose qu'aucun champ
      ne pouvait dire et que « Le cycle du plan » exige mot pour mot. `decided_by` nomme le critère
      (`keeps_for:chain_distance:…`), jamais le fichier qui l'a produit — or un critère se compare
      au playbook *courant*, ce qui cesse d'être juste dès la première re-dérivation, et le bornage
      du ⚖️ n°1 a déplacé **quatre** plans sous des listes inchangées.

      | Décidé (Raulnet, 2026-08-15) | Ce qui a été écrit |
      |---|---|
      | ⚖️ A — ce qui identifie une version | `derivedFrom.contentFingerprint`, une empreinte du **contenu dérivé**. `list.fingerprint` identifie ce qui a été *analysé* et ne suffisait pas ; `derivedAt` ne date qu'au jour |
      | ⚖️ B — la forme dans `detail` | `plan: {slug, version}` et **pas** le critère, que `decided_by` porte déjà — deux vérités à tenir d'accord pour aucune question de plus |
      | Périmètre | écrire la version **maintenant** : chaque partie jouée sans elle est perdue pour le temps 3 |

      **La subtilité qu'il a fallu résoudre, et elle est structurelle** : une empreinte ne peut pas
      porter sur un contenu qui la contient. Elle porte donc sur le payload dont les **deux** champs
      remplis par l'écrivain (`derivedAt`, `contentFingerprint`) sont neutralisés — exactement
      l'objet que `dateFor()` comparait déjà, d'où une normalisation **commune** plutôt que deux qui
      divergeraient. Sans quoi la date se justifierait par l'empreinte et l'empreinte par la date.

      **Mesuré** : re-dérivation du corpus = **25 fichiers, 25 insertions, 0 suppression** — une
      ligne chacun, `derivedAt` inchangé, ce qui est la preuve d'idempotence rétroactive ; second
      passage = `0 écrit, 25 inchangé`. Le dry-run est intact — **236 → 236** lignes de
      `session_decisions` sur 20 000 parties, à 6 527/s.

      **Écarté nommément** : le `Boardgame` 1.12, refusé sur doctrine et non sur coût — l'effet de
      la 117 est déjà dans l'état, *quelles* cartes ont été écartées n'est nécessaire à aucune
      reprise, donc c'est de l'historique et pas de l'état ; et le journal parallèle, refusé par
      §12.12 sans qu'il faille l'instruire. L'instruction complète est dans
      `docs/tasks/task-15-persister-le-mulligan-outcome.md`.
- [ ] `against` — le plan qu'on **croit** affronter. Il reste `null` : la couche d'inférence en
      partie n'existe pas, et lire le playbook d'en face serait regarder la liste de l'adversaire.
- [ ] Un `slug` en colonne sur `Deck`. Il se redérive du nom aujourd'hui
      (`RiftboundDeckListParser::deckSlugFromName()`), ce qui est exact sur les 36 listes actuelles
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
      confrontables : Battlefield Hold = la 469.2 (écrite), Deck-out = le chemin Burn Out (le seul
      qui finisse une partie aujourd'hui), Showdown Value et Fast Points Race = task-06, Explosive
      Turn = les cycles de `card_combos` ci-dessus. L'axe natif **Conquer/Hold** (officiel, la
      dichotomie structurante du jeu) est la projection à retenir — « aggro » et « control »
      importés s'y traduisent (conquête rapide / tenue), et le moteur mesure déjà la moitié Hold.
- [ ] **La correspondance stratégie ↔ données existantes**, première étape dérivable : Engine ≈ un
      plan de chaîne `trigger_enabling` (les 25 playbooks d'hier — l'étude confirme le critère :
      avantage **incrémental**, là où Combo est un événement **discret**, c'est-à-dire un cycle de
      `card_combos`) ; Recursion ≈ les clefs `zone:self:trash` de l'étape 12 ; Mill/Burn ≈ le
      keyword officiel Burn (VEN) qui alimente la trash — **faux ami à ne jamais reperdre : dans
      Riftbound, Burn n'est PAS des dégâts directs** (pas de total de vie), le dictionnaire
      d'effets du corpus est déjà du bon côté (rule 440).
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
