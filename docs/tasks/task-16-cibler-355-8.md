# task-16 — Le producteur de la 355.8, et le handler `kill` derrière lui

> Livrée le 2026-08-15, en deux tranches. `AwaitingKind::Target` avait été nommé par la task-02 et
> laissé sans producteur pendant cinq tranches ; la roadmap le désignait comme l'item au meilleur
> rapport travail/gain, parce que **quatre handlers écrits et testés depuis la task-04**
> (`deal_damage`, `ready`, `exhaust`, `heal`) n'attendaient que lui.

## Ce que la lecture a tranché, avant la première ligne de code

**La 355 est l'étape 2 du Process of Play.** C'est la découverte de la tranche, et elle a décidé de
toute l'architecture :

```
354. 1. Move the card from its current zone to the Chain.       (l'état devient Closed)
355. 2. Make relevant choices.                                  ← les cibles
356. 3. Determine Total Cost.
357. 4. Pay the card's costs.
358. 5. Check legality.
359. 6. Finish finalizing this card…
```

Choisir une cible vient donc **avant** de payer. Ce n'est pas un détail d'ordonnancement : la
356.2.a.2 fait du surcoût de `[Deflect]` un **Mandatory Additional Cost**, c'est-à-dire un coût qui
dépend de la cible qu'on vient de choisir. Poser l'étape après le paiement l'aurait rendu
inexprimable pour toujours, et il aurait fallu défaire la tranche pour l'écrire. `AwaitingKind::
Target` se lit donc avant `Pay` chez les **trois** lecteurs — projection, chemin humain, chemin CPU
— et les trois ont été alignés dans le même commit.

Trois autres lectures ont borné le périmètre :

| Règle | Ce qu'elle dit | Conséquence |
|---|---|---|
| 355.9.a.1 | « *"Unit"… refer to objects on the Board unless specified otherwise* » | on cherche dans les **deux** Bases et à tous les Battlefields |
| 355.10.b | « *"at a battlefield" is a restriction* », pas une seconde cible | `atBattlefield` est un booléen, jamais un choix |
| 355.10.d.2 | une cible unique **reste** une cible | on la pose sans insérer de pas, mais on la pose |

## Tranche 1 — l'étape de choix

### Ce qui a été écrit

| Quoi | Où |
|---|---|
| `TargetRequirement` + `TargetController` — la contrainte, jamais l'instance | `Game/Play/` |
| `EffectStep::$requirement` — l'autre façon de porter une cible (`#deux-cibles`) | `Game/Effect/` |
| `CompiledEffect::targetRequirements()` — clefées par **rang du pas** | `Game/Effect/` |
| `EffectExecutor::execute(…, array $targets)` — le rapprochement à la résolution | `Game/Effect/` |
| `TargetPolicy` + `TargetView` + `OfferedTarget` + `FirstLegalTargetPolicy` | `Game/Decision/Target/` |
| `RiftboundTargetView` — la légalité, corpus compris (`#deflect`, `#untargetable`) | `Service/GameSetup/` |
| `RiftboundTargetChoice` — l'étape 2 elle-même (`#marque`, `#une-reponse`, `#aucune`) | `Service/GameSetup/` |
| `RiftboundTargetActions` — `target:{rang}:{instance}` | `Service/GameSetup/` |
| `RefusalCode::NoLegalTarget` (355.8) | `Game/` |
| `GameSessionTargetTest` — le chemin humain, le CPU, le Deflect, le refus | `tests/Api/` |

### Les trois arbitrages de forme

1. **Une clef de choix par instruction, pas une table écrite d'un coup.** `Void Seeker` inflige
   puis pioche, `Icathian Rain` inflige **six** fois : quand une instruction n'a qu'une cible et la
   suivante plusieurs, il faut pouvoir poser la première sans demander (355.10.d.2) tout en
   demandant la seconde. Une table qui ne s'écrirait qu'à la fin n'a nulle part où garder ce
   premier choix.
2. **Rien ne marque « l'étape 2 est finie »**, et rien n'en a besoin : l'attente se dérive en
   comparant les clefs posées aux instructions de la carte. Ça demande le corpus, et les trois
   lecteurs concernés l'ont déjà. `RiftboundTurnEngine::awaitedSeat()` n'a **pas** changé — le
   siège attendu est le contrôleur de l'item Pending, que la question soit la 355.8 ou la 444.
