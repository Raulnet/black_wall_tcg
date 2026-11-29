# Task 241 — L'e2e One Piece à quatre workers

**Cadrée le 2026-11-29**, sur la demande de Raulnet du même jour (« pour gagner du temps, ne peut-on pas paralléliser les parties e2e ? ») et l'essai qu'il a demandé. **Task d'OUTILLAGE de test**, affectée à `opus-moteur` en worktree. Zéro ligne sous `src/` ; aucun scénario réécrit dans ce qu'il affirme.

## Le fait qui la fonde

La suite e2e du plateau One Piece joue chaque scénario sur une partie neuve, à un seul worker (`tests/js/playwright.config.js`, `workers: 1`) contre un `php -S` mono-processus. Mesuré le 2026-11-29 sur `main`, mêmes fichiers (`e2e/session-onepiece-` et `e2e/session-new-onepiece.spec.js`) :

| Passage | Scénarios | Résultat | Durée |
|---|---|---|---|
| en série, un worker (avant les E6/4.33 à 4.36) | 81 | 81 verts | 52,5 min |
| en série, dans le worktree de la E6/4.36 | 88 | 87 verts, `journal:208` rouge | 55,2 min |
| **essai : `--workers=4`, un second `php -S` avec `PHP_CLI_SERVER_WORKERS=4`** | 88 | **88 verts** | **20,7 min** |
| essai : `--workers=8`, `PHP_CLI_SERVER_WORKERS=8`, **deux agents au travail sur la machine** (charge 5 à 10 pour 16 cœurs) | 91 | 90 verts, « un refus rendu » de `setup` rouge | 19,8 min |

**Huit workers ne gagnent rien sur quatre dans ces conditions** : chaque fichier y dure plus longtemps (`end-turn` 10,5 min contre 6,8, `values` 7,5 contre 6,2), et le plus long borne le passage ; la mesure à huit n'est pas à machine égale (deux agents tournaient, dont un jouait les suites PHP), elle est à refaire au repos. Le rouge est la course connue du second clic perdu, rouge aussi en série.

L'essai n'a rien modifié au dépôt : un serveur de plus sur le port 8002, contre la même base e2e, et `--workers=4` en ligne de commande. Les trois scénarios connus comme sensibles à la charge (`journal:208`, « un refus rendu » de `setup`, `attack:361`) y sont passés. Un seul passage : ce n'est pas encore une preuve de stabilité. Les fichiers les plus longs bornent le gain (`session-onepiece-end-turn` 6,8 min, `session-onepiece-values` 6,2 min), Playwright ne parallélisant ici que par fichier.

## Livrable

1. **Une cible `make` pour l'e2e One Piece en parallèle** (nom à proposer, `WORKERS=4` par défaut), qui démarre un serveur e2e à plusieurs processus et joue les seuls fichiers One Piece ; `make js-e2e` et `make js-e2e-full` restent ce qu'ils sont.
2. **Riftbound reste en série** : ses fichiers reprennent des états pré-montés partagés par retour arrière, et le commentaire de `playwright.config.js` dit pourquoi un second worker en ferait une course. La séparation se fait par projets Playwright ou par cible, à l'agent de proposer la forme la plus simple — sans qu'un plugin emprunte l'outillage de l'autre (ADR 0064).
3. **L'indépendance des scénarios One Piece, vérifiée et non supposée** : aucun ne lit une partie qu'un autre a créée, aucun ne dépend de l'ordre ni d'un compteur global de la base ; ce qui en dépendrait est nommé et corrigé ou laissé en série.
4. **La stabilité mesurée** : cinq passages de suite à quatre workers, le compte de verts et la durée de chacun ; tout rouge rejoué seul et dit.
5. **Les sorties rangées sous `var/`** (traces, captures d'échec), comme l'essai (`var/e2e-parallel/`) ; les captures des fiches que les scénarios réécrivent dans `docs/` : l'agent dit ce qu'elles coûtent en parallèle et propose où elles devraient vivre, sans les déplacer.
6. **Ce que les fichiers longs coûtent** : pour les trois plus lents, ce que donnerait `fullyParallel` à l'intérieur du fichier, mesuré sur un passage.

## Critères d'acceptation

- La suite One Piece entière verte à quatre workers, cinq fois de suite, ou les rouges nommés avec leur cause.
- `make js-e2e-full` sans argument joue toujours tout, en série, avec les mêmes comptes qu'avant.
- `docs/tasks/task-17-conteneur-js-playwright.md` et le commentaire de `playwright.config.js` disent l'instant T ; `make docs-check` vert.

## Ce qui est tranché d'avance

- L'e2e One Piece se joue en parallèle, **à quatre workers par défaut** (Raulnet, 2026-11-29, sur les deux essais : « 4 workers est suffisant ») ; `WORKERS=` reste réglable, aucune autre valeur n'est à mesurer.
- La base e2e reste une seule base ; un second serveur n'est pas une seconde façon de servir le projet, c'est le même `php -S` avec plusieurs processus.
- Aucune reprise automatique (`retries: 0` reste) : un scénario qui ne passe qu'au second essai est un défaut.

## Hors périmètre

Accélérer les animations (`--op-speed`) ; les plateaux pré-montés pour One Piece ; l'instruction des trois scénarios sensibles à la charge.
