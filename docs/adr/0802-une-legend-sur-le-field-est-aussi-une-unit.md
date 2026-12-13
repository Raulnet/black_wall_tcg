# ADR 0802 — Une Legend sur le field est aussi une Unit

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question reposée le 2026-12-13) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

L'ADR 0777 lisait le déclencheur de Goro Takemura: Vengeful Bodyguard sur le type imprimé. Fable a reposé la question avec la FAQ Q170 de MaxTac Suppression Team ; Raulnet a répondu par la règle.

## Décision

Une Legend jouée au field par `{Go Solo}` est à la fois une Legend et une Unit (règle 4.2.1) pour tout texte de carte : MaxTac Suppression Team la bloque, et son blocage déclenche « When a friendly Unit uses {Blocker} » de Goro Takemura: Vengeful Bodyguard.

## Conséquences

- Remplace l'ADR 0777.
- Le moteur applique déjà MaxTac (FAQ A170) ; il lit encore le type imprimé pour entendre un déclencheur écrit en clair : une fiche de correction est cadrée (E8/2.23.9), qui dresse l'inventaire de tous les endroits où « Unit » se lit du type imprimé.

## Corps

La question posée par Fable :

> « Doute 37 à reprendre — une Legend en {Go Solo} est-elle « a Unit » pour un texte de carte ? Tu as répondu « non, c'est une Legend » pour Goro Takemura: Vengeful Bodyguard (« When a friendly Unit uses {Blocker}, you may discard 1. If you do, draw 1. »). La FAQ ne parle pas de ce cas, mais une entrée voisine va dans l'autre sens. MaxTac Suppression Team : « Rival Units can't attack the turn they're played. » FAQ Q170 : « If I played a Legend with {Go Solo}, can it declare an attack if my rival has a MaxTac Suppression Team? — No. » Ici une Legend en {Go Solo} est bien traitée comme une « Rival Unit » (le moteur l'applique déjà pour MaxTac). Et FAQ Q13 : « When a Legend uses {Go Solo} is it still a Legend? — Yes. » Pour le déclencheur de Goro, que fait-on ? »

La réponse de Raulnet :

> « Après verification de la FAQ "Go solo" permet de jouer une legend comme une unit, donc la legend au moment de sont play est considérer comme une unit donc la carte maxTac bloque bien une legend »

puis, à la question « cela vaut-il aussi pour Goro Takemura: Vengeful Bodyguard […] quand c'est une Legend en {Go Solo}, déjà sur le field, qui bloque ? » :

> « Oui, voir regle 4.2.1 »

La règle citée : « 4.2 A card can be multiple types simultaneously. » ; « 4.2.1 Legends on the field are both Units and Legends. »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
