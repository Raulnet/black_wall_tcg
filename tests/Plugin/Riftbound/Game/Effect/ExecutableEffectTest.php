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

    /**
     * Chaque handler cite la Game Action (408-444) qu'il effectue — jamais une chaîne vide.
     *
     * **UNE exception, NOMMÉE plutôt que tolérée par un motif relâché** (task-53) : `return` n'a
     * aucune Game Action au règlement — le corpus imprime « *return it to its owner's hand* », le
     * dictionnaire le nomme et écrit lui-même « *no dedicated rule section of its own* », et la
     * 454-458 ne couvre que le **Recall** (toujours à la Base, et la 456 dit qu'un Recall n'est pas
     * un Move). Il cite donc la règle du **FAIT**, la 124.1.
     *
     * L'écrire en exception plutôt qu'en `/^\d/` est le point : un quatorzième handler sans Game
     * Action devra se justifier ICI, et ne pourra pas se glisser dans un motif large.
     */
    public function test_every_handler_cites_its_game_action(): void
    {
        foreach (ExecutableEffect::cases() as $case) {
            if ($case === ExecutableEffect::Return) {
                self::assertSame('124.1', $case->rule(), 'return cite le fait, faute de Game Action');

                continue;
            }

            // 730.1 — SECONDE exception nommée (task-61) : gagner de l'XP n'est pas une Game
            // Action. Le règlement range l'XP dans les **ressources** (729-733) et lui donne un
            // verbe (730.1, « *To Gain XP, increase the value of XP marked on the Player* ») sans
            // lui donner de section 4xx — la 429 ne couvre que l'Energy et le Power.
            if ($case === ExecutableEffect::GainXp) {
                self::assertSame('730.1', $case->rule(), 'gain_xp cite la règle de la ressource');

                continue;
            }

            // 436.2 — TROISIÈME exception nommée (task-61) : Predict est une **Limited Action**
            // (436.2), pas une Game Action. Le règlement lui donne son verbe en 436.1 et la range
            // hors du bloc 4xx des Game Actions — la stance de `return` et de `gain_xp`.
            if ($case === ExecutableEffect::Predict) {
                self::assertSame('436.1', $case->rule(), 'predict cite la règle de la Limited Action');

                continue;
            }

            // 194.1.c — QUATRIÈME exception nommée (task-72) : gagner un point n'est pas une Game
            // Action. Le règlement le range dans les **Game Concepts** (194, « *Players can gain
            // points a number of ways* ») et ne lui donne aucune section 4xx — la 468 nomme le
            // *Score*, c'est-à-dire l'autre porte (conquérir ou tenir), pas l'instruction d'une
            // carte.
            if ($case === ExecutableEffect::GainPoint) {
                self::assertSame('194.1.c', $case->rule(), 'gain_point cite la règle du Game Concept');

                continue;
            }

            // 419.3 — CINQUIÈME exception nommée (task-88) : jouer une carte est une
            // **Discretionary Action** (353) que la 419.3 emprunte pendant une résolution, en
            // Limited Action (419.3.a). Le règlement ne lui donne aucune section du bloc 4xx des
            // Game Actions — la stance de `predict` juste au-dessus.
            if ($case === ExecutableEffect::Play) {
                self::assertSame('419.3', $case->rule(), 'play cite la règle de la Limited Action');

                continue;
            }

            // 124 — SIXIÈME exception nommée (task-129) : changer une carte de zone par
            // instruction n'a aucune Game Action. Ce n'est ni un Recycle (416, qui va toujours au
            // FOND du Main Deck), ni une défausse (422.1, « *from their hand* »), ni un Recall
            // (455, qui va à la Base), ni un Banish (427) — douze textes du corpus le demandent et
            // le règlement ne nomme que le FAIT, la stance de `return` ci-dessus.
            if ($case === ExecutableEffect::PlaceInZone) {
                self::assertSame('124', $case->rule(), 'place_in_zone cite le fait, faute de Game Action');

                continue;
            }

            // 189 — SEPTIÈME exception nommée (task-130) : le CONTRÔLE n'est pas une Game Action.
            // Le règlement le décrit dans les **Game Concepts** (188-189, « *Control is the
            // association between a Game Object and the player…* ») et ne lui donne aucune section
            // du bloc 4xx — la stance de `gain_point` ci-dessus. Les deux verbes citent le même
            // numéro parce que la règle n'en écrit qu'un.
            if ($case === ExecutableEffect::GainControl || $case === ExecutableEffect::LoseControl) {
                self::assertSame('189', $case->rule(), 'les deux verbes citent le Game Concept');

                continue;
            }

            // 735 — HUITIÈME exception nommée (task-150) : un tour supplémentaire n'est pas une Game
            // Action. Le règlement le range dans les règles de TOUR (733-738), pas dans le bloc 4xx.
            if ($case === ExecutableEffect::TakeAdditionalTurn) {
                self::assertSame('735', $case->rule(), 'le tour supplémentaire cite la 735');

                continue;
            }

            // 702.2.b — NEUVIÈME exception nommée (task-151) : dépenser un buff n'est pas une Game
            // Action. Le règlement le range dans les règles de CONCEPT (les buffs, 702), pas dans
            // le bloc 4xx — la stance de `gain_point` et du contrôle.
            if ($case === ExecutableEffect::SpendBuff) {
                self::assertSame('702.2.b', $case->rule(), 'dépenser un buff cite la 702.2.b');

                continue;
            }

            // 195 — DIXIÈME exception nommée (task-159) : gagner par une instruction n'est pas une
            // Game Action. Le règlement le range dans les Game Concepts (194-195), la stance de
            // `gain_point`.
            if ($case === ExecutableEffect::WinGame) {
                self::assertSame('195', $case->rule(), 'gagner cite la 195');

                continue;
            }

            self::assertMatchesRegularExpression('/^4\d\d$/', $case->rule(), $case->value);
        }
    }

    /** « Pas de handler » est une réponse normale que la couverture compte, pas une erreur. */
    public function test_an_unknown_effect_id_has_no_handler(): void
    {
        // `burn_out` est du dictionnaire fermé et n'a pas de handler : c'est le cas que la
        // couverture compte. Il a remplacé `disempower`, qui en a un depuis la task-195, lequel avait
        // remplacé `detach` (task-164), `gain_control` (task-130), `banish` (task-94), `return`
        // (task-53) et `kill` (task-16) — un exemple choisi doit être remplacé quand il cesse d'être
        // un exemple, et c'est la SIXIÈME fois ici.
        self::assertNull(ExecutableEffect::handlerFor('burn_out'));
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
