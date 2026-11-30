# ADR 0469 — Quatre réponses de Raulnet sur la partie nulle One Piece, et une action qui remet le compte des tours passés à zéro

**Date** : 2026-11-30
**Statut** : acceptée — complète l'ADR 0463
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.36.1-une-action-qui-remet-le-compte-des-tours-passes-a-zero-une-reponse-a-un-effet-compte.md`

## Contexte

La E5/4.36 a livré la partie nulle après six tours passés de suite (ADR 0462, 0463) et rendu quatre questions, l'option A de chacune écrite. Les soixante-dix parties du protocole finissent désormais par trois nulles, dont deux au tour 6. Rejouée, Teach contre Koala graine 1 montre pourquoi : la politique `not_for_nothing:kind` tire un genre d'action à chances égales, « finir la phase principale » est un genre à lui seul, et le seul geste de la partie est une DON!! donnée au tour 5, qui ne compte pas (ADR 0463, point 1).

## Décision

Raulnet, le 2026-11-30, question par question :

1. **Une cause sans règle du règlement** : « A » — `EndCause::IdleTurns->rule()` rend `ADR 0462` ; `CitesRule::rule()` reste une chaîne.
2. **Ce que l'ADR 0463 ne nomme pas** : « B » — une réponse à une demande d'effet compte. Précisé ensuite, « B » : **toute** réponse à une demande d'effet compte pour le siège dont c'est le tour — accepter un « you may », le refuser, choisir l'ordre entre deux effets. Un effet qui s'ouvre sans que le joueur l'ait choisi, la défausse imposée par un sixième Personnage, un `[Déclenchement]` ou un `[Contre]` dans le tour adverse ne comptent pas.
3. **Les trois nulles du protocole** : « ne peut-on pas avoir une action pour reset le compteur ? » — puis, sur la forme proposée, « oui c'est ça » :
   - **une action remet le compte des tours passés à zéro** ; elle ne change rien d'autre à la partie ; c'est un fait enregistré, un quatrième geste qui compte ;
   - **elle n'est offerte que quand le compte a commencé** (au moins un tour passé), au siège dont c'est le tour, en phase principale ;
   - **le CPU la prend d'office** quand son siège est à la limite.
4. **Un état 1.0 relu** : « A » — `lastGestureTurn = tour − 1`, le compte à zéro, le tour en cours encore ouvert.

Le point 1 de l'ADR 0463 (une DON!! donnée ne compte pas) tient : Raulnet l'a relu sur cette partie et a demandé l'action plutôt que de le reprendre.

## Conséquences

- Les questions 1 et 4 ne changent rien au code de la 4.36.
- La fiche E5/4.36.1 écrit la question 2 (une réponse à un effet compte), l'action du point 3 et la décision du CPU, et rejoue la mesure des soixante-dix parties : plus aucune nulle n'y est attendue, la fin de `base_power` revient.
- Avec cette action, deux joueurs présents peuvent faire durer une partie sans que cette règle la borne : elle ne finit plus que les parties où plus personne ne se manifeste.
- Le bouton de l'action et le compte montré sont une fiche d'écran de E6, à cadrer après la 4.36.1.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
