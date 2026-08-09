<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckArchetype;

/**
 * Le **second classifieur** : les seuils absolus des guides de jeu, appliqués tels quels
 * (étape 4).
 *
 * <a id="pourquoi-deux"></a>
 * **Il existe pour être en désaccord avec l'autre.** La boucle de validation du projet va de
 * l'analyse à la simulation puis aux parties réelles ; en attendant que la simulation existe, deux
 * classifieurs qui lisent deux choses différentes et répondent différemment donnent **34 points de
 * confrontation immédiats**. Là où ils divergent est exactement là où il faudra regarder au temps
 * suivant.
 *
 * Les deux ne lisent pas la même chose, et c'est le but :
 *
 * | | Ce qu'il lit | Ce que son seuil vaut |
 * |---|---|---|
 * | `RiftboundArchetypePrior` | la **position dans le corpus** | mesuré sur 34 listes |
 * | celui-ci | les **quantités de la decklist** | déclaré par une connaissance de jeu externe |
 *
 * <a id="prior-externe"></a>
 * **Ces nombres sont un prior externe, jamais une mesure de ce projet**, et il faut le dire à
 * chaque lecture : ils viennent de guides de jeu, décrivent une **méta**, et le corpus est de son
 * propre aveu un *échantillon de construction, pas un échantillon de méta*. Un désaccord peut donc
 * signifier que le seuil est faux **ou** que le corpus ne ressemble pas à la méta — et rien ici ne
 * permet de trancher entre les deux. C'est précisément pour ça que les deux réponses sont publiées
 * côte à côte plutôt que réconciliées.
 *
 * <a id="somme"></a>
 * **Ce classifieur somme deux monnaies, et c'est le seul endroit du projet qui en a le droit.**
 * Le CME des guides est un **coût brut** — `energy + power` — et pas `max(energy, power)` du
 * `getConvertedCost()`, ni l'Energy seule. Or « ne jamais sommer deux monnaies » est le troisième
 * non-négociable du dossier.
 *
 * L'exception est bornée et tient à trois choses : la formule vient de la **source**, pas de ce
 * projet ; la source la justifie (*« on ne compte que les ressources que vous devez extraire de vos
 * Runes »* — Energy et Power sortent des mêmes 12 runes) ; et **rien de cette somme n'entre dans un
 * KPI**. Elle sert un prior externe qu'on cherche à mettre en désaccord, jamais une valeur publiée.
 * Le classifieur de corpus, lui, ne somme rien.
 *
 * <a id="substitutions"></a>
 * **Trois substitutions, nommées.** Ce que les guides mesurent n'existe pas toujours tel quel :
 *
 * - le **coût brut** est `energy + power`, et la définition a changé en cours d'étape : une
 *   première version des guides parlait du « coût moyen en Énergie », une seconde a explicité
 *   `CME Brut = Coût en Énergie + Coût en Power`. Les deux donnent des nombres différents sur les
 *   mêmes decks — un seuil déclaré vaut ce que vaut sa définition ;
 * - une **unité** est une carte qui porte un Might (`getMight() !== null`), la convention que tout
 *   le reste du plugin utilise déjà. Il n'existe pas de colonne de type de carte ;
 * - le **ratio de sorts** des guides est donc rendu comme « ce qui n'est pas une unité » : gear et
 *   spell ne sont pas distinguables depuis l'entité.
 *
 * Une quatrième mesure des guides — l'**indice de réactivité** — n'est pas implémentée : elle
 * demande de savoir quelles cartes sont jouables hors de son tour, ce qui se lit dans l'AST et non
 * dans la decklist. Elle est nommée ici plutôt qu'approchée par un voisin.
 *
 * <a id="bandes"></a>
 * **Les bandes des guides ont des trous, et ils sont conservés.** Le coût moyen est défini
 * `< 2,2`, `2,3 – 3,1`, `> 3,2` : un deck à 2,25 n'entre dans aucune bande. Combler le trou
 * demanderait de choisir un bord, ce que ce dossier refuse ailleurs — le trou reste donc, et il
 * produit une abstention nommée. Deux guides donnent d'ailleurs deux bornes différentes pour la
 * même question (`< 2,2` et `≤ 2,0`), ce qui est un rappel utile de ce que vaut un seuil déclaré.
 */
