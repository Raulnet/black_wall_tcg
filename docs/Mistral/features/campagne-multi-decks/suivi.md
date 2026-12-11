# Feature: Campagne multi-decks — métrique de débit PHP

## Objectif
Une commande qui enchaîne plusieurs paires de decks et publie un rapport agrégé
(taux par paire + moyenne pondérée + écart-type + **temps par partie en s**).
Sert de métrique de référence pour décider si PHP reste suffisant à chaque évolution.

## Découplage moteur — la campagne est indépendante de l'implémentation

```
riftbound:game:campagne
  → CampaignInterface (contrat Core)
    → GameSimulatorInterface (contrat Core)
      ├── RiftboundGameSimulator      ← PHP aujourd'hui
      └── RiftboundNativeSimulator    ← C++/Rust demain, même contrat
```

La campagne ne connaît pas le moteur : elle passe par `GameSimulatorInterface`.
Brancher un simulateur natif ne change **aucune ligne** de la campagne —
elle mesurera automatiquement le nouveau débit. C'est la jauge objective
PHP vs natif pour l'axe E2.

## User stories
- [ ] En tant que développeur, je lance une campagne sur N paires de decks et j'obtiens un rapport lisible
- [ ] En tant que développeur, je vois le débit global (parties/s) pour juger la pertinence de PHP
- [ ] En tant que développeur, je peux rejouer la même campagne avec une graine fixe (reproductibilité)
- [ ] En tant que développeur, je consulte le dernier rapport sur la homepage (tableau de bord de suivi)

## Vagues

### V0 — Questions ouvertes
- [ ] 0.1 — Liste des questions à trancher avant V1

### V1 — Contrats
- [ ] 1.1 — `CampaignInterface` (contrat Core)
- [ ] 1.2 — `CampaignReport` (modèle de sortie)
- [ ] 1.3 — Format du fichier de paires (`paires.txt`)
- [ ] 1.4 — Fixtures de test

### V2 — Services logiques
- [ ] 2.1 — Parseur de fichier de paires
- [ ] 2.2 — Agrégateur de résultats (moyenne, écart-type, débit)
- [ ] 2.3 — Calcul du débit (parties/s, temps total)

### V3 — Services métier
- [ ] 3.1 — Orchestrateur de campagne (boucle sur les paires, appelle le simulateur)
- [ ] 3.2 — Générateur de rapport (markdown/JSON)

### V4 — Exposition
- [ ] 4.1 — Commande `riftbound:game:campagne`
- [ ] 4.2 — Option `--output` pour le fichier de rapport
- [ ] 4.3 — `GET /api/campaigns/latest` + rendu homepage (tableau de bord)
- [ ] 4.4 — Option `--workers=N` : parallélisme par processus (1 worker = 1 cœur)

## Statut
| Task | Livré | Prêt à tester | Testé | Écart publié |
|---|---|---|---|---|
| 0.1 | ✅ | ✅ | ✅ | — |
| 1.1 | ✅ | ✅ | ✅ | — |
| 1.2 | ✅ | ✅ | ✅ | — |
| 1.3 | ✅ | ✅ | ✅ | — |
| 1.4 | ✅ | ✅ | ✅ | — |
| 2.1 | ✅ | ✅ | ✅ | — |
| 2.2 | ✅ | ✅ | ✅ | — |
| 2.3 | ✅ | ✅ | ✅ | — |
| 3.1 | ✅ | ✅ | ✅ | — |
| 3.2 | ✅ | ✅ | ✅ | — |
| 4.1 | ✅ | ✅ | ✅ | — |
| 4.2 | ✅ | ✅ | ✅ | — |
| 4.3 | ✅ | ✅ | ✅ | — |
| 4.4 | ✅ | ✅ | ✅ | voir mesures ci-dessous |

## Notes
- Le débit PHP de référence à la task-36 : **1,51 partie/s** (`game:simulate`), **0,284** (`game:measure`)
- À chaque évolution majeure, relancer la campagne et publier l'écart de débit

## Mesures constatées (2026-12-11)

| Campagne | Parties | Durée | s/partie | Pic mémoire |
|---|---|---|---|---|
| 2 paires × 5 graines | 10 | 111,1 s | 11,1 s | 383 Mo |
| 10 paires × 5 graines | 50 | 364,7 s | 7,29 s | 1 029 Mo |
| 5 paires × 1 graine | 5 | 40,6 s | 8,12 s | 197 Mo |

**Constat** : le simulateur PHP met **6 à 12 s par partie** selon les decks (decks lourds type Viktor/Voilbear plus lents que aggro type Vex). C'est **×10 à ×17 plus lent** que la mesure task-36 (0,66 s/partie). À ce rythme, une campagne de 1 000 parties prend ~2 h. Le parallélisme ×8 (E1.4) ramènerait à ~15 min. Le natif (E2) reste conditionné par ce chiffre.

Rapports : `var/campaign-10decks.md`, `var/campaign-5paires.md`

### Test parallélisme `--workers=10` (2026-12-11)

| Mode | 10 paires × 5 graines | s/partie | Pic mémoire |
|---|---|---|---|
| Séquentiel (`--workers=1`) | **364,7 s** | 7,29 s | 1 029 Mo |
| Parallèle ×10 (`--workers=10`) | **472,8 s** | 9,46 s | 207 Mo |

**Constat** : dans le container Docker actuel (1 cœur alloué), le parallélisme ×10 est **contre-productif** (×1,3 plus lent) car les 10 processus se partagent le même cœur. Le parallélisme ne paiera que sur une machine avec N cœurs réels (hors container mono-cœur). La mémoire pic est divisée par ~5 (207 Mo vs 1 029 Mo), ce qui est un bénéfice même en mono-cœur.
