<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Showdown\OfferedShowdownAction;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView;

/**
 * Ce qu'une politique de Showdown a le droit de lire, construit depuis l'offre du siège et le lieu
 * de la fenêtre — **l'unique traducteur entre les identifiants de la 347 et le vocabulaire d'une
 * décision**.
 *
 * Le pendant exact de {@see ReactionViewFactory} pour l'autre fenêtre, et il est ici pour la même
 * raison de frontière : la vue vit sous `Game/Decision/`, qui ne connaît aucun corpus et aucun
 * format de transport ; sa fabrique vit sous `Service/GameSetup/`, qui connaît les deux
 * ([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * <a id="pas-un-masque"></a>
 * **Il ne masque rien de l'offre** : il **traduit** la liste que
 * `RiftboundSeatOffer::showdownActions()` a déjà produite, celle-là même contre laquelle
 * `POST /action` contrôle l'identifiant qu'un joueur compose. Une machine et un joueur décident donc
 * de la même liste ({@see ShowdownView} `#masquage`).
 *
 * <a id="il-lit-le-plateau"></a>
 * ## Il LIT le plateau, et c'est précisément son rôle
 *
 * Les trois entiers de {@see ShowdownView} `#la-fenetre-est-un-lieu` viennent du `Boardgame` :
 * l'index du Battlefield que la 335 porte sur le Showdown, et les deux garnisons que la 190.3.a.1
 * oppose. C'est la **seule** classe du chemin qui ait le droit de les lire — une politique qui
 * recevrait le plateau pourrait relire l'ordre du deck, ce que le garde d'ADR 0065 interdit sur les
 * `use`.
 *
 * <a id="pas-de-scored-on"></a>
 * **Aucun `$scoredOn` ici**, à la différence de {@see ReactionViewFactory} `#scored-on` : ce
 * paramètre n'existe là-bas que pour payer les lectures d'`ActionFeature` quand une politique note,
 * et aucune politique de Showdown ne note ({@see OfferedShowdownAction} `#pas-de-features`). Le
 * plateau est reçu **inconditionnellement** parce que ce qu'on en tire ici — trois comptes — ne
 * coûte aucune requête de corpus, là où une lecture de `ActionFeature` en coûte une par offre.
 */
final readonly class ShowdownViewFactory
{
    /**
     * @param list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string, abilityIndex?: int}> $actions
     *        ce que `RiftboundSeatOffer::showdownActions()` a énuméré, dans son ordre
     */
    public function build(Boardgame $board, int $seatIndex, array $actions): ShowdownView
    {
        $offered = [];
        foreach ($actions as $action) {
            $offered[] = new OfferedShowdownAction(
                $action['id'],
                $this->kindOf($action['id']),
                $action['rule'],
            );
        }

        // 335 — un Showdown se tient à un Battlefield, et cette fabrique n'est appelée que lorsqu'il
        // y en a un : l'attente `showdown` (308.1.a) ne s'ouvre pas autrement. Une `LogicException`
        // plutôt qu'un repli, la stance du `default` de `performEngineStep()` — un `-1` posé ici
        // ferait décider une politique sur un lieu qui n'existe pas.
        $showdown = $board->showdown()
            ?? throw new \LogicException('Rule 347: a showdown view was asked for while no Showdown is open.');

        $battlefield = $board->battlefieldAt($showdown->battlefieldIndex);

        // 190.3.a.1 — deux camps et pas une table par siège : la 487 ne met qu'un adversaire en face
        // en Duel, et une table affirmerait un Mode que ce moteur ne monte pas.
        $enemies = 0;
        foreach (array_keys($board->players()) as $index) {
            if ($index !== $seatIndex) {
                $enemies += count($battlefield->unitsOf((int) $index));
            }
        }

        return new ShowdownView(
            $seatIndex,
            $offered,
            $showdown->battlefieldIndex,
            count($battlefield->unitsOf($seatIndex)),
            $enemies,
        );
    }

    /**
     * De quel genre est cet identifiant — la stance de {@see ReactionViewFactory} `#prefixe` : un
     * identifiant d'instance contient lui-même des deux-points, donc jamais un `substr`.
     *
     * L'ordre des deux questions est celui de {@see RiftboundShowdownAction::perform()}, qui
     * **exécute** ces mêmes identifiants : `play:` avant `activate:`, et ce qui n'est ni l'un ni
     * l'autre est la 347.2. Deux ordres de lecture différents pour une seule famille d'identifiants
     * finiraient par classer un geste d'un côté et l'exécuter de l'autre.
     */
    private function kindOf(string $actionId): ShowdownActionKind
    {
        return match (true) {
            // `RiftboundShowdownAction` `#lordre` — la passe, les `add:`, puis `play:` et `activate:`.
            RiftboundTurnActions::parse($actionId) !== null => ShowdownActionKind::Add,
            RiftboundTurnActions::parsePlay($actionId) !== null => ShowdownActionKind::Play,
            RiftboundTurnActions::parseActivate($actionId) !== null => ShowdownActionKind::Activate,
            default => ShowdownActionKind::Pass,
        };
    }
}
