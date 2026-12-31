# Validation manuelle — Cyberpunk TCG

Fiche du chantier `cyberpunk`, cochée par Raulnet : dans le navigateur par `make checklist`, ou dans l'éditeur. Gabarit :
[`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-validation). Une section par scénario, numérotée, avec
l'étape qui le livre ; **une observation par ligne**. La fiche naît avec E17 : les étapes d'avant n'y ont pas de scénario.

Préalable commun : la pile démarrée (`make start`), et la base qui porte les quatorze campagnes du scénario
`playbook-10-lists`. Une base recréée par `make db` ne les a plus : seules les sections 2 à 5 s'y vérifient.

## 1. Le livre se dérive et se garde (E17)

Référence : E17/4.1, [écrire le livre](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#deriver)

- [ ] **La garde est verte**
  - Étant donné le livre du dépôt, sans modification locale
  - Quand je lance `make cyberpunk-playbook-derive-check`
  - Alors elle dit que les fichiers suivis sont ceux que ces campagnes donnent
- [ ] **Dériver de nouveau ne change rien**
  - Quand je lance `make cyberpunk-playbook-derive`
  - Alors elle dit qu'aucun fichier ne change
  - Et `git status` ne montre aucun fichier modifié
- [ ] **La garde voit un fichier retouché**
  - Étant donné une espace ajoutée à la fin de `src/Plugin/CyberpunkTCG/Resources/Decks/yyr.playbook.json`
  - Quand je lance `make cyberpunk-playbook-derive-check`
  - Alors elle sort en erreur
  - Et `make cyberpunk-playbook-derive` remet le fichier comme il était

## 2. Les tables du livre se lisent et se gardent (E17)

Référence : E17/5.1, [les tables](../../../src/Plugin/CyberpunkTCG/document/playbook/book.md)

- [ ] **La page dit ce qu'elle mesure**
  - Quand j'ouvre `src/Plugin/CyberpunkTCG/document/playbook/book.md`
  - Alors elle s'annonce comme un livre d'essai
  - Et elle cite quatorze campagnes, chacune avec sa graine et ses parties
- [ ] **Sa garde est verte**
  - Quand je lance `make cyberpunk-playbook-tables-check`
  - Alors elle dit que la page est celle que le livre donne
- [ ] **Les limites suffisent**
  - Quand je lis [ce que le livre ne permet pas de dire](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#limites-du-livre)
  - Alors aucune conclusion que je serais tenté de tirer des tables n'y manque

## 3. Un playbook se montre (E17)

Référence : E17/4.1, [lire le livre d'une liste](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#lire)

- [ ] **Un matchup se lit en une table**
  - Quand je lance `make cyberpunk-playbook-show DECK=yyr_river ARGS="--opponent=bbg --position=first"`
  - Alors les plays sont rangés en arbre sous leur première carte
  - Et `◆` marque la carte que la ligne joue ensuite
  - Et les counters d'une seule carte ont leur table

## 4. Les lignes désignées sont celles qu'un joueur attend (E17)

Référence : E17/5.1. Pour chaque liste, les deux premières cartes les plus jouées d'un même matchup. Une case non cochée est
une réponse : la ligne attendue s'écrit dans les écarts, et le play de trop [s'écarte](#ecarter).

- [ ] **`bbg_meta_2026`, contre `bbg` en jouant second**
  - Quand je lance `make cyberpunk-playbook-show DECK=bbg_meta_2026 ARGS="--opponent=bbg --position=second"`
  - Alors la ligne `alt-cunningham-soulkiller-architect` → `nocturne-op55-n1` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 0, BREAK 4, fin 3)
  - Et la ligne `jackie-welles-pour-one-out-for-me` → `modded-kusanagi` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 1, BREAK 6, fin 0)
- [ ] **`gig_control_ggy`, contre `bbg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=gig_control_ggy ARGS="--opponent=bbg --position=first"`
  - Alors la ligne `kerry-eurodyne-axe-attitude-audience` → `mandibular-upgrade` est celle qu'un joueur attend (16 parties : tenue 2, DRIFT 2, BREAK 8, fin 4)
  - Et la ligne `padre-man-of-the-cross` → `zetatech-faceplate` est celle qu'un joueur attend (12 parties : tenue 2, DRIFT 0, BREAK 4, fin 6)
- [ ] **`hanako_control_bbg`, contre `bbg` en jouant second**
  - Quand je lance `make cyberpunk-playbook-show DECK=hanako_control_bbg ARGS="--opponent=bbg --position=second"`
  - Alors la ligne `alt-cunningham-soulkiller-architect` → `peace-offering` est celle qu'un joueur attend (249 parties : tenue 12, DRIFT 77, BREAK 64, fin 96)
  - Et la ligne `jackie-welles-pour-one-out-for-me` → `lizzy-wizzy-delicate-weapon` est celle qu'un joueur attend (246 parties : tenue 10, DRIFT 44, BREAK 76, fin 116)
- [ ] **`ideal_blue_mono_bbb`, contre `bbg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=ideal_blue_mono_bbb ARGS="--opponent=bbg --position=first"`
  - Alors la ligne `jackie-welles-pour-one-out-for-me` → `psycho-squad` est celle qu'un joueur attend (16 parties : tenue 2, DRIFT 10, BREAK 4, fin 0)
  - Et la ligne `alt-cunningham-soulkiller-architect` → `trust-no-one` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 1, BREAK 4, fin 2)
- [ ] **`ola_rrg`, contre `rrg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=ola_rrg ARGS="--opponent=rrg --position=first"`
  - Alors la ligne `adam-smasher-ender-of-legends` → `satori-sword-of-saburo` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 0, BREAK 5, fin 2)
  - Et la ligne `v-streetkid` → `mantis-blades` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 1, BREAK 4, fin 2)
- [ ] **`ola_rrg_jackie`, contre `bbg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=ola_rrg_jackie ARGS="--opponent=bbg --position=first"`
  - Alors la ligne `adam-smasher-ender-of-legends` → `mantis-blades` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 0, BREAK 2, fin 5)
  - Et la ligne `mantis-blades` → `v-streetkid` est celle qu'un joueur attend (3 parties : tenue 1, DRIFT 0, BREAK 1, fin 1)
- [ ] **`ola_rry`, contre `bbg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=ola_rry ARGS="--opponent=bbg --position=first"`
  - Alors la ligne `rockn-rockerboy` → `zetatech-faceplate` → `dum-dum-maelstrom-triggerman` est celle qu'un joueur attend (15 parties : tenue 1, DRIFT 6, BREAK 7, fin 1)
  - Et la ligne `adam-smasher-ender-of-legends` → `zetatech-faceplate` est celle qu'un joueur attend (12 parties : tenue 2, DRIFT 1, BREAK 6, fin 3)
- [ ] **`relic_smasher_yyy`, contre `yyr` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=relic_smasher_yyy ARGS="--opponent=yyr --position=first"`
  - Alors la ligne `rogue-amendiares-preem-solo` → `adrenaline-converter` est celle qu'un joueur attend (16 parties : tenue 2, DRIFT 7, BREAK 5, fin 2)
  - Et la ligne `river-ward-detective-on-the-hunt` → `zetatech-faceplate` est celle qu'un joueur attend (11 parties : tenue 1, DRIFT 2, BREAK 6, fin 2)
- [ ] **`yyr`, contre `bbg` en jouant second**
  - Quand je lance `make cyberpunk-playbook-show DECK=yyr ARGS="--opponent=bbg --position=second"`
  - Alors la ligne `adam-smasher-ender-of-legends` → `mandibular-upgrade` est celle qu'un joueur attend (8 parties : tenue 2, DRIFT 0, BREAK 3, fin 3)
  - Et la ligne `river-ward-detective-on-the-hunt` → `adrenaline-converter` est celle qu'un joueur attend (8 parties : tenue 1, DRIFT 6, BREAK 0, fin 1)
- [ ] **`yyr_river`, contre `rrg` en jouant premier**
  - Quand je lance `make cyberpunk-playbook-show DECK=yyr_river ARGS="--opponent=rrg --position=first"`
  - Alors la ligne `adam-smasher-ender-of-legends` → `adrenaline-converter` est celle qu'un joueur attend (255 parties : tenue 12, DRIFT 60, BREAK 103, fin 80)
  - Et la ligne `river-ward-detective-on-the-hunt` → `live-with-the-aftermath` est celle qu'un joueur attend (252 parties : tenue 9, DRIFT 166, BREAK 42, fin 35)

## 5. Le livre se lit par l'API (E17)

Référence : E17/4.2, [les deux routes](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#api). Elles demandent un
compte : se connecter d'abord dans le navigateur, sur `http://localhost:8000`.

- [ ] **La route d'une liste**
  - Quand j'ouvre `/api/cyberpunk_tcg/playbooks/yyr_river`
  - Alors la réponse porte les trois Legends de la liste et ses sept signatures adverses
  - Et elle ne porte aucun play
- [ ] **Une position de cette liste**
  - Quand j'ouvre `/api/cyberpunk_tcg/playbooks/yyr_river?opponent=bbg&position=first`
  - Alors chaque play porte un `id` et une réponse, `weighed` ou `unwritten`
- [ ] **La route d'un play**
  - Quand j'ouvre `/api/cyberpunk_tcg/plays/d42d441518f1`
  - Alors le play est `adam-smasher-ender-of-legends` puis `mantis-blades`
  - Et cinq listes y répondent `weighed`
  - Et les listes sans ses cartes y répondent `no_access`

<a id="ecarter"></a>
## 6. Un play s'écarte (E17)

Référence : E17/3.3, [écarter un play](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#ecarter). Un essai, à défaire
à la fin ; pour un vrai écart, les deux premières cases suffisent et le livre se commite.

```json
{
  "cards": ["animals-wrecker", "dum-dum-maelstrom-triggerman"], "links": [{"from": 1, "to": 0, "form": "targeted"}],
  "lists": ["ola_rry"],
  "reason": "Essai."
}
```

- [ ] **Le play sort du playbook**
  - Étant donné cette entrée dans `discarded`, dans `src/Plugin/CyberpunkTCG/Resources/Plays/discarded.json`
  - Quand je lance `make cyberpunk-playbook-derive`
  - Et `make cyberpunk-playbook-show DECK=ola_rry`
  - Alors le play est sous « Écartés pour cette liste », avec son motif
  - Et là où il reste, comme début d'une suite, il n'a plus de value
- [ ] **Les tables suivent**
  - Quand je lance `make cyberpunk-playbook-tables`
  - Alors la page change
- [ ] **Retirer l'écart rend le livre d'avant**
  - Étant donné `discarded` vide de nouveau
  - Quand je lance `make cyberpunk-playbook-derive` puis `make cyberpunk-playbook-tables`
  - Alors `git status` ne montre aucun fichier modifié

## Limites connues, qui ne sont pas des écarts

- Pour huit listes, le livre sort d'une seule graine et de 80 parties étudiées par liste : une ligne inattendue peut n'être que du bruit. Elle se note quand même,
  la même relecture servira sur un livre à volume.
- Les parties entre parenthèses de la section 4 sont celles du livre publié le 2026-12-31 ; un livre redérivé d'autres
  campagnes en a d'autres.
- Le livre n'a pas d'écran.

## Écarts constatés
