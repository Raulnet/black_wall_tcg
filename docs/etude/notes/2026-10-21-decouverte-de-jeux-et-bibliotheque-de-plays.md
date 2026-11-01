# Découverte de jeux et bibliothèque de Plays — note de conception

*2026-10-21 — **validée le 2026-11-01 par Raulnet** (relecture §7). Issu de la discussion avec Raulnet (Q7, Q8, Q10, Q11 et nouvelle Q22). Complète `2026-10-21-snapshot-ia-portefeuille-de-plans.md`. Vocabulaire : « Play » / « jeu » = une séquence d'étapes du Playbook.*

## 1. Point de départ

Le Playbook ne contiendra pas tout. On découvrira de nouvelles façons de jouer (de nouveaux Plays) selon le contexte, en partie ou en analyse. Il faut un chemin de **découverte** et un endroit où garder ces découvertes avant qu'elles entrent dans un Playbook.

## 2. Trois objets

1. **Play** : unité **réutilisable** (étapes, préconditions, relations d'habilitation, conditions d'abandon). Il a une **portée** : **commun** (utilisable par plusieurs decks, par exemple « consolider avant d'attaquer ») ou **dédié** (propre à une légende ou à un deck). Il a un **statut** et une **version**.
2. **Playbook** : composition **par deck**. Il **référence** des Plays (commun ou dédié) par identifiant et version, et fournit leur liaison avec le deck (quelles cartes jouent quels rôles), leur rôle dans les plans, et les **poids du deck**. Il n'est pas un fourre-tout de Plays copiés.
3. **Magasin des Plays** : côté plugin, en données, hors des Playbooks. Il contient tous les Plays avec leur statut ; **seuls les Plays validés, référencés par un Playbook, servent en partie**.

Deux decks de la même légende, ou de légendes aux mêmes domaines, ne partagent pas leurs plans pour autant : en Riftbound, des légendes aux mêmes domaines peuvent avoir des synergies différentes. Une portée « commun » doit donc s'appuyer sur des préconditions **génériques**, pas sur des cartes communes. Ce que fait une carte est dans ses données d'effet (l'AST), pas dans le Playbook.

## 3. Cycle de vie d'un Play

Statuts : **découvert → candidat → validé → intégré** (référencé par un Playbook, nouvelle version), ou **écarté** (avec motif). Un Play **dédié** peut devenir **commun** après avoir été testé sous chaque deck concerné (scénario scripté par deck).

Un candidat porte :
- la séquence concrète trouvée et le snapshot de départ (preuve) ;
- le **contexte de découverte** : deck, matchup, configuration d'information, versions de l'évaluateur et du Playbook ;
- ses conditions d'application ;
- le Playbook et le plan visés ;
- l'origine (partie, renforcement, simulation, travail manuel) ;
- le motif en cas d'écart.

Règles : l'IA **propose**, le concepteur **valide** (Raulnet au début). Le vocabulaire du Playbook reste fermé : un Play se compose de termes existants ; s'il en faut un nouveau, c'est un « terme manquant » (une décision humaine). Chaque promotion crée une **nouvelle version** du Playbook, et les versions ne se comparent pas sans le dire.

Une modification d'un Play commun touche tous les Playbooks qui le référencent : les références sont **épinglées par version** et la mise à niveau est explicite, suivie d'un nouveau passage des scénarios de chaque deck concerné.

## 4. Découverte

- **En partie : un marqueur, pas un calcul.** Quand l'IA tombe sur un contexte mal anticipé (aucune option alignée au-dessus du seuil, réaction hors de la plage prévue, aucun Play applicable), elle pose un **marqueur de contexte non anticipé** sur l'état courant du snapshot de l'IA. Aucun calcul lourd, aucun effet sur le coup. Il désigne les snapshots à explorer.
- **Hors partie : simulation de Monte-Carlo à partir d'un snapshot**, en analyse de renforcement ou à la demande : on simule de nombreuses continuations, on repère les combinaisons qui marchent souvent, elles deviennent des candidats.
- **Parties humaines** : un coup qui a réussi et que l'IA n'avait pas proposé (cause 5 de Q8) donne un candidat. Le joueur peut signaler « mon plan n'était pas proposé ».

Garde-fous pour la simulation :
1. **Les informations cachées simulées viennent de la croyance, jamais de la vérité** : sinon on découvre des Plays qui ne marchent que parce qu'on connaît la main adverse. La configuration d'information est enregistrée avec le candidat.
2. **« Efficace » est relatif au modèle adverse et à l'évaluateur** de la simulation (le livre n'a pas de calibration empirique). Un candidat est une hypothèse avec son contexte.
3. **Passer d'une séquence concrète à un Play est un travail d'abstraction.** Au début, on stocke la séquence et son snapshot comme preuve, et le concepteur abstrait au moment de valider.
4. La simulation dépend de l'étape 2 de l'ordre de construction. Les premières découvertes viennent des parties humaines et du travail manuel.

## 5. Autres décisions du jour

- **Q10 (proposée, tranchée pour la première version) :** Duel en **Bo1**. La decklist existe toujours ; la croyance se fonde sur la decklist **sans sideboard** (univers des cartes possibles dans les zones cachées). Le Bo3 est repoussé mais reste prévu ; la partie persistante du snapshot (Q12) ne sert qu'à ce moment-là. *À confirmer : que contient « la decklist » (deck principal, légende, runes, champs de bataille) ?*
- **Q7 (proposée) :** le détail se construit **à la revue, si le joueur le demande**, ou dans une **analyse de renforcement de l'IA** pour régler ses paramètres. Pas de passe automatique. Point à garder en tête : comment le joueur repère-t-il ses moments (liste des décisions, marque manuelle) ?
- **Q8 (proposée) :** le moteur teste hasard, information cachée et erreur adverse par rejeu ; Raulnet tranche « terme manquant » (cause 4) ou « plan absent » (cause 5) au début ; la cause 5 aboutit à un **Play candidat**. Chaque cas tranché alimente le jeu de non-régression.
- **Q11 (proposée) :** pas de modèle d'apprenant en première version : **« termes déjà vus » + trois niveaux d'affichage à la demande**. Ce profil est une donnée personnelle (voir Q12).
- **Le coach propose, le joueur compare :** il présente un ou plusieurs plans viables du portefeuille avec leur viabilité et les options qui les servent ; le joueur confronte sa propre stratégie, puis descend dans les détails. Aucune déclaration de plan n'est demandée. Le coup réellement joué reçoit sa pertinence (0-10 provisoire) et les plans qu'il sert, sans connaître le plan du joueur.
- **Piste : la légende adverse est publique** (à confirmer avec le règlement). Même au niveau 1, elle donne un a priori sur les plans de l'adversaire (`R(S|O)`), à partir du catalogue de plans de cette légende.

## 6. Question ouverte

**Q22 — Magasin des Plays** : forme du Play (étapes, préconditions, liaison abstraite → cartes du deck, portée), statuts et validation, versions et épinglage, passage « dédié → commun », lien avec les scénarios scripté. Elle prolonge Q16 (forme d'une entrée de Playbook).

## 7. Relecture du 2026-11-01 (Raulnet)

**Vérifications au règlement, les deux positives :**
- *La légende adverse est publique* : la zone des légendes est listée parmi les zones publiques (355.10.a.1 ; 107.4, 174). L'a priori de niveau 1 sur les plans adverses à partir du catalogue de la légende est donc fondé.
- *Que contient la decklist* : règle 103 : une **Légende championne** (103.2), un **deck principal d'au moins 40 cartes** dont le **champion choisi** (103.3), un **deck de 12 runes** (103.4), les **champs de bataille** que le mode impose (103.5). En Bo1, l'univers des cartes possibles dans les zones cachées est le deck principal et le deck de runes.

**Validé en bloc :**
1. **Les trois objets et le cycle de vie** (§2, §3) : Play avec portée commune ou dédiée, Playbook par deck qui référence des Plays épinglés par version, Magasin des Plays côté plugin ; découvert → candidat → validé → intégré, ou écarté ; l'IA propose, le concepteur valide ; un Play commun s'appuie sur des préconditions génériques, jamais sur des cartes communes.
2. **Les trois chemins de découverte et leurs quatre garde-fous** (§4) : le marqueur en partie ne calcule rien ; la simulation hors partie ne voit que la croyance ; un candidat est une hypothèse avec son contexte ; l'abstraction séquence → Play est humaine au début.
3. **Les décisions du jour** (§5) : Q10 (Bo1, decklist = règle 103), Q7, Q8, Q11, « le coach propose, le joueur compare », légende adverse publique.

**Q22 fermée** : la forme d'un Play est le **schéma accumulé par les fiches** : étapes et préconditions ; **réservations** par étape (`04-2-2`) ; **liens** d'exclusion et d'habilitation (Q30) ; **horizon** en tours (Q6) ; **ligne normale**, **tours clés** et **réponses classées** propre / gênée / punitive (`06-4-4`, `08-6-4`) ; condition d'abandon ; portée, statut, version. Sa forme concrète (JSON, validation à la compilation contre les cases d'information, `variables.md` règle 3) est un travail de **guideline**, plus une question d'étude.
