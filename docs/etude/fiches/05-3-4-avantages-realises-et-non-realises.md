# Avantages réalisés et non réalisés — fiche d'étude

| | |
|---|---|
| **Concept** | Avantage réalisé (déjà dans l'état) contre non réalisé (demande encore du temps, des runes, des actions) ; « avantage effectif = réalisé + non réalisé pondéré » (heuristique, pas calcul en partie) ; scénario Master Yi, Sabotage et choix d'avant-Showdown |
| **Source** | Unité `05`, §3.4 p. 29-30 — [`05-chapter-3-resource-conversion.md`](../../books/mathematics-of-winning-positions/document/sections/05-chapter-3-resource-conversion.md) |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : chaque avantage porte une classe de réalisation (réalisé / non réalisé) et, s'il n'est pas réalisé, une classe de convertibilité (sûre / probable / fragile / hors horloge) ; affichage en deux colonnes, jamais une somme ; le test de réalisation d'une pression est « change-t-elle déjà les décisions adverses ? »** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Tous les avantages ne sont pas encore entrés dans la partie. Un avantage **réalisé** est déjà converti dans l'état : un point marqué, une ligne refusée, un échange rentable, un champ que l'adversaire doit répondre. Un avantage **non réalisé** demande encore du temps, des runes, des actions ou une séquence : des cartes pas encore jouables, de la Might de réserve qui n'a pas atteint un champ, une inévitabilité pas encore décisive. On ne compare pas des avantages par leur taille visible mais par **la fiabilité, la vitesse et le coût** de leur réalisation ; on déprécie ce qui est lent, vulnérable à une perturbation ou incompatible avec l'horloge du score ; on valorise ce dont la conversion est fiable et alignée sur la ligne normale du deck. Finir avec des cartes et des runes inutilisées peut révéler une mauvaise gestion : de la valeur a été accumulée quand il fallait la convertir ; à l'inverse une menace modeste est déjà de la pression réalisée si elle force l'adversaire à dépenser le tour de développement dont son deck avait besoin. Le scénario Yi : avant le Showdown, jouer Sabotage pour **retirer** la réponse adverse, ou entrer au combat pour **la lui faire dépenser** ; le coût d'une ligne inclut les cartes dépensées, préservées, les runes recyclées, l'information révélée, les réponses induites et la texture du combat suivant.

## 2. La question qu'il pose pour le moteur

Utile au coach pour expliquer un « bon coup sans gain visible » ? Comment pondérer le non réalisé sans probabilités ? Quand une pression est-elle « réalisée » ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | réalisé : public (lectures) ou dérivé (réduction de `D` adverse) ; non réalisé : main du joueur, plage (inféré), horloge (public) |
| Portée | **plugin** (ce qui se convertit et comment) ; la distinction est générique |
| Nature | interprétation surtout (revue, explication) ; calcul pour la classe de convertibilité (filtre) |
| Moment | partie (classes) et revue (deux colonnes, contrefactuel) |
| Échelle | classes ; jamais une somme pondérée |
| Coach | niveau 1 : « tu as fini avec trois cartes convertibles » ; niveau 2 : « ta menace était déjà réalisée : elle lui a coûté son tour de développement » |
| Dépendances | `05-3-1` (cartes actives / latentes / mortes), `07-5-2` (pression), `06-4-4` (dégât au plan), `07-5-3` (`N(s)`), `08-6-1` (inévitabilité), `09-7-2` (communication des ressources), Q21, Q27, Q29 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Deux classes pour tout avantage.** *Réalisé* : il est dans l'état (une lecture le porte : point, échange fait) ou il **change déjà les décisions adverses** (son espace `D` est réduit, `07-5-2`, ou sa ligne normale déviée, `06-4-4`). *Non réalisé* : il porte une **classe de convertibilité** sur trois critères : le **délai** (tours jusqu'à la conversion, comparé à l'horloge `N(s)` et à la règle de fin de temps, Q29), la **fiabilité** (dépend-il d'une réponse adverse dans la plage, d'une pioche, d'une précondition fragile ?), le **coût** (vecteur). Quatre classes : *sûre / probable / fragile / hors horloge*. *Hors horloge* rejoint la carte *morte* de `05-3-1`.
2. **Aucune somme.** L'« avantage effectif » du livre est une heuristique de revue ; chez nous c'est un **affichage en deux colonnes** (réalisé / non réalisé avec sa classe), jamais un nombre. Le livre dit lui-même que ce n'est pas un calcul en partie.
3. **Le test de réalisation d'une pression ne crée aucun terme** : il réutilise la réduction de `D` adverse et le dégât au plan. Une menace « modeste » est réalisée dès qu'elle a coûté à l'adversaire le tour que son Play demandait (tours clés de sa ligne normale).
4. **Fin de partie : « ressources non converties » est un signal de revue lu avec l'objectif.** Nombre de cartes *actives* ou *probables* restées en main à la fin, séparé des *mortes* et *hors horloge* ; c'est une mauvaise gestion seulement si l'horloge permettait la conversion et qu'un Play la demandait. Alimente la classe d'erreur *conversion* (`10-8-4`), aucune classe nouvelle. Le coach de niveau 1 ne montre jamais un « avantage de cartes » brut, seulement convertible contre non convertible (l'illusion des stocks, `05-3-3`).
5. **Le scénario Yi est un cas de communication des ressources** (`09-7-2`, exactement : ressource adverse **induite** contre ressource **retirée**, recyclage induit lu par Q27) : rien de nouveau, il entre dans les scénarios scriptés (Q21) comme décision **d'avant-Showdown**. Une vérification de règle en découle (§7).

