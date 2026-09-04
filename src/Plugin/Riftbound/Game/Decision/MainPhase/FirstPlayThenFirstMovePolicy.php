<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * **La première carte offerte, puis la première unité offerte, puis on finit la phase.**
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, pas une stratégie — et le nom porte les trois choix
 *
 * Le nom dit tout ce que cette politique décide, ce qui est exactement ce qu'on lui demande :
 *
 * | Le nom | Le choix qu'il avoue |
 * |---|---|
 * | `first_play` | **laquelle** jouer et **où la poser** : le premier couple (carte, Location) énuméré |
 * | `then_first_move` | **laquelle** bouger et **vers où** : le premier couple (unité, destination) énuméré |
 * | l'ordre des deux | les cartes avant les unités — voir `#ordre` |
 *
 * <a id="ou-elle-pose"></a>
 * **`first_play` avoue une chose de plus depuis que la 355.2 a un producteur : la Location.** Une
 * unité est offerte une fois par Location valide — sa Base, et chaque Battlefield que le siège
 * contrôle — donc « la première offerte » désigne un couple et non une carte. Comme
 * `RiftboundPlayableCard` `#locations` met la Base en tête, **cette politique pose toujours à la
 * Base**, y compris quand poser à un Battlefield tenu serait le geste évident : renforcer une
 * position est un jugement, et un jugement que rien ne mesure est ce que ce chantier refuse
 * d'écrire en passant. L'aveu est dans l'ordre d'énumération plutôt que dans un `if`, ce qui le
 * rend vérifiable — le jour où un `CardScorer` choisira, c'est cette classe qui disparaîtra, pas une
 * ligne qu'il faudrait penser à retirer.
 *
 * Aucun des trois n'est un jugement. « La première » est l'ordre d'énumération de
 * `RiftboundTurnActions::forMainPhase()` : stable, rejouable, et honnêtement arbitraire — le même
 * statut que le départage de `MostRunesReadyPolicy` `#critere`. Choisir *mieux* demanderait de
 * savoir ce qu'une carte vaut en contexte, c'est-à-dire `CardScorer` et `HeuristicWeight`
 * (`.agent/ai.md`), et fabriquer ce jugement ici produirait une stratégie que rien ne mesure.
 *
 * Elle est ce que le ⚖️ de la task-07 a rendu (Raulnet, 2026-08-15) : `deck_plan` devient **actif**
 * en Main Phase. Ce qu'elle remplace est `never_plays_a_card`, un aveu qui avait cessé d'être une
 * limite du moteur pour n'être plus qu'une absence de politique — la 353 est ouverte depuis la
 * task-03, la 144 depuis la task-06, et la machine passait quand même.
 *
 * <a id="ordre"></a>
 * ## Pourquoi les cartes avant les unités, et ce que l'ordre ne prétend pas
 *
 * L'ordre est **déclaré en donnée** ({@see self::ORDER}) plutôt qu'enfoui dans une suite de `??`,
 * parce que c'en est un choix et qu'un choix se lit. Deux faits de règle le fondent, aucun n'étant
 * une préférence :
 *
 * - **un Move suppose une unité sur une Location, et rien d'autre ne l'y met.** 141.1.a.1 donne à
 *   une unité deux Locations, et le seul chemin de ce moteur pour y arriver est la 353 suivie de la
 *   359.2.c. Jouer d'abord est donc l'ordre qui rend l'autre genre **atteignable**, pas celui qui
 *   le vaut mieux ;
 * - **un Move peut couper la phase, une carte jouée non.** Arriver à un Battlefield que l'adversaire
 *   tient applique Contested (450), le Cleanup qui suit stage un Combat (323.9/323.13) et la 335 le
 *   gèle le tour — la 144.1.c interdisant dès lors tout autre Move, et la Main Phase ne revenant
 *   qu'après. Bouger d'abord peut donc empêcher de jouer ; jouer d'abord n'empêche jamais de bouger,
 *   puisque la 144.2 ne coûte que l'épuisement de l'unité et jamais une ressource.
 *
 * **Ce que l'ordre ne décide PAS : ce qui sera fait.** La Main Phase n'a aucune structure (316.5) et
 * réoffre après chaque action, donc cette politique prend *tout* ce qu'on lui offre avant de passer.
 * L'ordre décide de la **suite**, pas de l'ensemble — sauf dans le cas de coupure ci-dessus, qui est
 * précisément pourquoi il est écrit dans ce sens-là.
 *
 * Et les deux genres ne se disputent jamais la même carte au même tour : 359.2.c fait entrer une
 * unité **épuisée** et la 144.2 exige de l'épuiser, donc une unité jouée n'a de Move qu'après avoir
 * été prête (315.1.b), c'est-à-dire au tour suivant.
 *
 * <a id="sans-add"></a>
 * ## Elle ne prend jamais une action `[Add]`, et ce n'est pas un oubli
 *
 * `MainPhaseActionKind::Add` n'est pas dans l'ordre. Épuiser une rune (164.2.a) ou en recycler une
 * (164.2.b) **hors d'un paiement** ne fait que remplir un Rune Pool que la 316.3 videra, sans rien
 * acheter : `RiftboundPlayableCards` construit ses sources depuis les runes **non épuisées**, donc
 * une carte payable l'est déjà sans qu'on ait rien activé d'avance, et le paiement épuise ce qu'il
 * faut au moment où il faut (`PaymentSolver`). Les prendre serait donc perdre des ressources, ce
 * qui est le seul jugement que cette politique se permette — et il n'en est pas un : c'est la règle
 * qui le dit.
 *
 * Les deux annulations (`add:ready:`, `add:takeback:`) sont dans le même sac pour une raison plus
 * simple encore : elles défont un geste que cette politique n'a jamais fait.
 *
 * <a id="never-activates"></a>
 * ## Elle n'active JAMAIS une capacité (377), et cette absence-ci est un AVEU
 *
 * `MainPhaseActionKind::Activate` n'est pas dans l'ordre non plus, et il ne faut surtout pas lire
 * cette ligne comme la précédente. Le `#sans-add` ci-dessus est **fondé par une règle** — la 316.3
 * viderait le pool, donc taper d'avance perd une ressource — et il resterait vrai sous n'importe
 * quelle politique. Celui-ci n'est fondé par rien : la 378 dit « *The controlling player chooses
 * **when and whether** to activate* », donc activer ou non est exactement le genre de jugement
 * qu'un `CardScorer` porterait, et qu'aucune ligne de ce moteur ne sait porter.
 *
 * **C'est donc `never_activates`**, l'aveu que la task-29 nomme, et il est écrit ici plutôt que dans
 * une politique à part parce que la Main Phase n'a **qu'un** genre d'attente (`Discretionary`) et
 * donc **qu'une** politique dans un profil (`ResolvedSeatProfile::policyFor()`). Lui donner son
 * propre nom aurait demandé un second genre que rien au règlement ne sépare — la 410.1 offre les
 * quatre gestes au même moment et au même joueur.
 *
 * <a id="il-a-un-voisin"></a>
 * **DEPUIS LA TASK-69, L'AVEU A UN VOISIN QUI ACTIVE, et c'est ce qui le rend mesurable.**
 * {@see OrderedMainPhasePolicy} porte les deux ordres où `Activate` figure
 * (`first_play_activate_move`, `first_play_move_activate`), donc « ne jamais activer » cesse d'être
 * la seule chose que ce moteur sache faire de la 378 : c'est désormais **une** réponse parmi trois,
 * comparable à `game:measure` comme `keep` l'est à `unplayable_first_turn`.
 *
 * **Ce que le voisin avoue à son tour** : « la première activation offerte » n'est pas un jugement
 * non plus — il ne répond ni au *quand* ni au *si* de la 378, il active dès qu'on lui en offre une.
 * L'aveu n'a donc pas été levé, il a été **déplacé d'un cran** et nommé
 * ({@see OrderedMainPhasePolicy} `#aveu`).
 *
 * **Ce que l'aveu coûte est MESURABLE, et c'est ce qui le distingue d'un silence** : les
 * activations offertes sont consignées dans les `alternatives` du journal comme tout le reste, donc
 * « il n'avait rien à activer » et « il a choisi de ne pas activer » se lisent après coup — le même
 * bénéfice que la task-12 a donné à `pass_always` en lui donnant enfin des Reactions à décliner.
 *
 * **Elle reste le défaut de `deck_plan`**, et ça se décide sur un chiffre et jamais ici : voir la
 * mesure de `docs/tasks/task-69-un-siege-cpu-qui-active.md` et le ⚖️ n°3 qu'elle applique.
 *
 * Le jour où un `CardScorer` existe, c'est un `case` de plus dans `ORDER` — ou mieux, un choix qui
 * ne se lit pas dans un ordre déclaré.
 */
final readonly class FirstPlayThenFirstMovePolicy implements MainPhasePolicy
{
    public const NAME = 'first_play_then_first_move';

    /**
     * Les genres d'action tentés, **dans cet ordre** — voir `#ordre`. Ce qui n'y figure pas n'est
     * jamais joué (`#sans-add` pour une règle, `#never-activates` pour un aveu), et la 305 n'y est
     * pas non plus : ne rien trouver ici *est* la décision de finir la phase
     * ({@see MainPhasePolicy::choose()} `#null`).
     *
     * @var list<MainPhaseActionKind>
     */
    private const ORDER = [MainPhaseActionKind::Play, MainPhaseActionKind::Move];

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(MainPhaseView $view): ?string
    {
        foreach (self::ORDER as $kind) {
            $action = $view->first($kind);
            if ($action !== null) {
                return $action;
            }
        }

        return null;
    }
}
