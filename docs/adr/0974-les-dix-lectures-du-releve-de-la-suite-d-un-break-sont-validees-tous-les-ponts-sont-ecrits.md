# ADR 0974 — Les dix lectures du relevé de la suite d'un BREAK sont validées, tous les ponts sont écrits

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md)

## Contexte

La fiche E18/2.2 livre la clef `after` : sur chaque parcours et chaque début de chaîne interrompus, le nouveau plan ouvert et l'ancien rejoint, avec l'écart et le pont (synthèse `3.7`). Son agent a posé dix lectures ; aucune ne contredit ni ne restreint une décision écrite, les 1 à 3 complètent le contrat de la 1.2, qui se taisait. Fable a mergé la fiche dans la nuit du 30 au 31 sur l'accord de Raulnet pour cette nuit, les lectures « retenues en attendant » ; Raulnet les a gardées le matin, fiche par fiche. Avant de les garder, Raulnet a demandé le poids réel sur les campagnes 33 et 34.

## Décision

Les dix lectures sont gardées :

1. Quand une même carte se lie à l'ancien plan et commence à rejouer son dernier pas, le retour est le lien.
2. De deux fois de rejouer qui partent de la même carte, on lit celle que le parcours lirait, la plus longue puis la plus grande value.
3. Un counter d'une seule carte n'est rejoué que s'il a encore agi.
4. Un pas est rejoué quand un autre play du même pool et de la même intention l'est.
5. Toutes les cartes d'un pont sont écrites, sans limite.
6. `after` s'écrit sur les débuts de chaîne dès que `starts` est demandée avec lui, des deux sièges.
7. `after` se demande sans aucun play nommé.
8. Une partie finie au tour même où la fenêtre se ferme est comptée interrompue, sans aucun des deux faits.
9. La seconde passe de la série demande `after` d'office.
10. Le formulaire offre la case sans champ pour les noms.

## Conséquences

- **Les ponts pèsent moins de 1 % de la synthèse** (lecture 5), lu par Fable sur les campagnes 33 et 34 : 0,16 Mo sur 19,67 (1 256 ponts) et 0,09 Mo sur 11,38 (518 ponts) ; 2 cartes à la médiane, 16 et 18 au plus, 110 ponts de plus de cinq cartes dans chacune. Un pont additionne les cartes de toutes les parties de sa ligne : il est borné par les cartes de la liste, pas par le volume.
- **`after` pèse 6 à 8 % de la synthèse, dont 94 % sur les débuts de chaîne**, que rien ne lit encore (lecture 6) : 1,55 Mo et 0,70 Mo, contre 2 % mesurés sur 32 parties. Si la 3.1 ne s'en sert pas, c'est le premier endroit où alléger. La part la plus lourde est la liste des nouveaux plans ouverts.
- **« N'a rien rejoint » et « n'en a pas eu le temps » sont un même compte** (lecture 8) : les séparer demanderait une version de plus de la synthèse.
- **La value d'un retour penche vers le haut** (lecture 2), comme celle d'un pas.

## Corps

Raulnet, 2026-12-31 :

> « lit les poids »
>
> « oui aux dix lectures, présente la 2.5 »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
