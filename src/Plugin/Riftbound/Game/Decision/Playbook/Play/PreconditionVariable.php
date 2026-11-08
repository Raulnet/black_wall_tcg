<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;

/**
 * **Ce qu'une précondition d'un Play a le droit de nommer** — le vocabulaire fermé de la guideline §5.1 (« *le
 * vocabulaire du catalogue des variables, validé à la compilation* »), réduit par le ⚖️ E2-4 aux variables
 * **observées** que le dépôt sait servir aujourd'hui. Chaque cas porte les règles 2 et 3 de `docs/etude/variables.md` :
 * son **origine** ({@see VariableOrigin}, qui décide de l'accès) et sa **case d'information** (celle qui le rend
 * lisible) — plus son type, sa règle et le champ qui le sert. Il nomme ; il n'évalue rien (E3).
 *
 * <a id="releve"></a>
 * ## Le relevé : un cas par champ servi, et rien d'autre
 *
 * Un cas existe parce qu'un champ le sert, et {@see self::source()} nomme ce champ (une propriété de
 * {@see self::sourceClass()}) :
 *
 * - `PublicFacts` (commun aux deux sièges) — `battlefields` (107.2.c), `chain` (108.1.b), `battlefieldHolders`
 *   (190.2.b, le siège qui contrôle chaque Battlefield, `null` si personne) ;
 * - `PublicTurn`, la valeur de `PublicFacts::$turn` (commune aux deux sièges) — `number` (302), `player` (304),
 *   `phase` (314, la valeur de `Phase` telle que le masque la sert). La source est la propriété de `PublicTurn`, et
 *   `PublicTurn` est le type déclaré de `PublicFacts::$turn` : le chemin se suit en un pas ;
 * - `SeatPublicFacts` (par siège) — `handSize` (108.7.e), `mainDeckSize` (108.4.d), `runeDeckSize` (108.5),
 *   `trash` (108.2.d), `banishment` (108.6.e), `base` et `runes` (107.1.d), `championZone` (108.3.e), `legendZone`
 *   (355.10.a), `units` (107.2.c), `hiddenAt` (811.1.b), `deployedGear` (830.1.b.1), `mulliganed` (117.1), `points`
 *   (194) — chacun
 *   deux fois, `own_` pour le siège qui décide et `opponent_` pour l'autre ;
 * - `DeckPlaybook` — `plan`, l'archétype du deck (`deck_archetype`). Un `plan` `null` est l'aveu
 *   `DeckPlan::UNDERIVED` : la variable existe, sa valeur n'est pas fondée, et ce qu'en fait une précondition est
 *   la question de l'évaluateur (E3). Sa règle est la 103 : le Playbook décrit le deck de la 103, aucune règle ne
 *   nomme un archétype.
 *
 * **Le tour, le score et les champs de bataille tenus sont entrés par insertion** (tasks E2/1.6.1, qui a fait
 * exister leurs champs, et E2/1.6.2, qui a ajouté leurs six cas) : une variable publique se lit dans `PublicFacts` ou
 * nulle part, et entre quand un champ la sert. Rien n'est servi de la main propre ni du contexte de la partie :
 * `own_hand` et `context` restent des origines sans cas, et l'horloge du mode est hors de E2 (l'application ne la
 * porte pas).
 *
 * <a id="cases"></a>
 * ## Les cases : aucune n'est requise en E2
 *
 * Tous les cas sont publics au niveau 1 (`#publics` de `InformationBox`) ou la déclaration du deck sur lui-même :
 * {@see self::box()} rend `null`, « aucune case requise ». Une variable adverse qui demanderait la decklist d'en face
 * aurait `opponent_decklist`, une case du niveau 2 ; aucune des variables servies n'en a besoin. **Aucune variable
 * n'a `full_state` pour case** — règle 2 du catalogue : l'état complet n'existe que pour l'analyse.
 *
 * <a id="insertions-e3"></a>
 * ## Points d'insertion de E3
 *
 * Les dérivées du catalogue entrent avec le service qui les calcule, chacune une task `1.N` (règle 7 de
 * `.claude/DECOUPAGE.md`), jamais d'avance — le tour, le score et les champs de bataille tenus ne sont plus de
 * celles-là, ils sont entrés observés par les tasks E2/1.6.1 et E2/1.6.2 (`#releve`). Restent : la pression exercée ou
 * subie, le tempo d'une option et le tempo de points (paliers `N(s)`), la qualité d'une menace et le risque du premier
 * entrant, l'objectif (pousser / tenir), l'inévitabilité, la phase de la partie (§6.3, dérivée de la position —
 * distincte de la phase du tour, observée), l'espace de décision `D(S)` et sa taille, l'abordabilité d'une option, la
 * qualité de main, le revenu de runes attendu et le retard de reconstruction adverse, le surengagement.
 */
