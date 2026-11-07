<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Information;

use App\Plugin\Riftbound\Exception\InformationBoxesException;

/**
 * **Les cases cochées ensemble, et seulement un ensemble qui tient** — la guideline §2.2
 * (`docs/guideline-ia-coach.md#22-les-cases`) : des cases « *en deux familles avec dépendances* », et un
 * niveau 3 « *jamais cochable en partie* ». {@see InformationBox} dit ce qui existe ; cet objet dit ce qui
 * est coché, et **un ensemble invalide ne peut pas exister** : tout chemin passe par le constructeur, qui
 * refuse ({@see InformationBoxesException}).
 *
 * <a id="deux-chemins"></a>
 * ## Deux chemins de construction, et la partie refuse `full_state`
 *
 * {@see self::forPlay()} refuse `full_state` ; {@see self::forAnalysis()} l'accepte. L'ensemble ne retient
 * pas par quel chemin il est né : le contexte qui le porte (task 1.6) est celui qui sait s'il joue ou
 * analyse, et c'est lui qui choisit la fabrique.
 *
 * <a id="dependances"></a>
 * ## Une case sans sa dépendance est un refus, jamais une complétion
 *
 * Cocher `draw_probabilities` sans `seen_cards_count` est refusé en nommant les deux, et la dépendance n'est
 * jamais ajoutée en silence : cocher une case que personne n'a demandée ouvrirait une information que
 * personne n'a accordée.
 *
 * <a id="ordre"></a>
 * ## L'ordre est celui du vocabulaire
 *
 * Les doublons sont fusionnés et les cases rangées dans l'ordre de déclaration de {@see InformationBox} :
 * {@see self::ids()} rend donc la même liste pour le même ensemble, quel que soit l'ordre de saisie, et
 * `fromLevel(...)->ids()` est la liste de {@see InformationLevel::boxes()}.
 */
final readonly class InformationBoxes
{
    /**
     * @param list<InformationBox> $boxes sans doublon, dans l'ordre du vocabulaire
     */
    private function __construct(private array $boxes)
    {
        foreach ($boxes as $box) {
            foreach ($box->requires() as $dependency) {
                if (!in_array($dependency, $boxes, true)) {
                    throw InformationBoxesException::missingDependency($box, $dependency);
                }
            }
        }
    }

    /** Un ensemble pour une partie : `full_state` y est refusé (`#deux-chemins`). */
    public static function forPlay(InformationBox ...$boxes): self
    {
        if (in_array(InformationBox::FullState, $boxes, true)) {
            throw InformationBoxesException::notCheckableInPlay(InformationBox::FullState);
        }

        return new self(self::normalize($boxes));
    }

    /** Un ensemble pour une analyse : toute case y est cochable, dépendances comprises. */
    public static function forAnalysis(InformationBox ...$boxes): self
    {
        return new self(self::normalize($boxes));
    }

    /** Le préréglage d'un niveau — le niveau 3 n'existe qu'en analyse, et `forPlay` le refuse. */
    public static function fromLevel(InformationLevel $level, bool $forPlay): self
    {
        return $forPlay ? self::forPlay(...$level->boxes()) : self::forAnalysis(...$level->boxes());
    }

    /**
     * Le chemin inverse de {@see self::ids()} : un identifiant inconnu est refusé en le nommant.
     *
     * @param list<string> $ids
     */
    public static function fromIds(array $ids, bool $forPlay): self
    {
        $boxes = array_map(
            static fn (string $id): InformationBox => InformationBox::tryFrom($id)
                ?? throw InformationBoxesException::unknownId($id),
            $ids,
        );

        return $forPlay ? self::forPlay(...$boxes) : self::forAnalysis(...$boxes);
    }

    public function has(InformationBox $box): bool
    {
        return in_array($box, $this->boxes, true);
    }

    /**
     * Ce que le contrat Core transporte : les identifiants, dans l'ordre du vocabulaire (`#ordre`).
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_map(static fn (InformationBox $box): string => $box->value, $this->boxes);
    }

    /**
     * @param array<InformationBox> $boxes
     *
     * @return list<InformationBox>
     */
    private static function normalize(array $boxes): array
    {
        return array_values(array_filter(
            InformationBox::cases(),
            static fn (InformationBox $box): bool => in_array($box, $boxes, true),
        ));
    }
}
