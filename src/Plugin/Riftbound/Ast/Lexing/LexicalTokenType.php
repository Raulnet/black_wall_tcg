<?php

namespace App\Plugin\Riftbound\Ast\Lexing;

/**
 * Mirrors Lexicon.json's token "type" field exactly, plus four categories that
 * are NOT part of Lexicon (they have their own dedicated source or syntactic
 * rule instead of an alias list): Symbol (SymbolDictionary.json), Number (a
 * regex, not aliases), Punctuation (structural, not vocabulary), and Word
 * (anything left unmatched - the intentional open-vocabulary fallback for tags,
 * proper nouns, and English glue words that are not part of the closed grammar).
 *
 * Determiner/Modifier/Stat were added to Lexicon.json after corpus validation
 * surfaced real, frequent gaps: basic quantifiers (a/the/each/all/any/other/
 * another), the Layer-identifying verbs rules 472.1.c/472.2.b name explicitly
 * (give/become/have/lose - deliberately excluding "is"/"are", too generic to be
 * a useful lexical signal), and stat names (might/xp) with no prior category.
 */
enum LexicalTokenType: string
{
    case Symbol = 'symbol';
    case Number = 'number';
    case Punctuation = 'punctuation';
    case Word = 'word';

    case Condition = 'CONDITION';
    case Connector = 'CONNECTOR';
    case Duration = 'DURATION';
    case Event = 'EVENT';
    case Action = 'ACTION';
    case Object = 'OBJECT';
    case Player = 'PLAYER';
    case Target = 'TARGET';
    case Resource = 'RESOURCE';
    case Zone = 'ZONE';
    case Phase = 'PHASE';
    case Operator = 'OPERATOR';
    case Variable = 'VARIABLE';
    case Determiner = 'DETERMINER';
    case Modifier = 'MODIFIER';
    case Stat = 'STAT';
}
