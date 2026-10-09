<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\EntryState;
use App\Plugin\Riftbound\Game\Layers\FriendlyEntryState;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **Ce que le JEU écrit de l'état d'entrée d'un objet** (359.2.c/d remplacées) — le texte de la
 * carte qui entre, et les passives amies qui parlent d'elle.
 *
 * ```
 * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
 * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
 * 363.     Passive Abilities apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 370.2.   [un remplacement par événement]
 * ```
 *
 * <a id="deux-sites-un-service"></a>
 * ## DEUX appelants, et c'est la raison même de la classe
 *
 * Un objet entre sur le Board par deux chemins, et ils ne partagent aucune ligne :
 * `PlayCard::enterTheBoard()` pour une carte **jouée** (359.2), `CreateToken::forSeat()` pour un
 * token **créé** (184.1). Or « *Your tokens enter ready* » (`Renata Glasc`) vise le second et
 * « *Other friendly units enter ready* » (`Magma Wurm`) le premier : écrire le balayage deux fois
 * aurait fait deux endroits où « *friendly* » peut cesser de vouloir dire la même chose, ce que
 * `#jamais-deux-listes` refuse ailleurs pour une liste et ici pour un prédicat.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Il est SANS ÉTAT, et c'est le régime d'une passive
 *
 * Rien n'est posé sur le plateau : la question se rejoue à chaque entrée, donc une source qui meurt
 * entre deux poses cesse d'accorder sans qu'aucun chemin n'ait à retirer quoi que ce soit. C'est le
 * régime de `[Level N]` (824.1.c) et de `CostModifier` `#derive-jamais-stocke` — l'option B du
 * ⚖️ n°1 (poser un `ActiveEffect`) aurait demandé ce chemin de retrait, qu'aucune règle n'écrit.
 *
 * **Aucun schéma ne monte** : ce qui est stocké est ce qui l'était déjà, `CardInstance::$exhausted`.
 */