final readonly class GuideArchetypeClassifier
{
    /** Coût **brut** moyen (`energy + power`) — la borne haute d'un deck agressif. */
    public const AGGRO_MEAN_RAW_COST = 2.2;

    /** Et la borne basse d'un deck de contrôle. Entre les deux, la bande « tempo / midrange ». */
    public const CONTROL_MEAN_RAW_COST = 3.2;

    private const TEMPO_BAND = [2.3, 3.1];

    /** Part d'unités : au-dessus, un deck qui inonde le plateau ; en dessous, un deck de réponses. */
    public const AGGRO_UNIT_SHARE = 0.65;

    public const CONTROL_UNIT_SHARE = 0.40;

    /** Densité de Power : la gourmandise en runes colorées. */
    public const LOW_POWER_DENSITY = 0.30;

    public const HIGH_POWER_DENSITY = 0.50;

    /**
     * @return array{
     *     archetype: ?string,
     *     why: ?string,
     *     measures: list<array{name: string, value: float, threshold: string, votes: list<string>}>,
     * }
     */
    public function classify(RiftboundDeckComposition $composition): array
    {
        $copies = 0;
        $raw = 0;
        $units = 0;
        $powered = 0;

        foreach ($composition->mainCards as $entry) {
            $card = $entry['card'];
            $quantity = $entry['quantity'];

            $copies += $quantity;
            // Le coût BRUT des guides : les deux monnaies additionnées, parce que les deux
            // sortent des mêmes 12 runes — voir le docblock de la classe pour pourquoi
            // l'exception est bornée à ce classifieur.
            $raw += (($card->getEnergy() ?? 0) + ($card->getPower() ?? 0)) * $quantity;
            $units += $card->getMight() !== null ? $quantity : 0;
            $powered += ($card->getPower() ?? 0) > 0 ? $quantity : 0;
        }

        if ($copies === 0) {
            return ['archetype' => null, 'why' => 'deck vide', 'measures' => []];
        }

        $measures = [
            $this->meanRawCost($raw / $copies),
            $this->unitShare($units / $copies),
            $this->powerDensity($powered / $copies),
        ];

        return $this->verdict($measures);
    }

    /** @return array{name: string, value: float, threshold: string, votes: list<string>} */
    private function meanRawCost(float $value): array
    {
        $votes = match (true) {
            $value < self::AGGRO_MEAN_RAW_COST => [DeckArchetype::Aggro->value],
            $value >= self::TEMPO_BAND[0] && $value <= self::TEMPO_BAND[1] => [DeckArchetype::Tempo->value],
            $value > self::CONTROL_MEAN_RAW_COST => [DeckArchetype::Control->value],
            // Le trou entre deux bandes des guides : aucune réponse, et pas la réponse voisine.
            default => [],
        };

        return [
            'name' => 'meanRawCost',
            'value' => round($value, 4),
            'threshold' => sprintf('<%.1f aggro · %.1f-%.1f tempo · >%.1f control (energy+power)', self::AGGRO_MEAN_RAW_COST, self::TEMPO_BAND[0], self::TEMPO_BAND[1], self::CONTROL_MEAN_RAW_COST),
            'votes' => $votes,
        ];
    }

    /** @return array{name: string, value: float, threshold: string, votes: list<string>} */
    private function unitShare(float $value): array
    {
        $votes = match (true) {
            $value > self::AGGRO_UNIT_SHARE => [DeckArchetype::Aggro->value],
            $value < self::CONTROL_UNIT_SHARE => [DeckArchetype::Control->value],
            // La bande médiane des guides est « midrange », qui n'est pas une valeur de
            // `DeckArchetype` : c'est la COMPOSITION de deux plans (étape 10). Elle ne vote donc
            // pour aucun archétype simple plutôt que de voter pour un mot qui n'existe pas.
            default => [],
        };

        return [
            'name' => 'unitShare',
            'value' => round($value, 4),
            'threshold' => sprintf('>%.0f%% aggro · <%.0f%% control', 100 * self::AGGRO_UNIT_SHARE, 100 * self::CONTROL_UNIT_SHARE),
            'votes' => $votes,
        ];
    }

    /** @return array{name: string, value: float, threshold: string, votes: list<string>} */
    private function powerDensity(float $value): array
    {
        $votes = match (true) {
            $value < self::LOW_POWER_DENSITY => [DeckArchetype::Aggro->value, DeckArchetype::Tempo->value],
            $value > self::HIGH_POWER_DENSITY => [DeckArchetype::Control->value, DeckArchetype::Combo->value],
            default => [],
        };

        return [
            'name' => 'powerDensity',
            'value' => round($value, 4),
            'threshold' => sprintf('<%.0f%% aggro/tempo · >%.0f%% control/combo', 100 * self::LOW_POWER_DENSITY, 100 * self::HIGH_POWER_DENSITY),
            'votes' => $votes,
        ];
    }

    /**
     * **L'intersection des mesures qui se prononcent, et rien d'autre.**
     *
     * Une mesure qui tombe dans un trou de bande ne vote pas ; elle n'est donc ni un « oui » ni un
     * « non », et l'exclure de l'intersection est ce qui distingue « les guides ne savent pas » de
     * « les guides disent non ». Deux archétypes survivants rendent `null` : les départager
     * demanderait de pondérer les trois mesures, et les guides ne donnent aucune pondération.
     *
     * @param list<array{name: string, value: float, threshold: string, votes: list<string>}> $measures
     *
     * @return array{archetype: ?string, why: ?string,
     *                measures: list<array{name: string, value: float, threshold: string, votes: list<string>}>}
     */
    private function verdict(array $measures): array
    {
        $surviving = null;
        $spoke = 0;

        foreach ($measures as $measure) {
            if ($measure['votes'] === []) {
                continue;
            }

            ++$spoke;
            $surviving = $surviving === null
                ? $measure['votes']
                : array_values(array_intersect($surviving, $measure['votes']));
        }

        return [
            'archetype' => \count($surviving ?? []) === 1 ? $surviving[0] : null,
            'why' => match (true) {
                $spoke === 0 => 'aucune mesure ne se prononce',
                \count($surviving ?? []) === 1 => null,
                $surviving === [] => 'les mesures se contredisent',
                default => 'plusieurs archétypes survivent',
            },
            'measures' => $measures,
        ];
    }
}