3. **La contrainte est mesurée, pas prévue.** Les 31 cartes refusées portaient 22 formes de nœud
   `target` ; trois champs couvrent celles qui comptent, et tout le reste est refusé **par sa
   forme** (`determiner:each`, `filter:excludes`, `reference`, `zone:trash`…) plutôt que par son
   effet. Un refus qui nomme le travail qui le ferme vaut mieux qu'un refus qui nomme l'effet.

### Écarté nommément

- **`[Deflect]` (809) écarte la cible** au lieu d'être ignoré. Le mot-clef ne rend pas
  intargetable, il rend **plus cher**, et ce moteur ne sait pas augmenter un Total Cost. Offrir
  moins que la règle est sûr ; jouer une carte au mauvais prix ne l'est pas — et ça ne planterait
  rien. Écarté seulement pour un **adversaire**, ce que la 809.1.c écrit.
- **L'Untargetability (757-758) n'a aucun producteur.** Elle vient de capacités `static`, dont les
  131 sont refusées à la compilation, donc aucun objet de ce moteur ne peut l'être. Un filtre écrit
  ici serait une branche que rien n'atteint — ce que la task-04 a déjà payé une fois.
- **Une capacité déclenchée qui cible refuse la carte entière** (355.5.b). Le contrôle est au
  niveau de la carte *et* de l'écoute, parce qu'il garde deux choses différentes : sans le premier,
  deux unités seraient devenues jouables avec une capacité qui ne partirait jamais.
- **Les cibles multiples** (355.11, 355.13, 355.14 — `up to`, `any number`, `split`), les cibles
  déjà choisies (355.15, `reference`), et les zones autres que le Board (355.9.a).

### Le défaut trouvé en écrivant le test CPU

Quand le choix **achève** le jeu de la carte, le pas rendait l'identifiant de `finish()` —
`play:{id}` — et `session_decisions` aurait porté `action_id = play:…` en face d'`alternatives =
[target:…, target:…]`. Une décision prise **hors** de l'ensemble qu'on lui présentait : aucune
mesure n'aurait pu relire « laquelle a-t-il choisie ». Le pas rend maintenant l'identifiant du
choix et range ce que le jeu a produit dans `detail.played`.

## Tranche 2 — le handler `kill`

La roadmap avait écarté ce handler en écrivant « ce qui le débloque : le producteur de la 355.8, et
rien d'autre ». C'était juste — les cartes qui ordonnent un Kill ciblent — et il arrive donc
exactement là.

**Il n'est pas écrit deux fois**, ce qui était l'autre condition. La 428.1.a donne au Kill deux
causes et un seul geste : le Passif (428.1.a.2, une unité à Lethal Damage que le ménage emporte) et
l'Actif (428.1.a.1, une Kill Instruction d'un texte de carte). `Game/Action/Kill` porte l'unique
implémentation des deux, et le `Cleanup` y passe désormais. Ce que le partage protège est la moitié
qu'on perd sans s'en apercevoir — l'annonce de la 428.1.a.1.b, sans laquelle un Deathknell tué par
un sort ne partirait **jamais**, en silence.

**Une correction de fait** : la task-05 affirmait que « les quinze cartes disent toutes *Kill a unit
at a battlefield* ». Le corpus porte 41 nœuds `kill`, dont des « *kill a gear* », des « *kill an
enemy unit* » sans zone, des `each` et des `all`. Deux cartes s'ouvrent réellement.

## Les chiffres, avant et après

`riftbound:effects:coverage`, corpus entier :

| | avant | tranche 1 | tranche 2 |
|---|---|---|---|
| compilent un effet | 3 | 10 | **12** |
| exécutables sans effet | 35 | 35 | 35 |
| refusées | 1 142 | 1 135 | **1 133** |
| `targeting_effect` | 31 | 13 | 21 |
| `unsupported_effect` | 92 | 92 | **77** |

**`targeting_effect` remonte de 13 à 21 en tranche 2, et c'est un progrès.** Ces huit-là étaient
comptées sous `unsupported_effect: kill`, un motif qui ne disait pas ce qui manquait ; elles portent
maintenant `kill:filter:statComparisons` ou `kill:determiner:each`, c'est-à-dire le travail exact
qui les ouvrira.

### La liste jouable a cessé d'être une fonction du seul corpus

C'est le fait le plus important de la task, et il n'était pas prévu. La 355.8 exige qu'une cible
légale existe pour poser la carte sur la Chain :

| Plateau | Cartes offertes depuis la main |
|---|---|
| vide | **12** |
| une unité à un Battlefield | **15** |

`RiftboundPlayableCardsTest` porte donc **deux** balayages, et leur différence est la mesure. Un
troisième test tient la 355.10.b — une unité à la Base ne satisfait pas « at a battlefield » —, ce
qui fait de cette tranche une **dépendante de la task-06** : sans `Battlefield::$units`, le
producteur n'aurait presque rien ouvert.

### La remesure CPU vs CPU

Même paire, mêmes graines, même script — la ligne « avant » a été reproduite à l'identique sur le
commit précédent, ce qui est ce qui rend la comparaison lisible.

| `Lux` / `Garen` | demi-tours (moy. / σ) | cartes jouées | choix de cible | kills | victoires |
|---|---|---|---|---|---|
| avant | **27,0** / 10,2 | 168 | 0 | 0 | 21 / 9 |
| après | **62,4** / 17,3 | 1 210 | 21 | 107 | 29 / 1 |

**Le retrait explique les trois colonnes.** `Lux Proving Grounds` porte des sorts qui blessent et
qui tuent, `Garen Proving Grounds` non : les unités qui prennent un Battlefield en sont délogées, la
190.4.c en retire le contrôle au ménage suivant, et le Hold cesse de rapporter. Un Conquer n'est
plus définitif — d'où des parties 2,3 fois plus longues — et le camp qui peut défaire un Conquer
adverse gagne presque toujours.

Ça **confirme** la leçon de la task-07 un cran plus loin : une mesure CPU vs CPU est d'abord une
mesure de ce que le corpus laisse jouer. Il faudra une paire dont les deux camps portent du retrait
pour mesurer autre chose. Et rien de ces chiffres ne juge `first_legal_target`, qui vise la première
unité de la liste — y compris une amie.

## Ce que le front doit rendre, nommé et non écrit

Le plateau est en pause, donc rien n'a été dessiné. Le contrat serveur est complet (`awaiting.kind`,
`legalActions` avec `stepIndex`, `instanceId`, `cardId`, `name`, `location`) et `session-highlight.js`
allumera les cibles **sans un cas particulier**, puisqu'il ne compare que des `instanceId`. Trois
choses manquent au thème, détaillées dans `.agent/plateau.md#cibler-au-clic` :

