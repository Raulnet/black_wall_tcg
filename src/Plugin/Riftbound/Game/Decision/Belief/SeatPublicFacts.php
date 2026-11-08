<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **Ce que le règlement rend public d'UN siège** — une ligne de {@see PublicFacts}, chaque champ avec sa règle,
 * recopiée de la liste vérifiée de `InformationBox.php#publics` (guideline §2.2).
 *
 * Des types simples et rien d'autre : des entiers, des identifiants de carte (`ogn-001-298`), des index de
 * Battlefield (la position dans {@see PublicFacts::$battlefields}). Jamais une instance ni une zone du moteur :
 * un fait public se lit, il ne se manipule pas.
 *
 * <a id="existence"></a>
 * ## Une carte cachée est une EXISTENCE
 *
 * `hiddenAt` liste les Battlefields où ce siège a une carte face cachée : 811.1.b la pose « *facedown at a
 * battlefield you control that doesn't already have a facedown card hidden there* », donc au plus une par
 * Battlefield, et sa Facedown Zone est publique quand la carte y est privée (107.3.f, 129.4). On sait QU'il y en
 * a une et OÙ, jamais LAQUELLE : aucun identifiant de carte n'y figure.
 *
 * Un équipement déployé (830) n'est pas caché : 830.1.b.1 le joue à un Battlefield, et un Gear du Board est
 * public avec ses détails (148.1.a.2). `deployedGear` porte donc son identifiant.
 *
 * <a id="mulligan"></a>
 * ## Le nombre du mulligan, un aveu tant que le masque ne le sert pas
 *
 * Le geste de la 117 se fait sous les yeux de l'adversaire, mais le moteur ne garde que le FAIT qu'un siège l'a
 * accompli (`hasMulliganed`), jamais le nombre, et le masque — la seule définition du public (⚖️ D2) — ne sert que
 * ce booléen. `mulliganed` vaut donc `0` avant la 117 (rien n'a été changé) et `null` après : « non servi », jamais
 * un nombre que personne n'a lu (task 3.8).
 */
final readonly class SeatPublicFacts
{
    /**
     * @param list<string>             $trash        108.2.d — le Trash, dans l'ordre où il s'est rempli
     * @param list<string>             $banishment   108.6.e — la Banishment
     * @param list<string>             $base         107.1.d — les objets de la Base, runes à part
     * @param list<string>             $runes        107.1.d — les runes de la Base
     * @param list<string>             $championZone 108.3.e — la Champion Zone
     * @param list<string>             $legendZone   355.10.a — la Legend Zone, que la règle dit publique
     * @param array<int, list<string>> $units        107.2.c — par index de Battlefield, ce que ce siège y a
     * @param list<int>                $hiddenAt     811 — où ce siège a une carte cachée (`#existence`)
     * @param array<int, list<string>> $deployedGear 830.1.b.1, 148.1.a.2 — ses Gear déployés, par Battlefield
     */
    public function __construct(
        /** 108.7.e — la taille de la main, jamais son contenu (108.7.c). */
        public int $handSize,
        /** 108.4.d — la taille du Main Deck, jamais son ordre (108.4.e). */
        public int $mainDeckSize,
        /** 108.5 — la taille du Rune Deck, jamais son ordre (108.5.d). */
        public int $runeDeckSize,
        public array $trash,
        public array $banishment,
        public array $base,
        public array $runes,
        public array $championZone,
        public array $legendZone,
        public array $units,
        public array $hiddenAt,
        public array $deployedGear,
        /**
         * 117.1 à 117.3 — combien de cartes ce siège a changées au mulligan : de zéro à deux, et `null` quand le
         * nombre n'a pas été servi (`#mulligan`).
         */
        public ?int $mulliganed,
        /**
         * 194, 194.4 — les points de ce siège, jamais moins de zéro. Servis aux deux sièges et **toujours
         * présents** : `0` est un fait (aucun point gagné), pas une question qui ne se pose pas — la stance que la
         * projection tient pour `points` comme pour l'XP (729.2).
         */
        public int $points,
    ) {
        $counts = [
            'handSize' => $handSize,
            'mainDeckSize' => $mainDeckSize,
            'runeDeckSize' => $runeDeckSize,
            'points' => $points,
        ];
        foreach ($counts as $n => $v) {
            if ($v < 0) {
                throw new \InvalidArgumentException(sprintf('A public count is never negative: %s = %d.', $n, $v));
            }
        }
        if (null !== $mulliganed && ($mulliganed < 0 || $mulliganed > 2)) {
            throw new \InvalidArgumentException(sprintf('117.1 sets aside up to two cards, not %d.', $mulliganed));
        }
        if (count(array_unique($hiddenAt)) !== count($hiddenAt)) {
            throw new \InvalidArgumentException('811.1.b hides at most one card per battlefield for a player.');
        }
    }

    /**
     * Tous les index de Battlefield que ce siège nomme — {@see PublicFacts} vérifie qu'ils existent.
     *
     * @return list<int>
     */
    public function battlefieldIndexes(): array
    {
        return array_values(array_unique([
            ...array_keys($this->units),
            ...$this->hiddenAt,
            ...array_keys($this->deployedGear),
        ]));
    }
}
