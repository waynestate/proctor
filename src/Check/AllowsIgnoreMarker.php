<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Check;

/**
 * A check that lets a reasoned line marker allow some of its findings.
 *
 * The marker is a comment on the finding's own line or on the line directly
 * above it: proctor-ignore <check-id>: <reason>. IgnoreMarkers turns a
 * finding it covers into an info note ending in "(allowed: <reason>)", so
 * the decision stays in the report instead of vanishing from it.
 *
 * Checks opt in one by one; a check that does not implement this interface
 * never has a finding allowed by a marker. The check also decides which of
 * its findings a marker may cover: warnings as a rule. A fail is covered only
 * when the check says so here on purpose, and never when its state is
 * eol_grace_expired (the same floor an override cannot go under).
 */
interface AllowsIgnoreMarker
{
    /**
     * Whether a proctor-ignore marker with a reason may allow $finding.
     * Called only for this check's warning and fail findings that name a
     * file and a line.
     */
    public function allowsIgnoreMarker(Finding $finding): bool;
}
