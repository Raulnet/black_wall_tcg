# Les dépendances corrigées du workspace

Une dépendance vient de crates.io. Elle n'est copiée ici que si un défaut du paquet publié atteint le service et qu'aucune
version publiée ne le corrige ; `[patch.crates-io]` de [`../Cargo.toml`](../Cargo.toml) la substitue alors.

## `tiny_http` 0.12.0

Copie du paquet publié (`Cargo.toml`, licences, `src/`), plus un `rustfmt.toml` qui le tient hors de `cargo fmt`. **Une seule
condition est changée**, dans `src/util/task_pool.rs` (`TaskPool::spawn`), marquée `MODIFIED` :

| | |
|---|---|
| publié | `waiting_tasks == 0` : créer un fil si aucun n'attend |
| ici | `waiting_tasks <= queue.len()` : créer un fil si la file a déjà une tâche pour chacun de ceux qui attendent |

Un fil réveillé compte encore comme « en attente » tant qu'il n'a pas repris la main. Plusieurs connexions ouvertes d'un coup
pouvaient donc être promises au même fil : la seconde n'était lue qu'à la fermeture d'une autre, et sa requête restait sans
réponse. Le défaut est connu et non corrigé en amont ([issue 295](https://github.com/tiny-http/tiny-http/issues/295)). La
décision et ses mesures : [ADR 0895](../../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md).

**Comparer au paquet publié**, depuis la racine du dépôt :

```bash
curl -sL https://static.crates.io/crates/tiny_http/tiny_http-0.12.0.crate | tar xz -C /tmp
diff -r /tmp/tiny_http-0.12.0/src native/patched/tiny_http/src
```

**La retirer** : quand une version publiée porte la correction, effacer ce dossier et la ligne `[patch.crates-io]`, puis
rejouer `native/core/tests/parallel_test.rs`, dont un test rougit sur le paquet d'origine.
