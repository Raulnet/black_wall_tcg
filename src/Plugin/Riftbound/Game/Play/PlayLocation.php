<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * Où une unité entre en jeu — le choix de la règle 355.2, fait à l'étape 2 du Process of Play.
 *
 * ```
 * 355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
 * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
 *          controller controls.
 * ```
 *
 * <a id="les-deux"></a>
 * **Il y en a deux, et la seconde a mis trois tranches à devenir vraie.** La 355.2.a fait d'un
 * Battlefield une Location valide *à la condition que le contrôleur le contrôle*, et le contrôle
 * ne s'obtient que par un Conquer (471.1) ou un Hold (471.2). Tant que le combat n'était pas écrit,
 * aucun siège n'en contrôlait jamais un : la Base était la seule réponse, et le cas Battlefield
 * n'existait ici que pour porter le **refus** — sans lui, une Location illégale n'aurait pas été
 * *refusée* mais *inexprimable*.
 *
 * Les trois obstacles sont tombés dans cet ordre : la task-06 a donné aux Battlefields une zone
 * d'unités (`Battlefield::$units`) puis un contrôleur (468.5), et celle-ci a posé la **question**
 * — `RiftboundPlayableCards` énumère les Locations valides d'une unité et
 * `RiftboundTurnActions` en fait une action par destination.
 *
 * <a id="pas-une-attente"></a>
 * ## Le choix se fait à l'ANNONCE, et n'insère donc aucun pas
 *
 * La 355.2 est l'étape **2** du Process of Play : la Location se choisit en même temps qu'on
 * annonce la carte, avant le Total Cost (356) et avant le paiement (357). Elle n'a donc pas
 * d'attente à elle — pas de `AwaitingKind`, pas d'aller-retour — et c'est l'action elle-même qui la
 * porte, `play:{instance}:{location}`, exactement comme `move:{instance}:{location}` porte la
 * sienne pour la 144.4. Deux règles qui offrent plusieurs destinations *par construction*, une
 * seule orthographe.
 *
 * **Seules les unités en ont une.** La 355.2 dit « *For Units* » : un sort n'entre nulle part
 * (359.3.d l'envoie au Trash) et un Gear se range à la Base (148.1.a.1). Leur action reste donc
 * `play:{instance}` tout court — leur en donner une nommerait un choix que la règle n'offre pas.
 *
 * <a id="ecarte"></a>
 * ## Écarté nommément
 *
 * - **355.2.b — les Locations qu'un Game Effect rend valides.** Aucun effet compilé n'en accorde,
 *   donc la liste reste celle de la 355.2.a. C'est offrir **moins** que la règle, ce qui est sûr ;
 * - **464.2 / 464.2.a — un Battlefield en Combat est une Location invalide.** La règle est bornée
 *   « *In Modes of Play with more than two players* » : en Duel la condition est **vide**, comme
 *   celle de la 449.2 dans `StandardMove::isValidDestination()`. Ce n'est donc pas un contrôle
 *   manquant, et le jour où un `GameMode` ouvrira la condition, c'est `RiftboundPlayableCards` qui
 *   la portera — à côté de l'énumération qu'elle restreint.
 */
final readonly class PlayLocation
{
    public const BASE = 'base';

    private const BATTLEFIELD = 'battlefield';

    private function __construct(
        /** `null` pour la Base, l'index du Battlefield sinon. */
        public ?int $battlefieldIndex,
    ) {
    }

    /** 355.2.a — la Base du contrôleur, toujours valide. */
    public static function base(): self
    {
        return new self(null);
    }

    /** 355.2.a — un Battlefield, valide **si** le contrôleur le contrôle : c'est `PlayCard` qui le vérifie. */
    public static function battlefield(int $index): self
    {
        if ($index < 0) {
            throw new \InvalidArgumentException('A Battlefield is designated by its position, from 0.');
        }

        return new self($index);
    }

    /**
     * L'identifiant tel qu'il traverse HTTP et le snapshot : `base` ou `battlefield:2`.
     *
     * @throws \InvalidArgumentException si la chaîne ne nomme aucune Location
     */
    public static function fromId(string $id): self
    {
        if ($id === self::BASE) {
            return self::base();
        }

        $parts = explode(':', $id, 2);
        if (count($parts) === 2 && $parts[0] === self::BATTLEFIELD && ctype_digit($parts[1])) {
            return self::battlefield((int) $parts[1]);
        }

        throw new \InvalidArgumentException(sprintf('"%s" names no Location (rule 355.2).', $id));
    }

    public function isBase(): bool
    {
        return $this->battlefieldIndex === null;
    }

    /**
     * Le rang du Battlefield visé, ou `null` pour la Base (355.2.a.1).
     *
     * Ajouté par la task-31 pour un lecteur qui avait besoin du **nombre** et non de la chaîne :
     * `RiftboundActionFeatures` demande au plateau si ce Battlefield est contesté (190.3.a.1), donc
     * il lui faut l'index que `battlefieldAt()` prend. Le redériver d'un `explode()` sur `id()`
     * aurait fait une seconde lecture du format que cette classe possède — la faute que
     * `RiftboundTurnActions` `#decoupe` documente déjà.
     */
    public function battlefieldIndex(): ?int
    {
        return $this->battlefieldIndex;
    }

    public function id(): string
    {
        return $this->battlefieldIndex === null
            ? self::BASE
            : sprintf('%s:%d', self::BATTLEFIELD, $this->battlefieldIndex);
    }
}
