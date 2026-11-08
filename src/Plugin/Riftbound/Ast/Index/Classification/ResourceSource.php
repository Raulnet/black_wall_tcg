<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **Une source de ressources** — ce qu'une capacité d'une carte ajoute au revenu de son contrôleur, sur les cinq
 * axes de la guideline §4 : « *sources de ressources avec déclencheur, forme, durabilité, condition et restriction
 * d'usage* ». C'est la donnée que le retard de reconstruction (Q27, `docs/etude/variables.md` ch. 5) lira en E3 ;
 * cet objet n'en écrit que la forme. Il ne lit aucun artefact (le lecteur est E2 2.1) et n'évalue aucune
 * condition (une condition s'évalue en partie, jamais à la classification).
 *
 * <a id="enum-ou-valeur"></a>
 * ## Quatre enums et une valeur portée — pourquoi
 *
 * Les quatre exemples de Raulnet du 2026-10-22 (`docs/etude/fiches/07-bilan.md`, Q27) se distinguent tous par un
 * **petit nombre de valeurs** sur quatre axes, et par une **expression** sur le cinquième :
 *
 * - le **déclencheur**, la **forme**, la **durabilité** et la **restriction** sont des enums fermés : chaque
 *   exemple tombe sur un cas que la règle nomme (420, 315, 376, 363, 382 ; 163.1, 163.2.a/b, 431.2/431.2.a, 730.1),
 *   et le revenu de E3 se calcule par cas, pas sur un texte ;
 * - la **condition** est portée **telle quelle** : celle de Honeyfruit est une comparaison (`xp >= 6`), celle de
 *   K'Sante un événement (`held`, qui suppose de tenir un champ de bataille, 315.2.b), et le corpus en porte
 *   d'autres formes encore (`is_empowered`, `event_occurred`…). Un enum devrait énumérer la grammaire des
 *   conditions de l'AST ; la source en garde donc la **clef** — un pointeur JSON (RFC 6901) vers le nœud de
 *   l'artefact, `null` quand rien ne reste à évaluer en partie. Pour un `on_event`, le nœud est celui du
 *   `trigger` : la 382 nomme « *Condition* » ce qui déclenche une capacité.
 *
 * <a id="oracles"></a>
 * ## Les quatre oracles, reconstruits à la main depuis le texte
 *
 * Ce que le lecteur (2.1) doit rendre, source par source — l'oracle de ses tests :
 *
 * - **OGN-137 Stormclaw Ursine** — « *When you play me, channel 1 rune exhausted.* » → une source :
 *   `on_play`, `rune_exhausted`, `permanent`, condition `null`, `none`. La rune reste (161.1.a) et l'événement ne
 *   revient pas : la cadence `recurring` du `triggered` ne fait pas la durabilité (`ResourceDurability#cadence`).
 * - **RAD-086 K'Sante, Courageous** (la fiche écrit « RADS-086 ») — « *When I hold, channel 1 rune.* » → une
 *   source : `on_event`, `rune_ready` (431.2.a, aucun « *exhausted* »), `recurring` (chaque maintien), condition
 *   `/abilities/2/trigger`, `none`. Conquérir son champ de bataille coupe la source.
 * - **UNL-049 Honeyfruit** — « *[Reaction] :rb_exhaust:: [Add] :rb_rune_rainbow:.* » puis « *[Level 6]
 *   [Reaction] :rb_exhaust:: [Add] :rb_energy_1::rb_rune_rainbow:.* » → **trois** sources, une par forme ajoutée :
 *   `activated`, `power_universal`, `recurring`, `null`, `none` ; puis `activated`, `energy`, `recurring`,
 *   `/abilities/2/condition`, `none` ; puis `activated`, `power_universal`, `recurring`, `/abilities/2/condition`,
 *   `none`. « *This enters exhausted* » n'est pas une source : il retarde la première activation, ce qu'aucun des
 *   cinq axes ne porte.
 * - **OGN-081 Seal of Focus** — « *:rb_exhaust:: [Reaction] — [Add] :rb_rune_calm:.* » → une source :
 *   `activated`, `power_domain`, `recurring`, `null`, `none`. Le domaine (`calm`) reste dans le nœud d'effet.
 *
 * Aucun des quatre n'a de restriction ; le cinquième axe vient d'Ornn, Fire Below the Mountain (SFD-189, « *Use
 * only to play or activate gear* ») : `activated`, `power_universal`, `recurring`, `null`, `named_type`.
 *
 * <a id="incoherences"></a>
 * ## Les combinaisons refusées
 *
 * Le constructeur lève sur ce qu'aucune règle ne produit :
 *
 * 1. une durabilité que le **déclencheur** n'admet pas ({@see ResourceTrigger::durabilities()}) — un `activated`
 *    ou un `on_awaken` non `recurring`, un `static` non `permanent`, un `on_play` `recurring` ;
 * 2. une durabilité que la **forme** n'admet pas ({@see ResourceForm::durabilities()}) — de l'Energy ou du Power
 *    `permanent` (la réserve se vide, 316.3), une rune ou de l'XP `one_shot` (161.1.a, 729.1). Avec la première,
 *    elle refuse toute source `static` qui irait dans la réserve : la 430.2 ne fait ajouter que les capacités
 *    déclenchées, activées et les sorts ;
 * 3. un `on_event` sans condition — l'événement n'est nommé que par son nœud ;
 * 4. une restriction sur une forme hors de la réserve — une rune sur le plateau ne se dépense pas ;
 * 5. une condition qui n'est pas un pointeur JSON (vide, ou sans `/` en tête).
 *
 * `fromArray()` refuse en plus une clef inconnue, une clef manquante et une valeur hors d'un enum.
 */
final class ResourceSource implements \JsonSerializable
{
    /** @var list<string> */
    public const KEYS = ['trigger', 'form', 'durability', 'condition', 'restriction'];

    public function __construct(
        public readonly ResourceTrigger $trigger,
        public readonly ResourceForm $form,
        public readonly ResourceDurability $durability,
        public readonly ?string $condition,
        public readonly ResourceRestriction $restriction,
    ) {
        $incoherence = $this->incoherence();
        if (null !== $incoherence) {
            throw new \InvalidArgumentException('Incoherent ResourceSource: ' . $incoherence);
        }
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une clef inconnue ou manquante, une valeur hors vocabulaire, une
     *                                   combinaison de `#incoherences`
     */
    public static function fromArray(array $data): self
    {
        $unknown = array_diff(array_keys($data), self::KEYS);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(sprintf('Unknown ResourceSource key(s): %s.', implode(', ', $unknown)));
        }
        $missing = array_diff(self::KEYS, array_keys($data));
        if ([] !== $missing) {
            throw new \InvalidArgumentException(sprintf('Missing ResourceSource key(s): %s.', implode(', ', $missing)));
        }
        $condition = $data['condition'];
        if (null !== $condition && !\is_string($condition)) {
            throw new \InvalidArgumentException('ResourceSource condition must be a JSON pointer or null.');
        }

        try {
            return new self(
                ResourceTrigger::from(self::string($data, 'trigger')),
                ResourceForm::from(self::string($data, 'form')),
                ResourceDurability::from(self::string($data, 'durability')),
                $condition,
                ResourceRestriction::from(self::string($data, 'restriction')),
            );
        } catch (\ValueError $error) {
            throw new \InvalidArgumentException('ResourceSource: ' . $error->getMessage(), 0, $error);
        }
    }

    /** @return array{trigger: string, form: string, durability: string, condition: ?string, restriction: string} */
    public function jsonSerialize(): array
    {
        return [
            'trigger' => $this->trigger->value,
            'form' => $this->form->value,
            'durability' => $this->durability->value,
            'condition' => $this->condition,
            'restriction' => $this->restriction->value,
        ];
    }

    /** La première combinaison de `#incoherences` que la source réunit, `null` si aucune. */
    private function incoherence(): ?string
    {
        if (!\in_array($this->durability, $this->trigger->durabilities(), true)) {
            return sprintf('trigger "%s" cannot be "%s".', $this->trigger->value, $this->durability->value);
        }
        if (!\in_array($this->durability, $this->form->durabilities(), true)) {
            return sprintf('form "%s" cannot be "%s".', $this->form->value, $this->durability->value);
        }
        if ($this->trigger->requiresCondition() && null === $this->condition) {
            return sprintf('trigger "%s" needs the condition naming its event.', $this->trigger->value);
        }
        if (ResourceRestriction::None !== $this->restriction && !$this->form->isPooled()) {
            return sprintf('form "%s" is not pooled and cannot be restricted.', $this->form->value);
        }
        if (null !== $this->condition && 1 !== preg_match('#^(/[^/]*)+$#', $this->condition)) {
            return sprintf('condition "%s" is not a JSON pointer.', $this->condition);
        }

        return null;
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une valeur qui n'est pas une chaîne connue de son enum
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key];
        if (!\is_string($value)) {
            throw new \InvalidArgumentException(sprintf('ResourceSource "%s" must be a string.', $key));
        }

        return $value;
    }
}
