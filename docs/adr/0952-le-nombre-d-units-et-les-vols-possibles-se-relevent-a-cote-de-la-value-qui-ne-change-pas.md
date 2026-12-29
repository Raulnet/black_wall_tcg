# ADR 0952 — Le nombre d'Units et les vols possibles se relèvent à côté de la value, qui ne change pas

**Date** : 2026-12-29
**Statut** : acceptée ; applique l'[ADR 0948](0948-une-chaine-peut-n-avoir-pour-but-que-la-power-ou-le-nombre-d-units-le-nombre-d-units-est-un-kpi-a-part-de-la-power.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md`](../tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md)

## Contexte

L'ADR 0948 pose le nombre d'Units comme un KPI à part de la Power et laisse sa mesure à cadrer. Fable a proposé quatre points, chacun avec une recommandation ; Raulnet les a gardés tous les quatre.

## Décision

1. **On compte deux nombres**, par joueur et par tour, lus au même moment et avec le même filtre que la Power : le nombre d'Units qui peuvent attaquer, et les Gigs que ce field peut voler en un tour, soit pour chacune de ces Units ⌊Power ÷ 10⌋ + 1, et 0 à Power 0 (règle 9.20.1.2 de Cyberpunk TCG).
2. **La value d'une chaîne ne change pas.** Les deux nombres sont une mesure à côté, sur la ligne d'une chaîne, comme la Power jouée ou les Gigs volés.
3. **Un counter écrit aussi le nombre d'Units retirées et les vols possibles retirés**, sans septième cible : c'est la même prise que la Power, lue autrement.
4. **Une fiche nouvelle dans E17, la 2.10**, qui dépend de la 2.9 et se livre avant la 4.3, dont les campagnes demandent ce relevé.

## Conséquences

- **Les vols possibles sont un plafond** : ils ignorent les blockers et le nombre de Gigs que l'adversaire a encore.
- **Les campagnes déjà jouées restent comparables**, et les cent chaînes gardées ne bougent pas : l'ajout est compatible (ADR 0911).
- **Faire entrer ces nombres dans la value reste ouvert.** Les campagnes de la fiche 4.3 diront combien de chaînes posent des Units sans creuser de value ; Raulnet décide ensuite. La Power y est déjà comptée, un point par Power.
- **Le classement d'un counter entre la Power prise et les vols retirés** se tranche à la fiche 3.2, sur des nombres réels.
- **Hors d'E17** : le nombre d'Units de chaque côté comme fait public que le siège lit pour choisir son play, qui est du livre de croyance (E19, ADR 0942).

## Corps

Les quatre points tels que Fable les a posés, puis Raulnet, 2026-12-29 :

> « oui aux quatre points, cadre la fiche 2.10 »

## Origine

Rédigé le 2026-12-29 depuis la conversation. Les quatre points sont une proposition de Fable, gardée par Raulnet sans changement.