1. une affordance de **cible**, distincte de `[data-playable]` ;
2. de quoi montrer **pour quelle instruction** on vise (`Icathian Rain` en pose six) ;
3. de quoi dire **ce que la cible va subir** — l'action ne le porte pas, délibérément, c'est la
   surimpression de la Chain qui le dit.

À remonter au design **avant** que le plateau ne reprenne : un joueur à qui l'on demande de viser
sans lui montrer quoi est bloqué, là où les manques précédents ne coûtaient que de la lisibilité.

## Le critère de la task-05, à moitié atteint

Il demandait « un Deathknell qui tue une autre Unit enchaîne un second Cleanup ».

- ✅ **la première moitié** : `test_an_active_kill_fires_the_victims_deathknell` déroule la cascade
  complète sur des cartes du corpus — `Vengeance` tue `Watchful Sentry`, la mort est annoncée avant
  le déplacement, le détecteur pose le Deathknell sur la Chain, il traverse la FEPR, et **c'est la
  victime qui pioche** (383.3 : une capacité appartient à sa source, pas à qui l'a provoquée) ;
- ❌ **la seconde** : le second ménage du point fixe de la 322 demanderait un Deathknell dont
  l'effet **tue** à son tour. Aucune carte exécutable du corpus n'en porte — les cinq écoutantes
  piochent, tiennent ou entrent. Ce qui le débloquerait est la 355.5.b, c'est-à-dire un producteur
  pour les choix d'une capacité déclenchée.

## Vérifications

- `make test` — **1 343 tests, 32 211 assertions** ;
- `make stan` muet au niveau 8, `phpstan-baseline.neon` **inchangée** ;
- `make cs-check` propre ;
- le scénario rejouable `a spell kills a unit outright` **tombe** quand on retire la déclaration de
  cible, donc il porte bien quelque chose.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-16"></a>
#### Ce que la 355.8 y a changé — remesuré le 2026-08-15 (task-16)

**Mêmes graines, même chemin, même script** : la ligne « avant » a été reproduite à l'identique sur
le commit d'avant la tranche (27,0 / σ 10,2 / 21-9), ce qui est ce qui rend la comparaison
lisible — deux mesures d'un même outil et non deux outils.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours (min / max / moy. / σ) | fins par points | cartes jouées | choix de cible | résolutions avec kill | victoires |
|---|---|---|---|---|---|---|
| avant (task-07) | 19 / 63 / **27,0** / 10,2 | 30/30 | 168 | 0 | 0 | 21 / 9 |
| après (task-16) | 19 / 78 / **62,4** / 17,3 | 30/30 | **1 210** | 21 | 107 | **29 / 1** |

**Trois chiffres bougent ensemble, et le troisième explique les deux autres.** Les parties durent
2,3 fois plus longtemps, sept fois plus de cartes sont jouées, et le déséquilibre passe de 21-9 à
29-1. La cause est le **retrait** : `Lux Proving Grounds` porte des sorts qui blessent et qui tuent,
`Garen Proving Grounds` non — donc les unités qui prennent un Battlefield en sont désormais
délogées, la 190.4.c en retire le contrôle au ménage suivant (323.6), et le Hold cesse de rapporter.
Un Conquer n'est plus définitif, ce qui rallonge la partie ; et le camp qui peut défaire un Conquer
adverse gagne presque toujours.

**Ce que ça confirme, plutôt que ce que ça découvre** : la task-07 écrivait qu'« une paire dont un
seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté ». La seconde paire avait été
ajoutée pour que les deux camps agissent — elle mesure maintenant qu'un seul camp peut *retirer*, et
la phrase vaut à l'identique un cran plus loin. **Une mesure CPU vs CPU reste d'abord une mesure de
ce que le corpus laisse jouer**, et il faudra une paire dont les deux camps portent du retrait pour
mesurer autre chose.

**Ce que ça ne dit PAS, et qu'il ne faut pas y lire** : rien de ces chiffres ne juge
`first_legal_target`. Elle vise la première unité de la liste, y compris une amie
(`FirstLegalTargetPolicy` `#aveu`), donc les 107 kills et les 21 choix ne mesurent pas une
stratégie — ils mesurent qu'il s'en produit. Comparer deux politiques de cible demandera une
seconde politique, donc un `CardScorer`.

**Ces chiffres ont été REPRODUITS À L'IDENTIQUE le 2026-08-17** (sous-tranche 5.1.1 de la task-19,
qui fait taper ses runes à une machine avant qu'elle ne pose sa carte), et c'est le résultat : mêmes
graines, même paire, **62,4 / σ 17,3, 30/30, 657 cartes jouées, 21 choix de cible, 107 kills,
29-1**. Aucune colonne d'issue ne bouge — la décision est la même, seule sa forme a changé. Ce qui
monte est ce que la forme ajoute : **3 697 taps**, snapshots 21 319 → **24 463** et
`session_decisions` 5 057 → **8 201** (+3 144 chacun), dont **`kind: pay` 553 → 0**. L'arithmétique
se referme — 3 697 taps moins 553 pas de paiement disparus font exactement les 3 144 pas gagnés.

**Une colonne de la table ci-dessus se lit autrement depuis** : « cartes jouées 1 210 » comptait des
**pas** `play:`, et une carte payable de plusieurs façons en produisait deux (l'annonce puis le
paiement). Le compte de cartes est **657** dans les deux mesures ; le tableau complet est dans
`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, section 5.1.1.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La 355.8 et ce qu'elle a ouvert — déménagé de `.agent/moteur.md`

**Ce n'est pas un détail d'ordonnancement.** La 356.2.a.2 fait du surcoût de `[Deflect]` un
**Mandatory Additional Cost**, c'est-à-dire un coût qui dépend de la cible qu'on vient de
choisir : payer d'abord l'aurait rendu inexprimable pour toujours. L'étape est donc à sa place
alors même que ce moteur ne sait pas encore l'appliquer, ce qui fera de son arrivée un ajout
et non une reprise.

Les deux moitiés dans le même commit : le chemin humain (`target:{rang}:{instance}` dans
`legalActions`, rejoué par `POST /action`) et la politique CPU **`first_legal_target`**, dont
le nom est un aveu et non une stratégie (`FirstLegalTargetPolicy` `#aveu`).

> **La moitié HUMAINE n'a plus de porte depuis le 2026-08-20** (`#plus-de-legalactions`) : la
> sous-tranche 5.5 a retiré `legalActions`, et c'est le seul genre d'attente dont les
> identifiants ne vivaient QUE là — un rang n'est pas composable sans connaître l'instruction
> pendante. Le coût est **nommé et accepté** par le ⚖️ : jusqu'à la tranche 7, un humain qui
> joue un sort à cible tombe dans une attente à laquelle rien ne sait plus répondre (le
> rollback la défait). L'énumération, elle, est intacte — `TargetView` la porte, la politique
> la lit, `POST /action` la revérifie, et `RiftboundPlayCardActionTest` `#cibles-descendues`
> tient son CONTENU. La tranche 7 servira les candidates par `awaiting.detail`.
>
> **ELLE EN A UNE DEPUIS LA TRANCHE 7a (2026-08-22)**, et le paragraphe ci-dessus reste écrit
> parce qu'il date un écart réel de deux jours. L'attente sert `{stepIndex, source,
> candidates}` — la carte qui demande, le rang de son instruction, et les objets qu'on peut
> désigner, **sans** identifiant d'action (⚖️ n°1, forme pleine) : le front compose, comme
> pour `play:` et `move:`. Deux choses n'ont PAS bougé, et c'est ce qui rend le retour sûr —
> l'énumération est la même (le `detail` en est une projection, jamais une seconde liste), et
> `POST /action` vérifie toujours l'appartenance à l'offre. Un test verrouille les trois clefs
> exactement **et** l'absence d'`id` dans une candidate
> (`GameSessionTargetTest` `#detail-verrouille`).

La politique prend la
tête d'une liste dont l'ordre est celui du plateau, et **elle vise volontiers une unité
amie**. C'est la première décision du chantier qui change l'**issue** d'une partie et pas
seulement sa longueur, donc le nom compte plus qu'ailleurs.

**Une seule cible légale n'est pas une décision** (355.10.d.2, qui prend soin de préciser que
la cible en reste une) : le moteur la pose sans insérer de pas, même arbitrage que la 444 à
solution unique. **Aucune cible légale rend la carte injouable** (355.8) et le refus est pris
en amont — `RiftboundPlayableCards` ne l'offre pas, code `no_legal_target` pour qui
contournerait la liste.

