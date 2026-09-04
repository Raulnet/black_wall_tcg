# ADR 0038 — Le critère qui nomme LA chaîne d'un deck

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-14, amendé le 2026-08-16)
**Task** : `docs/tasks/task-14-deriveur-de-playbook-v1.md`

## Contexte

Le dériveur a produit une comparaison chiffrée EN REFUSANT de trancher, et il fallait dire laquelle des chaînes candidates un deck joue.

## Décision

Trois temps : borner les candidates à la nature `trigger_enabling`, retenir celle au plus haut plafond, départager par la probabilité d'assemblage — puis (amendement) écarter celles dont TOUS les couples sont `nominal`.

## Conséquences

- Le contrôle qui valide la décision : sur `Zed Lex 1` le critère retrouve `event:move_completed`, la chaîne qu'un humain avait étudiée à la main, sans qu'on le lui ait dit.
- Les chaînes `indeterminate` restent ÉLIGIBLES : `nominal` est une démonstration, `indeterminate` un trou de grammaire — un plan ne se décide pas sur ce que le corpus n'a pas su lire.
- Un défaut trouvé en appliquant la décision : un playbook qui survit à sa dérivation se lit comme un plan courant, donc le dériveur RETIRE ce qu'il ne dérive plus.
- Une égalité sur les DEUX mesures reste un refus bruyant ; aucun deck n'y tombe.

## Corps

- [x] **Le ⚖️ n°1 — le critère qui nomme LA chaîne — tranché (Raulnet, 2026-08-15)**, sur la
      comparaison chiffrée que le dériveur a produite **en refusant**. Deux temps :

      1. **les candidates sont bornées à la nature `trigger_enabling`** — ce que les étapes 10 et 12
         appellent une chaîne ; `zone:` et `resource:` sont `cost_enabling` et sortent ;
      2. **la retenue est celle au plus haut plafond** (étape 12), départagée par la **probabilité
         d'assemblage** du KPI 6.

      Le premier temps fait disparaître le reproche qu'on faisait au second : hors des clefs
      `event:` le plafond n'existait pas, donc il ne triait pas — borné, il est toujours défini. Et
      il écarte `zone:self:hand`, qui gagnait la colonne assemblage sur plusieurs decks **par sa
      largeur** et non par ce qu'il décrit.

      **Le contrôle qui valide la décision** : sur `Zed Lex 1` le critère désigne
      `event:move_completed` — la chaîne que l'étape 10 avait étudiée à la main. La dérivation
      retrouve le plan qu'un humain avait nommé, sans qu'on le lui ait dit.

      **Corpus** : 9 decks sans chaîne (aveu, pas de playbook), 11 à chaîne unique, 14 tranchés par
      le critère → **25 playbooks sur 34**. L'oracle est écarté nommément comme critère de
      sélection (un plafond n'est jamais une stratégie). Une égalité sur les **deux** mesures reste
      un refus bruyant ; aucun deck n'y tombe aujourd'hui.

      > **Ce décompte date du jour de la décision et n'est pas retouché** — le corpus est passé à
      > **35 listes / 26 playbooks** avec l'arrivée de `kennen_miracle_yt`, tranché par le critère
      > comme les 14 autres (deux candidates, `event:move_completed` gagne au plafond). Un chiffre
      > remplacé en silence ne dirait pas ce qui l'a déplacé.

      **Un défaut trouvé en appliquant la décision, et il valait la tranche** : le bornage a fait
      perdre leur chaîne à **quatre** decks qui en avaient une avant, et leurs `.playbook.json`
      seraient restés sur le disque — `DeckPlaybookLoader` les aurait lus sans rien remarquer, et
      `deck_plan` aurait suivi un plan que la dérivation courante **refuse**. Un fichier généré qui
      survit à sa dérivation se lit exactement comme un fichier courant. Le dériveur **retire**
      désormais ce qu'il ne dérive plus, pendant de l'idempotence.

      **AMENDÉ le 2026-08-16 (Raulnet) — un TROISIÈME temps, et c'est la mesure de lien de
      l'étape 14.1 qui l'a rendu nécessaire** : les candidates dont **tous** les couples sont
      `nominal` sortent, sous un quatrième motif mesuré, `practically_inert`. Le critère ci-dessus
      retenait sur un deck une chaîne que la mesure démontre **inerte** — `Kai'Sa` suivait
      `event:permanent_killed`, dont les fournisseurs tuent du **gear** et les écouteurs sont des
      **unités** qui écoutent leur propre mort. Un plafond plus haut sur une chaîne qui ne se
      déclenche jamais n'est pas un plan.

      **Les chaînes `indeterminate` restent éligibles**, et c'est la borne du motif : `nominal` est
      une **démonstration**, `indeterminate` un trou de grammaire (`unrecorded`, tarifé dans
      `report-gaps`). Un plan ne se décide pas sur ce que le corpus n'a pas su lire — `Vex Champion
      Deck` garde donc son `event:unit_stunned` indéterminé 7/7.

      **Mesuré** : **25 playbooks** avant comme après, **un seul** change de plan (`Kai'Sa` →
      `event:card_played`, plafond ≤1, assemblage 0,0821, lien pratique 4/4). Les 25 fichiers
      bougent quand même, et c'est correct : le critère a changé pour tout le monde, donc une
      provenance qui ne bougerait pas serait fausse — `contentFingerprint` suit, ce que la task-15
      lui demande. Confronté dans le même geste (20 000 parties par case) : le nouveau plan **double
      sa colonne** (0,1695 / 0,1726 contre 0,0825 / 0,0822 pour `keep`) et coûte 0,0413 / 0,0045 de
      jouabilité T1, plus cher que les deux decks de l'étape 13 — publié tel quel.
      `document/deck-analyse/roadmap.md#etape-14-amendement`.

## Origine

`.agent/plan-de-deck.md` (lignes 77–132), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
