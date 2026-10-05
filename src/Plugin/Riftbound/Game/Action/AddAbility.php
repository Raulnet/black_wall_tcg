<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Game\Player;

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
     * <a id="la-clef-du-universel"></a>
     * **163.2.b — la clef sous laquelle un Power UNIVERSEL est rangé dans un Rune Pool.**
     *
     * ```
     * 163.2.b. Universal Power … may be spent as Power of any Domain.
     * ```
     *
     * Ce n'est **pas un domaine** (163.2.a en donne la liste fermée, et « n'importe lequel » n'en
     * est pas un) : c'est une colonne de plus dans la même table, lue par {@see Player} et par
     * {@see \App\Plugin\Riftbound\Game\RunePocket}, et nommée ici parce que c'est
     * {@see self::poolKey()} qui la pose. Quatre lecteurs la citent plutôt que de réécrire le
     * littéral — un « universal » tapé de travers rangerait la ressource dans un domaine que rien
     * ne dépense, sans erreur et sans trace.
     */
    public const UNIVERSAL_POWER = 'universal';

    /**
     * @param string      $resource `energy` (163.1) ou `power` (163.2)
     * @param string|null $domain   le domaine du Power (163.2.a), `null` pour de l'Energy — et
     *                              `null` aussi pour un Power **Universal** (163.2.b), que le
     *                              corpus écrit sans domaine
     * @param int                  $amount  429.5 — « Add [2] » veut dire 2 Energy
     * @param ResourcePurpose|null $purpose 377.2.b — la BORNE d'usage que la carte écrit sur ce
     *                                      qu'elle ajoute (« *Use only to play spells* »), `null`
     *                                      pour une ressource librement dépensable — ce que la 166
     *                                      décrit et ce que fait toute rune (164.2)
     * @param int                  $energyAlongside <a id="deux-ressources"></a> 429.1 / 429.5 (task-180) —
     *                                      l'Energy qu'un même geste ajoute À CÔTÉ d'un Power :
     *                                      « *[Add] [1][A]* » (`Honeyfruit`, sous `[Level 6]`) met
     *                                      les deux dans le pool d'une seule capacité. `0` partout
     *                                      ailleurs ; jamais avec une borne d'usage, aucune carte
     *                                      n'écrivant les deux ensemble
     */
    public function __construct(
        public string $resource,
        public ?string $domain,
        public int $amount = 1,
        public ?ResourcePurpose $purpose = null,
        public int $energyAlongside = 0,
    ) {
        if ($energyAlongside < 0 || ($energyAlongside > 0 && ($resource !== self::POWER || $purpose !== null))) {
            throw new \InvalidArgumentException('Rule 429.5: only an unbounded Power add carries Energy alongside it.');
        }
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

    /**
     * La capacité qu'une carte DÉCRITE porte sous sa clef `adds`, ou `null` si elle n'en a pas.
     *
     * `RiftboundBaseView::describe()` aplatit l'objet en trois clefs pour que l'écran le lise ; le
     * recomposer était écrit à trois endroits (l'exécution, le paiement, et l'offre depuis la
     * task-33), c'est-à-dire trois occasions d'oublier un champ le jour où il y en aura un
     * quatrième. Elle **rend** `null` plutôt que de lever : l'appelant seul sait si l'absence est
     * un défaut (429.2 pour `RiftboundAddAbilityAction`) ou la réponse (une carte du plateau qui
     * n'ajoute rien).
     *
     * @param array<string, mixed>|null $adds la clef `adds` d'une carte décrite
     */
    public static function fromDescription(?array $adds): ?self
    {
        if ($adds === null) {
            return null;
        }

        return new self(
            (string) $adds['resource'],
            isset($adds['domain']) ? (string) $adds['domain'] : null,
            (int) $adds['amount'],
            // 377.2.b — la borne voyage AVEC le reste, pour la raison que ce docblock donne : la
            // recomposer ailleurs serait la quatrième occasion d'oublier un champ.
            isset($adds['purpose']) ? ResourcePurpose::fromArray($adds['purpose']) : null,
            // 429.5 (task-180) — `#deux-ressources` : la clef est ABSENTE quand rien ne l'accompagne.
            (int) ($adds['energyAlongside'] ?? 0),
        );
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
     *
     * **Cette clef a un PRODUCTEUR depuis la task-112** (schéma 1.47) : `[Add] [A]` compile, donc
     * `Player::$powerPool` et la poche de {@see \App\Plugin\Riftbound\Game\RunePocket} peuvent
     * la porter. Elle était rendue depuis la task-33 et n'atteignait aucun pool — le compilateur
     * refusait le nœud par son nom (`add_resource:power_without_domain`).
     */
    public function poolKey(): string
    {
        return $this->domain ?? self::UNIVERSAL_POWER;
    }

    /**
     * <a id="encore-la"></a>
     * Ce que cette capacité a ajouté est-il **encore** dans le Rune Pool de ce siège ?
     *
     * **C'est l'unique définition de « on peut encore défaire ce geste »**, et elle vit ici plutôt
     * que chez l'un des trois appelants parce qu'elle est la question que `poolKey()` prépare :
     * l'un dit *où* la ressource est rangée (163.1.a / 163.2.a), l'autre *si elle y est toujours*.
     * Les deux ensemble sont tout ce qu'un `[Add]` sait de son propre produit.
     *
     * **Elle ne retire rien**, et c'est ce qui la rend partageable : `AddAbilities::readyBack()` et
     * `takeBack()` la posent **avant** de dépenser, l'offre la pose pour décider d'énumérer, et
     * `RiftboundPaymentAction` la posait déjà sous son propre nom (`poolHolds()`). Trois lectures
     * du pool écrites trois fois, dont deux qui devaient répondre la même chose à l'octet près —
     * exactement la seconde vérité que `RiftboundSessionProjection` `#jamais-deux-listes` refuse
     * partout ailleurs.
     *
     * **Ce n'est PAS une règle**, et le docblock d'`AddAbilities` `#undo` dit pourquoi : aucun
     * numéro n'autorise à redresser une rune ni à dé-recycler quoi que ce soit. C'est la borne
     * qu'une **annulation d'écran** se donne — un clic est réversible tant qu'il n'a rien
     * entraîné —, donc cette méthode ne cite aucune règle et ne doit jamais en citer une.
     */
    public function stillInPool(Player $player): bool
    {
        // 377.2.b — **l'annulation suit la ressource**
        // (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`), donc une capacité qui a rempli une
        // POCHE demande à cette poche-là. Lire le pool libre répondrait « non » sur une Energy qui
        // est encore entièrement là, et ferait disparaître une annulation parfaitement légitime.
        if ($this->purpose !== null) {
            $pocket = $player->existingPocketFor($this->purpose);

            return $pocket !== null && ($this->isEnergy()
                ? $pocket->energy() >= $this->amount
                : $pocket->powerAvailable($this->poolKey()) >= $this->amount);
        }

        return $this->isEnergy()
            ? $player->energy() >= $this->amount
            : $player->powerAvailable($this->poolKey()) >= $this->amount
                && $player->energy() >= $this->energyAlongside;
    }
}
