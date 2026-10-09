# ADR 0062 — Schéma CardAst 2.161 — une REPRÉSENTATION pour deux grammaires, et `purposes[].window` (377.2.b, 429.1, 002)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-12
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-104, option A, tranché le 2026-09-12)
**Task** : `docs/tasks/task-104-les-poches-flechees-du-rune-pool.md`

## Contexte

Le corpus écrit **un** fait sous **deux** grammaires, et c'est mesuré carte par carte :

| grammaire | ce que la carte imprime | nœud produit | cartes |
|---|---|---|---|
| **(a)** | « *[Add] [C]. **Use only to** play spells.* » | `useRestriction.purposes` sur la capacité | 6 |
| **(b)** | « *[Add] 2. **Spend this Energy only to** play spells.* » | un pas `modifier: restrict_permission` de `permissionId: spend_added_resource` dans l'effet | 6 |

**La preuve que la différence est d'écriture et non de règle est une carte imprimée deux fois** :
`Lux, Crownguard` écrit la forme (a) en `ogs-014-024` et la forme (b) en `ven-sp6-006`, pour un
texte de même sens. Deux nœuds pour un fait, c'est deux lecteurs à écrire côté moteur — et un
troisième le jour où un set écrira une troisième tournure.

```
377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must
         be true in order to activate the ability in question.
429.1.   Adding is the action of putting resources into a player's Rune Pool.
002.     Card text supersedes rules text.
```

Le règlement n'a **aucune règle numérotée** pour une ressource à usage borné : la 166 ne donne au
Rune Pool aucune notion de poche. La borne est donc du **texte de carte** (002), et ce que la
grammaire doit faire est la représenter une fois.

## Décision

**La grammaire NORMALISE la forme (b) vers la forme (a)** : un `modifier: restrict_permission` de
`permissionId: spend_added_resource` **accolé** à un `add_resource` devient le `useRestriction` de
la capacité qui ajoute, avec le même vocabulaire fermé. Le schéma passe de **2.160 à 2.161**, et le
vocabulaire de `purposes[]` gagne une **troisième borne** : `window`, aujourd'hui un seul identifiant,
`showdown` (308) — « *Spend this Energy only during showdowns* » (`Scorn of the Moon` ×3) ne dit ni
une action ni un type.

C'est l'[ADR 0047](0047-la-definition-lemporte-sur-la-forme.md) — « *la définition l'emporte sur la
forme* » — appliqué à une paire de **phrases** plutôt qu'à un mot-clef et son rappel.

## Conséquences

- **on normalise le NŒUD, pas le TEXTE**, à la différence de `LongFormNormalizer` : les deux
  écritures ne disent pas les mêmes mots (« *play units or activated abilities of units* » contre
  « *play gear or use gear abilities* »), donc réécrire l'une en l'autre fabriquerait un texte
  qu'aucune carte n'imprime. Ce qui se déplace est un pas de l'EFFET vers un champ de la
  CAPACITÉ, et les deux ne sont assemblés qu'au site qui construit la capacité activée ;
- **« accolé » est une garde et pas une approximation** : le pas restrictif doit suivre
  **immédiatement** un `add_resource` de la même séquence — la seule position où la phrase parle de
  la ressource que la capacité vient de produire. Un pas isolé reste dans l'effet et garde son refus
  nommé (`add_resource:spend_restriction`) ;
- **une borne que le vocabulaire ne sait pas dire n'est pas normalisée** : tout critère de
  `permissionFilter` hors `cardTypeIds` / `includesAbilities` / `namedConditions: [is_in_showdown]`
  laisse le pas où il est. La grammaire dit moins, elle ne devine pas ;
- **`window` est OPTIONNEL et émis seulement quand la carte en énonce un**, la discipline de
  `TriggeredAbilityNode.useRestriction` et de `ConditionalEffectNode.replacesPrevious` : les six
  artefacts de la forme (a) restent **byte pour byte** inchangés. `action` et `cardTypeIds`
  deviennent en revanche **nullables ensemble** — une borne de moment ne nomme aucun objet, et y
  écrire `play` affirmerait ce que la carte ne dit pas ;
- **mesuré** : **6 artefacts sur 1 180** diffèrent, exactement les six de la forme (b), et
  `make ast-report` est identique avant/après (aucun des six ne portait de diagnostic) ;
- **deux sites d'assemblage et non un** : `AstAssembler::buildActivatedAbility()` lit « *[E]:
  [Reaction] — [Add] …* » et `KeywordAbilityResolver::buildActivatedWithPermissiveKeyword()` lit
  « *[Reaction][>] [E]: [Add] …* ». Un seul aurait normalisé une carte sur six.

## Origine

Rédigé pour la task-104 (tranche 1), d'après son ⚖️ n°1.
