# ADR 0158 — Le CPU refuse par défaut, s'il le peut, une action au résultat négatif

**Date** : 2026-10-15
**Statut** : acceptée
**Décideur** : Raulnet (pendant la task-231, en tranchant le ⚖️ n°2 de la task-232)
**Task** : `docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md`

## Contexte

Le ⚖️ n°2 de la task-232 demandait ce que le CPU répond au « *you may draw 1* » de Seraphine ; la réponse de Raulnet
(« *il peut accepter sauf si ça déclenche un burnout* », puis « *il décline* » sur le deck vide sans recycleur) est un cas
d'une règle plus générale, qu'il a ensuite énoncée pour toutes les réponses optionnelles du CPU.

## Décision

Par défaut, s'il le peut, le CPU refuse une action qui donne un résultat négatif.

## Conséquences

- Une réponse optionnelle (« *you may* », un coût additionnel optionnel, un Replacement optionnel) dont le résultat est
  négatif **par les règles** — un point donné à l'adversaire (Burn Out, 432), une carte perdue sans contrepartie — est
  déclinée par toute politique CPU, sans qu'une politique dédiée ait à le dire : c'est le défaut.
- « S'il le peut » : seulement là où les règles offrent le refus ; un effet obligatoire s'applique, et la doctrine ne crée
  aucun refus que la carte n'écrit pas.
- « Négatif » est un FAIT de la règle, lisible sans pondération ; ce qui demande de peser une ressource contre un effet
  reste ce qu'ADR 0065 en fait — un produit du plan et des simulations — et les aveux (`declines_optional_costs`, 383.3.a)
  restent des aveux : refuser parce qu'on ne sait pas peser n'est pas refuser parce que le résultat est négatif.
- Le journal le dit : `decided_by` porte la politique qui a répondu, et `alternatives` montre que l'acceptation était
  offerte — un refus par doctrine se mesure comme tout autre.

## Corps

Raulnet, 2026-10-15, mot pour mot : « *Par défaut si il le peut le CPU doit refuser une action qui donne un résultat
négatif.* »

Et son premier cas, tranché un instant plus tôt sur Seraphine (task-232, ⚖️ n°2) : « *il peut accepter sauf si ça
déclenche un burnout et qu'il peut jouer une carte qui recycle* » ; sur le deck vide sans carte qui recycle : « *il
décline* ». D'où la politique : accepter, sauf si la pioche ferait un Burn Out (414.4.b, 432).

**Origine** : conversation du 2026-10-15 (cadrage des ⚖️ de la task-232, commit `8da0d9ed`), consignée ici le jour même.
