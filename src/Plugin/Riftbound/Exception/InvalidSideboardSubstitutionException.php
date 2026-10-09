<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * Thrown when a declared sideboard substitution describes a deck the player could not
 * actually build: a card brought in that the sideboard does not hold, a card taken out
 * that the main deck does not hold, or more copies than either side has.
 *
 * It is an exception rather than a silent clamp because every KPI downstream reads the
 * resulting composition as fact. Clamping "bring in 4 copies" to the 3 that exist would
 * answer, without saying so, about a different deck than the one asked about — and the
 * whole point of the analysis is that its numbers can be trusted as stated.
 *
 * The legality of the *result* is deliberately not checked here (a substitution can push
 * a card past the 3 copies of rule 103.3.b, or change the deck size): the analyser does
 * not enforce deck-construction rules anywhere, and starting with this one would make the
 * exception inconsistent with the rest.
 */
final class InvalidSideboardSubstitutionException extends RuntimeException
{
}
