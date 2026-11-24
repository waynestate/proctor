<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Waynestate\Proctor\Check\CheckContext;
use Waynestate\Proctor\Check\DeprecationCheck;
use Waynestate\Proctor\Check\Finding;
use Waynestate\Proctor\Creed\Policy;
use Waynestate\Proctor\ToolError;

/**
 * Calls the deprecations check directly on temporary app directories, so
 * every lock shape can be built around a real composer.lock.
 */
final class DeprecationCheckTest extends TestCase
{
    /** The fixed date every run uses. */
    private const TODAY = '2026-10-27';

    /**
     * The temporary app directories this test creates.
     *
     * @var list<string>
     */
    private array $appDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->appDirs as $dir) {
            $this->removeDir($dir);
        }
        $this->appDirs = [];
    }

    public function testAnAppWithoutAComposerLockPasses(): void
    {
        $appPath = $this->makeApp();
        $policy = $this->policyWithDeprecations([$this->entry()]);

        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertNull($findings[0]->rule);
        self::assertSame('no composer.lock, so no deprecated packages to find', $findings[0]->message);
        self::assertSame('composer.lock', $findings[0]->path);
    }

    public function testAPolicyWithNoDeprecationsPasses(): void
    {
        $lock = ['packages' => [
            ['name' => 'acme/legacy', 'version' => '1.2.0'],
        ]];

        // No policy at all.
        $appPath = $this->makeApp($lock);
        $findings = (new DeprecationCheck())->run($this->contextFor($appPath));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertNull($findings[0]->rule);
        self::assertSame('the CREED policy lists no deprecations', $findings[0]->message);
        self::assertNull($findings[0]->path);

        // A policy that carries no deprecations key.
        $appPath = $this->makeApp($lock);
        $findings = (new DeprecationCheck(Policy::fromArray(['schema_version' => 1])))->run($this->contextFor($appPath));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertSame('the CREED policy lists no deprecations', $findings[0]->message);
    }

    public function testALockedPackageAtOrAboveAnnouncedInWarns(): void
    {
        $policy = $this->policyWithDeprecations([$this->entry()]);

        // At announced_in.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => '1.2.0'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_WARNING, $findings[0]->status);
        self::assertSame('deprecated-api', $findings[0]->rule);
        self::assertSame('proctor/deprecations/deprecated-api', $findings[0]->ruleId);
        self::assertSame(
            'acme/legacy 1.2.0 still has a deprecated API (the legacy API), announced in 1.2.0 on 2026-09-01; it may be removed no sooner than 2026-10-01. Move to: acme/new (D-174)',
            $findings[0]->message,
        );
        self::assertSame('composer.lock', $findings[0]->path);
        self::assertSame(1, $findings[0]->line);

        // Above announced_in.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => '1.3.0'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_WARNING, $findings[0]->status);
        self::assertSame('deprecated-api', $findings[0]->rule);
    }

    public function testALockedPackageBelowAnnouncedInPasses(): void
    {
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => '1.1.9'],
        ]]);
        $policy = $this->policyWithDeprecations([$this->entry()]);

        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertNull($findings[0]->rule);
        self::assertSame('composer.lock holds no package with an open deprecation', $findings[0]->message);
        self::assertSame('composer.lock', $findings[0]->path);
    }

    public function testAnEntryWithRemovedInStopsWarningAtThatVersion(): void
    {
        $policy = $this->policyWithDeprecations([$this->entry([
            'announced_on' => '2026-08-01',
            'removal_not_before' => '2026-08-01',
            'removed_in' => '2.0.0',
        ])]);

        // Below removed_in: still open.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => '1.9.0'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_WARNING, $findings[0]->status);
        self::assertSame('deprecated-api', $findings[0]->rule);
        self::assertSame(
            'acme/legacy 1.9.0 still has a deprecated API (the legacy API), announced in 1.2.0 on 2026-08-01; it may be removed no sooner than 2026-08-01. Move to: acme/new (D-174)',
            $findings[0]->message,
        );

        // At removed_in: closed.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => '2.0.0'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertSame('composer.lock holds no package with an open deprecation', $findings[0]->message);
    }

    public function testADevDependencyWarnsWithTheDevNote(): void
    {
        $appPath = $this->makeApp(['packages-dev' => [
            ['name' => 'acme/legacy', 'version' => '1.2.0'],
        ]]);
        $policy = $this->policyWithDeprecations([$this->entry()]);

        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_WARNING, $findings[0]->status);
        self::assertSame('deprecated-api', $findings[0]->rule);
        self::assertSame(
            'acme/legacy 1.2.0 (dev dependency) still has a deprecated API (the legacy API), announced in 1.2.0 on 2026-09-01; it may be removed no sooner than 2026-10-01. Move to: acme/new (D-174)',
            $findings[0]->message,
        );
    }

    public function testALeadingVAndADevVersionAreHandled(): void
    {
        $policy = $this->policyWithDeprecations([$this->entry()]);

        // A leading v is stripped for the comparison and kept in the message.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => 'v1.2.0'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_WARNING, $findings[0]->status);
        self::assertSame(
            'acme/legacy v1.2.0 still has a deprecated API (the legacy API), announced in 1.2.0 on 2026-09-01; it may be removed no sooner than 2026-10-01. Move to: acme/new (D-174)',
            $findings[0]->message,
        );

        // A version that does not start with a digit is ignored.
        $appPath = $this->makeApp(['packages' => [
            ['name' => 'acme/legacy', 'version' => 'dev-main'],
        ]]);
        $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));

        self::assertCount(1, $findings);
        self::assertSame(Finding::STATUS_PASS, $findings[0]->status);
        self::assertSame('composer.lock holds no package with an open deprecation', $findings[0]->message);
    }

    public function testAnInvalidLockThrowsToolError(): void
    {
        $appPath = $this->makeApp(rawLock: '{ this is not json');
        $policy = $this->policyWithDeprecations([$this->entry()]);

        $this->expectException(ToolError::class);
        $this->expectExceptionMessage(sprintf('composer.lock in "%s" is not valid JSON.', $appPath));

        (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));
    }

    public function testItNeverFails(): void
    {
        $policy = $this->policyWithDeprecations([$this->entry()]);
        $locks = [
            null, // no composer.lock
            ['packages' => [['name' => 'acme/legacy', 'version' => '1.1.9']]], // below announced_in
            ['packages' => [['name' => 'acme/legacy', 'version' => '1.2.0']]], // affected
            ['packages-dev' => [['name' => 'acme/legacy', 'version' => 'v1.2.0']]], // affected, dev
            ['packages' => [['name' => 'acme/legacy', 'version' => 'dev-main']]], // uncomparable
            ['packages' => [['name' => 'other/pkg', 'version' => '9.9.9']]], // not in the policy
        ];
        foreach ($locks as $lock) {
            $appPath = $this->makeApp($lock);
            $findings = (new DeprecationCheck($policy))->run($this->contextFor($appPath, $policy));
            foreach ($findings as $finding) {
                self::assertNotSame(Finding::STATUS_FAIL, $finding->status, 'a deprecations finding must never fail');
            }
        }
    }

    /**
     * Builds a temporary app directory with the given composer.lock (or the
     * raw contents when rawLock is set, or no lock at all) and returns its
     * path.
     *
     * @param array<string, mixed>|null $lock
     */
    private function makeApp(?array $lock = null, ?string $rawLock = null): string
    {
        $appPath = sys_get_temp_dir() . '/proctor-deprecations-' . uniqid('', true);
        self::assertTrue(mkdir($appPath, 0777, true), sprintf('could not create temp dir "%s"', $appPath));
        $this->appDirs[] = $appPath;

        if ($lock !== null) {
            file_put_contents($appPath . '/composer.lock', json_encode($lock));
        } elseif ($rawLock !== null) {
            file_put_contents($appPath . '/composer.lock', $rawLock);
        }

        return $appPath;
    }

    /**
     * A deprecation entry with the given overrides on top of a live
     * announcement (no removed_in) whose removal_not_before sits outside
     * the 28-day window.
     *
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function entry(array $overrides = []): array
    {
        return array_merge([
            'package' => 'acme/legacy',
            'api' => 'the legacy API',
            'announced_in' => '1.2.0',
            'announced_on' => '2026-09-01',
            'removal_not_before' => '2026-10-01',
            'replacement' => 'acme/new',
        ], $overrides);
    }

    /**
     * A policy whose deprecations list holds the given entries.
     *
     * @param list<array<string, string>> $entries
     */
    private function policyWithDeprecations(array $entries): Policy
    {
        return Policy::fromArray([
            'schema_version' => 1,
            'tools' => [
                'composer' => ['minimum' => '2.8.0'],
            ],
            'deprecations' => $entries,
        ]);
    }

    private function contextFor(string $appPath, ?Policy $policy = null): CheckContext
    {
        return new CheckContext(
            $appPath,
            $policy ?? Policy::fromFile(__DIR__ . '/fixtures/policy.json'),
            new DateTimeImmutable(self::TODAY),
        );
    }

    /**
     * Removes a directory tree.
     */
    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
