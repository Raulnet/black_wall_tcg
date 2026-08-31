# Task 55 — `create_token` (180-187), le premier Game Object créé EN PARTIE

**Cadrée le 2026-08-31, CINQUIÈME et dernière task du plan 4 — affectée à OPUS** (mécanisme
vraiment neuf : fabriquer un Game Object en cours de partie). **Discipline de contexte** : jamais
un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` ; coverage par
`--format=json --output=fichier` + python filtré ; `make test` par `tail -5`. **Règle
transverse** : rejoue la mesure d'entrée ; contradiction de périmètre → arrêt et rapport.

## Le fait

```
185.    Tokens are not cards.        185.3.a. Tokens do not have costs.   185.3.b. … no domains.
186.    Tokens are Created on the board or the Chain and cannot exist elsewhere.
186.1.  If a token is put into any Non-Board Zone besides the chain, it CEASES TO EXIST.
187.x   [la RÈGLE définit les tokens standard : Recruit 1M, Sprite 3M+Temporary, Sand Soldier 2M,
        Mech 3M, Gold gear ("[Reaction][>] Kill this, [E]: [Add] [A]"), Reflection 0M, Bird 1M+Deflect]
```

C'est le cas d'`[Accelerate]` un cran plus loin : **les caractéristiques sont écrites par la
règle** (187), pas par la carte — donc le moteur peut les porter sous `Game/` sans lire le corpus.
Et le corpus porte **10 cartes token** (`superTypes: token` : `unl-t01` Baron Pit, `unl-t02` Bird,
`unl-t03` Brush, `unl-t04` Buff, `sfd-t03`/`unl-t05` Gold, `ven-t04` Recruit, `unl-t06`
Reflection, `unl-t07` Sprite, `unl-t08` XP Tracker) — l'identité qu'une projection décrit.

## Mesure d'entrée (2026-08-31, `main` vert 2 256/41 400, coverage 22/155/1 003 — à REJOUER)

- **101 nœuds `create_token` / 99 cartes**, `unsupported_node: create_token` = **29** en premier
  obstacle. Le descripteur est INLINE (`{cardTypeIds, tags, might, entersReady,
  grantedKeywordIds}`) + `destination` (`base` owner controller ; `battlefield` à location LIÉE),
  parfois `bindingId` et `onlyIfAbsent`.
- **Par token** : Gold ×32, Recruit ×19, Sprite ×11 (dont 9 `entersReady: true` — la 184.1),
  Bird ×7 (`deflect`), Mech ×7, Sand Soldier ×7, Shadow Clone ×6, Reflection ×5, Tentacle ×3,
  Baron Pit (un BATTLEFIELD) ×3, `null` ×1.

## Références

`RiftboundGameSetup` (le compteur d'identifiants par (siège, carte) — la collision de la task-43
T2), `Boardgame`/`CardInstance` (`moveTo()`, la ligne 124.1), `Kill` (428 — le chemin qu'un token
tué NE suit PAS jusqu'au Trash, 186.1), `RiftboundCardLocator`/les décrivants de projection (une
instance doit porter un `cardId` que le corpus décrit), `Cleanup`, `AdditionalCost`
`#qui-ecrit-le-montant` (le précédent « la règle écrit »), `GameEvent` (`unit_buffed` : un
émetteur naît avec son geste — vérifier si un événement `token_created`/`card_played`-like est
écouté avant d'en crier un). Règles : 180-187, 359.2, 149.

## Spécification — une tranche moteur, des refus par leur nom

1. **⚖️ n°1 (tranché) — un token créé EST une `CardInstance` dont le `cardId` est la carte token
   du CORPUS** qui correspond au descripteur (Recruit → `ven-t04`, Bird → `unl-t02`, Gold →
   `sfd-t03`/`unl-t05` — l'appariement descripteur ↔ carte se fait par type+tag+Might et se
   VÉRIFIE par un test sur le corpus, jamais par un nom en dur dans `Game/`). Un descripteur SANS
   carte token au corpus (Mech, Sand Soldier, Shadow Clone, Tentacle) est refusé
   `create_token:no_corpus_card:{tag}` : une instance que la projection ne peut pas décrire serait
   un carton invisible à l'écran. La règle 187 reste l'AUTORITÉ des caractéristiques — le corpus
   fournit l'identité, pas les stats (les deux se confrontent dans le test d'appariement).
