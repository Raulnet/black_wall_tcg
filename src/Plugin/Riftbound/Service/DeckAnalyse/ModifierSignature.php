<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckModifier;

/**
 * **Ce qui signe une forme de plateau** — le second axe déclaré de l'étape 4, à côté des
 * signatures d'archétype.
 *
 * <a id="un-axe"></a>
 * **Un seul axe par modificateur, et une coupe au quartile.** C'est la différence exacte avec un
 * archétype, et elle se justifie :
 *
 * | | Ce que l'affirmation prétend | Axes | Coupe |
 * |---|---|---|---|
 * | archétype | une **manière de gagner** | 3, conjoints | médiane |
 * | modificateur | une **forme de plateau** | 1 | quartile |
 *
 * Un archétype a besoin d'une conjonction parce que les plans sont confusables : « pose un gros
 * corps au tour 2 » décrit autant un aggro qu'un contrôle qui a bien tiré. Une forme, elle, est
 * une seule grandeur directement comptable — le nombre de corps, les runes ajoutées par tour — et
 * deux formes ne se confondent pas.
 *
 * **Les deux restent comparables en sélectivité**, ce qui est la raison de ne pas prendre la même
 * coupe : trois conditions à la médiane retiennent environ 12 % d'un corpus, une condition au
 * quartile en retient 25 %. Même ordre de grandeur. Mesuré sur les 34 listes, la médiane sur un
 * seul axe donnait **17 decks sur 34** pour `swarm` comme pour `voltron` — la moitié du corpus,
 * c'est-à-dire rien ; au quartile, 8, 8 et 7.
 *
 * <a id="engine"></a>
 * **`engine` n'a aucun axe, et c'est le même trou mesuré que `combo`.** Une boucle de valeur
 * répétable se lit dans l'inventaire de **chaînes** de l'[étape 12](document/deck-analyse/roadmap.md#etape-12),
 * qui décrit l'interaction réelle de deux cartes — et cet inventaire est **hors ligne de base**,
 * pour la règle qui en exclut « toute position dans une liste » et « toute clef nommant une carte
 * du deck analysé ».
 *
 * Deux entrées de deux vocabulaires différents ne peuvent donc pas être signées **pour la même
 * raison**, et c'est un résultat plutôt qu'une coïncidence : ce que la ligne de base ne sait pas
 * porter, c'est précisément ce qui se dit carte par carte.
 */
final readonly class ModifierSignature
{
    /**
     * @param list<CorpusAxis> $axes vide pour une forme que la ligne de base ne peut pas signer —
     *                               voir [`engine`](#engine)
     */
    public function __construct(
        public DeckModifier $modifier,
        public array $axes,
        public string $reading,
    ) {
    }

    /** @return list<self> */
    public static function declared(): array
    {
        return [
            new self(
                DeckModifier::Swarm,
                [
                    new CorpusAxis(
                        'tokenPressure.bodiedTokens',
                        CorpusAxis::ABOVE,
                        24,
                        'les corps qu\'il met en jeu sans jamais les piocher',
                        CorpusAxis::QUARTILE,
                    ),
                ],
                'va large : beaucoup de corps, dont ceux qu\'aucune pioche n\'a coûté',
            ),
            new self(
                DeckModifier::Voltron,
                [
                    new CorpusAxis(
                        'combatModifiers.mightyCopies',
                        CorpusAxis::ABOVE,
                        21,
                        'les exemplaires dont le Might IMPRIMÉ atteint déjà 5, le seuil Mighty (708)',
                        CorpusAxis::QUARTILE,
                    ),
                ],
                'va haut : il joue de gros corps plutôt que d\'en multiplier',
            ),
            new self(
                DeckModifier::Ramp,
                [
                    new CorpusAxis(
                        'runePotential.perTurnCeiling',
                        CorpusAxis::ABOVE,
                        27,
                        'les ressources qu\'il ajoute à son Rune Pool par tour, au plus',
                        CorpusAxis::QUARTILE,
                    ),
                ],
                'joue au tour N ce qui appartient normalement au tour N+2',
            ),
            new self(DeckModifier::Engine, [], 'aucun axe : voir le docblock de cette classe'),
        ];
    }
}