**Pourquoi :**
- Les classes de convertibilité donnent au coach le vocabulaire du « bon coup sans gain visible » sans inventer un chiffre.
- Lier la réalisation d'une pression aux termes existants évite un double comptage avec `07-5-2`.
- Lire la fin de partie avec l'objectif évite d'accuser un deck de contrôle d'avoir gardé ses réponses.

**Alternatives considérées :**
- *Pondération probabiliste du non réalisé* : refusée (calibration).
- *Ignorer le non réalisé* : refusé, l'inévitabilité (`08-6-1`) est par nature non réalisée.
- *Une classe d'erreur « non-conversion » distincte* : refusée, c'est la classe *conversion* déjà posée.

**Ce qui ferait changer la décision :** si « fragile » absorbe presque tout en pratique, la scinder selon ce dont dépend la conversion (réponse adverse, pioche, précondition) ; si les classes ne recoupent pas le contrefactuel de revue.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| classe de réalisation d'un avantage (réalisé / non réalisé) | dérivée | condition |
| convertibilité (sûre / probable / fragile / hors horloge) | dérivée (délai contre `N(s)`, fiabilité contre la plage, coût) | condition |
| délai de conversion en tours | dérivée | condition |
| ressources non converties en fin de partie (convertibles / non convertibles) | dérivée (revue) | — ; signal de revue |

## 6. Ce que ça change au modèle

- **Confirme :** `05-3-1`, `07-5-2`, `06-4-4`, `08-6-1`, `09-7-2`, `10-8-4` (classe *conversion*).
- **Précise :** convertibilité en classes ; test de réalisation d'une pression ; lecture de la fin de partie.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (classe de convertibilité), Q21 (scénario Yi), Q27, Q29 (consommateur de l'horloge), Q13.

## 7. Suites

- Dictionnaire : « Realized / Unrealized advantage » : colonne *Moteur* complétée ; « Convertibilité » (terme du projet).
- Variables : quatre lignes reportées.
- À tester sur : le scénario Yi (avant-Showdown) ; une fin de partie du corpus avec des cartes en main.
- **Vérification à faire dans le règlement et le moteur** : le livre affirme qu'un sort ne peut pas être joué pendant le Showdown lui-même (seules les Réactions et les taps y entrent, 338.1.a ; `ShowdownActionKind` depuis la 178-E2). À confirmer avant d'écrire le scénario.
- Fiches liées : `05-3-1`, `05-3-3`, `09-7-2`, `08-6-1`.