**Ce que la tranche a changé sans qu'on l'ait cherché, et qui vaut d'être lu** : la liste
jouable a **cessé d'être une fonction du seul corpus**. Un sort ciblé est injouable sur un
plateau vide et jouable dès qu'une unité s'y trouve, donc « quelles cartes le moteur sait
jouer » se mesure désormais en deux listes dont la **différence** est la réponse
(`RiftboundPlayableCardsTest` `#deux-listes`). Et la 355.10.b en fait une dépendante de la
task-06 : « at a battlefield » est une restriction, donc une unité à la Base ne satisfait pas
six des sept sorts ouverts — sans `Battlefield::$units`, cette tranche n'aurait presque rien
débloqué.
  en fait un mot-clef Permissive **et** un Triggered Ability keyword ;
- **230 sorts sur 233** (351.2), chacun sous un motif compté : `unsupported_ability` 740
  cartes (dont `triggered` 361, `activated` 159, `static` 131), `unsupported_keyword` 224,
  `unsupported_node` 97 (`choose` 32, `modifier` 24), `unsupported_effect` 62 (`kill` 13,
  `move` 11, `return` 10), **`targeting_effect` 24**. Cette dernière ligne **était** celle au
  meilleur rapport travail/gain, et la task-16 l'a encaissée : les quatre handlers concernés
  (`deal_damage`, `ready`, `exhaust`, `heal`) étaient déjà écrits et testés, et le producteur