2. **⚖️ n°2 (tranché) — l'identifiant d'instance vient d'un compteur DU PLATEAU**, sérialisé —
   probablement une montée de schéma Boardgame (1.28), dans la discipline habituelle (lecture
   ancienne exacte : « aucun token n'a jamais été créé ») : un compteur dérivé du nombre
   d'instances re-collisionnerait après une mort, le piège exact de la task-43 T2. Préfixe
   distinct des `p{siège}:{carte}:{n}` du montage.
3. **La 186.1 est la moitié qui ne se voit pas** : un token qui quitte le Board (tué, retourné,
   défaussé) CESSE D'EXISTER — il ne va ni au Trash ni en main. À poser au point de passage
   UNIQUE (`moveTo()` franchissant la ligne Board/Non-Board, où la 124.1 vit déjà), jamais dans
   chaque handler ; les événements du geste (permanent_killed…) partent AVANT, comme pour une
   carte (le look-back 808.1.d.3 doit encore trouver quoi ? — mesurer si un Deathknell de token
   existe ; sinon nommer). Un test le tient dans les deux sens (tué → disparu ; `return` sur un
   token → disparu, pas en main).
4. **Refus par leur nom, chacun mesuré** : `create_token:sprite:temporary` (le Sprite accorde
   `[Temporary]` (816) qu'AUCUN handler n'applique — le créer sans serait un token PERMANENT là
   où la carte le tue au prochain tour : le moteur appliquerait PLUS que la carte, le sens non
   sûr) ; `:reflection` (la copie, 185.3.a.2) ; `:battlefield` (Baron Pit — créer un lieu
   change `GameMode::battlefieldCount()` et le plateau servi, une task à part) ; `:onlyIfAbsent`
   si le prédicat n'est pas lisible ; le descripteur `null`. **Le périmètre qui ENTRE** :
   Recruit, Bird, Gold (et leurs destinations base/battlefield lié si la table de liaisons
   résout — sinon refus nommé). Note : le Gold porte sa propre capacité activée
   (« Kill this, [E]: [Add] [A] ») dont coût et effet ont des handlers depuis les tasks 29/51 —
   si son artefact token la compile, un Gold est un gear ACTIVABLE ; mesurer, ne pas supposer.
5. **La destination** suit la 184.2 et le type (359.2.d pour un gear) ; `entersReady` suit la
   184.1 quand le nœud le dit. Un token entre par le MÊME chemin d'arrivée sur le Board que le
   reste (Cleanup, désignations, écoute du détecteur — la garnison écoute depuis la task-39).

### Mesures de fin

Coverage avant/après (somme close : 29 = entrantes + refus nommés + plus profond), les deux
listes de corpus, les neutralisés, `game:measure` Lux/Garen graine par graine + une paire choisie
sur ce que le deck JOUE (des créateurs de tokens exécutables — des Recruits qui se battent
changent des issues : publier tel quel) ; `make test`/`test-suites-check`/`stan` (baseline
inchangée)/`cs`/`rules-check` après régénération du census. Documentation : dossier (« livrée »,
écarts mesurés), `.agent/moteur.md` (`#duree-cpu-55`), `.agent/database.md` si schéma 1.28, bloc
`effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

Sprite/`[Temporary]` (816 — la task voisine de la liste des mots-clefs), Reflection/la copie,
Baron Pit/le battlefield créé, Shadow Clone/Mech/Sand Soldier/Tentacle (pas de carte token au
corpus), le token `Buff`/`XP Tracker`/`Brush` (des marqueurs physiques, pas des Game Objects à
créer par effet — vérifier et nommer), tout JS/CSS (la projection décrit une instance comme une
autre — vérifier qu'un token à la Base/garnison est servi par les champs existants, et nommer ce
qui manquerait sans l'écrire).
