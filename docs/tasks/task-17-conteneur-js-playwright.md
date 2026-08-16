# Task 17 — Le conteneur de test JS (Node + Playwright)

**Décidée par Raulnet le 2026-08-16 au soir, PRIORITAIRE — à faire en premier le lendemain
matin, avant toute autre tranche.**

## Le fait qui l'a décidée

Six tranches JS de suite ont été livrées « validées par lecture » (l'idiome de test « lecture
de la source », né faute d'exécuteur JS), et le premier vrai passage navigateur — le debug du
D&D le 2026-08-16 — a trouvé en dix minutes un bug que n'importe quel test de comportement
aurait attrapé (le drag natif des `<img>` sur les cartes non jouables). Le coût de l'aveugle
est maintenant mesuré ; il dépasse celui de l'infra.

## Objectif

Un service Node dans le compose, **de test uniquement**, et trois étages :

1. **`make js-check`** — `node --check` sur tout `public/js/` (syntaxe, gratuit, à câbler
   partout où `make test` se lance) ;
2. **`make js-test`** — tests unitaires de la logique PURE avec le runner natif `node:test`
   (les tables de vocabulaire, `familyOf`, `chain-reading.js`, le repli du journal, la découpe
   des identifiants…) — sans dépendance npm ou presque ; les tests « lecture de source »
   existants se convertissent en vrais tests quand la logique s'y prête, et l'idiome reste pour
   ce qui est réellement du DOM ;
3. **`make js-e2e`** — **Playwright** contre le serveur de dev : les parcours que la lecture ne
   peut pas prouver. Premiers scénarios, dans l'ordre de la douleur vécue : le D&D (saisir une
   jouable → zones allumées → drop → paiement ; saisir une NON-jouable → aucun fantôme), le
   mode focus du graphe (clic droit / fond / Échap), la modale de rollback, le mulligan.

## Ce que la task NE réintroduit PAS

`.agent/frontend.md` reste entier : **aucune chaîne d'assets**. Le conteneur ne compile rien,
ne sert rien, n'installe rien dont `public/` dépendrait — les fichiers servis restent écrits à
la main et chargés tels quels. Node et Playwright sont de l'outillage de test, au même titre
que PHPUnit dans le conteneur php.

## Décisions ⚖️ — tranchées par Raulnet le 2026-08-16 (matin), avant le lancement

| ⚖️ | Décision | Pourquoi cette forme |
|---|---|---|
| **Image et versions** | l'image officielle `mcr.microsoft.com/playwright:v{X}-noble`, **épinglée** à la version de `@playwright/test` (1.62.1 au jour de la décision — Node 22 LTS et les navigateurs embarqués), service `node` sous `profiles: [test]`, `node_modules` en volume nommé comme `vendor` | `make start` ne le lance pas — c'est de l'outillage de test, pas un service du site ; les navigateurs sont dans l'image, donc aucun `playwright install` à chaque build |
| **Où vivent les tests** | **`tests/js/` autonome** : `tests/js/package.json` (Playwright en seule devDependency), `tests/js/unit/` (runner natif `node:test`), `tests/js/e2e/` et son `playwright.config.js` — **rien à la racine** | un `package.json` racine se lirait comme la chaîne d'assets que `.agent/frontend.md` interdit ; rangé sous `tests/`, il dit ce qu'il est |
| **Playwright contre quel serveur** | le serveur de dev de l'arbre principal, joint par le réseau compose (`http://php:8000`), base de dev | suffit pour commencer ; **l'e2e depuis un worktree d'agent reste le problème connu** (le conteneur monte `.:/app`, donc le serveur sert l'arbre principal) — instruit ici, pas résolu en douce |
| **Les parties de l'e2e** | **gardées, étiquetées** : chaque partie que l'e2e crée porte un préfixe reconnaissable (`e2e:` dans le nom de siège / `matchId`), aucune suppression, aucune seconde base | une partie jouée est un résultat de mesure, et supprimer des snapshots serait la première entorse à « ne rien élaguer » (task-08) ; à reconsidérer sur un **coût mesuré**, jamais d'avance |

**Où l'agent travaille** : dans l'arbre principal et non en worktree, ce qui est l'inverse des
tranches moteur — cette task ne touche ni `src/` ni `public/js/` (le site reste stable), et elle
touche `compose.yaml` et le `Makefile`, que `docker compose` ne lit que depuis l'arbre monté.

## Critères d'acceptation

- `make js-check` et `make js-test` tournent en conteneur et rougissent sur un défaut construit.
- Au moins le scénario e2e du D&D passe en vert sur une partie réelle, et rougit si on
  réintroduit le bug du drag natif (le test de non-régression du 2026-08-16).
- `make test` n'est pas ralenti (les cibles JS sont séparées).
- `.agent/frontend.md` inchangé ; la doc du conteneur dans le README ou `CLAUDE.md` (les
  commandes, comme les autres).
