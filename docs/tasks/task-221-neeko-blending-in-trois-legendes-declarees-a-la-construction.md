# Task 221 — Neeko, Blending In : trois légendes déclarées à la construction

**Cadrée le 2026-10-10, NON PLANIFIÉE** — décision Raulnet du 2026-10-10 : « *On peut refuser Neeko pour le moment, on
crée une task dédiée* ». `Neeko, Blending In` (rad-167-167) garde son refus nommé `unsupported_ability` ·
`static:condition:unresolved` ([214, écart n°5](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) ;
le ⚖️ y était tranché d'avance « *le format de liste ne change pas ici* ») et sort du reliquat de Radiance
([220](task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md)). Elle est la seule carte de RAD au
vocabulaire connu à rester refusée après le reliquat, et c'est voulu : **elle ne demande pas une mécanique de jeu, elle
demande que le FORMAT DES LISTES DE DECKS et l'import changent**, ce qu'aucune task de mécanique n'a le droit de faire
en passant. Numérotation **RUP5**.

> **Neeko, Blending In** — *(Neutral cards can go in decks of any Domain.) / If Neeko is in your deck, choose 3
> different legends in addition to your starting legend. (Different means none match names.) / When you play me, choose
> one of those legends and add it to your Legend Zone while I'm on the board.*

## Les règles (103.1, 103.2, 107.4, 107.4.d, 107.4.d.1, 107.4.d.2)

```
103.1.     Cards in a player's deck or rules of a Game Mode may indicate additional choices to be made while building
           the deck. Example: A unit reads in part "If [Name] is in your deck, choose 3 different legends in addition
           to your starting legend." …
107.4.d.1. Some effects may add a legend card or token to the Legend Zone. These legends are not Champion Legends.
107.4.d.2. Non-Champion legends may be removed from the Legend Zone. They cannot exist in any zone other than the
           Legend Zone or Banishment.
```

La 103.1 est écrite **pour cette carte** (son exemple la cite) : le choix est fait **à la construction**, pas en partie.
Les trois légendes ne sont ni dans le Main Deck ni dans le Rune Deck ; elles sont « *in addition to your starting
legend* » — une **quatrième section** d'une liste, à côté de `Legend:`, `Champion:`, `MainDeck:` (et du Rune Deck).

## Ce que la task demande — et ce qu'elle touche hors du moteur

1. **Le format des listes** (`Resources/Decks/*.txt`, `RiftboundImportDecksCommand`, `DeckCard::$section` — une chaîne
   opaque côté Core dont le plugin possède la liste fermée) : une section de plus, à nommer (⚖️ : `Legends:`,
   `ExtraLegends:`, `ChosenLegends:` — le nom est une décision Raulnet), valide seulement si la liste porte Neeko (103.1 :
   « *If Neeko is in your deck* ») et exactement trois noms de légendes différents (« *none match names* »). L'import
   est idempotent et rejoué à chaque `make db` : une section inconnue d'une ancienne liste doit être refusée, pas
   ignorée.
2. **L'analyse de deck** (`DeckAnalyseInterface`, les 27 KPI, `app:deck:baseline`) : trois légendes de plus dans une
   liste ne sont PAS des cartes du deck — relire ce que chaque KPI compte par section, et le dire dans
   `limits.md#mecaniques-ecartees` si une mesure les écarte. La ligne de base suivie (`resources/deck-baseline/`) ne
   doit pas bouger pour une liste qui n'a pas Neeko.
3. **Le Setup Process et le siège** : les trois légendes déclarées voyagent avec le siège (`game_session_seats` lit un
   deck ; le snapshot est autonome et ne relit pas le deck — `.agent/database.md`) donc elles entrent dans l'ÉTAT au
   setup : un schéma d'état (les légendes déclarées sur le siège, hors de toute zone tant que Neeko n'est pas jouée).
4. **La statique** « *If Neeko is in your deck, choose 3 …* » : le CardAst la lit comme une condition statique non
   résolue — elle n'est pas une capacité de jeu, c'est une **règle de construction** ; la grammaire doit la classer
   ainsi (un nœud `deck_building` ou un refus nommé différemment), pour que le compilateur n'ait rien à en faire.
5. **La déclenchée** « *When you play me, choose one of those legends and add it to your Legend Zone while I'm on the
   board* » : un choix parmi les trois déclarées (une question de carte hors de toute zone visible), l'ajout à la
   Legend Zone (107.4.d.1 — la zone existe : `Player::$legendZone`), la durée `WhileSourceOnBoard` (existe,
   `EffectDuration`) qui retire la légende quand Neeko quitte le Board — vers le Bannissement (107.4.d.2 : nulle part
   ailleurs). Puis tout ce qu'une seconde légende en Legend Zone fait : ses capacités de légende s'appliquent (une
   légende non-Champion — relire 107.4 pour ce qu'elle peut et ne peut pas).
6. **L'écran** : la liste de decks affichée, la création de session, la Legend Zone à deux cartes — des remontées à
   consigner dans `plateau.md`, pas de JS ici.

## ⚖️ à poser à Raulnet AVANT de la lancer

- le nom de la section dans les listes ;
- si les listes de référence (`Resources/Decks/`) gagnent une liste avec Neeko (aucune n'en porte), pour qu'une partie
  CPU la joue ;
- si la task se découpe (format + import + analyse d'abord, moteur ensuite) — deux tasks sont probables.

## Sortie attendue

−1 texte RAD (1 impression), le dernier au vocabulaire connu. Un schéma d'état (les légendes déclarées sur le siège), un
ADR (la décision du format), CardAst +1 (la règle de construction classée). À planifier après la 217 ou quand Raulnet
le décide.
