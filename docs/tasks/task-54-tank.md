# Task 54 — `[Tank]` (815), l'assignation des dégâts de Combat

**Cadrée le 2026-08-31, quatrième task du plan 4 — affectée à SONNET, revue serrée** (elle touche
qui meurt en Combat). ⚠️ **Discipline de contexte OBLIGATOIRE** (deux agents sont morts dessus au
plan 4) : jamais un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n`
ciblés ; `effects:coverage --format=json --output=fichier` puis python filtré ; `make test` par
`tail -5`. **Règle transverse** : rejoue la mesure d'entrée ; si elle contredit le cadrage sur un
point qui change le périmètre, arrête-toi et rapporte. Zéro schéma, zéro CSS, zéro JS.

## Le fait

```
815.1.b.   … "I must be assigned lethal damage before any other unit with the same controller as
           me that does not have [Tank] during the Combat Damage step."
815.1.c.2. If more than one unit with Tank is present with the same controller, damage may be
           assigned to any of them. Units without Tank are invalid assignments until all units
           with Tank have lethal damage assigned to them.
815.2.     Multiple instances of Tank are redundant.
815.3.     Tank … is a characteristic of the Unit and may be checked or referenced.
```

`MightKeyword` `#tank` le refuse nommément depuis la task-23 (« le faux frère : il change
l'ASSIGNATION, 465.2.c, et non le Might »), et `CombatProcess` `#ecarte` écartait la 465.2.c.2-c.10
avec « *ce qui le débloquera est un `LayersResolver`* » — **il existe depuis la task-23**. C'est en
tête des mots-clefs restants (`unsupported_keyword: tank` ~21 cartes, à re-mesurer).

## Mesure d'entrée (2026-08-31, sondes rejouables — à REJOUER)

- **24 cartes IMPRIMENT `[Tank]`** (23 en `abilities:keyword`, 1 en `effectTextAbilities`) ;
  **7 l'ACCORDENT** (`grant_keyword:tank` — 3 static, 2 activated, 1 triggered, 1 spell_effect).
- **L'assignation vit dans `CombatProcess::assign()`** (465.2.c.4, le létal minimal, le dernier
  prend le reste) : l'ordre entre unités y est « libre, déterministe et arbitraire » — l'ordre de
  la liste. Aucun joueur ne choisit l'assignation aujourd'hui (c'est une Task du moteur).

## Références

`CombatProcess` (`dealCombatDamage()`, `totalMight()`, `assign()`, le docblock `#ecarte` à
REPRENDRE), `LayersResolver` (`abilityLayer()`, les accords continus), `GrantableKeyword` /
`MightKeyword` `#tank` / `MoveKeyword` (le ⚖️ n°1 de la task-28, option B : des familles
type-séparées), `GrantableKeywords::from()` (la relecture qui LÈVE), `RiftboundEffectCompiler`
(`IGNORED_KEYWORDS` — Tank n'y entre PAS, il entre parce qu'un lecteur existe : le mouvement
d'Assault/Shield), `UnitMight`. Règles par `grep` : 815, 465.2, 142.4.b, 136.2.b.

## Spécification — une tranche, trois ⚖️ tranchés

1. **⚖️ n°1 — Tank est une TROISIÈME famille de `GrantableKeyword`** (assignation), type-séparée
   comme `MoveKeyword` l'est de `MightKeyword` : un `[Tank]` accordé ne peut pas entrer dans une
   somme de Might PAR CONSTRUCTION (le `===` contre `MightKeyword::cases()`), et 815.2 en fait un
   redondant (`amount: 0`, le régime de Ganking). Le prédicat `hasTank()` lit l'IMPRIMÉ + les
   accords continus de la couche Ability — les six sources du résolveur, rien de neuf.
2. **⚖️ n°2 — l'ordre d'assignation reste AUTOMATIQUE, aucune attente nouvelle.** La 815.1.b est
   une CONTRAINTE sur un ordre que ce moteur tire déjà seul : `assign()` trie ses cibles Tank
   d'abord (l'ordre reste déterministe à l'intérieur de chaque groupe), et la 815.1.c.2 est
   satisfaite par n'importe quel ordre entre Tanks. Offrir le CHOIX d'assignation à un humain est
   une autre task (et un autre ⚖️ de design) — le docblock `#ecarte` se reprend pour le dire.
3. **Le compilateur cesse de refuser** `tank` imprimé et `grant_keyword:tank` accordé — PAS via
   `IGNORED_KEYWORDS` (Tank n'est pas permissif, il change qui meurt) : parce que le lecteur
   existe, le mouvement d'Assault/Shield mot pour mot. Ce que les ~21 cartes deviennent se mesure
   (entrantes / plus profond — le mouvement de Ganking attendu).
4. **⚖️ n°3 — l'`effectTextAbilities` n'est PAS lu** (1 occurrence : un Tank de gear actif sous
   attachement, 136.2.b — le précédent Deflect `#sept-executables-sur-quarante-et-une`) : nommé,
   compté, pas écrit. Et `Backline` (la règle voisine de l'ordre) n'existe pas dans cette task.
5. **Un test d'assignation dans les DEUX sens** : un Tank blessé/létal libère les non-Tank
   (815.1.c.1 : le létal AVANT de passer à la suivante — déjà écrit, constater qu'il s'applique au
   groupe Tank d'abord), et un plateau SANS Tank rend l'assignation d'avant au chiffre près (la
   non-régression qui compte, `dealCombatDamage()` étant au cœur de toutes les parties).

### Mesures de fin

Coverage avant/après (sommes closes, entrantes/plus profond), les deux listes de corpus, les
neutralisés (attendu inchangés), `game:measure` Lux/Garen graine par graine — **l'issue PEUT
bouger si un deck de la paire porte un Tank : vérifier d'abord, publier tel quel** — + une paire
choisie sur ce que le deck JOUE (des Tanks qui se battent) ; `make test`/`test-suites-check`/
`stan` (baseline inchangée)/`cs`/`rules-check` après régénération du census. Documentation :
dossier (« livrée », écarts mesurés), `.agent/moteur.md` (`#duree-cpu-54`), `CombatProcess`
`#ecarte` repris, `MightKeyword` `#tank` repris (il n'est plus « à ne pas laisser entrer », il est
entré par sa propre famille), bloc `effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

Le choix HUMAIN de l'assignation (une attente de design) ; `Backline` ; les replacement effects de
l'ordre (465.2.c.5+) ; l'Effect Text (136) ; `[Temporary]` (816, le voisin de la liste) ; toute
politique CPU nouvelle.
