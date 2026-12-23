# Les dépendances corrigées du workspace

Une dépendance vient de crates.io. Elle n'est copiée ici que si un défaut du paquet publié atteint le service et qu'aucune
version publiée ne le corrige ; `[patch.crates-io]` de [`../Cargo.toml`](../Cargo.toml) la substitue alors.

## `tiny_http` 0.12.0

Copie du paquet publié (`Cargo.toml`, licences, `src/`), plus un `rustfmt.toml` qui le tient hors de `cargo fmt`. 0.12.0, de 2022,
est la dernière version. **Deux endroits sont changés**, marqués `MODIFIED` :

| Fichier | Publié | Ici | Ce que cela évite |
|---|---|---|---|
| `src/util/task_pool.rs` | un fil est créé si aucun n'attend | un fil est créé si la file a déjà une tâche pour chacun de ceux qui attendent | une connexion sans réponse |
| `src/connection.rs` | la connexion acceptée garde l'algorithme de Nagle | `TCP_NODELAY` est posé | 40 ms d'attente sur certaines réponses |

- **La connexion sans réponse.** Un fil réveillé compte encore comme « en attente » tant qu'il n'a pas repris la main. De
  plusieurs connexions ouvertes d'un coup, deux pouvaient être promises au même fil : la seconde n'était lue qu'à la fermeture
  d'une autre. Connu en amont, non corrigé ([issue 295](https://github.com/tiny-http/tiny-http/issues/295)).
- **Les 40 ms.** Une réponse part en plusieurs écritures ; le noyau gardait la dernière jusqu'à l'accusé de réception de la
  précédente, que le client retarde jusqu'à 40 ms.

La décision et ses mesures : [ADR 0895](../../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md).

**Comparer au paquet publié**, depuis la racine du dépôt :

```bash
curl -sL https://static.crates.io/crates/tiny_http/tiny_http-0.12.0.crate | tar xz -C /tmp
diff -r /tmp/tiny_http-0.12.0/src native/patched/tiny_http/src
```

**La retirer** : quand une version publiée porte les deux corrections, effacer ce dossier et la section `[patch.crates-io]`.
`native/core/tests/parallel_test.rs` rougit sans la première ; la seconde n'a pas de test, seulement sa mesure
([E13/3.1](../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#quarante)).