enum PreconditionVariable: string
{
    /** 107.2.c — les Battlefields en jeu. */
    case Battlefields = 'battlefields';
    /** 108.1.b — le contenu de la Chain, du bas vers le haut. */
    case Chain = 'chain';
    /** 190.2.b — par Battlefield, le siège qui le contrôle, `null` si personne. */
    case BattlefieldHolders = 'battlefield_holders';

    /** 302 — le numéro du tour, à partir de 1. */
    case TurnNumber = 'turn_number';
    /** 304 — l'index du siège du Turn Player. */
    case TurnPlayer = 'turn_player';
    /** 314 — la phase du tour, la valeur de `Phase`. */
    case Phase = 'phase';

    /** 108.7.e — la taille de la main, jamais son contenu. */
    case OwnHandSize = 'own_hand_size';
    case OpponentHandSize = 'opponent_hand_size';
    /** 108.4.d — la taille du Main Deck, jamais son ordre. */
    case OwnMainDeckSize = 'own_main_deck_size';
    case OpponentMainDeckSize = 'opponent_main_deck_size';
    /** 108.5 — la taille du Rune Deck, jamais son ordre. */
    case OwnRuneDeckSize = 'own_rune_deck_size';
    case OpponentRuneDeckSize = 'opponent_rune_deck_size';
    /** 108.2.d — le Trash. */
    case OwnTrash = 'own_trash';
    case OpponentTrash = 'opponent_trash';
    /** 108.6.e — la Banishment. */
    case OwnBanishment = 'own_banishment';
    case OpponentBanishment = 'opponent_banishment';
    /** 107.1.d — les objets de la Base, runes à part. */
    case OwnBase = 'own_base';
    case OpponentBase = 'opponent_base';
    /** 107.1.d — les runes de la Base. */
    case OwnRunes = 'own_runes';
    case OpponentRunes = 'opponent_runes';
    /** 108.3.e — la Champion Zone. */
    case OwnChampionZone = 'own_champion_zone';
    case OpponentChampionZone = 'opponent_champion_zone';
    /** 355.10.a — la Legend Zone. */
    case OwnLegendZone = 'own_legend_zone';
    case OpponentLegendZone = 'opponent_legend_zone';
    /** 107.2.c — les unités, par Battlefield. */
    case OwnUnits = 'own_units';
    case OpponentUnits = 'opponent_units';
    /** 811.1.b — les Battlefields où le siège a une carte cachée : une existence, jamais une identité. */
    case OwnHiddenAt = 'own_hidden_at';
    case OpponentHiddenAt = 'opponent_hidden_at';
    /** 830.1.b.1 — les Gear déployés, par Battlefield. */
    case OwnDeployedGear = 'own_deployed_gear';
    case OpponentDeployedGear = 'opponent_deployed_gear';
    /** 117.1 — combien de cartes le siège a changées au mulligan ; `null` servi = non servi. */
    case OwnMulliganed = 'own_mulliganed';
    case OpponentMulliganed = 'opponent_mulliganed';
    /** 194 — les points du siège, jamais moins de zéro. */
    case OwnPoints = 'own_points';
    case OpponentPoints = 'opponent_points';

    /** 103 — l'archétype que le Playbook du deck déclare ; `null` = aveu `underived`. */
    case DeckArchetype = 'deck_archetype';

    public function origin(): VariableOrigin
    {
        return self::DeckArchetype === $this ? VariableOrigin::Deck : VariableOrigin::Public;
    }

