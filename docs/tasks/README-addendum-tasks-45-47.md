**Les tasks 45-47 sont hors série et préparatoires** (cadrées le 2026-08-26) : elles ne traduisent
pas la guideline mais préparent l'arrivée d'un **nouveau Set** (≈ fin octobre 2026) et de son PDF de
règles. Constat de départ : `RULES_INDEX.md` indexe par numéro de **ligne** et se périme en silence ;
la conversion PDF → Markdown n'est écrite nulle part ; rien ne dit ce qui change entre deux versions du
règlement, ni ce que ça touche dans un dépôt qui cite les règles par numéro partout. Ordre strict :

```
45 Index par numéro de règle, --check, make rules-check     (prérequis : plus aucune ligne nulle part)
        │
46 Ingestion : diff-rulebook, conversion rejouable,          (le runbook « Mettre à jour le règlement »
   version servie en base, runbook dans le CLAUDE.md          du CLAUDE.md du plugin)
        │
47 Impact : cite-rulebook, rules-impact, répétition à blanc  (qui cite quoi ; rien n'est oublié)
```

Les trois se finissent **avant** le PDF : la 47 se termine par un rejeu à blanc du chemin complet
sur un règlement synthétique, et c'est ce rejeu qui dit si le projet est prêt. Le Set lui-même ouvrira
deux tasks jumelles, non écrites ici : « les règles nouvelles du Set » (créée par le rapport d'impact)
et « ingérer un nouveau Set de cartes » (le pipeline CardAst, `docs/CARDAST.md`).
