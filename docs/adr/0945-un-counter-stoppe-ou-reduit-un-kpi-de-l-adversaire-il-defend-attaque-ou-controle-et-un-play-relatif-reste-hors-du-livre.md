# ADR 0945 — Un counter stoppe ou réduit un KPI de l'adversaire ; il défend, attaque ou contrôle, et un play relatif reste hors du livre

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md) et cadre les fiches E17/1.5, 2.9 et la reprise de la 2.2
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md`](../tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md)

## Contexte

L'ADR 0941 a fait du counter une catégorie de play, sans dire à quoi le relevé d'une campagne le reconnaît. Fable a d'abord proposé « une carte du siège agit sur une carte ou une attaque adverse », puis « la carte touchée est un maillon d'une chaîne adverse ». Raulnet a corrigé les deux en quatre réponses, qui font le cadrage.

## Décision

- **Un counter stoppe ou réduit la progression d'un KPI de l'adversaire.** Sa chaîne en est un parmi d'autres : sa Power, ses Gigs, ses €$, ses cartes, son tempo.
- **Un counter dit ce qu'il a réduit**, et peut réduire plusieurs choses à la fois.
- **Un counter a une forme, parmi trois :**
  - **défendre** : répondre à ce que fait l'adversaire, comme un blocker qui bloque ;
  - **attaquer** : retirer à l'adversaire de quoi agir, comme une carte qui réduit sa capacité d'attaque ;
  - **contrôler** : une défense sous forme d'attaque, qui interdit une action à l'adversaire. *MaxTac Suppression Team* empêche ses nouvelles Units d'attaquer le tour où elles sont jouées, ce qui bloque Go Solo et {Adrenaline}. Ni sa Power ni ses Gigs ne changent : c'est son tempo qui est réduit.
- **Une chaîne peut être un counter** : c'est pourquoi un play porte une ou deux catégories (ADR 0941).
- **Un play relatif n'est pas un play du livre** : c'est un play standard, le plus pertinent à ce moment. Une attaque ordinaire qui vainc une Unit adverse en est un, sauf si elle fait un BREAK de la chaîne adverse, auquel cas c'est un counter.

## Conséquences

- **Le relevé d'une campagne ne lit pas l'intention, il compte les faits.** Tout acte d'une carte du siège qui réduit un KPI de l'adversaire est relevé comme counter, avec sa value ; la coupe garde les plus forts, et eux seuls entrent au livre. Une attaque qui vainc une Unit sans peser sur la partie n'a pas de value et n'y entre pas : elle reste ce que le siège joue comme play relatif. Cette lecture est de Fable, pour tenir ensemble « une attaque ordinaire est un play relatif » et « j'attaque pour réduire ta capacité d'attaque est un counter » ; la fiche 1.5 la repose à Raulnet.
- **Un counter se nomme par les cartes du siège, une à quatre, ce qu'il réduit et sa forme.** La carte adverse touchée n'est pas nommée : elle change à chaque partie, et l'adversaire se lit déjà par sa signature de domaines.
- **Un counter d'une seule carte ne peut pas être une chaîne** : ceux-là ont leur propre liste et leur propre limite, à part des cent chaînes.
- **La value ne voit le tempo qu'en partie** (corrigé le 2026-12-29 à la livraison de la fiche 1.5) : une Unit interdite d'attaquer sort de la Power d'attaque adverse au tour où elle est retenue, mais la value d'un counter relève l'adversaire au tour suivant, quand cette Unit peut de nouveau attaquer. La fiche 1.5 dit ce que le moteur relève à la place : la Power qu'une interdiction a empêchée d'attaquer.
- **Un contrôle ne fait rien d'observable quand il dissuade** : une interdiction en place empêche sans exécuter aucune instruction. La fiche 1.5 dit comment il se compte.
- **Trois fiches** : 1.5, le contrat d'un counter ; 2.9, son relevé en Rust ; 2.2, le relevé du contre, reprise sur ce contrat, le contre subi par le début d'un siège étant le counter de l'autre.
- **Le play relatif se cadre avec E19** : c'est ce que le siège joue hors de son livre.

## Corps

Raulnet, 2026-12-29, à la question « une attaque ordinaire qui vainc une Unit adverse est-elle un counter ? » :

> « Une attack ordinaire qui vainc une Unit adverse est juste un mono coup, Sauf si cette attack "BREAK" la chain adverse dans ce cas c'est un "counter", Mais çà peut être un "PLAY" "RELATIF", ce n'est pas un play du playbook, mais un play standard le plus pertinens à ce moment »

Puis, à « un counter touche-t-il forcément une chaîne adverse ? » :

> « Alors il y à plusieur distinction, on peut Counter plusieur Choses, Une chains adverse, çà progression de power, sont gain de gig, etc... Globalement un counter "STOP/Reduis" la progression d'un KPI de l'adversaire »

Puis :

> « Et evidement on peut avoir 2 forme de counter Je defend avec un blocker pour le prochain tour ou J'attack avec une carte pour reduire ta capacité d'attack, etc... Un counter peu avoir plusieur Form a Defendre plus FORT ou ATTACKER plus FORT. C'est pourquoi une Chains peut être un combo ou un counter »

Puis :

> « sa forme peut être : Defendre, Attacker, ou Control, Control est une form de défense sous form d'attack Example MaxTac suppression, qui interdit au nouvelle unit d'attaquer durant leur tour, çà bloque GO SOLO et Adrenaline. Gloablement çà ne change pas le power les gig ou autre, MAis çà reduis le TEMPO de l'adversiare »

## Origine

Rédigé le 2026-12-29 depuis la conversation. Sont des lectures de Fable, que Raulnet n'a pas tranchées mot pour mot : le relevé qui compte tout et la coupe qui choisit ; la carte adverse non nommée ; la liste et la limite à part ; le découpage en trois fiches. La fiche 1.5 les repose.
