<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **The families the census counts** (one-piece E4/0.2), in the order the report prints them. The case value is the
 * identifier of `--family=` and of the JSON; the label is French, as the document that publishes them.
 */
enum CensusFamily: string
{
    case Headers = 'headers';
    case HeaderCombinations = 'header_combinations';
    case InlineBrackets = 'inline_brackets';
    case Types = 'types';
    case TypeForms = 'type_forms';
    case DonSymbols = 'don_symbols';
    case Costs = 'costs';
    case Verbs = 'verbs';
    case Selectors = 'selectors';
    case SelectorQuantities = 'selector_quantities';
    case SelectorOwners = 'selector_owners';
    case SelectorCategories = 'selector_categories';
    case SelectorFilters = 'selector_filters';
    case Zones = 'zones';
    case Durations = 'durations';
    case Modifiers = 'modifiers';
    case Connectors = 'connectors';
    case Parentheses = 'parentheses';
    case Residue = 'residue';

    public function label(): string
    {
        return match ($this) {
            self::Headers => 'En-têtes entre crochets, un par un',
            self::HeaderCombinations => 'En-têtes composés (la suite des crochets qui ouvre une ligne)',
            self::InlineBrackets => 'Crochets dans le corps d\'une ligne (renvois à un mot-clef, noms de carte)',
            self::Types => 'Types entre accolades et textes entre guillemets',
            self::TypeForms => 'Formes d\'un type (« {T} type », « a type including "Q" »…)',
            self::DonSymbols => 'Symboles de coût en DON!! (chiffres cerclés, « DON!! −N »)',
            self::Costs => 'Coûts (ce qui précède les deux points d\'un effet)',
            self::Verbs => 'Verbes qui ouvrent une clause',
            self::Selectors => 'Sélecteurs, le groupe nominal entier',
            self::SelectorQuantities => 'Sélecteurs — la quantité',
            self::SelectorOwners => 'Sélecteurs — le déterminant ou le propriétaire',
            self::SelectorCategories => 'Sélecteurs — la catégorie',
            self::SelectorFilters => 'Sélecteurs — les filtres',
            self::Zones => 'Zones (« from your hand », « at the bottom of the owner\'s deck »…)',
            self::Durations => 'Durées',
            self::Modifiers => 'Modificateurs signés (« +N power », « −N cost »)',
            self::Connectors => 'Connecteurs et structures',
            self::Parentheses => 'Parenthèses',
            self::Residue => 'Résidu : ce qu\'aucune famille n\'a rangé',
        };
    }
}
