# Task 217 — accompagner la révision RUP5 : les règles nouvelles et les textes changés, par famille

**Cadrée le 2026-10-10** par la [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md), qui a installé la
révision 2026-10-09 du règlement sans changer une ligne de comportement (Lux / Garen identique graine par graine) et
**déclaré** Deploy, Disarm et Show Off sans les interpréter. Squelette : la section 5 de
[`docs/rules-impact-2026-10-09.md`](../rules-impact-2026-10-09.md), relu sur la **table de correspondance** de la 216
([`#correspondance`](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance)) et non sur les blocs du
diff — ce qui ramène les « 499 ajoutées » du diff à **120 règles réellement nouvelles** (les autres sont des numéros
décalés) et les textes changés que le code cite à **20 qui changent un comportement** sur 68 relus
([216 `#textes-changes`](task-216-le-reglement-rup5-renumerotation-et-import.md#textes-changes)).

**Cette task est un CADRE, pas une tranche de code** : chaque ligne ci-dessous devient une task (ou une tranche d'une
task) à tarifer par `riftbound:effects:coverage` et `app:mechanics:backlog` au moment de la lancer, ou s'écarte
nommément. Ordre de Raulnet (2026-10-09) : **Deploy, Disarm, Show Off d'abord, une task par mot-clef** — c'est ce qui
fait entrer Radiance — puis le reste.

## Le fait (main après la 216)

- RAD **22 · 79 · 76** ; les cinq Sets publiés à 0 refusée ; `make keywords-discover` : 0 terme inconnu.
- Les 38 impressions RAD qui attendaient le règlement : **20** refusent désormais par leur mot-clef
  (`unsupported_keyword:deploy` ×11, `:disarm` ×8, `:grant_keyword:disarm` ×1), **8** par un autre refus nommé qu'ouvre
  la déclaration (`grant_keyword:action` ×2 — « *your gear with [Deploy] have [Action]* » —, `filter.hasKeywordIds`
  ×3, `unparsed_context:kill` ×1, `unsupported_ability:unresolved` ×2 pour Show Off), **10** inchangées (les quatre
  porteurs du jeton Bomb, `create_token:destination:battlefield:non_unit` ×6 ; `The Empyrean`, `Kai'Sa, Rebel` rad-063,
  `Disposal Expert`, `Overloaded Traveler`) — relevé complet au dossier de la 216 (`#rup5-mots-clefs`).

## Les tranches — les trois mots-clefs d'abord

| Tranche | Règles | Ce qu'elle porte | Cartes |
|---|---|---|---|
| <a id="t1-deploy"></a>**T1 — Deploy** (une task) | 830, 187.12, 323.6 (« *unless an effect would indicate otherwise* »), 459.1 | la pose d'un gear à **n'importe quel** Battlefield (830.1.b.1), le gear Deploy qui n'est pas rappelé au Cleanup (830.1.b.3), « *When an opponent holds here, kill this* », le **jeton Bomb** (`[Deploy]` + `[Deathknell]`) | 11 refusées `unsupported_keyword:deploy`, Jarvan IV ×2 (`grant_keyword:action`), Command: Attack, Exemplar of Demacia ×2, et les 6 porteurs de Bomb |
| <a id="t2-disarm"></a>**T2 — Disarm** (une task) | 831 | une Attack Trigger « *give an enemy unit here -X [M] this turn* », X omis = 1, **une** déclenchée sur la somme des Disarm (831.1.d.1, 831.2), le grant « *Your Mechs have [Disarm]* » | 8 `unsupported_keyword:disarm`, `Clanging Sentry` (`grant_keyword:disarm`) |
| <a id="t3-show-off"></a>**T3 — Show Off** (une task) | 832, 355.7 (« *picks* » n'est pas ciblé) | un choix de finalisation (832.1.c.2) qui révèle de la main et/ou **désigne** sans cibler sur le Board, lu par des instructions liées au moment de la finalisation (832.1.d.1) | Primordial Roar, Rousing Display, The Empyrean |

## Les textes changés que le code cite — chaque « change » de la 216, une tranche

| Ancre | Règles | Ce qui change | Le code à relire |
|---|---|---|---|
| <a id="t3-focus"></a>`#t3-focus` | 466.2 (ex-464.2), 464.2.d disparue, 466.2.c.1.a/b | l'Attacker ne « *gagne* » plus le Focus à l'ouverture d'un Combat ; un Showdown déjà en cours garde son Focus | `CombatProcess` (le Focus à l'Attacker), `PriorityAndFocus` |
| <a id="t4-nouveaux-choix"></a>`#t4-nouveaux-choix` | 751–753 (751.1 disparue), 753.2, 753.3 | refaire de nouveaux choix, c'est **tous** les refaire (même identiques) ; faute de choix légaux, l'instruction est **niée** ; les restrictions de l'item s'appliquent aux nouveaux choix | `Mystic Reversal` et ses tests |
| <a id="ignoree-ou-niee"></a>`#ignoree-ou-niee` | 359.3.e.6, 359.3.e.11, 359.3.e.14.a/b, 423.4, 445.2, 158.2 | « *ignored* » se scinde : **ignorée** (cible illégale, information indisponible) / **niée** (tout autre empêchement) ; une instruction liée suit une précédente exécutée **ou niée** | `EffectExecutor` (les instructions liées), la défausse impossible, le paiement refusé |
| <a id="la-couche-copie"></a>`#la-couche-copie` | 479.1 (nouvelle couche n°1), 479.1.b–d, 478.1 (dépendance au niveau de l'objet) | la copie précède les traits ; les traits copiables s'étendent (Effect Text, Might, Might Bonus…) ; un jeton copie ses traits de création | `LayersResolver`, `CopyOf`, `CopyInstruction` |
| <a id="cibler-un-item-finalise"></a>`#cibler-un-item-finalise` | 355.9.a, 355.9.a.2 | seul un sort ou une capacité **finalisé** se cible sur la Chain | `TargetRequirement`, le contre (426) |
| <a id="un-sous-ensemble-legal"></a>`#un-sous-ensemble-legal` | 355.11.b, 355.11.b.1 | le contrôleur **doit** choisir un sous-ensemble **légal** des cibles d'origine | `Fox-Fire`, la reprise de 355.11.b |
| <a id="scorer-nest-pas-gagner"></a>`#scorer-nest-pas-gagner` | 470.1 (ex-468.1), 470.2–470.3, 383.4.d.2.b | le Scoring est distinct du gain de points ; une capacité de Hold part sur le Hold seul | `ReplacedProcedure::ScoreFromConquerOrHold`, les déclenchements de Hold |
| <a id="reaction-le-tour-suivant"></a>`#reaction-le-tour-suivant` | 811.6, 811.1.d.3/.3.a | une carte cachée ne gagne `[Reaction]` que le tour **suivant** celui où elle a été cachée | `RiftboundHiddenCards`, l'offre de jouer depuis facedown |

## Les autres règles nouvelles — à tarifer ou à écarter nommément

120 numéros portent un texte qui n'existait pas en 2026-07-16 ; hors des trois mots-clefs (36) et des lignes ci-dessus :

| Famille | Règles nouvelles |
|---|---|
| Deck et zones | 103.1 (le mode de jeu peut changer le deck), 103.2.b.5, 108.4.d |
| Cartes et unités | 133.3.a, 135.2.b.5.b, 135.2.b.7, 143.2.a, 143.2.a.1, 143.5–143.5.b |
| Contrôle et Battlefields | 190.3.a.2, 191.1, 191.5.a.2 |
| Process of Play | 355.10.g, 355.17–355.17.b, 356.4.c.2, 356.4.g, 358.3.b, 359.3.e.2.a |
| Capacités | 370.1.c.1, 378.1–378.2, 381.1–381.3, 383.2.c.3–.b, 383.4.g.2, 386–386.3.a (nouvelle famille), 388.4 |
| Game Actions | 418.8, 420.3.b.1–.2, 420.5, 433.1.b, 434.1.d, 435.1.h–.2, 440.3.b–c, 443.1.b, 445.1.b, **446 Copy** (une action nouvelle, hors de la plage que `DictionaryRulebookAnchorTest` vérifie), 479.4.f |
| Modes et règles additionnelles | 491.8.b, 718.6–718.6.a, 727.1.c.1.b, 742.1, 805.1, 808.1.c.2, 821.1.c.2.a–b, 827.1.c.5 |

## Ce qui reste du côté de l'écran (remontée, jamais dans une task de moteur)

Les étiquettes de règle que le JS écrit en dur gardent la révision 2026-07-16 — remontée consignée dans
`src/Plugin/Riftbound/.agent/plateau.md#les-etiquettes-de-regle-en-dur` ; les cinq assertions e2e ont été corrigées par la 216.

## Sortie attendue

Une task par tranche T1 → T3 lancée dans cet ordre ; les huit ancres « textes changés » tarifées et ouvertes ou
écartées nommément ; la table des règles nouvelles cochée ligne à ligne. **Aucun ⚖️ n'est tranché ici** : chaque
tranche porte les siens au moment où elle se cadre.
