<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/** The kinds of dependency on the PHP engine the inventory counts apart (cyberpunk E12/0.1). */
enum ReaderFamily: string
{
    case Source = 'source';
    case SourceReach = 'source-reach';
    case Test = 'test';
    case TestReach = 'test-reach';
    case EngineTest = 'engine-test';
    case Script = 'script';
    case Command = 'command';
    case Target = 'target';
    case Written = 'written';
    case Document = 'document';
    case Citation = 'citation';

    public function title(): string
    {
        return match ($this) {
            self::Source => 'Fichiers de `src/` qui importent le moteur',
            self::SourceReach => 'Fichiers de `src/` qui l\'atteignent sans l\'importer',
            self::Test => 'Fichiers de `tests/` qui importent le moteur ou ses aides de test',
            self::TestReach => 'Fichiers de `tests/` qui l\'atteignent sans l\'importer',
            self::EngineTest => 'Tests du moteur lui-même',
            self::Script => 'Scripts PHP sous `native/`',
            self::Command => 'Commandes qui l\'atteignent sans l\'importer',
            self::Target => 'Cibles du `Makefile`',
            self::Written => 'Fichiers suivis écrits par le moteur PHP',
            self::Document => 'Documentation',
            self::Citation => 'Code qui le cite sans l\'importer',
        };
    }

    /** What the family counts, and how. */
    public function meaning(): string
    {
        return match ($this) {
            self::Source => 'Un `use` ou un nom qualifié sous `App\Plugin\CyberpunkTCG\Game\` ; le nombre est celui '
                . 'des classes du moteur nommées.',
            self::SourceReach => 'Une classe de ce plugin, commandes à part, dont une dépendance importe le moteur, '
                . 'par le graphe des noms.',
            self::Test => 'Hors de `tests/Plugin/CyberpunkTCG/Game/` ; les aides de ce dossier partent avec lui.',
            self::TestReach => 'Un test qui nomme une classe de `src/` qui atteint le moteur, sans l\'importer.',
            self::EngineTest => 'Par sous-dossier de `tests/Plugin/CyberpunkTCG/Game/` : les fichiers, aides '
                . 'comprises, et les méthodes `test…`.',
            self::Script => 'Un script qui importe le moteur, ses aides de test ou le harnais de parité.',
            self::Command => 'Par le graphe des noms de `src/`, sans borne de profondeur ; une commande du Core passe '
                . 'par le contrat que ce plugin implémente. La chaîne la plus courte est donnée.',
            self::Target => 'Une cible dont la recette, une cible prérequise ou une cible appelée par `$(MAKE)` '
                . 'lance une commande qui atteint le moteur.',
            self::Written => 'Une ligne reste tant que ce qui écrit le fichier atteint le moteur PHP. Le fichier, '
                . 'lui, peut rester.',
            self::Document => 'Par dossier. Dans la documentation courante, chaque fichier qui cite le dossier du '
                . 'moteur ; dans `docs/`, chaque fichier dont un LIEN y mène, une mention sans lien étant un récit.',
            self::Citation => 'Par dossier : un commentaire ou un docblock qui nomme un fichier du moteur.',
        };
    }
}
