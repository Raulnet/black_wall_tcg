<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

/**
 * Ce qu'une capacité met dans un Rune Pool — rule 429.1 : « **Adding** is the action of putting
 * resources into a player's **Rune Pool** ».
 *
 * **Un objet et pas trois arguments**, parce que les trois ne sont pas indépendants : 163.1.a dit
 * qu'une Energy n'a pas de domaine et 163.2.a qu'un Power en a un, donc `energy` + `domain` est
 * une combinaison qui ne veut rien dire et que le constructeur refuse. Passer les trois séparément
 * aurait laissé chaque appelant redécouvrir la contrainte.
 *
 * **Il ne dit pas d'où ça vient.** Une rune tient sa capacité de la règle (164.2.a en donne une à
 * toute rune de base, et l'artefact CardAst d'une rune est vide — la règle n'est pas imprimée
 * dessus) ; un Seal tient la sienne de son texte, donc du corpus compilé. Les deux produisent le
 * même objet, et c'est exactement ce qui permet au moteur de ne pas connaître la différence.
 */
final readonly class AddAbility
{
    public const ENERGY = 'energy';
    public const POWER = 'power';

    /**
     * @param string      $resource `energy` (163.1) ou `power` (163.2)
     * @param string|null $domain   le domaine du Power (163.2.a), `null` pour de l'Energy — et
     *                              `null` aussi pour un Power **Universal** (163.2.b), que le
     *                              corpus écrit sans domaine
     * @param int         $amount   429.5 — « Add [2] » veut dire 2 Energy
     */
    public function __construct(
        public string $resource,
        public ?string $domain,
        public int $amount = 1,
    ) {
        if ($resource !== self::ENERGY && $resource !== self::POWER) {
            throw new \InvalidArgumentException(sprintf('"%s" is neither Energy nor Power.', $resource));
        }
        if ($resource === self::ENERGY && $domain !== null) {
            // 163.1.a — « Energy has no Domain. » Une Energy teintée paierait un coût de domaine.
            throw new \InvalidArgumentException('Rule 163.1.a: Energy has no Domain.');
        }
        if ($amount < 1) {
            throw new \InvalidArgumentException('An Add ability adds something.');
        }
    }

    /** L'Energy que la règle 164.2.a donne à toute rune de base — la seule capacité non imprimée. */
    public static function ruleGrantedRuneEnergy(): self
    {
        return new self(self::ENERGY, null);
    }

    /**
     * Le Power qu'un Recycle de rune ajoute (164.2.b.1) — « of the Domain of the Rune that is
     * being Recycled », donc résolu par l'appelant qui lit la carte.
     */
    public static function recycledRunePower(string $domain): self
    {
        return new self(self::POWER, $domain);
    }

    public function isEnergy(): bool
    {
        return $this->resource === self::ENERGY;
    }

    /**
     * Le domaine sous lequel un Power est rangé dans le pool.
     *
     * 163.2.b — un Power **Universal** n'a pas de domaine imprimé et paie n'importe quelle
     * couleur. Il est rangé sous son propre nom plutôt que réparti : lui inventer un domaine le
     * rendrait dépensable pour lui seul, ce qui est le contraire de ce que la règle accorde.
     */
    public function poolKey(): string
    {
        return $this->domain ?? 'universal';
    }
}