final readonly class EntryStateResolver
{
    public function __construct(
        private PrintedCharacteristics $printed,
        // 391.4 — la TROISIÈME source, et la seule qui ne se lise sur aucune carte du Board : une
        // FENÊTRE (`#la-fenetre`). Injectée à côté de `$printed` plutôt que dedans, parce que la
        // rejouer demande le compilateur — voir {@see DelayedAbilityReader}
        // `#pourquoi-pas-printedcharacteristics`.
        private DelayedAbilityReader $delayed,
    ) {
    }

    /**
     * **L'état que le jeu ÉCRIT pour cet objet**, ou `null` quand rien ne l'écrit — et alors c'est
     * le défaut de la 359.2.c/d qui s'applique, que l'appelant connaît seul.
     *
     * Deux sources, dans cet ordre : le texte de la carte qui entre (avec sa condition, **relue
     * ici** et jamais stockée), puis les passives amies. Elles ne peuvent pas se contredire au
     * corpus — mesuré à la task-85, zéro occupant — et un désaccord **LÈVE** plutôt que de
     * trancher : ce serait la 370.2 et l'ordre de la 478, où le contrôleur choisit.
     *
     * @param int  $seatIndex le CONTRÔLEUR de l'objet qui entre — c'est lui que « *friendly* »
     *                        désigne (740.1.a), et c'est lui que la condition interroge
     * @param bool $isToken   179 — « *your tokens* » : seul `CreateToken` en pose un
     */
    public function writtenFor(Boardgame $game, int $seatIndex, CardInstance $card, bool $isToken): ?bool
    {
        $written = $this->ownEntryState($game, $seatIndex, $card);
        $granted = $this->grantedEntryState($game, $seatIndex, $card, $isToken)
            ?? $this->windowEntryState($game, $seatIndex, $card);

        if ($written !== null && $granted !== null && $written !== $granted) {
            throw new \LogicException(sprintf(
                'Rule 370.2: card "%s" writes its own entry state while a friendly passive writes '
                .'the opposite; the 478 order has no producer.',
                $card->cardId,
            ));
        }

        return $written ?? $granted;
    }

    /**
     * **359.2.c/d remplacée par le TEXTE de la carte**, sa condition relue à l'instant de l'entrée
     * ({@see \App\Plugin\Riftbound\Game\Layers\EntryState} `#la-condition`).
     *
     * Une condition FAUSSE rend `null` et jamais l'inverse de ce que la carte écrivait : « *I enter
     * ready if …* » ne dit rien de l'entrée quand le « *if* » ne tient pas, donc c'est le défaut de
     * la règle qui reprend la main.
     */
    private function ownEntryState(Boardgame $game, int $seatIndex, CardInstance $card): ?bool
    {
        $written = $this->printed->entryStateOf($card);

        if ($written === null) {
            return null;
        }

        if ($written->condition !== null
            && !$written->condition->isSatisfiedBy($game, $seatIndex, $card->instanceId, EventFacts::none())
        ) {
            return null;
        }

        return $written->optional ? $this->optionalEntryState($game, $seatIndex, $card, $written) : $written->entersReady;
    }

    /**
     * <a id="la-question-a-lentree"></a>
     * **369.3 / 371.2 / 374 — « *You may have me enter ready. If you do, I can't move this turn.* »** (`Entrenched
     * Boar`, task-210) : le Replacement d'entrée OPTIONNEL est une question à son contrôleur, au site même de
     * l'entrée (`ReplacementSite::BoardEntry`). La décision est lue AVANT l'événement (370.1.c), clefée par
     * l'instance qui entre ; sans décision, l'acte S'ARRÊTE et sera rejoué une fois répondu
     * ({@see ReplacementChoiceRequired}, `ReplacementChoices` `#rejouer-le-pas`) — la mécanique de la mort et de la
     * création d'un jeton. Décliner rend `null` : le défaut de la 359.2.c. Appliquer pose aussi, quand la carte
     * l'écrit, la perte d'un droit pour le tour (`EntryState` `#si-vous-le-faites`, 317.2.c la retire).
     */
    private function optionalEntryState(Boardgame $game, int $seatIndex, CardInstance $card, EntryState $written): ?bool
    {
        $decision = $game->replacementChoices()->consume($card->instanceId);

        if ($decision === null) {
            throw new ReplacementChoiceRequired($card->instanceId, $seatIndex, null, $card->instanceId, site: ReplacementSite::BoardEntry);
        }

        if ($decision !== true) {
            return null;
        }

        if ($written->thenRestrictsThisTurn !== null) {
            $game->addActiveEffect(new ActiveEffect(
                $card->instanceId,
                $card->instanceId,
                EffectLayer::Ability,
                ModifierOperation::RestrictPermission,
                0,
                EffectDuration::ThisTurn,
                permission: $written->thenRestrictsThisTurn,
            ));
        }

        return $written->entersReady;
    }

    /**
     * <a id="la-passive-amie"></a>
     * **363 / 740.1.a — ce qu'une passive AMIE dit de l'entrée de CET objet**, ou `null`.
     *
     * **Le balayage EST la 740.1.a** : seuls les objets du contrôleur de l'objet qui entre sont lus, donc une
     * passive d'en face n'atteint pas cette boucle — sauf celle qui ne nomme AUCUN contrôleur (« *Other units
     * enter ready* », `FriendlyEntryState` `#tout-controleur`, task-210), dont le texte parle des deux. C'est
     * `LayersResolver::friendlyGrants()` `#chaque-ami` posé sur une entrée plutôt que sur une Might.
     *
     * L'objet qui entre n'est **pas encore** dans les zones balayées — ni `enterTheBoard()` ni
     * `forSeat()` ne l'ont posé quand la question est posée —, donc « *Other* » est vrai par
     * construction ; le prédicat le double plutôt que d'en dépendre.
     */
    private function grantedEntryState(Boardgame $game, int $seatIndex, CardInstance $card, bool $isToken): ?bool
    {
        $granted = null;

        foreach ($this->boardObjects($game) as $source) {
            foreach ($this->printed->entryStateGrants($source) as $grant) {
                // 740.1.a — une passive d'EN FACE n'atteint l'entrée que si elle ne nomme aucun contrôleur
                // (`FriendlyEntryState` `#tout-controleur`, task-210).
                if ($source->controllerIndex() !== $seatIndex && !$grant->anyController) {
                    continue;
                }

                if (!$this->reaches($game, $grant, $source, $card, $isToken)) {
                    continue;
                }

                if ($granted !== null && $granted !== $grant->entersReady) {
                    // 370.2 / 478 — deux passives amies qui se contredisent. Zéro occupant au
                    // corpus, et le contrôleur choisirait : le nommer vaut mieux que le deviner.
                    throw new \LogicException(sprintf(
                        'Rule 370.2: two friendly passives disagree on how "%s" enters the Board.',
                        $card->cardId,
                    ));
                }

                $granted = $grant->entersReady;
            }
        }

        return $granted;
    }

    /**
     * <a id="la-fenetre"></a>
     * **391.4 — ce qu'une FENÊTRE dit de l'entrée de cet objet**, ou `null`.
     *
     * ```
     * 391.4. Delayed Passive Abilities are Passive Abilities that are applicable only during a
     *        specified window of time.
     * ```
     *
     * « *Units you play this turn enter ready* » (`Confront`) n'est écrite sur **aucune carte du
     * Board** : le sort qui l'a posée a fini de résoudre et sa carte est au Trash. C'est la seule
     * des trois sources de l'état d'entrée qu'aucun balayage de plateau ne trouverait, et c'est
     * pourquoi le plateau la porte ({@see DelayedAbility} `#pourquoi-stocke`).
     *
     * **Le contrôleur est celui de l'ENTRÉE et non de sa source disparue** : « *units **you** play*
     * » désigne le joueur dont la résolution a inscrit la fenêtre (740.1.a), recopié à la pose.
     *
     * **Une entrée `first` est CONSOMMÉE ici**, et c'est le seul endroit qui puisse le faire : «
     * *The **next** unit you play this turn enters ready* » ne s'applique qu'une fois, et le seul
     * moment où l'on sache qu'elle vient de s'appliquer est celui-ci. Le retrait est silencieux si
     * l'identifiant a déjà disparu (`Boardgame::removeDelayedAbility()`), donc deux lecteurs peuvent
     * consommer dans le même pas sans qu'un ordre d'appel devienne une règle de jeu.
     *
     * **Deux fenêtres qui se contredisent LÈVENT**, comme deux passives amies : ce serait la 370.2
     * et l'ordre de la 478. Zéro occupant au corpus.
     */
    private function windowEntryState(Boardgame $game, int $seatIndex, CardInstance $card): ?bool
    {
        $granted = null;
        $spent = [];

        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->controllerIndex !== $seatIndex) {
                continue;
            }

            $instruction = $this->delayed->read($entry);

            // `applies` est `null` sur un déclencheur retardé (391.2), qui n'écrit aucun état
            // d'entrée : `entersReady === null` l'exclut déjà, et le relire ici le DIT.
            if ($instruction?->entersReady === null || $instruction->applies === null
                || !$this->admits($instruction->applies, $card)
            ) {
                continue;
            }

            if ($granted !== null && $granted !== $instruction->entersReady) {
                throw new \LogicException(sprintf(
                    'Rule 370.2: two delayed windows disagree on how "%s" enters the Board.',
                    $card->cardId,
                ));
            }

            $granted = $instruction->entersReady;

            if ($entry->quantifier === DelayedQuantifier::First) {
                $spent[] = $entry->id;
            }
        }

        foreach ($spent as $id) {
            $game->removeDelayedAbility($id);
        }

        return $granted;
    }

    /**
     * **355.9.b — cette carte est-elle celle que la fenêtre décrit ?**
     *
     * Le contrôleur a déjà été comparé par l'appelant (la fenêtre appartient à un siège), donc il ne
     * reste que la classification — lue par `cardTypesOf()`, la lecture de `CostResolver::admits()`
     * et jamais une seconde définition de « ce qu'est une unité ».
     */
    private function admits(TargetRequirement $requirement, CardInstance $card): bool
    {
        foreach ($this->printed->cardTypesOf($card) as $type) {
            if ($requirement->admitsType($type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Les trois clauses de {@see FriendlyEntryState} `#trois-predicats`, évaluées sur cet objet-ci.
     *
     * « *units* » se lit à la **couche 0** — `mightOf()` rend `null` pour ce qui n'est pas une
     * Unit —, donc un Gear tombe ici sans qu'une garde de sorte soit écrite : la lecture exacte de
     * `LayersResolver::reaches()`.
     */
    private function reaches(
        Boardgame $game,
        FriendlyEntryState $grant,
        CardInstance $source,
        CardInstance $card,
        bool $isToken,
    ): bool {
        if ($grant->excludesSource && $source->instanceId === $card->instanceId) {
            return false;
        }

        if ($grant->tokensOnly && !$isToken) {
            return false;
        }

        // 824.1.c (task-186) — un `[Level N]` (`FriendlyEntryState` `#sous-un-niveau`) : le seuil se
        // relit à l'entrée, sur le contrôleur de la SOURCE.
        if ($grant->condition !== null && !$grant->condition->isSatisfiedBy(
            $game,
            $source->controllerIndex(),
            $source->instanceId,
            EventFacts::none(),
        )) {
            return false;
        }

        return !$grant->unitsOnly || $this->printed->mightOf($card) !== null;
    }

    /**
     * **Les objets du Board, des deux sièges** (107.1.c, 141.1.a.1, 107.4) — l'appelant trie par contrôleur
     * (740.1.a), sauf pour une passive qui n'en nomme aucun (`FriendlyEntryState` `#tout-controleur`, task-210) — la Base, les garnisons et
     * la Legend Zone, les trois zones où une passive est active (363).
     *
     * La Champion Zone est dehors, la 108.3 en faisant une zone **hors** du Board : la même liste
     * que `LayersResolver::boardObjectsOf()`, dans le même ordre, pour la même raison.
     *
     * **718.5.e — le contrôleur est relu sur l'OBJET et jamais déduit de la zone**, donc les deux
     * Bases et les deux Legend Zones sont visitées : une carte peut vivre dans la zone d'un siège
     * et être contrôlée par l'autre, et ne chercher que dans la sienne manquerait une passive qui
     * lui appartient.
     *
     * @return list<CardInstance>
     */
    private function boardObjects(Boardgame $game): array
    {
        $objects = [];

        foreach ($game->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $object) {
                $objects[] = $object;
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                $objects[] = $unit;
            }
        }

        return $objects;
    }
}
