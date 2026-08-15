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

## Décisions ouvertes ⚖️ — à instruire en écrivant

- Image et versions épinglées (Node LTS, Playwright + ses navigateurs — l'image officielle
  `mcr.microsoft.com/playwright` les embarque) ;
- Où vivent les tests (`tests/js/` en miroir de `tests/` ? un `package.json` minimal de test,
  et où) ;
- Playwright contre QUEL serveur : le serveur de dev existant (l'arbre principal) suffit pour
  commencer ; l'e2e depuis un worktree d'agent est le problème connu (le serveur sert l'arbre
  principal) — l'instruire, ne pas le résoudre en douce ;
- Les parties que l'e2e crée dans la base de dev : nettoyage ou assomption (une partie jouée
  est un résultat de mesure — mais des dizaines par run d'e2e changent l'échelle).

## Critères d'acceptation

- `make js-check` et `make js-test` tournent en conteneur et rougissent sur un défaut construit.
- Au moins le scénario e2e du D&D passe en vert sur une partie réelle, et rougit si on
  réintroduit le bug du drag natif (le test de non-régression du 2026-08-16).
- `make test` n'est pas ralenti (les cibles JS sont séparées).
- `.agent/frontend.md` inchangé ; la doc du conteneur dans le README ou `CLAUDE.md` (les
  commandes, comme les autres).
