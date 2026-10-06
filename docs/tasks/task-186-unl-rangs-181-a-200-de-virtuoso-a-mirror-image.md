# Task 186 — UNL, rangs 181 à 200 : de Virtuoso à Mirror Image

**Cadrée le 2026-10-06 (plan 29, huitième task)**, part au merge de la 185. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS. `Green Father` (195 / 233), relevé ici par la 171, est entré par la 179.

Cette task est **celle des cartes Signature et des Legends** : six Signatures et trois Legends,
dont deux font d'une Reflection une copie (la 181 l'aura écrite — ⚖️ n°1 de la 181 en A — et elles
peuvent déjà être entrées : le relevé d'entrée le dira).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Virtuoso (×3, dont 226 et 226★) | 181 | Legend | `unsupported_node` | `conditional:existence:zone:banishment` | — |
| Curtain Call | 182 | sort Signature | `unsupported_ability` | `additional_cost:repeat:instances` | — |
| Death from Below | 186 | sort Signature | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | — |
| Wuju Master (×3, dont 231 et 231★) | 191 | Legend | `unsupported_ability` | `static:level:target:each` | — |
| Alpha Strike | 192 | sort Signature | `unsupported_field` | `deal_damage.distribution` | — |
| Daisy! | 196 | unité Signature | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` | Best Of Ivern Rqutrecht |
| Moonfall | 198 | sort Signature | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Deceiver (×3, dont 235 et 235★) | 199 | Legend | `unsupported_node` | `optional:discard:suspends` | Leblanc Tempo Primer |
| Mirror Image | 200 | sort Signature | `unsupported_node` | `create_token:undescribed_might:Reflection` | Leblanc Tempo Primer |

Neuf textes, quinze impressions.

## 1. Virtuoso — « *When you play a spell, if you spent [4] or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and draw 1.* » (174.7, 419.4.a, 427, 412)

Un déclencheur de Legend sur le jeu d'un sort avec condition sur l'Energy dépensée **pour ce sort**
(Jhin, 182), un Banish optionnel du sort **en résolution** (419.4.a : la déclenchée part quand le jeu
est accompli par la résolution — le sort est encore sur la Chain ou déjà au Trash ? à relire contre
la 390.3.a « then banish it »), et une condition sur **le compte des cartes bannies par cette
source** (`banishedBy`, 170 : le compte existe dans l'état). Le retour « each in its trash » : un
`PlaceInZone` (129) sur une population du Bannissement. Jamais joué par une liste.

## 2. Curtain Call — « *[Repeat] — [1] / [A] / [1][A]. Choose one you haven't already chosen — Draw 1. / Deal 2 to a unit at a battlefield. / Deal 3 to a unit at a base. / Give a unit at a battlefield -4 [M] this turn.* » (820.1.c.2, 820.3, 820.2.a, 355.3)

**Trois instances de `[Repeat]`** à coûts distincts, chacune payable séparément (820.1.c.2, 820.3 :
une exécution de plus par instance payée), et des modes dont le choix est **contraint par les choix
précédents** du même sort (« you haven't already chosen » — l'aveu `modeRestriction: unrecorded`,
355.3, l'idiom « par répétition » que `docs/CARDAST.md` nomme). Le `[Repeat]` existe pour une
instance (42) ; les modes existent (148). Écrire N instances et la restriction par exécution.

## 3. Death from Below — « *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash for [A].* » (355.9.b, 359.3.f.4, 366.1, 349)

Un Kill, puis une condition sur la **Might que la cible avait** (relue avant le Kill — le modèle du
`mightBound` relu à la résolution, 101, mais sur une unité désormais au Trash : la Might se note
avant), et un **jeu depuis le Trash pour un coût alternatif** (`AlternatePlayCost`, 179) **offert en
résolution** du sort lui-même — la frame parquée (ADR 0070, 161) joue une carte depuis le Trash, la
carte étant ce sort même, déjà au Trash au moment où l'offre se fait (390.3.a). Jamais joué par une
liste.

## 4. Wuju Master — « *[Level 6][>] Your units have +1 [M]. [Level 11][>] Your units enter ready.* » (174.6, 824, 369.3)

Deux Dependent Abilities de Level sur une Legend : une passive de Might **collective**
(`FriendlyGrant` sous prédicat d'XP — la 180 l'écrit pour « I have » ; « your units have » est la
population amie) et un Replacement d'entrée **collectif** (369.3, sur toute unité amie qui entre,
sous Level — la 179 l'écrit pour la source seule). Jamais joué par une liste ; le relevé d'entrée
dira ce que la 180 a fait entrer.

## 5. Alpha Strike — « *Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields. Then for each unit this kills, do this: Gain 1 XP.* » (355.14, 355.14.a-h, 417, 387.1.a, 715.3)

**Le Split** (355.14) : chaque unité choisie est une cible (a), choisies à la finalisation (b), au
plus autant que de dégâts (c), la répartition décidée **à la résolution** (e), au moins 1 par cible
(f, g), et si la Might a baissé entre-temps le contrôleur retire des cibles (h, h.1 — la règle cite
cette carte). Puis un Reflexive Trigger **N fois** (387.1.a : « do this » par unité tuée). La
`DamageSource` d'une unité existe (121) ; le Split est neuf : une question de répartition à la
résolution (un arrêt), et une question de cibles à la finalisation. Jamais joué par une liste.

**⚖️ n°1 — la répartition.** A : une question en résolution (« combien à chacune ») avec une
politique CPU qui tue le plus d'unités possible dans l'ordre des cibles (ADR 0065 : le mécanisme ici,
la politique nommée), schéma pour l'arrêt ; B : refus nommé `deal_damage.distribution`, le Split
confié à une task à part avec les autres Splits du corpus (relever lesquels — VEN en a). **A — tranché par
Raulnet le 2026-10-07.** Le relevé compte trois autres Splits : `Volibear, Furious` ×2 (OGN, **déjà
exécutable** — relever d'abord comment le moteur le fait aujourd'hui, et le faire passer par le même
code) et `Scorched Earth` (RAD, partiel, à ne pas toucher).

## 6. Daisy! — « *I enter ready. Reduce my cost by [1] for each of the following tags among your units — Bird, Cat, Dog, and Poro. When I attack while your units have all 4 tags, [Stun] an enemy unit here.* » (369.3, 356.4.b, 383.4.b)

Une remise **dérivée de la couverture de tags** (le compte de Friendship, 180, comme montant de
`CostModifier`) et un déclencheur d'attaque conditionné par la couverture complète (Ivern, 185). Une
liste.

## 7. Moonfall — « *Choose a battlefield where you have units. You may move up to one enemy unit to that battlefield. Then give enemy units there -2 [M] this turn.* » (355.5, 355.13, 420.2.a)

Une cible de lieu **restreinte** (« where you have units », l'aveu 355.5 — la contrainte de lieu de
Smoke and Mirrors, 182), un Move optionnel d'au plus une unité vers ce lieu (355.13 : zéro possible),
puis un modificateur collectif sur le lieu. Jamais joué par une liste.

## 8. Deceiver — « *When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary].* » (174.7, 383.4.c, 383.4.d, 187.6, 477.1.b, 184.1)

Un coût optionnel composite en résolution (**discard + exhaust** de la Legend — `ResolutionCost`,
117, sait le oui / non ; la défausse en coût de résolution, qui **suspend** pour choisir la carte,
manque : `optional:discard:suspends`), puis une Reflection copie **d'une autre unité du lieu**
(choisie — une cible en résolution) avec `[Temporary]` accordé. La copie : 181. Une liste.

## 9. Mirror Image — « *Choose a unit. Play a ready Reflection unit token to your base. It becomes a copy of that unit. Give it [Temporary].* » (187.6, 477.1.b, 184.1, 816)

La copie de la 181, sur une cible quelconque (amie ou ennemie), en base. Une liste. Si la 181 l'a
fait entrer, le constater.

## Ce qui existe (fichiers)

- la copie (`copyOf`, 181), `CreateToken`, `[Temporary]` ;
- `[Repeat]` (42, 171), les modes (148), `modeRestriction` (CardAst 2.153) ;
- `AlternatePlayCost` (179), la frame parquée (ADR 0070), `banishedBy` (170), `PlaceInZone` (129) ;
- le Level générique (180), `FriendlyGrant`, le Replacement d'entrée (179) ;
- `DamageSource` (121), `ResolutionCost` (117), la couverture de tags (180) ;
- `energy_spent` au registre (131), la contrainte de lieu d'une cible (182).

## Tranches

- **T1 — les Legends** : Wuju Master (n°4), Virtuoso (n°1), Deceiver (n°8).
- **T2 — les Signatures** : Mirror Image (n°9), Daisy! (n°6), Moonfall (n°7), Death from Below
  (n°3), Curtain Call (n°2).
- **T3 — le Split** : Alpha Strike (n°5, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Leblanc Tempo Primer` / Garen
  (Deceiver, Mirror Image), `Best Of Ivern Rqutrecht` / Garen (Daisy!) ; les sept autres textes ne
  sont dans aucune liste : une partie scénarisée par carte ; 0 gel ; chaque déplacement **expliqué
  par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 187 — il doit ne plus contenir que des battlefields et le reliquat.

## Sortie attendue

−9 textes UNL (15 impressions). Schéma possible (l'arrêt du Split) — un numéro, un ADR.
