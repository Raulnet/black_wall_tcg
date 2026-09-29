<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Service\GameSetup\AnswerVerb;
use PHPUnit\Framework\TestCase;

/**
 * **Le garde des deux tables de l'écran de partie** (task-172) — sur le modèle de
 * `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()`.
 *
 * Deux vocabulaires fermés du moteur ont une table de phrases côté navigateur : les refus
 * (`RefusalCode` → `REFUSALS` d'`api.js`) et les réponses sans objet (`AnswerVerb` → `ANSWER_LABELS`
 * de `translate.js`). Chacune avait pris du retard sans que rien ne le dise — cinq refus sans phrase,
 * un sans code — et un code servi sans phrase s'affiche en forme brute. Ce test les confronte **dans
 * les deux sens** : un code servi sans phrase, ou une phrase dont le code a disparu, rougit ici.
 *
 * **Il lit la SOURCE des modules**, et ne prouve aucun comportement : les phrases sont éprouvées par
 * `make js-test`. Il vérifie la COHÉRENCE de deux artefacts du dépôt, ce qu'aucune exécution ne voit.
 *
 * **`UnplayableReason` n'est pas confronté, et c'est la doctrine** : un motif d'injouabilité est un
 * identifiant que l'écran IMPRIME sans le traduire (`UnplayableReason` `#ferme`, `.agent/routing.md`)
 * — le menu contextuel l'écrit tel quel avec sa règle.
 */
final class SessionScreenVocabularyTest extends TestCase
{
    public function test_every_refusal_code_has_a_phrase_and_every_phrase_a_code(): void
    {
        self::assertSame(
            self::sorted(array_map(static fn (RefusalCode $code): string => $code->value, RefusalCode::cases())),
            self::keysOf('api.js', 'REFUSALS'),
            '`RefusalCode` et la table `REFUSALS` d’`api.js` doivent nommer les MÊMES codes',
        );
    }

    public function test_every_answer_verb_has_a_label_and_every_label_a_verb(): void
    {
        self::assertSame(
            self::sorted(array_map(static fn (AnswerVerb $verb): string => $verb->value, AnswerVerb::cases())),
            self::keysOf('translate.js', 'ANSWER_LABELS'),
            '`AnswerVerb` et la table `ANSWER_LABELS` de `translate.js` doivent nommer les MÊMES verbes',
        );
    }

    /**
     * Les clefs d'un littéral d'objet `const NAME = { clef: '…', … };` — une par ligne, le format
     * que les deux tables tiennent.
     *
     * @return list<string>
     */
    private static function keysOf(string $module, string $constant): array
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/public/js/session/' . $module);

        self::assertMatchesRegularExpression('/const ' . $constant . ' = \{/', $source);
        preg_match('/const ' . $constant . ' = \{(.*?)\n\};/s', $source, $block);
        preg_match_all('/^\s{4}([a-z_]+):/m', $block[1] ?? '', $keys);

        return self::sorted($keys[1]);
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }
}
