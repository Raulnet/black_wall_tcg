# ADR 0800 — Les gestes du CPU jouent à la vitesse du joueur

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question reposée le 2026-12-13) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.21-le-tour-de-l-adversaire.md`

## Contexte

L'ADR 0782 retenait la vitesse 1,5 du guide sur une description fausse de Fable (« plus rapide ») : `--ca-speed` multiplie les durées, 1,5 ralentit.

## Décision

Les gestes du CPU jouent à la vitesse normale (`--ca-speed: 1`) ; la tenue entre deux pas sans geste reste, à cette vitesse.

## Conséquences

- Remplace la moitié « vitesse 1,5 » de l'ADR 0782 ; sa moitié « tenue » reste.
- Écart nommé au guide du kit, qui donne 1,5 au geste adverse rejoué.

## Corps

La question posée par Fable :

> « Forme 23 à reprendre — la vitesse des gestes du CPU. Je t'ai écrit que la vitesse 1,5 du guide était « plus rapide que tes propres gestes » : c'est l'inverse. Le guide dit : « `--ca-speed` : `1` normal · `.6` rapide (réglage du joueur) · `1.5` geste adverse rejoué · `3` lente (épreuve) », et chaque durée est MULTIPLIÉE par ce nombre. À 1,5, les gestes du CPU durent donc une fois et demie plus longtemps que les tiens, et la tenue entre deux pas sans geste dure environ 1,5 s. L'agent a peint 1,5 comme le guide (non fusionné). Que veut-on ? »

La réponse de Raulnet :

> « 1 : la même vitesse que moi »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
