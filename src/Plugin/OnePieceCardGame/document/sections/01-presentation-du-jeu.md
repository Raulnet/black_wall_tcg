> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `01` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 1. Présentation du jeu

1-1. Nombre de joueurs

1-1-1. Ce jeu est essentiellement prévu pour être joué à deux joueurs, en duel. Ces règles ne permettent actuellement pas les parties à trois joueurs ou plus.

1-2. Fin de la partie

1-2-1. La partie se termine lorsque l'un des deux joueurs perd la partie. Quand l'adversaire d'un joueur perd la partie, le joueur qui n'a pas perdu remporte la partie.

1-2-1-1. Les deux conditions de défaite sont les suivantes :

1-2-1-1-1. Quand vous n'avez plus de cartes dans votre Vie et que votre Leader subit des dégâts.

1-2-1-1-2. Quand vous n'avez plus de cartes dans votre deck.

1-2-2. Quand l'un des deux joueurs remplit une condition de défaite, il perd la partie conformément au traitement des règles lors du prochain traitement des règles. (Voir 9. Traitement des règles)

1-2-2-1. Si le Leader d'un des joueurs subit des dégâts alors que ce joueur n'a plus de cartes dans sa Vie durant la partie, ce joueur remplit alors une condition de défaite.

1-2-2-2. Si l'un des joueurs n'a plus de cartes dans son deck durant la partie, ce joueur remplit alors une condition de défaite.

1-2-3. Chaque joueur peut abandonner à tout moment au cours d'une partie. Quand un joueur abandonne, il perd immédiatement et la partie prend fin.

1-2-4. Un abandon n'est affecté par aucune carte. De plus, un abandon ne peut être forcé par aucun effet de carte et une défaite par abandon ne peut pas être remplacée par un quelconque effet de remplacement.

1-2-5. Les effets de certaines cartes peuvent provoquer la victoire ou la perte d'une partie par un joueur. Dans ce cas, le joueur remporte ou perd la partie pendant le traitement de cet effet, puis elle prend fin.

1-3. Principes fondamentaux

1-3-1. Quand le texte d'une carte contredit les Règles complètes, le texte de la carte prime sur les Règles complètes.

1-3-2. Si un joueur doit effectuer une action impossible pour une raison quelconque, cette action n'est pas réalisée. De même, si un effet oblige un joueur à effectuer plusieurs actions dont certaines sont impossibles, le joueur effectue autant de ces actions que possible.

1-3-2-1. Si un objet doit passer à un état donné et qu'il s'y trouve déjà, son état reste inchangé et l'action n'est pas exécutée.

1-3-2-2. Si un joueur doit effectuer une action 0 fois ou un nombre négatif de fois pour une raison quelconque, cette action n'est pas réalisée. Une demande d'effectuer une certaine action un nombre négatif de fois n'équivaut pas à effectuer son action opposée.

1-3-3. Si l'effet d'une carte oblige un joueur à effectuer une action alors qu'un effet en cours empêche cette action, l'effet empêchant l'action primera toujours.

1-3-4. Si les deux joueurs doivent effectuer des choix simultanément pour une raison quelconque, le joueur dont c'est le tour choisit en premier. Une fois que ce joueur a effectué ses choix, l'autre joueur peut effectuer les siens.

1-3-5. Si une carte ou une règle oblige un joueur à choisir un nombre, le joueur doit choisir un nombre entier supérieur ou égal à 0, sauf indication contraire. Les joueurs ne peuvent pas choisir de nombres contenant des fractions inférieures à 1, ou des nombres négatifs.

1-3-5-1. Si une carte ou une règle mentionne une valeur maximale pour un nombre comme « jusqu'à... », le joueur peut choisir 0 tant qu'aucun nombre minimum n'est mentionné.

1-3-6. Si l'effet d'une carte modifie les informations d'une autre carte, les nombres sur celle-ci ne peuvent pas contenir de fractions inférieures à 1, sauf indication contraire ou mention dans les règles. Si un nombre autre que celui de la puissance devient négatif, il est considéré comme étant 0, sauf dans les cas où les informations sont ajoutées ou soustraites.

1-3-6-1. La puissance peut parfois être négative.

1-3-6-1-1. Même si la puissance d'une carte atteint une valeur négative, celle-ci n'est pas déplacée vers une autre zone telle que la Défausse, sauf indication contraire.

1-3-6-2. Lorsque la valeur du coût est modifiée par un effet, elle ne peut devenir négative que pendant le calcul. Le coût d'une carte devenu négatif est considéré comme étant de 0 en dehors du calcul.

1-3-6-2-1. Si une carte dont le coût est déjà négatif subit une nouvelle augmentation ou diminution de son coût par un effet, le calcul est effectué en prenant compte de cette valeur négative.

1-3-7. Les effets des cartes sont appliqués dans l'ordre inscrit sur la carte, sauf indication contraire.

1-3-8. Si des effets de carte obligent un joueur à épuiser et redresser simultanément une carte, l'effet obligeant le joueur d'épuiser la carte prime toujours.

1-3-9. Coût et coût d'activation

1-3-9-1. Le coût fait référence à un paiement qui doit être effectué pour jouer une carte. Le coût d'une carte correspond au nombre inscrit dans son coin supérieur gauche. (Voir 6-5-3-1.)

1-3-9-2. Le coût d'activation fait référence à un paiement nécessaire pour activer l'effet d'une carte. (Voir 8-3.)

1-3-10. S'il est demandé aux deux joueurs d'effectuer une action en même temps d'après l'effet d'une carte, le joueur dont c'est le tour effectue son action en premier, suivi par le joueur dont ce n'est pas le tour.

