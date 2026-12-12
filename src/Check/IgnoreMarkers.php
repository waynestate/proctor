<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Check;

use Waynestate\Proctor\Creed\State;

/**
 * Applies reasoned proctor-ignore line markers to the findings of a run.
 *
 * A finding is allowed when all of these hold:
 *
 * - its check implements AllowsIgnoreMarker and says yes for it (checks opt
 *   in one by one; most never do),
 * - it is a warning, or a fail its check opts in on purpose, and its state
 *   is not eol_grace_expired,
 * - it names a file and a line, and that line or the line directly above it
 *   carries "proctor-ignore <check-id>: <reason>" with the finding's exact
 *   check id and a reason that is not empty.
 *
 * An allowed finding becomes an info note with the same check, rule, file
 * and line, and its message gains "(allowed: <reason>)": visible in every
 * report format, never counted, never silent. Everything else passes
 * through unchanged. A marker with no reason, or one that names another
 * check, allows nothing. Markers run before overrides, so an override can
 * never turn a fail into a warning that a marker then allows.
 *
 * The proctor still reads the note you left on the desk; it just believes
 * you when you sign it.
 */
final class IgnoreMarkers
{
    /** The word that opens a marker; the check id and a colon follow. */
    public const KEYWORD = 'proctor-ignore';

    /** @var array<string, list<string>|null> file lines by app-relative path, null when unreadable */
    private array $lines = [];

    /**
     * @param list<CheckInterface> $checks the checks of the run
     */
    public function __construct(
        private readonly string $appPath,
        private readonly array $checks,
    ) {}

    /**
     * @param list<Finding> $findings
     *
     * @return list<Finding>
     */
    public function apply(array $findings): array
    {
        $opted = [];
        foreach ($this->checks as $check) {
            if ($check instanceof AllowsIgnoreMarker) {
                $opted[$check->id()] = $check;
            }
        }
        if ($opted === []) {
            return $findings;
        }

        $result = [];
        foreach ($findings as $finding) {
            $check = $opted[$finding->checkId] ?? null;
            $reason = $check !== null && $this->eligible($check, $finding)
                ? $this->reason((string) $finding->path, $finding->line, $finding->checkId)
                : null;
            if ($reason === null) {
                $result[] = $finding;
                continue;
            }
            $result[] = new Finding(
                $finding->checkId,
                Finding::STATUS_INFO,
                $finding->message . sprintf(' (allowed: %s)', $reason),
                $finding->path,
                $finding->line,
                $finding->state,
                $finding->rule,
                $finding->advisories,
            );
        }

        return $result;
    }

    /**
     * The reason of the marker for $checkId on $line of $path or on the line
     * directly above it, the finding's own line first; null when neither
     * line carries one with a reason.
     */
    public function reason(string $path, int $line, string $checkId): ?string
    {
        $lines = $this->linesOf($path);
        if ($lines === null) {
            return null;
        }
        foreach ([$line, $line - 1] as $number) {
            if ($number < 1 || !isset($lines[$number - 1])) {
                continue;
            }
            $reason = self::markerReason($lines[$number - 1], $checkId);
            if ($reason !== null) {
                return $reason;
            }
        }

        return null;
    }

    /**
     * The reason a marker for $checkId on one line gives, or null when the
     * line carries no such marker or the reason is empty. The marker may sit
     * anywhere on the line, after any comment opener; a block comment's
     * closing "*\/" and an HTML comment's "-->" at the end are not part of
     * the reason.
     */
    public static function markerReason(string $line, string $checkId): ?string
    {
        $pattern = '/' . preg_quote(self::KEYWORD, '/') . '\s+' . preg_quote($checkId, '/') . ':(.*)$/';
        if (preg_match($pattern, $line, $matches) !== 1) {
            return null;
        }
        $reason = trim((string) preg_replace('/\s*(\*\/|-->)\s*$/', '', $matches[1]));

        return $reason === '' ? null : $reason;
    }

    private function eligible(AllowsIgnoreMarker $check, Finding $finding): bool
    {
        if ($finding->path === null) {
            return false;
        }
        if ($finding->status === Finding::STATUS_FAIL) {
            if ($finding->state === State::EolGraceExpired) {
                return false;
            }
        } elseif ($finding->status !== Finding::STATUS_WARNING) {
            return false;
        }

        return $check->allowsIgnoreMarker($finding);
    }

    /**
     * The lines of an app-relative file, read once per run; null for a path
     * that leaves the app or a file that cannot be read.
     *
     * @return list<string>|null
     */
    private function linesOf(string $path): ?array
    {
        if (array_key_exists($path, $this->lines)) {
            return $this->lines[$path];
        }
        if (in_array('..', explode('/', str_replace('\\', '/', $path)), true)) {
            return $this->lines[$path] = null;
        }
        $lines = @file(rtrim($this->appPath, '/\\') . '/' . $path, FILE_IGNORE_NEW_LINES);

        return $this->lines[$path] = $lines === false ? null : array_values(array_map('strval', $lines));
    }
}
