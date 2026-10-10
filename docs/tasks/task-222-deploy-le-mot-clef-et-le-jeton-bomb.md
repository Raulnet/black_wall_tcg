# Task 222 — Deploy : le mot-clef, et le jeton Bomb

**Cadrée le 2026-10-10**, la première des trois tasks de mot-clef que la
[217](task-217-accompagner-rup5.md#t1-deploy) a annoncées (Deploy, puis Disarm, puis Show Off — « *une par mot-clef, dans
cet ordre* », [210 `#attend-le-reglement`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement)).
Part au merge de la 220 (`main` `ff0a7070` : 258 / 1070 / 39, **RAD 25 · 113 · 39**, les cinq Sets publiés à 0 refusée ;
le reliquat du plan 32 est clos — [bilan](task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md)).
Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."`). Règles inchangées : code générique (écrit pour X — le
mot-clef est écrit UNE fois, par sa règle, jamais par carte), relevé d'entrée refait au lancement, **une carte entre
entière ou pas du tout** (194 : « *faire entrer trois textes sur quatre n'est pas une option* ») et une carte qui n'entre pas
garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS (les remontées d'écran dans
`plateau.md`), `riftbound:playbook:derive` rejoué en T5.

**Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au `KeywordDictionary.json` (1.2, `deploy`, 830) et le jeton au
`TagDictionary.json` (1.1, `Bomb`, 187.12) ; `make keywords-discover` rend 0 terme inconnu. Le compilateur refuse par le
nom du mot-clef (`unsupported_keyword:deploy`) ou par ce que sa déclaration a ouvert (`grant_keyword:action`,
`filter.hasKeywordIds`, `create_token:destination:battlefield:non_unit`). Cette task écrit la mécanique.

## La règle (830, 830.1.b, 830.1.b.1-3, 830.2, 830.3, 187.12)

```
830.1.   Deploy is a Passive Ability and a Triggered Ability keyword.
830.1.a. Deploy is present on Gear.
830.1.b. Deploy is short for "This may be played or created to any battlefield," "Play or create this only to a
         battlefield," "If this is not a unit, it is not recalled in cleanups," and "When an opponent holds here, kill this."
830.1.b.1. Deploy grants permission for Gear to be played to any Battlefield, including enemy occupied and open battlefields.
830.1.b.2. Gear with Deploy can be Moved by appropriate effects.
830.1.b.3. Non-Unit Gear with Deploy are not recalled from Battlefields in step 5 of a Cleanup.
830.2.   Multiple instances of Deploy are redundant.
830.3.   Deploy, and whether or not a card has Deploy, is a characteristic of the card and may be checked or referenced
         by other Game Effects.
187.12.  A Bomb gear token is a domainless gear token with "[Deploy]" and "[Deathknell][>] Deal 2 to an enemy unit here
         and kill all other Bombs you control here."
```

**Quatre phrases courtes, et chacune est un site du moteur** :

1. **« *may be played or created to any battlefield* » / « *only to a battlefield* »** (830.1.b.1, 355.2.b, 440.2.b.1) :
   une permission de pose pour un GEAR (`GrantedPermission::PlayToAnyBattlefield` existe depuis la 218 — pour une unité,
   par une entrée retardée ; ici portée par le mot-clef IMPRIMÉ du gear, pour toute pose), ET une interdiction — jamais à
   la Base (l'offre d'un gear Deploy ne propose que des Battlefields, « *including enemy occupied and open* ») ; la même
   paire pour un jeton CRÉÉ (`CreateToken`, `ReplacementSite::TokenCreation` : la destination d'un jeton gear non-unité
   à un Battlefield, le refus `create_token:destination:battlefield:non_unit` — « *play a Bomb gear token to a
   battlefield* » est un **jeu** de jeton, 440.2.b.1 : la destination se CHOISIT).
2. **« *not recalled in cleanups* »** (830.1.b.3, 323.6 « *unless an effect would indicate otherwise* », 459.1 « *without
   deploy* ») : la 220 vient d'élargir le rappel de la 323.6 à tout gear non-unité non attaché à un Battlefield
   (`Cleanup` `#le-gear-qui-cesse-detre-une-unite`, écart n°7 de la 220) — **Deploy en est l'exception écrite dans la
   règle même** (459.1). Lire le mot-clef COURANT (830.3 : une caractéristique, donc à travers les couches — un gear qui
   gagnerait Deploy par un accord y échappe aussi).
3. **« *When an opponent holds here, kill this* »** (471.2, 383.4.d, 190.2.a, 170.11 — la 194.1.a renvoie à « *rule 469. Scoring* », dont le titre porte 470 : un défaut du document, comme 133.7.b) : une déclenchée du gear sur le Hold d'un
   ADVERSAIRE à sa Location (`GameEvent::Held` crie depuis la 209 ; le sujet est « *an opponent* » du contrôleur du gear,
   le lieu « *here* » = la Location du gear) ; un Kill de la source (429), qui fait crier le `[Deathknell]` du jeton Bomb
   (808.1.d).
4. **« *can be Moved by appropriate effects* »** (830.1.b.2) : un gear n'a pas de Standard Move (144 : les unités) mais un
   effet peut le déplacer — `Command: Attack` (« *Move a friendly gear with [Deploy] to a battlefield* »), `The Ball`
   (« *When you play or move this* »). Le `Move` d'un gear vers un Battlefield est à relire (421 : ce que Move accepte).

Et la **caractéristique** (830.3) : « *a gear with [Deploy]* » en filtre (`hasKeywordIds`, le refus de `Command: Attack`
et d'`Exemplar of Demacia`), « *While there's a friendly gear with [Deploy] at my battlefield* » (Overloaded Traveler,
une condition statique de population), « *Your gear with [Deploy] have [Action]* » (Jarvan IV : un accord de mot-clef à
une population en MAIN, 806.4 — la fenêtre de jeu d'un gear en Showdown, `grant_keyword` 211 / Syndra 206).

## Le fait — RELEVÉ (main `ff0a7070` ; à refaire au lancement)

**24 impressions, 17 noms.** Les 15 autres refusées de RAD sont Disarm (10 : Ahri ×2, Mysterious Chronomancer, Clanging
Sentry, Siren of the Shallows, Evelynn ×3, Kai'Sa ×2 dont rad-063 `unresolved`, Disposal Expert `replacement:…`), Show Off
(3 : The Empyrean, Primordial Roar, Rousing Display) et Neeko (221). Aucune n'entre ici.

| Carte | Rang | Type | Refus | Ce que la carte porte EN PLUS du mot-clef |
|---|---|---|---|---|
| Banner of Conquest | 2 | gear | `unsupported_keyword` · `deploy` | « *Friendly units here have [Assault]* » (`FriendlyGrant`, connu) |
| Detonation Amplifier | 17 | gear | `deploy` | « *you may kill another friendly unit or gear to draw 1* » (204.3, connu) ; **« *Friendly [Deathknell] effects here trigger an additional time* »** (808.2 : un déclencheur de plus — à tarifer) |
| Blossoming Dreamroot | 24 | gear | `deploy` | « *When you win a combat here, draw 1* » (le fait « combat gagné » : relever s'il crie) |
| Gravity Field | 62 | gear | `deploy` | **« *Opponents must pay [1][A] to move one or more units to this battlefield* »** (une TAXE sur le Move adverse — à tarifer) ; `[Deathknell] Draw 1` (connu) |
| Pillaged Armory | 73 | gear | `deploy` | « *When you play this or when you conquer here, [Buff] a friendly unit* » (connu) |
| Portable Portal | 87 | gear | `deploy` | « *you may pay [Body] to ready a unit here* » (208, connu) ; « *Friendly units here have [Ganking]* » (connu) |
| The Good Stuff | 106 | gear | `deploy` | « *discard 1, then draw 3* » ; « *When you hold here, return this to its owner's hand* » (Hold du contrôleur, connu) |
| Concert Poster | 116 | gear | `deploy` | « *you may pay [1] to play a 1 [M] Recruit unit token to your base* » (208 + 187.1, connu) |
| Dockside Lock-Up | 136 | gear | `deploy` | « *banish a unit here* » ; « *When you hold here, kill this to play the banished card, ignoring its cost* » (`playableFromBanishmentBy` 212 / 220, un coût en résolution 204.3) |
| The Ball | 146 | gear | `deploy` | « *[Ganking] (While this is a unit …)* » (le type posé de la 220 : Ganking ne vaut que si The Ball EST une unité) ; « *When you play or move this, choose one* » (355.3, connu — le Move d'un gear, n°4) |
| Demacian Standard | 156 | gear | `deploy` | « *When one or more friendly units attack here, give one of them +2 [M]* » (Attack Trigger, connu) ; « *When you hold here, you may return this* » (connu) |
| Jarvan IV, Martial Paragon ×2 | 91, 91★ | unité Champion | `unsupported_keyword` · `grant_keyword:action` | **« *Your gear with [Deploy] have [Action]* »** (806.4, un mot-clef accordé à des cartes en MAIN) ; « *When I conquer, if there is a friendly gear with [Deploy] here, channel 1 rune exhausted* » (connu + filtre) |
| Exemplar of Demacia ×2 | 155, 176 | légende | `unsupported_trigger` · `filter.hasKeywordIds` | « *When you play a gear with [Deploy], you may exhaust me and pay [A] to move a friendly unit to that battlefield* » (un filtre par mot-clef sur le fait ; « *that battlefield* » = la Location du gear joué ; un coût en résolution 204.3) |
| Overloaded Traveler | 72 | unité | `unsupported_ability` · `static:condition:unresolved` | « *While there's a friendly gear with [Deploy] at my battlefield, I have +1 [M]* » (une population filtrée par mot-clef, 479.3) |
| Command: Attack | 33 | sort | `unsupported_node` · `choice:mode:0:targeting_effect:move:filter:hasKeywordIds` | mode 1 : « *Move a friendly gear with [Deploy] to a battlefield* » (n°4) ; mode 2 connu |
| Amateur Demolitionist | 1 | unité | `unsupported_node` · `create_token:destination:battlefield:non_unit` | « *play a Bomb gear token to a battlefield* » (n°1, le jeton) |
| Ziggs, Short-Fused ×2 | 23, 23★ | unité Champion | `create_token:destination:battlefield:non_unit` | le jeton ; « *Abilities of friendly gear deal 1 Bonus Damage* » (713 — relever si c'est lu) |
| Satchel Charge | 96 | sort | `create_token:destination:battlefield:non_unit` | « *Move a friendly unit, then play a Bomb gear token to a battlefield* » |
| Hexplosives Expert ×2 | 141, 169 | légende | `create_token:destination:battlefield:non_unit` | « *[1][A], [exhaust]: Play a Bomb gear token to a battlefield* » |
| Hexplosive Minefield | 142 | sort | `unparsed_context` · `kill` | **« *Kill any number of friendly Bomb tokens. At end of turn, play that many Bomb tokens to a single battlefield* »** (un compte noté — 218 —, une retardée de fin de tour qui JOUE N jetons à un seul lieu) |

Aucune liste de référence ne joue l'une des 24 (à confirmer au lancement : `grep -il` sur `Resources/Decks/*.txt` et
`tests/js/e2e/scenarios/`) ; les paires CPU sont attendues identiques.

## Le jeton Bomb (187.12, 808, 808.2, 440.2.b.1)

Un gear token sans domaine, `[Deploy]` + `[Deathknell] Deal 2 to an enemy unit here and kill all other Bombs you control
here` : le texte du jeton vit dans `TagDictionary.json` (1.1, « Bomb », 187.12) et doit être compilé UNE fois comme un
objet nommé (le modèle du jeton Recruit, 187.1, `CreateToken`). Son Deathknell : un `deal_damage` à une unité ennemie
**ici** (la Location notée avant la mort, 808.1.d.3) puis un Kill des autres Bombs du contrôleur ici — ce qui fait crier
leurs Deathknell (808.2, chacun séparément, dans l'ordre choisi par le contrôleur 808.2.a). Sept impressions le jouent ;
`Detonation Amplifier` fait crier chaque Deathknell ami ici **une fois de plus** (808.2) — relever ce que le détecteur de
déclencheurs sait répéter, et tarifer ; `Hexplosive Minefield` tue N Bombs puis en joue N à la fin du tour (le compte noté
à la résolution, 218 ; la retardée de fin de tour, 391.2 ; la destination unique choisie).

## Ce qui existe (fichiers)

- `KeywordDictionary.json` (`deploy`, 830, `defined: true`), `TagDictionary.json` (`Bomb`, 187.12) ; le refus par
  mot-clef dans `RiftboundEffectCompiler` (`unsupported_keyword:…`, `hasKeywordIds` ligne du refus) ;
- `GrantedPermission::PlayToAnyBattlefield` (218), `PlayPermissions` (`#trois-origines`), `RiftboundPlayableCards`, les
  destinations offertes d'une pose (`PlayCard`, la question de case `RiftboundPlayCardAction::locationChoice()` 220) ;
- `CreateToken`, `ReplacementSite::TokenCreation`, la destination d'un jeton (compilateur `create_token:destination:…`,
  440.2.b.1) ;
- `Cleanup` (323.6, `#le-gear-qui-cesse-detre-une-unite` 220), `Recall` (`#rien-ne-tombe`), 459.1 ;
- `GameEvent::Held` / `Conquered` (209, 214), `TriggerListener`, le Deathknell (808, `DeathknellTrigger` ou son site —
  `grep -rn "808" Game/Trigger`), la Location notée (808.1.d.3) ;
- `grant_keyword` (211 ; Syndra 206 : un mot-clef accordé à des cartes en MAIN, `GrantedRepeat` — le modèle pour `[Action]`
  sur des gears en main, 806.4), les fenêtres de jeu (`[Action]` : 806, le Showdown) ;
- `FriendlyGrant` (`$superTypes` 215 — à côté : un filtre par mot-clef, 830.3), `Move` (421), `CardInstance::$playableFromBanishmentBy`.

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine ; les listes et scénarios qui portent l'une des 24
  impressions ; ce que le détecteur sait d'un Deathknell répété et du fait « combat gagné ».
- **T1** — **le mot-clef, écrit une fois** : les quatre phrases de la 830.1.b (n°1 à n°4) et la caractéristique (830.3,
  le filtre par mot-clef), sans aucune carte spéciale ; les 11 gears Deploy dont le second texte est connu entrent par
  effet de bord — mesurer après T1 seul.
- **T2** — **le jeton Bomb** : sa compilation, sa création « *to a battlefield* », son Deathknell ; les sept impressions
  qui le jouent (Hexplosive Minefield en dernier : le compte noté et la retardée).
- **T3** — les cartes qui LISENT Deploy : Overloaded Traveler, Command: Attack (le Move d'un gear), Exemplar of Demacia,
  Jarvan IV (`[Action]` accordé en main, 806.4).
- **T4** — les seconds textes à tarifer : Gravity Field (la taxe sur le Move adverse), Detonation Amplifier (le Deathknell
  répété), Blossoming Dreamroot (le combat gagné) — chacun entre, ou garde un refus nommé avec son coût.
- **T5** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; `make db-e2e` ;
  pas de `js-e2e`.
- **T6** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive`, les
  remontées d'écran (la pose d'un gear à un Battlefield, le jeton sur un lieu) dans `plateau.md` ; **le relevé d'entrée
  de la task Disarm** (831 : les 10 impressions, leurs refus, ce qu'elles portent en plus) ; ligne de `database.md` si le
  schéma monte.

## Sortie attendue

−17 textes RAD (24 impressions) : **RAD 25 · 113 · 39 → ~30 · 132 · 15** si tout entre (les sorts Command: Attack, Satchel
Charge, Hexplosive Minefield « avec effet » ; Jarvan, Ziggs, Overloaded Traveler, Amateur Demolitionist et les gears
« sans effet » ; le compte exact dépend de ce que la mesure appelle « avec effet »). Schéma d'état **1.100** probable (le
jeton Bomb n'est qu'un objet nommé — mais une taxe sur le Move ou un Deathknell répété peuvent porter un état : un
numéro si un payload porte du neuf), **ADR 0145**, CardAst **2.187** (le mot-clef lu, le filtre par mot-clef, le jeton
nommé). Aucun ⚖️ : chaque phrase suit la 830 ou la 187.12. Une carte dont un second texte coûte plus que la task reste
refusée nommément, avec son coût, pour une task de suite — jamais entrée à moitié.

## Livrée

**Livrée le 2026-10-10, 18 impressions sur 24 entrent** (15 noms sur 20), les 6 autres gardent un refus nommé avec leur
coût ([`#refusees-222`](#refusees-222)). **Schéma d'état 1.100** (`sourceKeyword: deploy`, la clef de plateau
`ceasedTokens`), [ADR 0145](../adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md) ; **CardAst reste 2.186**
([écart n°1](#ecarts-222)). Le prochain ADR est **0146**, le prochain schéma d'état **1.101**, le prochain CardAst
**2.187**. Aucun ⚖️. Zéro ligne de JS. Numérotation RUP5 partout.

- **T1 — le mot-clef, écrit une fois** (830, 830.1.b, 830.2, 830.3). `TriggeredKeyword::Deploy` (`#deploy`) : la famille de
  sa moitié déclenchée, « *When an opponent holds here, kill this* » synthétisée sur le `held` d'un adversaire au lieu du
  gear (`RiftboundTriggerDetector` `#deploy-synthetise`, `compileKeywordAbility()` : le Kill de la source). Sa moitié
  passive est trois questions au même `KeywordsResolver::has()` : la **pose** — chaque Battlefield, jamais la Base
  (`RiftboundPlayableCards`, `PlayDestinations::forCard()/forToken()`, `PlayCard` `#le-gear-deploye`) —, le **Cleanup** —
  pas de rappel (`Cleanup` `#deploy-reste`, 459.1) —, et la **présence** : un gear non-unité non attaché est à un
  Battlefield sans l'occuper (`Battlefield` `#un-gear-n-occupe-rien` : occupation, contrôle, Contested, Showdown, Combat et
  participants, Ambush ; [écart n°2](#ecarts-222)). Le Move d'un gear par un effet ne conteste rien (452,
  `StandardMove`). La caractéristique (830.3) se lit dans trois populations : la cible (`TargetRequirement::$keyword`,
  `RiftboundTargetView`), l'existence et le compte (`ExistenceConditionShape` `#un-mot-clef-de-la-population`,
  `BoardPopulation`), le sujet d'un déclenchement (`TriggerListener` `#avec-ce-mot-clef`). Mesuré après T1 seul : **7**
  gears entrent par le seul mot-clef ([`#t1-seul`](#t1-seul)).
- **T2 — le jeton Bomb** (187.12, 808, 186.1). Compilé **une fois** depuis la citation de la règle
  (`Resources/Knowledge/RuleTokens.json` → `CardAst/rule-tokens/token:bomb:gear:none.json`, `GenerateCardAstCommand`
  `#les-jetons-du-reglement`) ; créé « *to a battlefield* » par une question de case qui n'offre que les Battlefields
  (`tokenDestination()`, `PlayDestinations::tokenDeploys()`) ; son `[Deathknell]` lit « *here* » à la Location notée par
  la mort (808.1.d.3 : `RiftboundTargetView` `#ici-apres-la-mort`, `EffectExecutor::eachOf()`), et le token tué reste
  trouvable le temps que sa mort se traite (`Boardgame` `#les-tokens-qui-ont-cesse`, [écart n°3](#ecarts-222)). Entrent :
  `Amateur Demolitionist`, `Satchel Charge` (avec effet), `Hexplosives Expert` ×2.
- **T3 — les cartes qui LISENT Deploy** : `Overloaded Traveler` (l'existence au lieu de la source), `Command: Attack` (le
  Move d'un gear ; l'option « *Look at the top 5 … Recycle the rest* » relue comme UNE option, [écart n°4](#ecarts-222)),
  `Exemplar of Demacia` ×2 (le sujet filtré par mot-clef, « *that battlefield* » déjà lu), `Jarvan IV` ×2 (`[Action]`
  accordé en main, 806.4 : `ActionGrantShape` `#un-timing-lu-en-main`, `PermissionGrants` `#action-en-main` ; l'existence
  « *if there is a friendly gear with [Deploy] here* »).
- **T4 — les seconds textes** : `Detonation Amplifier` entre (la grammaire lit « *Friendly [Deathknell] effects here* »,
  l'amplificateur compare le lieu noté de la mort, 808.2) ; `Blossoming Dreamroot` est entré dès T1 (`combat_won` crie) ;
  `Gravity Field` garde son refus nommé ([`#refusees-222`](#refusees-222)).
- **T5 — la mesure** ([`#mesures`](#mesures)) et **T6 — la documentation** (ce dossier, ADR 0145, onze ancres moteur,
  `plateau.md` `#un-gear-deploye-a-lecran`, la ligne 1.100 de `database.md`, [le relevé d'entrée de Disarm](#releve-disarm)).

Les parties scénarisées : `RadianceDeployKeywordTest` (6 — les sept gears compilent et la capacité synthétisée ; l'offre
aux deux Battlefields et jamais à la Base ; posé chez l'adversaire sans l'occuper ni être rappelé ; la Base refusée
830.1.b ; le contrôle perdu par un gear seul et le rappel d'un gear sans Deploy ; le Hold d'un adversaire et pas le sien,
schéma 1.100), `RadianceBombAndDeployReadersTest` (9 — le jeton compilé et ses créateurs ; créé à un Battlefield, sans
Contested ni rappel ; le Deathknell à la Location notée ; la désignation à la Location notée et l'amplificateur ; la clef
`ceasedTokens` ; Exemplar ; Overloaded Traveler ; Command: Attack ; Jarvan).

<a id="refusees-222"></a>
### Les six impressions qui gardent un refus nommé

| Carte | Refus | Ce qui manque, relu | Task |
|---|---|---|---|
| `Demacian Standard` rad-156 | `targeting_effect` · `modifier:filter:no_type` | « *give ONE OF THEM +2 [M]* » sous « *When one or more friendly units attack here* » : la grammaire lie « *them* » à sa propre liaison (`fromAmong` sur elle-même) au lieu du groupe du sujet, et le moteur n'a aucune désignation parmi les objets d'un fait (les Attackers, 466) | suite |
| `Dockside Lock-Up` rad-136 | `unsupported_node` · `cost_gated:kill` | « *When you hold here, kill this to play the banished card, ignoring its cost* » : un Kill de soi en coût de résolution (204.3) et « *the banished card* » laissé en `_unparsedContext` — la carte que CETTE source a bannie (`CardInstance::$banishedBy`, 420.3) | suite |
| `Gravity Field` rad-062 | `unsupported_ability` · `unresolved` | « *Opponents must pay [1][A] to move one or more units to this battlefield* » : une TAXE sur le Move adverse (144.2 + 356 au Standard Move, et le Move par effet d'un adversaire qui ne paie pas), ni grammaire ni moteur | suite |
| `Hexplosive Minefield` rad-142 | `unparsed_context` · `kill` | « *Kill any number of friendly Bomb TOKENS* » (le mot laissé) puis « *At end of turn, play that many Bomb tokens to a single battlefield* » non lu : un compte noté (218) passé à une retardée de fin de tour (391.2) qui crée N jetons à UNE case choisie | suite |
| `Ziggs, Short-Fused` rad-023, rad-023a | `unsupported_ability` · `unresolved` | « *Abilities of friendly gear deal 1 Bonus Damage* » : la 713 ne connaît que « *spells and abilities* » et « *affecting units here* » (`BonusDamageShape`) ; une source « capacité d'un gear ami », Bomb mort compris (808.1.d.3), est une famille neuve | suite |

<a id="ecarts-222"></a>
### Écarts au cadrage, nommés

1. **CardAst reste 2.186, pas 2.187** : aucun champ neuf — `hasKeywordIds`, la portée `here` d'un amplificateur et l'option
   de `choice` existaient ; trois phrases que la grammaire perdait ou découpait sont désormais lues
   (`TargetPhraseParser`, `StaticAbilityParser`, `SequenceEffectParser`).
2. **Un gear à un Battlefield n'occupait rien que la règle ne dise, et le moteur le comptait** : la zone `units` d'un
   Battlefield porte tout ce qui y est (152.1), et ses lectures d'unités ne filtraient rien — sans conséquence tant que les
   seuls gears y étaient attachés (même contrôleur que leur porteur) ou de passage (149.3). Le filtre ne porte que sur le
   gear NON ATTACHÉ, et seulement quand le lecteur de caractéristiques est passé : un gear attaché garde sa lecture
   d'avant (il reçoit encore des dégâts assignés au Combat, un défaut latent hors périmètre).
3. **Un token tué disparaissait avant que sa mort se traite** : la 186.1 le retire du Trash, le détecteur ne le trouvait
   plus, et la résolution levait sur une source introuvable. Il reste trouvable hors de toute zone (`ceasedTokens`,
   schéma 1.100) le temps qu'un fait, une capacité en attente d'ordre ou un item de la Chain le nomme. Effet de bord : un
   token tué satisfait désormais l'objet d'un « *when a friendly unit dies* » lu à la détection — ce que la 808.1.d.3 dit,
   et que le moteur manquait ; la paire Lux / Garen le mesure ([`#cpu-222`](#cpu-222)).
4. **`Command: Attack` était lu comme QUATRE options** : le segmenteur perd les retours à la ligne, et l'option « *Look at
   the top 5 … You may reveal a gear from among them and draw it. Recycle the rest.* » faisait trois modes. Une phrase qui
   lit le vivier de la précédente (« *from among them* », « *the rest* ») la continue (`SequenceEffectParser::readsThePool()`) ;
   le seul autre artefact du corpus qui change est `Petal Pixie` (écart n°6).
5. **Un token synthétique n'était désignable par aucun type** : `RiftboundHandView::describe()` lit les types et la Might
   sur la carte de la base, qu'un token synthétique n'a pas — donc « *kill all other Bombs* » ne trouvait aucun Bomb. La
   correction est **bornée aux jetons que le règlement écrit** (`#un-jeton-du-reglement` : ceux dont l'artefact vit sous
   `CardAst/rule-tokens/`). L'étendre à tous les tokens synthétiques (Mech, Sand Soldier, Shadow Clone, Tentacle) est la
   même règle et un défaut latent nommé, **laissé hors périmètre parce qu'il est mesuré** : la version large déplace le
   scénario e2e `cacher-et-jouer` (Teemo / Zed, graine 17401 — le checkpoint `deux-cartes-cachees` attend une Main Phase
   et trouve un paiement de la 445), ce qu'une task de suite doit re-enregistrer.
6. **`Petal Pixie` (unl-076-219) change de lecture** : « *for each of your units with [Temporary] AT MY BATTLEFIELD* »
   perdait le lieu en silence (le qualificatif suivait le mot-clef) ; le compte est désormais borné à la Location de la
   source. UNL reste à zéro refusée.
7. **Deux comptes du cadrage se relisent** : les 24 impressions sont **20 noms** et non 17 (les vingt lignes du tableau du
   fait) ; et les Disarm sont **11** et non 10 (`Ahri` ×2, `Mysterious Chronomancer`, `Clanging Sentry`, `Siren of the
   Shallows`, `Evelynn` ×3, `Kai'Sa` ×2, `Disposal Expert`) — 24 + 11 + 3 Show Off + `Neeko` = 39.
8. **`Demacian Standard` et `Dockside Lock-Up` ne sont pas « connus »** comme le tableau du fait le disait : leurs seconds
   textes demandent chacun une grammaire et un geste neufs ([`#refusees-222`](#refusees-222)). `Ziggs` : la 713 n'est pas
   lue pour « *abilities of friendly gear* ».
9. **Aucune ligne dans `Game/Decision/`** : la case d'un gear `[Deploy]` ou d'un jeton Bomb est une OFFRE comme une autre
   (`play:{id}:battlefield:{i}`, `location:{rang}:battlefield:{i}`) ; la politique qui prend la première offerte pose au
   Battlefield 0 — un aveu, jamais une stratégie. Aucune liste de `Resources/Decks/*.txt` ni scénario e2e ne porte l'une des
   24 impressions (`grep` vide).
10. **Numéros relus** : la 194.1.a renvoie à « *rule 469. Scoring* » dont le titre porte 470 (défaut du document) ; le Hold
    est la 471.2 ; « 208 » (« *you may pay* ») est la task-208, pas une règle ; relus aussi 149.1, 149.2, 149.3, 152.1,
    170.11.a, 186.1, 187.12, 190.3.a, 190.4, 323.5, 323.6, 323.10, 355.2.b, 383.4.d, 421, 440.2.b.1, 452, 459.1, 806.4,
    808.1.d.3, 808.2, 830.
11. **L'écran** ne compose pas le glissé d'un gear vers un Battlefield, ne distingue pas un gear d'une unité dans une
    garnison et nomme un jeton synthétique par son identité : remontée consignée, `plateau.md` `#un-gear-deploye-a-lecran`.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-222"></a>
### Le relevé d'entrée (main `aa8d2956`)

Couverture 258 / 1 070 / 39 ; RAD 25 · 113 · 39 ; cinq Sets à zéro refusée ; `make ast-report` 26 diagnostics / 4
`_unparsedContext` ; `report-gaps` 35 cas. Les 24 impressions avaient le refus que le tableau du fait leur donne, mot pour
mot. Aucune liste de `Resources/Decks/*.txt` ni scénario de `tests/js/e2e/scenarios/` ne porte l'une d'elles.

<a id="t1-seul"></a>
### Après T1 seul — le mot-clef, sans carte spéciale

| | avant | après T1 |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 258 / 1 070 / 39 | **258 / 1 077 / 32** |
| RAD | 25 · 113 · 39 | **25 · 120 · 32** |
| Entrées | — | `Banner of Conquest`, `Blossoming Dreamroot`, `Concert Poster`, `Pillaged Armory`, `Portable Portal`, `The Good Stuff`, `The Ball` (sans effet) |
| Lux / Garen | 12-18, 21 614, 1 284 | **identique, graine par graine** |

`Demacian Standard`, `Detonation Amplifier`, `Dockside Lock-Up` et `Gravity Field` passaient de `deploy` à leur second texte.

<a id="couverture-222"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 258 / 1 070 / 39 | **260 / 1 086 / 21** |
| RAD | 25 · 113 · 39 | **27 · 129 · 21** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

| Carte | avant | après |
|---|---|---|
| les 8 gears `[Deploy]` (`Banner of Conquest`, `Blossoming Dreamroot`, `Concert Poster`, `Detonation Amplifier`, `Pillaged Armory`, `Portable Portal`, `The Good Stuff`, `The Ball`) | `unsupported_keyword` · `deploy` | sans effet |
| `Amateur Demolitionist`, `Hexplosives Expert` ×2 | `create_token:destination:battlefield:non_unit` | sans effet |
| `Satchel Charge` | `create_token:destination:battlefield:non_unit` | **avec effet** |
| `Command: Attack` | `choice:mode:0:targeting_effect:move:filter:hasKeywordIds` | **avec effet** |
| `Exemplar of Demacia` ×2 | `unsupported_trigger` · `filter.hasKeywordIds` | sans effet |
| `Jarvan IV, Martial Paragon` ×2 | `unsupported_keyword` · `grant_keyword:action` | sans effet |
| `Overloaded Traveler` | `static:condition:unresolved` | sans effet |
| les 6 de [`#refusees-222`](#refusees-222) | leur refus d'entrée | leur second texte |

Les refus de RAD par motif, après : `unsupported_keyword` 9 (`disarm` ×8, `grant_keyword:disarm`), `unsupported_ability`
9 (`unresolved` ×7 — Show Off ×3, `Kai'Sa` rad-063, `Gravity Field`, `Ziggs` ×2 —, `Disposal Expert`, `Neeko`),
`targeting_effect` 1, `unparsed_context` 1, `unsupported_node` 1.

<a id="ast-222"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **26 → 22** diagnostics, `report-unparsed` **4 → 4** nœuds, `report-gaps` **35 → 30** cas. Le diff de
corpus (identifiants de liaison canonisés, schéma ignoré) est **six artefacts** : les cinq visés (rad-017, rad-033,
rad-072, rad-091, rad-091a) et `Petal Pixie` unl-076-219 ([écart n°6](#ecarts-222)). Le jeton Bomb s'écrit à part
(`CardAst/rule-tokens/`, zéro diagnostic), hors du compte des 1 367 artefacts.

<a id="cpu-222"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant (V / D, pas, cartes jouées) | après T1 | après T4 | après (code commité `12ea61b4`) | Graines déplacées |
|---|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | **12-18, 21 614, 1 284** | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul aux trois points** : la sortie entière est identique ligne à ligne hors durée (423,4 s avant, 431,6 s
après T1, 423,4 s après T4, 464,7 s après — les deux derniers tournaient en même temps que `make test` ou `make db-e2e`,
une mesure de durée et non de comportement). **0 gel sur 120 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passage). Le « avant » est pris
dans le worktree de la task, sur `aa8d2956` et avant toute écriture ; il égale la référence de la 220 graine par graine.
Ni le filtre d'occupation ([écart n°2](#ecarts-222)) ni le token gardé après sa mort ([écart n°3](#ecarts-222)) ne
déplacent une graine — c'est la mesure qui le dit, et elle seule : aucune des deux listes ne porte de gear `[Deploy]`. `riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0
refusé.

<a id="gardes-222"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 470 tests, OK** (67 941 assertions) ; 3 notices PHPUnit, les mêmes qu'à la base — +15 tests (6 + 9), et quatre témoins mis à jour : `RiftboundPlayableCardsTest` (deux listes : +7 et +2, les gears `[Deploy]` séparés des sorts ciblés), `RefusalCodeTest` (+1 `IllegalLocation`, 830.1.b), `TextCopiesReadersTest` via `TextCopies::READERS` (`PlayDestinations`, redondant 830.2), `RiftboundPassiveAbilityTest` (`ActionGrantShape` à côté de `QuickDrawGrantShape`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 470 = somme des suites) |
| `make db-e2e` | vert, 22 scénarios montés (`js-e2e` laissé au merge) — après avoir borné l'écart n°5 : la version large déplaçait `cacher-et-jouer` |
| `make keywords-discover` | 35 termes entre crochets, tous déclarés — 0 inconnu |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="releve-disarm"></a>
## Le relevé d'entrée de la task Disarm (831)

Fait sur l'arbre de cette task, après la mesure. **11 impressions, 8 noms** (le cadrage en comptait 10, [écart
n°7](#ecarts-222)). La règle, relue :

```
831.1.b.   Disarm is an Attack Trigger.
831.1.c.3. If X is omitted, it is presumed to be 1.
831.1.d.   Disarm is functionally short for "When I attack, give an enemy unit here -X [M] this turn."
831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using the total
           Disarm Value.
831.2.     … the Disarm Value of all granted Disarm keywords is summed.
831.3.     Disarm, and whether or not a unit has Disarm, is a characteristic of the Unit …
```

| Carte | Impressions | Refus | Ce que la carte porte EN PLUS du mot-clef |
|---|---|---|---|
| `Ahri, Confident` | rad-038-167, rad-sp1-005 | `unsupported_keyword` · `disarm` | « *When you reduce the Might of an enemy unit here by 1 or more, give me +1 [M] this turn* » — un fait « Might réduite » (479.4) qu'aucun émetteur ne crie : à relever |
| `Mysterious Chronomancer` | rad-050-167 | `disarm` | `[Disarm 2]` (X = 2) ; « *When you play me, [Predict 2]* » (437, connu) |
| `Clanging Sentry` | rad-055-167 | `unsupported_keyword` · `grant_keyword:disarm` | « *Your Mechs have [Disarm]* » — l'accord à une population taguée, sommé (831.2), la forme de `FriendlyGrant` |
| `Siren of the Shallows` | rad-097-167 | `disarm` | `[Ganking]` (810, connu) |
| `Evelynn, In Control` | rad-109-167, rad-109a-167, rad-sp3-005 | `disarm` | « *When I hold, if you control a facedown card here, score 1 point* » (471.2, 107.3.c `ControlsAFacedownCard`, connu à relire avec « *here* ») |
| `Kai'Sa, Rebel` | rad-sp4-005 | `disarm` | « *While I'm in a showdown, your spells have [Reaction]* » (813, une passive conditionnée : à relever) |
| `Kai'Sa, Rebel` | rad-063-167 | `unsupported_ability` · `unresolved` | la même carte, dont le rappel se ferme par « *). /* » au lieu de « *.) /* » : la grammaire ne voit pas le rappel — une coquille du corpus à normaliser avant le mot-clef |
| `Disposal Expert` | rad-093-167 | `unsupported_ability` · `replacement:entered_board:condition:unresolved` | « *I enter ready if you control no other units* » (369.3 + une condition d'existence « *no other units* », 740.2) ; `[Disarm 2]` |

**Ce que la task Disarm écrit une fois** : une Attack Trigger synthétisée (831.1.b, la famille de `[Deploy]` et
`[Temporary]`), UNE capacité par unité sur la SOMME des valeurs (831.1.d.1 — à la différence de `has()` qui rend un
booléen : la valeur se lit comme celle de `[Assault]`, `GrantableKeywords::carriesAValue()`), la désignation d'une unité
ennemie « *here* » (au lieu de l'Attaquant) et un `-X [M]` de ce tour ; l'accord `grant_keyword:disarm` à une population
taguée (`Clanging Sentry`). Les seconds textes à tarifer avant de la lancer : le fait « Might réduite » d'`Ahri`, la
passive conditionnée de `Kai'Sa`, la coquille de rad-063 et le remplacement conditionnel de `Disposal Expert`.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#deploy-la-pose`, `#action-accordee-en-main`.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#le-jeton-deploye`, `#le-move-dun-gear`.
- `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md` — `#deploy-au-cleanup`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#deploy-tenu-par-un-adversaire`,
  `#un-mot-clef-sur-le-sujet`, `#un-amplificateur-ici-sur-une-mort`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#un-mot-clef-dans-la-population`, `#ici-apres-la-mort`.
- `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md` — `#le-token-qui-a-cesse`, `#les-jetons-du-reglement`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-gear-deploye-a-lecran` (la pose d'un gear à un Battlefield, le jeton sur
  un lieu, le nom d'un jeton synthétique : remontée d'écran).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.100** de la table des versions.
- `docs/CARDAST.md` — `#les-jetons-du-reglement`.
- [ADR 0145](../adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md) ; `docs/adr/README.md`, `MOTEUR_INDEX.md`,
  `.agent/mesures.md` et `docs/rules-citations.md` régénérés.
