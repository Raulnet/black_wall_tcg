# Task 177 — L'état des unités, et ce que la partie sert sans le montrer

**Cadrée le 2026-09-30 (plan 28, sixième et dernière task)**, part au merge de la 176. Les trois
premières tasks du plan rendent toute question **jouable** ; celle-ci rend la partie **lisible**.
Le serveur sert des faits que l'écran pose sur un attribut, ou qu'il ne pose pas du tout, et
qu'aucun pixel ne rend : un joueur qui teste en direct ne voit pas qu'une unité est blessée.

**Cette task demande des décisions de DESIGN.** Chaque section nomme ce qu'une spécification doit
trancher (`plateau.md`) : les ⚖️ ci-dessous sont **à poser à Raulnet au lancement**, avec une
proposition, et la task ne dessine rien avant sa réponse. Le thème est Neon Rift
(`.local/design/`, `docs/getdesign.md`) : on surcharge ce qui n'existe nulle part, jamais ce que le
thème dirait autrement (`.agent/frontend.md`).

## 1. Les sept états d'une unité (`#unite-blessee`)

| État | Champ servi | Posé sur le nœud | Règle |
|---|---|---|---|
| blessée | `damage` + `might` | `data-damage` / `data-might` | 143.1, 142.4.b |
| renforcée | `might` seule | `data-might` | 477.3, 807.1.d.1 |
| porteuse d'un compteur | `buffed` | `data-buffed` | 426, 704 |
| équipée | `attachments[]` avec `mightBonus` | `data-attachments` | 718, 719, 434.1.b |
| Empowered | `empowered` | `data-empowered` | 441.1.a |
| Stunned | `stunned` | **rien** | 423.1.a |
| interdite de Move | **rien** — l'absence du geste | **rien** | — |

Cinq producteurs font bouger la **même** `might` (un `+X this turn`, un compteur, un Might Bonus
d'attaché, une Empowered Ability, un niveau d'XP) : un écran qui les dessinerait séparément
afficherait deux fois le même fait. **Stunned** ne déplace aucun nombre servi : il annule une
contribution de Combat (423.1.b), donc l'écran doit dire « ne frappera pas » **sans toucher au
chiffre**.

**⚖️ n°1** — la Might : **A**, un seul nombre, la Might courante, coloré selon qu'il est au-dessus
ou au-dessous de l'imprimé, et le détail des causes dans le panneau de détail (`I`) ; B, un badge
par cause. **A**.
**⚖️ n°2** — les dégâts : **A**, le couple « dégâts / Might » en toutes lettres sur la carte
(« 2 / 5 ») ; B, une jauge. **A** — la règle parle en nombres.
**⚖️ n°3** — l'équipement : **A**, l'empilement de la 434.1.b, l'Effect Text et le Might Bonus de
chaque attaché visibles sous le porteur ; B, un compteur d'attachés et le détail au survol. À
trancher sur maquette.

## 2. Ce qui vit sur le joueur

- **l'XP** (`#lxp-nest-pas-dessinee`) : `seats[i].xp`, public (729.2). Ce n'est pas un point de
  victoire ; où se pose une **ressource** de joueur ?
- **le tour supplémentaire** (`#un-tour-supplementaire`) : `state.turnQueue` n'est pas dans la
  projection. Servir le prochain siège et le marqueur de tour inséré (738), puis le rendre ;
- **un Score interdit** (`#deux-fenetres-du-tour-au-navigateur`, Tianna) : le Battlefield change de
  contrôleur et le compteur ne bouge pas, sans un mot.

## 3. Ce qui vit sur une carte ou sur le tour

- **une valeur de Prevent** (`#une-valeur-de-prevent`) : « prévient encore N », servi brut dans
  `state.activeEffects`, absent de la projection ;
- **les fenêtres du tour** : l'Énergie ignorée de Guerilla Warfare et de Jayce, le `[Repeat]`
  accordé, ne se lisent qu'à travers un prix ;
- **pourquoi une carte est grise** (`#pourquoi-pas-jouable`) : `unplayable` est servi par carte de
  la main, et seul le menu contextuel le dit.

## 4. Ce qui n'a aucune case

- **le Bannissement** (`#le-bannissement-na-aucune-case`, 108.6) : zone publique, aucun champ de
  projection, aucun tiroir ;
- **une révélation** (`#ce-quune-revelation-montre`, 424.1) : publique et temporaire, elle passe
  **entre deux snapshots** et l'écran ne la voit jamais.

**⚖️ n°4** — une information temporaire : **A**, la consigner au **journal** de la partie comme un
fait de résolution lisible après coup (sans en faire une décision de siège) ; B, une surimpression
éphémère. À trancher : A touche à la doctrine « une décision n'est pas un événement »
(`.agent/database.md`), donc à un ADR.

## 5. La surimpression de la Chain et le Trash (`#refonte-chaine-et-trash`)

Décision Raulnet du 2026-09-03 : à refaire **après les mécaniques**, sur spécification. La pile est
juste et devenue trop dense. Cette task **produit la spécification** à partir de ce que
`projection.chain` sert (`items[].card/source/status/suspended/choices`), la soumet, puis l'écrit.

## Ce qui existe (fichiers)

- `public/js/session/board.js` (`#la-garnison`), `cards.js` (`#la-troisieme-marque`), `chain.js`,
  `trash.js`, `chrome.js`, `turn.js`, `preview.js`, `journal.js` ;
- `public/css/rb-bd-*.css`, `templates/` de la vue de partie, `.local/design/board-kit.html`,
  `.local/design/boardgame_ux.md`, `docs/getdesign.md` ;
- `RiftboundSessionProjection.php`, `RiftboundBaseView.php`, `RiftboundBattlefieldView.php` ;
- `.agent/plateau.md`, `.agent/frontend.md`, `src/Plugin/Riftbound/.agent/routing.md`.

## Tranches

- **T0 — les ⚖️** posés à Raulnet, avec une maquette statique par question (HTML dans
  `.local/design/`, jamais dans le dépôt suivi). Rien ne se dessine avant.
- **T1** — les sept états d'une unité.
- **T2** — ce qui vit sur le joueur, sur une carte, sur le tour (projection + rendu).
- **T3** — le Bannissement et l'information temporaire.
- **T4** — la spécification puis la refonte de la Chain et du Trash.
- **T5 — les parcours** : chaque état a un plateau pré-monté et un parcours qui le **voit** ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T6 — la documentation** : « Les remontées au design encore ouvertes » de `plateau.md` réécrites
  au présent, et le bilan du plan 28.

## Sortie attendue

Une partie d'OGS ou d'OGN se lit à l'écran sans ouvrir le journal ni le panneau de détail pour
savoir dans quel état est une unité. Couverture des effets inchangée. Un schéma est possible si
`turnQueue` ou une information temporaire doivent être stockés autrement qu'aujourd'hui ; un ADR
si le journal gagne des faits de résolution.
