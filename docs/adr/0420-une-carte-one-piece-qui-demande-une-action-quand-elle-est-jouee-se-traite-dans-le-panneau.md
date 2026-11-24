# ADR 0420 — Une carte One Piece qui demande une action quand elle est jouée se traite dans le panneau

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md`

## Contexte

Les effets des cartes se montent en dernier (ADR 0419). Leurs demandes au joueur — cibler, choisir une option, payer un
coût, appliquer ou non, choisir lequel de plusieurs effets — sont cadrées dans les fiches E6/4.16, 4.17 et 4.18.
Le plateau a un panneau latéral : le journal, « En jeu », la Demande.

## Décision

Toute carte qui demande une action au moment où elle est jouée est traitée **dans le panneau** : la carte y est
montrée, la question y est posée, la réponse s'y donne. C'est vrai aussi d'une carte qui a plusieurs effets : le choix
ou l'ordre de ses effets se fait dans le panneau.

**Précision du même jour — le panneau quand il suffit, la fenêtre sinon, comme dans l'épreuve.** Il y a plusieurs cas de
figure. Un effet qui fait consulter la pioche a sa fenêtre (la fenêtre de consultation de l'épreuve) : elle reste. Quand
le panneau suffit à poser la question, c'est le panneau. Le partage entre les deux est celui que fait l'épreuve
(`.local/design/onepiece/op-anim-kit.html`) : elle fait foi cas par cas.

## Conséquences

- Le plateau reste lisible en entier pendant une question posée dans le panneau ; seules les demandes que l'épreuve
  ouvre en fenêtre (consulter et ranger des cartes d'une pile) s'ouvrent par-dessus lui.
- Les cartes à désigner sur le plateau restent surlignées sur le plateau ; la question, le compte, la validation et le
  refus sont dans le panneau.
- Les fiches E6/4.16, 4.17 et 4.18 suivent cette décision ; pour chaque genre de demande, l'agent relève
  dans l'épreuve si elle la pose dans le panneau ou en fenêtre, publie la table dans la fiche, et la suit.

## Corps

Toutes les cartes qui demanderont une action au moment où elles sont jouées seront traitées dans le Panel, si une carte
a plusieurs effets, etc.

Attention il y a plusieurs cas de figure, certaines cartes ont pour effet de consulter la pioche, dans ce cas il y a une
modal pour ça, mais si le panel est suffisant on utilise le panel. Comme dans le template HTML.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, en validant les fiches du premier temps du montage du plateau.
