<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use PHPUnit\Framework\TestCase;

/**
 * **Les deux lectures doivent s'accorder** — l'enum et `EffectDictionary.json`.
 *
 * `ExecutableEffect` recopie trois réponses du dictionnaire (`needsTarget()`, `takesAmount()`,
 * `needsAmount()`) parce que `Game/` ne lit aucun corpus, et une recopie non vérifiée est une
 * dérive qui attend son heure. Ce test est le même contrat que `RefusalCodeTest` entre l'enum et
 * les sites de `throw` : deux sources, un test qui rougit si elles cessent de dire la même chose.
 *
 * **Ce qu'il ne vérifie pas** : que le dictionnaire ait raison. Il fait autorité par construction —
 * c'est le vocabulaire fermé du pipeline, et le corriger est un travail de grammaire, pas de
 * moteur.
 */
final class ExecutableEffectTest extends TestCase
{
    private const DICTIONARY = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json';

    /**
     * Chaque handler écrit correspond à une entrée réelle du vocabulaire fermé.
     *
     * L'échec le plus utile de ce test est celui d'un `effectId` inventé : un handler qu'aucun
     * artefact ne pourra jamais atteindre, et que la couverture compterait pourtant comme écrit.
     */
    public function test_every_handler_names_a_real_effect_of_the_closed_vocabulary(): void
    {
        $dictionary = $this->dictionary();

        foreach (ExecutableEffect::cases() as $case) {
            self::assertArrayHasKey(
                $case->value,
                $dictionary,
                sprintf('ExecutableEffect::%s ne correspond à aucune entrée d’EffectDictionary', $case->name),
            );
        }
    }

    /**
     * `needsTarget()` dit ce que `targeting.required` dit — voir `ExecutableEffect` `#cible`.
     *
     * C'est la réponse dont dépend la liste des cartes jouables : un `false` de trop compilerait un
     * sort sur une cible que personne ne choisit, et il résoudrait dans le vide.
     */
    public function test_targeting_matches_the_dictionary(): void
    {
        $dictionary = $this->dictionary();

        foreach (ExecutableEffect::cases() as $case) {
            self::assertSame(
                $dictionary[$case->value]['targeting']['required'],
                $case->needsTarget(),
                sprintf('%s: targeting.required', $case->value),
            );
        }
    }

    /**
     * `takesAmount()` et `needsAmount()` disent ce que le paramètre `amount` dit.
     *
     * Les deux ensemble, parce qu'ils décrivent les deux moitiés d'une même ligne du dictionnaire :
     * le paramètre existe-t-il, et est-il `required`. `Heal` est le seul à les séparer, et
     * c'est le cas qui compte (418.1 : sans quantité, tous les dégâts partent).
     */
    public function test_the_amount_parameter_matches_the_dictionary(): void
    {
        $dictionary = $this->dictionary();

        foreach (ExecutableEffect::cases() as $case) {
            $amount = null;
            foreach ($dictionary[$case->value]['parameters'] as $parameter) {
                if ($parameter['name'] === 'amount') {
                    $amount = $parameter;
                }
            }

            self::assertSame($amount !== null, $case->takesAmount(), sprintf('%s: amount existe', $case->value));
            self::assertSame(
                $amount !== null && $amount['required'] === true,
                $case->needsAmount(),
                sprintf('%s: amount est required', $case->value),
            );
        }
    }

    /**
     * Un effet obligatoire ne peut pas être optionnel — la cohérence interne des deux méthodes.
     *
     * Écrit parce que rien d'autre ne l'empêcherait : les deux `match` sont indépendants, et un
     * `needsAmount()` vrai avec un `takesAmount()` faux ferait lever `EffectStep` sur tous les
     * chemins à la fois.
     */
    public function test_a_required_amount_is_an_accepted_amount(): void
    {
        foreach (ExecutableEffect::cases() as $case) {
            if ($case->needsAmount()) {
                self::assertTrue($case->takesAmount(), sprintf('%s exige un nombre qu’il n’accepte pas', $case->value));
            }
        }
    }

    /** Chaque handler cite la Game Action (408-444) qu'il effectue — jamais une chaîne vide. */
    public function test_every_handler_cites_its_game_action(): void
    {
        foreach (ExecutableEffect::cases() as $case) {
            self::assertMatchesRegularExpression('/^4\d\d$/', $case->rule(), $case->value);
        }
    }

    /** « Pas de handler » est une réponse normale que la couverture compte, pas une erreur. */
    public function test_an_unknown_effect_id_has_no_handler(): void
    {
        // `return` est du dictionnaire fermé (41 entrées) et n'a pas de handler : c'est le cas
        // que la couverture compte. Il a remplacé `kill`, qui en a un depuis la task-16 — un
        // exemple choisi doit être remplacé quand il cesse d'être un exemple.
        self::assertNull(ExecutableEffect::handlerFor('return'));
        self::assertNull(ExecutableEffect::handlerFor('not_an_effect_at_all'));
        self::assertSame(ExecutableEffect::Draw, ExecutableEffect::handlerFor('draw'));
    }

    /**
     * @return array<string, array{targeting: array{required: bool}, parameters: list<array{name: string, required: bool}>}>
     */
    private function dictionary(): array
    {
        $decoded = json_decode((string) file_get_contents(self::DICTIONARY), true);
        self::assertIsArray($decoded);

        $byId = [];
        foreach ($decoded['effects'] as $effect) {
            $byId[$effect['id']] = $effect;
        }

        return $byId;
    }
}
