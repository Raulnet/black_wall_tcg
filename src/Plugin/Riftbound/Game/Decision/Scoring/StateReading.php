<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Ce que le moteur lit d'un ÉTAT** — le pendant d'{@see ActionFeature}, qui lit l'objet d'une action (task-176).
 *
 * <a id="pourquoi"></a>
 * ## Une lecture d'état, et pas un jugement
 *
 * Le ⚖️ n°2 de la task-176 (option A) note une réponse par **l'état qu'elle laisse** : le pas est joué sur une
 * COPIE de la partie ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead}), puis cet état est lu.
 * Chaque lecture ci-dessous est une **différence** — ce que le siège a, moins ce qu'a son adversaire — et chacune
 * cite la règle qui fait lire ce nombre au moteur. Aucune ne porte de seuil ; aucune polarité n'est choisie pour
 * son effet : « plus que l'adversaire » est la seule orientation, la même pour les huit.
 *
 * Une reprend une lecture d'action, **agrégée** sur les unités du Board : `might` (143.2, la Might courante, publique
 * par 109.2). Deux sont **neuves**, parce qu'une réponse qui fait piocher ou marquer n'aurait sinon rien à montrer :
 * `points` (194, le but du jeu) et `hand` (108.7). **Aucune n'a de poids `measured`** : le profil qui les lit est
 * `uniform`, tous les poids à 1 — l'absence de choix, jamais un réglage.
 *
 * <a id="par-lieu"></a>
 * ## Les lectures par lieu : une clef par NATURE, jamais une clef par lieu (⚖️ E3-3, ADR 0169)
 *
 * Cinq lectures disent OÙ est la présence, parce que conquérir et tenir sont deux options à coûts différents et non
 * deux valeurs d'une lecture (guideline §6.1) : `base_units` (106, 109 — les unités en Base), et par Battlefield
 * `battlefield_units` (109), `battlefield_might` (143.2, 109.2), `battlefield_hidden` (811.1.b) et
 * `battlefield_deployed_gear` (830.1.b). Le grain du lieu vit dans {@see BattlefieldReadings::at()} ; le vecteur
 * plat de l'étage 4 reçoit **une entrée par nature**, l'agrégat sur les lieux étant la **somme des différences**
 * par champ ({@see BattlefieldReadings::flat()}). « Jamais pondérées entre elles » (`03-1-1` §8) est tenu par
 * construction : aucune clef ne mêle deux natures, et aucune ne porte un index de champ — les deux lieux du Duel
 * sont symétriques, un poids par index ne serait fondé par rien.
 *
 * <a id="ce-quelle-ne-lit-pas"></a>
 * **Ce qu'elle ne lit pas, et qui se voit dans la mesure** : l'état d'épuisement (415.1) — sa polarité serait un
 * choix —, les runes et l'Energy, ce que porte une carte cachée (`battlefield_hidden` compte QU'il y en a une, 107.3.f,
 * jamais laquelle). Une réponse dont le gain ne se voit qu'au-delà du pas simulé (une unité accélérée, la carte cachée
 * jouée plus tard) n'a donc que ce compte à gagner ici, et l'aveu de sa politique le dit.
 *
 * <a id="dans-la-chaine"></a>
 * ## Dans le vecteur de la chaîne, une lecture d'état dit le plateau (E3/3.6.1)
 *
 * Le vecteur de l'étage 4 de la chaîne (`OptionCandidate#etage-4`) porte les {@see ActionFeature} de l'action et les
 * lectures de l'état d'arrivée **côte à côte** ; `might` est un nom des deux vocabulaires (la Might de l'objet, 143.2 ;
 * la Might du Board en différence). Dans ce vecteur-là **seulement**, une lecture d'état est donc clefée
 * {@see self::arrivalKey()} — `state:might`, `state:points` — et les deux familles ne se recouvrent plus. Le
 * vocabulaire lui-même, celui que `BestAfterStatePolicy` lit et que `heuristic_weights` porte, ne change pas : le
 * préfixe est un nom de place dans le vecteur, jamais une lecture de plus. Le poids d'une clef `state:*` est dit par
 * {@see SeatWeights::withArrivalReadings()}.
 */
enum StateReading: string
{
    /** `#dans-la-chaine` — le préfixe d'une lecture d'état dans le vecteur de l'étage 4 de la chaîne. */
    public const ARRIVAL_PREFIX = 'state:';

    case Points = 'points';

    case Hand = 'hand';

    case Might = 'might';

    case BaseUnits = 'base_units';

    case BattlefieldUnits = 'battlefield_units';

    case BattlefieldMight = 'battlefield_might';

    case BattlefieldHidden = 'battlefield_hidden';

    case BattlefieldDeployedGear = 'battlefield_deployed_gear';

    public function rule(): string
    {
        return match ($this) {
            self::Points => '194',
            self::Hand => '108.7',
            self::Might, self::BattlefieldMight => '143.2',
            self::BaseUnits => '106',
            self::BattlefieldUnits => '109',
            self::BattlefieldHidden => '811.1.b',
            self::BattlefieldDeployedGear => '830.1.b',
        };
    }

    /** `#dans-la-chaine` — la clef de cette lecture dans le vecteur de l'étage 4 de la chaîne : `state:might`. */
    public function arrivalKey(): string
    {
        return self::ARRIVAL_PREFIX . $this->value;
    }

    /**
     * `#dans-la-chaine` — un vecteur de lectures d'état (clefé par {@see self::$value}) reclefé pour la chaîne ; une
     * clef hors du vocabulaire se refuse, elle ne nommerait aucune lecture.
     *
     * @param array<string, float> $readings
     *
     * @return array<string, float>
     *
     * @throws \InvalidArgumentException une clef qui n'est pas une lecture d'état
     */
    public static function onArrival(array $readings): array
    {
        $keyed = [];
        foreach ($readings as $name => $value) {
            $reading = self::tryFrom($name)
                ?? throw new \InvalidArgumentException(sprintf('"%s" is not a StateReading.', $name));
            $keyed[$reading->arrivalKey()] = $value;
        }

        return $keyed;
    }

    /**
     * Toutes les lectures à 1 — l'ABSENCE de choix, comme {@see ActionFeature::uniform()}.
     *
     * @return array<string, float>
     */
    public static function uniform(): array
    {
        $weights = [];
        foreach (self::cases() as $reading) {
            $weights[$reading->value] = 1.0;
        }

        return $weights;
    }
}
