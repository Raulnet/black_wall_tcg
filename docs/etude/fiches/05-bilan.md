# Bilan du chapitre 3 (unité 05, conversion de ressources)

*Établi le 2026-10-31 — brouillon Claude, à valider par Raulnet. Quatre fiches : `05-3-1-ressources-comme-potentiel`, `05-3-2-moteur-de-conversion`, `05-3-3-efficacite-stocks-et-flux`, `05-3-4-avantages-realises-et-non-realises`. Décisions **proposées, en attente de validation**.*

## Ce que le chapitre établit

Une ressource ne vaut que par les états qu'elle rend atteignables ; un deck est un **moteur de conversion** ; ce qui compte est l'**efficacité** de la conversion, et les **flux** plutôt que les stocks ; un avantage n'est pas encore un avantage tant qu'il n'est pas **réalisé**.

## Ce que ça confirme

- Le vecteur de coût (`06-4-7`, `09-7-2`), la dominance (`08-6-2`), les rappels formels (`11-9-5`).
- La communication des ressources (`09-7-2`) : le scénario Yi en est un cas.
- La classe d'erreur *conversion* (`10-8-4`) et l'inévitabilité (`08-6-1`).
- La dérivation des chaînes et du playbook : le moteur de conversion est déjà une donnée du dépôt.

## Ce que ça change

1. **Les dimensions de ressources sont celles du coût**, déclarées par le plugin ; le Core n'en connaît que la liste nommée.
2. **Valeur marginale d'une carte en partie = classe** (active / latente / morte), dérivée des Plays viables et de l'horloge ; en revue, contrefactuel.
3. **La conversion n'est pas un terme de l'évaluateur** ; le développement est une progression de plan.
4. **Les flux deviennent des lectures dérivées de l'historique** (revenu de runes, cartes et points par tour), en classes ; la liste des termes se range en stocks, flux, système.
5. **Convertibilité en classes** (sûre / probable / fragile / hors horloge), deux colonnes, jamais une somme.
6. **Nommé** : le look-ahead à un pas ne voit pas un gain de flux ; c'est la première continuation en classes à livrer.

## Ce que ça contredit

Rien dans les décisions posées.

## Nouvelles questions ouvertes

- **Q42 — tranchée (2026-10-31, Raulnet)** : un tour par défaut (début de mon dernier tour → début de celui-ci) ; quand un Play actif déclare ses tours clés, le flux se lit aussi entre ces jalons ; deux classes côte à côte, jamais une moyenne. Voir `05-3-3` §8.

## Vérifications à faire

- Règlement et moteur : un sort ne se joue pas pendant le Showdown (338.1.a ; `ShowdownActionKind`) ; condition du scénario Yi.
- Code : l'index par deck expose-t-il les **usages** d'une carte de façon à classer une carte en main (active / latente / morte) sans simulation ?
- Code : l'historique du Snapshot de l'IA permet-il de lire un stock à un état antérieur d'un tour (fenêtre de flux) ?

## Suite

Les chapitres 1 à 3 sont étudiés ; les trois bilans rejoignent les chapitres 5 à 9 dans la relecture par Raulnet (trente-cinq fiches « proposée, en attente »). Puis réécriture unique du document de réflexion du Project (`ia-coach-reflexion.md`).
