# Task 49 — le tableau des motifs de refus sur l'accueil

**Cadrée le 2026-08-30 (demande Raulnet : « le tableau des motifs, et ensuite les trois
chiffres »).** Première des deux tasks « suivi moteur sur la homepage » ; la task-50 (la ligne de
santé) vient APRÈS et s'appuiera sur ce que celle-ci pose. Front + un service lecteur, **zéro
moteur, zéro schéma, zéro JS attendu** (rendu Twig côté serveur).

## Le fait

`riftbound:effects:coverage` écrit à CHAQUE passage `var/effects-coverage-run.json` — posé avec
« même contrat que `var/kpi-coverage-run.json` : un écran lit une mesure, il n'en recalcule jamais
une » dans son propre docblock — et **personne ne le lit** : aucun service ne le consomme, aucun
écran ne l'affiche. C'est un journal écrit pour un lecteur qui n'est jamais venu.

L'accueil, lui, est déjà une **console** (archétype G, `docs/getdesign.md` §8.4 — « que des
chiffres réels, tous menant à leur source ») : `HomeController` compose un bloc « Pipeline
health » depuis des lecteurs de journaux (`CardAstPipelineHealth`, `KpiCoverageHealth`, composés
par `RiftboundPipelineHealth` derrière `PipelineHealthInterface`), et sa règle est écrite dans son
docblock : *rien n'est recalculé ici ; un accueil qui relance un pipeline est un accueil qu'on
n'ouvre plus*.

## Mesure d'entrée (2026-08-30, `main` = task-44 mergée)

Le journal porte DÉJÀ tout ce qu'un tableau demande — **aucune tranche « enrichir le journal »** :
`measuredAt`, `totals {corpus: 1180, playable: 19, effectFree: 125, refused: 1036, inert: 6}`,
`refusals` (les **9** motifs, chacun détaillé par sous-motif), `playable` (19 entrées), `inert`.
**Vérifier la forme exacte des feuilles de `refusals` avant d'écrire le lecteur** (comptes ?
listes de cartes ?) — c'est la première chose que la task mesure, pas une hypothèse.

## Références

- `src/Controller/HomeController.php` (le contrat de la console), `templates/home/index.html.twig`
  (le bloc « Pipeline health », les composants `rb-health` / `rb-hud-title`).
- `src/Plugin/Riftbound/Service/KpiCoverageHealth.php` — **le calque** : lecteur d'un journal,
  chiffre daté, absent = « jamais mesuré ici » avec la **commande exacte** (§14.3), jamais une
  table vide. `RiftboundPipelineHealth`, `App\Core\Contract\PipelineHealthInterface`,
  `App\Core\Health\HealthCheck`.
- `RiftboundReportEffectCoverageCommand` (`#pendant`, `#lire`, et la constante `JOURNAL`).
- `.agent/frontend.md` (Bootstrap 5.3 seul, thème Neon Rift jamais édité, aucune couleur
  littérale, aucun `style=""`, surcharges dans `app.css` commentées), `.agent/routing.md` (thin
  shell), `.agent/conventions.md`.

## Spécification — une tranche

1. **Un lecteur côté plugin** (`Service/`, voisin de `KpiCoverageHealth`) qui lit le journal et
   rend le tableau des motifs : par motif, le **compte de cartes** et les **têtes** (les 3-4
   sous-motifs les plus fournis, comme la sortie console). Trois états, chacun testé : journal
   présent, absent (la commande exacte à relancer, §14.3), illisible (une levée, jamais une table
   à moitié).
2. **La couture Core/plugin est le ⚖️ résolu d'avance** : le Core ne connaît ni le CardAst ni un
   motif de refus. La forme qui traverse est **générique** — soit un second contrat Core à côté de
   `PipelineHealthInterface` (des lignes `{label, count, detail, url?}` + une date), soit une
   extension du contrat existant si sa forme le permet sans le tordre. Aucun numéro de règle,
   aucun mot du vocabulaire Riftbound **interprété** côté Core : le Core transporte des chaînes
   opaques, le gabarit les imprime — la doctrine de `session_decisions.kind`.
3. **L'affichage** : un bloc de la console (placement selon §8.4 — lire la spec avant de choisir),
   titre du registre existant, tableau Bootstrap avec les tokens du thème. Le `measuredAt` est
   affiché (« un chiffre sans sa date laisserait croire qu'il vaut pour le code d'aujourd'hui »),
   et chaque ligne dit son identifiant de motif TEL QUEL — imprimé, jamais traduit : c'est ce qui
   garde `effects:coverage`, la roadmap et l'écran d'accord sur le même mot. Total refusées en
   pied ou en tête (1 036), qui doit DESCENDRE — reprendre la phrase du rapport.
4. **Si un composant manque au thème** : surcharge minimale dans `app.css`, chaque règle
   commentée, remontée au design écrite dans le dossier — jamais une édition du thème.

## Mesure de fin

`make test` +N (test fonctionnel de l'accueil : le tableau rend les 9 motifs depuis un journal de
fixture, l'état absent rend la commande ; test unitaire du lecteur), `make test-suites-check`
(chaque test dans exactement une suite), `make stan` (baseline inchangée), `make cs` ;
`riftbound:effects:coverage` rejouée une fois pour un journal frais et l'écran vérifié dessus
(capture ou description). Documentation : ce dossier (section « livrée »), et le docblock de la
commande mis à jour (« le journal a un lecteur depuis la task-49 »).

## Hors périmètre — nommé

La ligne « Pipeline health » trois chiffres (task-50) ; tout croisement avec `ast-gaps` ou
`kpi:coverage` (la vue transversale est une autre question) ; un rafraîchissement JS ; toute
écriture du journal (la commande reste seule à écrire).