    /**
     * La case qui rend ce cas lisible ; `null` : aucune n'est requise (`#cases`). La main propre se lit par sa case,
     * le public et le deck sans case — et aucune origine ne mène à `full_state`.
     */
    public function box(): ?InformationBox
    {
        return VariableOrigin::OwnHand === $this->origin() ? InformationBox::OwnHand : null;
    }

    public function type(): VariableType
    {
        return match ($this) {
            self::OwnHandSize, self::OpponentHandSize,
            self::OwnMainDeckSize, self::OpponentMainDeckSize,
            self::OwnRuneDeckSize, self::OpponentRuneDeckSize,
            self::OwnMulliganed, self::OpponentMulliganed,
            self::OwnPoints, self::OpponentPoints,
            self::TurnNumber, self::TurnPlayer => VariableType::Integer,
            default => VariableType::Set,
        };
    }

    /** Le numéro de règle qui fonde le champ, recopié de son docblock (`#releve`). */
    public function rule(): string
    {
        return match ($this) {
            self::Battlefields, self::OwnUnits, self::OpponentUnits => '107.2.c',
            self::Chain => '108.1.b',
            self::BattlefieldHolders => '190.2.b',
            self::TurnNumber => '302',
            self::TurnPlayer => '304',
            self::Phase => '314',
            self::OwnPoints, self::OpponentPoints => '194',
            self::OwnHandSize, self::OpponentHandSize => '108.7.e',
            self::OwnMainDeckSize, self::OpponentMainDeckSize => '108.4.d',
            self::OwnRuneDeckSize, self::OpponentRuneDeckSize => '108.5',
            self::OwnTrash, self::OpponentTrash => '108.2.d',
            self::OwnBanishment, self::OpponentBanishment => '108.6.e',
            self::OwnBase, self::OpponentBase, self::OwnRunes, self::OpponentRunes => '107.1.d',
            self::OwnChampionZone, self::OpponentChampionZone => '108.3.e',
            self::OwnLegendZone, self::OpponentLegendZone => '355.10.a',
            self::OwnHiddenAt, self::OpponentHiddenAt => '811.1.b',
            self::OwnDeployedGear, self::OpponentDeployedGear => '830.1.b.1',
            self::OwnMulliganed, self::OpponentMulliganed => '117.1',
            self::DeckArchetype => '103',
        };
    }

    /** Le nom de la propriété de {@see self::sourceClass()} qui sert ce cas. */
    public function source(): string
    {
        return match ($this) {
            self::Battlefields => 'battlefields',
            self::Chain => 'chain',
            self::BattlefieldHolders => 'battlefieldHolders',
            self::TurnNumber => 'number',
            self::TurnPlayer => 'player',
            self::Phase => 'phase',
            self::OwnPoints, self::OpponentPoints => 'points',
            self::OwnHandSize, self::OpponentHandSize => 'handSize',
            self::OwnMainDeckSize, self::OpponentMainDeckSize => 'mainDeckSize',
            self::OwnRuneDeckSize, self::OpponentRuneDeckSize => 'runeDeckSize',
            self::OwnTrash, self::OpponentTrash => 'trash',
            self::OwnBanishment, self::OpponentBanishment => 'banishment',
            self::OwnBase, self::OpponentBase => 'base',
            self::OwnRunes, self::OpponentRunes => 'runes',
            self::OwnChampionZone, self::OpponentChampionZone => 'championZone',
            self::OwnLegendZone, self::OpponentLegendZone => 'legendZone',
            self::OwnUnits, self::OpponentUnits => 'units',
            self::OwnHiddenAt, self::OpponentHiddenAt => 'hiddenAt',
            self::OwnDeployedGear, self::OpponentDeployedGear => 'deployedGear',
            self::OwnMulliganed, self::OpponentMulliganed => 'mulliganed',
            self::DeckArchetype => 'plan',
        };
    }

    /** @return class-string la classe dont {@see self::source()} est une propriété */
    public function sourceClass(): string
    {
        return match ($this) {
            self::Battlefields, self::Chain, self::BattlefieldHolders => PublicFacts::class,
            self::TurnNumber, self::TurnPlayer, self::Phase => PublicTurn::class,
            self::DeckArchetype => DeckPlaybook::class,
            default => SeatPublicFacts::class,
        };
    }
}
