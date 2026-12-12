<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Check;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Waynestate\Proctor\Code\PhpFiles;
use Waynestate\Proctor\Code\RepoFiles;

/**
 * Warns when app code talks to Oracle directly.
 *
 * TELLER is the stack's read-only Oracle layer: named queries with bound
 * values, a read-only transaction and row caps. App code that opens its own
 * connection with the OCI extension, or a PDO oci: DSN, bypasses all of it,
 * so one ad-hoc query can read more than the app should ever see.
 *
 * Runs on every PHP app. Scanned: every *.php file except vendor/,
 * node_modules/, storage/, tests/ and .git/ at any depth. PHP is read as an
 * AST with names resolved, so an oci_parse in a comment or a log string, and
 * a method call named oci_parse ($db->oci_parse()), are not flagged. Flagged
 * calls: oci_connect, oci_pconnect, oci_new_connect, ocilogon, ociplogon,
 * ocinlogon, oci_parse and ociparse, matched case-insensitively after
 * namespace fallback to the global function, and new PDO(...) / new \PDO(...)
 * whose first argument is a string literal starting with oci:. Blade
 * templates (*.blade.php) are skipped: no Oracle calls belong in a template.
 * A file that does not parse is skipped here; the portability check reports
 * it.
 *
 * One warning per call, never a fail. The proctor notices the student who
 * brought their own answer key to the exam.
 *
 * Two allowances turn a call into an info note ending in "(allowed:
 * <reason>)", visible but not counted:
 *
 * - the app's own word: a proctor-ignore raw-oci: <reason> marker on the
 *   call's line or the line directly above it (AllowsIgnoreMarker; applied
 *   by IgnoreMarkers), for code that is the app's Oracle layer on purpose,
 * - Squire's kit: a file listed in the files object of the app's
 *   .squire.json whose content still has the sha256 recorded there (line
 *   endings normalized to LF, as Squire hashes), such as Squire's
 *   deploy-time Oracle probe oracle-check.php. That file is the stack's
 *   code, not the app's; once the app edits it, the hash no longer matches
 *   and it is graded like any other file.
 */
final class RawOciCheck implements CheckInterface, AllowsIgnoreMarker
{
    /** The reason an unchanged Squire kit file's calls are allowed. */
    private const SQUIRE_REASON = 'an unchanged Squire kit file (.squire.json), so the Oracle call is Squire\'s, not the app\'s';

    /** Directory names skipped at any depth. */
    private const SKIP_DIRS = ['vendor', 'node_modules', 'storage', 'tests', '.git'];

    /** OCI extension entry points that open a connection or prepare a statement. */
    private const OCI_FUNCTIONS = [
        'oci_connect',
        'oci_pconnect',
        'oci_new_connect',
        'ocilogon',
        'ociplogon',
        'ocinlogon',
        'oci_parse',
        'ociparse',
    ];

    public function id(): string
    {
        return 'raw-oci';
    }

    public function run(CheckContext $context): array
    {
        $appPath = rtrim($context->appPath, '/\\');
        $findings = [];
        $phpFiles = new PhpFiles();
        $squireFiles = $this->squireFiles($appPath);
        foreach (RepoFiles::list($appPath, $context->timeout, self::SKIP_DIRS)->files as $path) {
            if (!str_ends_with($path, '.php') || str_ends_with($path, '.blade.php')) {
                continue;
            }
            $statements = $phpFiles->statements($appPath . '/' . $path);
            if ($statements === null) {
                continue;
            }
            $squireOwned = isset($squireFiles[$path]) && $this->unchanged($appPath . '/' . $path, $squireFiles[$path]);
            foreach ($this->oracleCalls($phpFiles, $phpFiles->resolveNames($statements)) as [$line, $label]) {
                $warning = $this->warning($path, $line, $label);
                $findings[] = $squireOwned ? $this->allowed($warning, self::SQUIRE_REASON) : $warning;
            }
        }

        if ($findings === []) {
            $findings[] = new Finding($this->id(), Finding::STATUS_PASS, 'no app code talks to Oracle directly');
        }

        return $findings;
    }

    /**
     * The direct Oracle calls in a parsed PHP file: [line, label as written],
     * sorted by line.
     *
     * @param array<Node\Stmt> $statements
     *
     * @return list<array{0: int, 1: string}>
     */
    private function oracleCalls(PhpFiles $phpFiles, array $statements): array
    {
        $calls = [];
        foreach ($phpFiles->findInstanceOf($statements, FuncCall::class) as $call) {
            if (!$call->name instanceof Name) {
                continue;
            }
            $name = strtolower($call->name->toString());
            if (in_array($name, self::OCI_FUNCTIONS, true)) {
                $calls[] = [$call->getStartLine(), $call->name->toString() . '()'];
            }
        }
        foreach ($phpFiles->findInstanceOf($statements, New_::class) as $new) {
            if (!$new->class instanceof Name || strtolower($new->class->toString()) !== 'pdo') {
                continue;
            }
            $arg = $new->getArgs()[0] ?? null;
            if ($arg !== null && $arg->value instanceof String_ && stripos($arg->value->value, 'oci:') === 0) {
                $calls[] = [$new->getStartLine(), "new PDO('oci:...')"];
            }
        }
        usort($calls, static fn(array $a, array $b): int => $a[0] <=> $b[0]);

        return $calls;
    }

    /**
     * A marker may allow any raw-oci warning; raw-oci never fails, and a fail
     * would not be the marker's to allow.
     */
    public function allowsIgnoreMarker(Finding $finding): bool
    {
        return $finding->checkId === $this->id() && $finding->status === Finding::STATUS_WARNING;
    }

    /**
     * The files Squire recorded in the app root's .squire.json, as
     * app-relative path => the sha256 it recorded (hex, an optional
     * "sha256:" prefix dropped). A missing, unreadable or invalid manifest
     * is the same as no manifest.
     *
     * @return array<string, string>
     */
    private function squireFiles(string $appPath): array
    {
        $raw = @file_get_contents($appPath . '/.squire.json');
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data) || !is_array($data['files'] ?? null)) {
            return [];
        }

        $files = [];
        foreach ($data['files'] as $path => $hash) {
            if (is_string($path) && is_string($hash) && preg_match('/^(?:sha256:)?([0-9a-f]{64})$/i', $hash, $matches) === 1) {
                $files[$path] = strtolower($matches[1]);
            }
        }

        return $files;
    }

    /**
     * Whether a file still holds what Squire wrote: the sha256 of its content
     * with CRLF line endings turned into LF equals the recorded hash.
     */
    private function unchanged(string $file, string $hash): bool
    {
        $content = @file_get_contents($file);

        return $content !== false && hash_equals($hash, hash('sha256', str_replace("\r\n", "\n", $content)));
    }

    private function allowed(Finding $warning, string $reason): Finding
    {
        return new Finding(
            $warning->checkId,
            Finding::STATUS_INFO,
            $warning->message . sprintf(' (allowed: %s)', $reason),
            $warning->path,
            $warning->line,
        );
    }

    private function warning(string $path, int $line, string $label): Finding
    {
        return new Finding(
            $this->id(),
            Finding::STATUS_WARNING,
            sprintf(
                '`%s` at %s:%d talks to Oracle directly. Read through TELLER\'s named queries instead (bound values, a read-only transaction, row caps): https://git.wayne.edu/enterprise-apps/teller',
                $label,
                $path,
                $line,
            ),
            $path,
            $line,
        );
    }
}
