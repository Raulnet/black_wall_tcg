# Task 206 — Les coûts offerts hors de la carte jouée

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°5 de la 201 : aujourd'hui, **l'offre de jeu est une liste de formes
de la carte jouée seule** — son coût imprimé, ses coûts alternatifs imprimés (`[Flow]`, `[Legion]`, `[Hidden]`), ses
`[Repeat]` à une instance. Quatre textes sur deux Sets demandent que l'offre vienne **d'ailleurs** : d'une autre carte
(un lieu), d'une condition du tour (Jhin), de plusieurs instances d'un même mot-clef (Curtain Call), d'une passive du
Board qui accorde un mot-clef à une carte en MAIN (Syndra). Règles du plan inchangées ; **tout ce qui change la forme du
geste de jeu a une remontée d'écran** (`plateau.md#une-seconde-forme-du-geste-de-jeu`, 193) — zéro ligne de JS ici.

## Le fait

| Carte | Set / rang | Refus | Laissé par | D'où vient l'offre |
|---|---|---|---|---|
| Dragon Roost (`ven-157-166`) | VEN 157 | `unsupported_ability: additional_cost:applies_to_other` | 201 (écart n°5) | un battlefield, pour TOUT joueur, et le paiement impose la Location |
| Jhin, Meticulous Killer ×2 (`unl-089`, `unl-089a`) | UNL 89 | `unsupported_ability: static:cost_gated` | 193 (écart n°2) | une condition du tour (« *spent [4] or more to play a spell* ») ouvre un coût alternatif |
| Curtain Call (`unl-182-219`) | UNL 182 | `unsupported_ability: additional_cost:repeat:instances` | 191 (écart n°4) | trois `[Repeat]` à coûts distincts, combinables, un mode par exécution |
| Syndra, Transcendent (`unl-146-219`) | UNL 146 | `unsupported_keyword: grant_keyword:repeat` | 191 (écart n°5) | une passive du Board accorde `[Repeat] [2][Chaos]` à vos sorts en main |

> **Dragon Roost** — *Any player may pay [A][A] as an additional cost to play a Dragon. If they do, they play it to this
> battlefield.*
>
> **Jhin, Meticulous Killer** — *[Vision] / If you've spent [4] or more to play a spell this turn, you may play me for
> [Mind].*
>
> **Curtain Call** — *[Repeat] — [1] / [A] / [1][A] (You may pay each additional cost to repeat this spell's effect.) /
> Choose one you haven't already chosen — Draw 1. / Deal 2 to a unit at a battlefield. / Deal 3 to a unit at a base. /
> Give a unit at a battlefield -4 [M] this turn.*
>
> **Syndra, Transcendent** — *While I'm in a showdown, your spells have [Repeat] [2][Chaos].*

## Les pièces

1. **L'offre cesse d'être une liste de formes de la carte seule** — `RiftboundPlayableCards` compose pour une carte en
   main : ses formes imprimées + les formes **accordées** par le Board (une passive qui porte sur « *your spells* » /
   « *a Dragon* ») + les formes **ouvertes** par un fait du tour. Une forme a une **provenance** (la carte, un objet du
   Board, le registre) ; l'identifiant `play:` la porte ; `PlayCard::begin()` la reconnaît et la vérifie à l'étape 2
   (356.2.b.1 « *or another card* » — un coût additionnel offert par une autre carte se déclare à l'étape 2). **Un
   champ de l'item, donc un schéma d'état** et son ADR.
2. **Dragon Roost** — le coût additionnel OPTIONNEL d'un lieu, pour tout joueur (190.6 : « *any player* » est écrit), et
   sa conséquence : le paiement **impose la Location** (355.2.b — la Location se choisit à l'étape 2, ici elle est
   forcée). Un `[Dragon]` est un tag (`$tags`).
3. **Jhin** — un coût alternatif depuis la MAIN pour la même instance (366.2.a), ouvert par le fait « *spent [4] or more
   to play a spell this turn* » : le registre du tour porte-t-il le **total payé** par sort (356.5) ? Relever ; sinon
   c'est un `EventFact` de plus sous le même schéma. L'offre liste deux formes pour la même instance (`play:` ×2) : la
   **remontée d'écran** de la 193 s'applique telle quelle.
4. **Curtain Call** — trois instances de `[Repeat]` (820.1.c.2, 820.3) : l'offre en **combinaisons** (chaque
   sous-ensemble payable : 7 formes), et **un mode par exécution** (355.3 : « *Choose one you haven't already chosen* »
   — chaque répétition choisit un mode non encore pris). `[Repeat]` à une instance existe (le compte de répétitions) ;
   généraliser à N instances à coûts distincts.
5. **Syndra** — un mot-clef **accordé par une passive du Board à une carte en main** (366.2.a, 308.1 « *While I'm in a
   showdown* ») : la grammaire perd « *[2][Chaos]* » (le coût du `[Repeat]` accordé — à capturer dans `grant_keyword`),
   et l'offre lit les passives du Board (la pièce 1) avant de lister les formes. Puis les combinaisons de Curtain Call
   servent (un sort qui a déjà un `[Repeat]` imprimé en gagne un second).

## Ce qui existe (fichiers)

- `RiftboundPlayableCards`, `PlayCard::begin()`, `AlternatePlayCost` (Flow 198, Legion 179, TrashPermission 202),
  `permittedCostOf()` (202 : une permission du Board ouvre une origine — la même idée, pour une FORME) ;
- `[Repeat]` à une instance (820), le compte de répétitions, les modes (355.3) ;
- `CostGatedInstruction` (198, 201 `$guard`), le registre du tour, `ability_activated` ;
- `SourceIsInShowdown` (201), `grant_keyword` (la grammaire), `PrintedOnlyKeyword` (201) ;
- `Battlefield`, la Location choisie à l'étape 2 (355.2.b), `#le-carton-dun-lieu` (201) ;
- `plateau.md#une-seconde-forme-du-geste-de-jeu` (193) ; la table des versions d'état.

## Tranches

- **T1 — la provenance d'une forme** : `RiftboundPlayableCards` compose, l'item la porte, **le schéma et son ADR**, les
  tests du mécanisme (une forme accordée apparaît, disparaît avec sa source, se vérifie à l'étape 2).
- **T2 — Dragon Roost et Jhin** : le coût additionnel d'un lieu avec la Location imposée ; le coût alternatif sous
  condition du tour (l'`EventFact` de total payé si le registre ne l'a pas) ; leurs tests.
- **T3 — Curtain Call et Syndra** : N `[Repeat]` en combinaisons et le mode par exécution ; le `[Repeat]` accordé avec
  son coût capturé ; leurs tests (Syndra en showdown : un sort à `[Repeat]` imprimé liste 3 formes).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — les listes Jhin et Syndra ;
  Dragon Roost dans les listes Dragon) ; Lux / Garen identique ; 0 gel ; **le nombre de formes offertes par geste** avant
  / après (une offre qui explose en combinaisons est une mesure à publier).
- **T5 — la documentation**, `plateau.md` (chaque nouvelle forme à l'écran), playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (VEN −1, UNL −4). **Un schéma d'état** (la provenance d'une forme sur l'item ; l'`EventFact` de total payé s'il
manque) et son ADR. Aucun ⚖️ connu ; **un point à nommer** : l'offre en combinaisons de Curtain Call avec Syndra en
showdown (4 instances → 15 formes) — si ça pèse sur le CPU, c'est une mesure, pas un seuil.
