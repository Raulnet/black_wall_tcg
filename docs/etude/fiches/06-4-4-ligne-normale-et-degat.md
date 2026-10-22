# Ligne normale, déviation forcée, dégât au plan — fiche d'étude

| | |
|---|---|
| **Concept** | Ligne normale ; déviation forcée ; dégât au plan `PD(a)` |
| **Source** | Unité `06`, §4.4 p. 37-39 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) ; reprise en `11` §9.10 |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : ligne normale = donnée d'un plan ; dégât au plan = classe qualitative en partie, contrefactuel en analyse** |

## 1. L'idée

L'inférence n'a de valeur que **ancrée au plan adverse**. La **ligne normale** est la séquence propre qu'un deck préfère s'il n'est pas forcé de répondre. La **déviation forcée** est la réponse imposée par la pression : elle règle le problème immédiat mais éloigne l'adversaire de sa ligne. Le **dégât au plan** est la différence, du point de vue de l'adversaire, entre la valeur de sa ligne normale et celle de la ligne où on l'a forcé. La meilleure pression n'exige pas n'importe quelle réponse : elle exige **la mauvaise réponse pour son plan**, souvent en attaquant le tour où le deck voulait se développer. Test du livre : qu'aurait-il fait si mon coup n'avait pas existé ?

## 2. La question qu'il pose pour le moteur

Où vit la « ligne normale » d'un deck ? Comment mesure-t-on un dégât au plan sans coder en dur la ligne de base ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : dérivée |
| Portée | plugin (propre aux decks) |
| Nature | décision (valeur d'une option de pression) et interprétation (revue) |
| Moment | partie (approximation) et revue (contrefactuel) |
| Échelle | classe qualitative en partie ; écart de valeur en analyse |
| Coach | niveau 2 : « ton coup a forcé sa réponse hors de sa ligne » |
| Dépendances | 4.3, 4.5 ; chapitre 5 (pression) ; chapitre 9 ; Playbook (Plays) |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. La **ligne normale** est un **champ d'un plan ou d'un Play** du catalogue (séquence propre, avec ses **tours clés**), pour nos plans comme pour les lignes adverses.
2. **Dégât au plan** : en **partie**, une **classe qualitative** (nul / léger / fort) selon que la réponse forcée consomme les ressources du tour clé de la ligne normale ; en **analyse**, le **contrefactuel** (deux simulations, avec et sans notre coup, évaluées avec le modèle de valeur de l'adversaire).
3. Pour nos propres plans, la viabilité **« endommagé »** (§3.7) correspond à un dégât au plan subi. Une réaction adverse qui sort de la ligne prévue est un signal de déviation forcée.
4. La valeur adverse `V_adv` suppose un **modèle adverse** : un deck connu ou un a priori de légende ; il fait partie du **contexte d'évaluation**.

**Pourquoi :**
- Évite de coder la ligne de base dans le code : elle est de la donnée.
- Le contrefactuel est cher (deux simulations) et dépend du modèle adverse ; il convient à la revue, pas à la partie (3.4).
- Fait le lien entre le chapitre 4 et notre portefeuille de plans.

**Alternatives considérées :**
- *PD chiffré en partie* : refusée (coût, pas de calibration).
- *Ligne normale déduite automatiquement de la decklist* : écartée en première version ; la ligne est rédigée avec le Play.

**Ce qui ferait changer la décision :** si la classe qualitative ne distingue pas les cas dans les scénarios de référence.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| ligne normale | donnée d'un plan ou d'un Play |
| tour clé | étape d'une ligne dont la perte coûte le plus |
| dégât au plan (classe) | dérivée ; contrefactuel en analyse |
| déviation forcée (événement) | réponse hors ligne normale causée par une action |

## 6. Ce que ça change au modèle

- **Confirme :** portefeuille de plans, viabilité « endommagé », chaque état conserve la cause (événement N).
- **Précise Q16 :** un Play porte une ligne normale et des tours clés.
- **Lien chapitre 5 :** la pression et le dégât au plan se recoupent ; à relire au chapitre 5.

## 7. Suites

- Dictionnaire : « Ligne normale », « Déviation forcée », « Dégât au plan » : compléter la colonne moteur.
- À tester sur : scénarios scriptés (même pression, adversaire qui suit ou quitte sa ligne) ; cas d'Utrecht.
