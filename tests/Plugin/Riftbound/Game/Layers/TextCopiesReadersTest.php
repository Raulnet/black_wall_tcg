<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Layers\TextCopies;
use PHPUnit\Framework\TestCase;

/**
 * **`TextCopies` `#les-lecteurs` — la table confrontée au code** (task-190).
 *
 * Un lecteur du texte d'un objet qui n'aurait pas décidé ce qu'il fait d'un texte présent deux fois est
 * exactement le défaut d'un doublement partiel : la carte serait jouable et fausse. Ce test rend ce
 * défaut impossible à écrire en silence — toute classe qui appelle une lecture de texte de
 * `PrintedCharacteristics`, ou qui énumère les capacités compilées d'une carte, figure dans la table ;
 * et toute classe que la table dit `multiplied` consulte la source unique.
 */
final class TextCopiesReadersTest extends TestCase
{
    /** Les lectures du TEXTE d'une carte — pas ses traits (type, tags, coût, Might, Might Bonus). */
    private const TEXT_READS = '/->(keywordValue|hasKeyword|empoweredGrants|friendlyGrants|permissionRestrictions'
        . '|permissionGrants|deathReplacements|recallsAllUnitsOnATie|looksBeforeRevealing|victoryScoreIncrease'
        . '|attachedMightBonusFactor|bonusDamageModifiers|resourceBonuses|triggerAmplifiers|levelGrants'
        . '|costModifiers|entryStateOf|entryStateGrants)\(|effects->(listeners|activations)\('
        // les MÉMOIRES par capacité du registre du tour : deux exemplaires ont chacun la leur (377.2.b, 355.3)
        . '|turnLedger\(\)->(abilityUsed|abilityUses|modeChosen|modeChoices)\(/';

    private const ROOT = __DIR__ . '/../../../../../src/Plugin/Riftbound/';

    public function test_every_reader_of_an_objects_text_has_a_verdict(): void
    {
        $missing = [];

        foreach ($this->sources() as $relative => $code) {
            if (preg_match(self::TEXT_READS, $code) === 1 && !array_key_exists($relative, TextCopies::READERS)) {
                $missing[] = $relative;
            }
        }

        self::assertSame([], $missing, 'Rule 136.2.c: a reader of an object\'s text must say what a doubled text does.');
    }

    public function test_every_multiplying_reader_consults_the_single_source(): void
    {
        foreach (TextCopies::READERS as $relative => $verdict) {
            $code = file_get_contents(self::ROOT . $relative);
            self::assertIsString($code, $relative);

            if ($verdict === 'multiplied') {
                // `TextCopies::` lu sur le plateau, ou le nombre reçu EN VALEUR (`$copies`, ADR 0065).
                self::assertMatchesRegularExpression('/TextCopies::|\$copies\b/', $code, $relative);
            }
        }
    }

    /** @return array<string, string> chemin relatif au plugin => code, hors `Kpi/` (l'analyse de deck, hors partie) */
    private function sources(): array
    {
        $root = (string) realpath(self::ROOT);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $sources = [];

        foreach ($files as $file) {
            $path = (string) $file;
            $relative = substr($path, strlen($root) + 1);

            if (!str_ends_with($path, '.php') || str_starts_with($relative, 'Kpi/')
                || in_array(basename($path), ['PrintedCharacteristics.php', 'RiftboundPrintedCharacteristics.php', 'DeclaredCharacteristics.php'], true)
            ) {
                continue;
            }

            $sources[$relative] = (string) file_get_contents($path);
        }

        return $sources;
    }
}
