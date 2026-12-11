# Feature: Campagne multi-decks — métrique de débit PHP

## Objectif
Une commande qui enchaîne plusieurs paires de decks et publie un rapport agrégé
(taux par paire + moyenne pondérée + écart-type + **débit mesuré en parties/s**).
Sert de métrique de référence pour décider si PHP reste suffisant à chaque évolution.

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

## Notes
- Le débit PHP actuel de référence : **1,51 partie/s** (`game:simulate`), **0,284** (`game:measure`)
- À chaque évolution majeure, relancer la campagne et publier l'écart de débit dans `.agent/mesures.md`