- ~~**le handler d'effet `kill`**~~ — **écrit par la task-16 (tranche 2)**, exactement quand
  son unique obstacle est tombé. La task-05 l'avait écarté en disant « ce qui le débloque :
  le producteur de la 355.8, et rien d'autre », et c'était juste : les cartes qui ordonnent un
  Kill **ciblent**.

  **Il n'est pas écrit deux fois**, ce qui était l'autre condition posée : `Game/Action/Kill`
  porte l'unique implémentation des deux causes de la 428.1.a — le Passif (428.1.a.2, une
  unité à Lethal Damage que le ménage emporte) et l'Actif (428.1.a.1, une Kill Instruction) —
  et le Cleanup y passe désormais au lieu de garder la sienne. Ce que le partage protège est
  la moitié qu'on perd sans s'en apercevoir : l'annonce de la 428.1.a.1.b, sans laquelle un
  Deathknell tué par un sort ne partirait **jamais**, en silence.

  **Une correction de fait au passage** : la task-05 affirmait que « les quinze cartes disent
  toutes *Kill a unit at a battlefield* ». C'est faux — le corpus porte 41 nœuds `kill`, dont
  des « *kill a gear* », des « *kill an enemy unit* » sans zone, des `each` et des `all`. La
  liste réellement ouverte est de **deux** cartes (`Vengeance`, `Blast of Power`) ;
