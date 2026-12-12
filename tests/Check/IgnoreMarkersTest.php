<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Tests\Check;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Waynestate\Proctor\Check\AllowsIgnoreMarker;
use Waynestate\Proctor\Check\CheckContext;
use Waynestate\Proctor\Check\CheckInterface;
use Waynestate\Proctor\Check\CheckRunner;
use Waynestate\Proctor\Check\Finding;
use Waynestate\Proctor\Check\IgnoreMarkers;
use Waynestate\Proctor\Creed\Policy;
use Waynestate\Proctor\Creed\State;
use Waynestate\Proctor\Override\Override;

/**
 * Tests the reasoned proctor-ignore line markers on a temp app dir, with
 * stand-in checks, so the rules hold for any check that opts in: warnings
 * only unless the check opts a fail in, never an eol_grace_expired fail,
 * never a check that did not opt in, and never without a reason.
 */
final class IgnoreMarkersTest extends TestCase
{
    private string $appPath = '';

    protected function tearDown(): void
    {
        if ($this->appPath !== '') {
            foreach (glob($this->appPath . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($this->appPath);
            $this->appPath = '';
        }
    }

    public function testAMarkerOnTheFindingsLineAllowsItAsAnInfoNoteThatKeepsItsRuleFileAndLine(): void
    {
        $this->writeFile('a.php', "<?php\nrisky(); // proctor-ignore stand-in: the reason, in words\n");
        $warning = $this->warning('a.php', 2, 'some-rule');

        $result = $this->apply([$warning], self::optedIn());

        self::assertCount(1, $result);
        self::assertSame(Finding::STATUS_INFO, $result[0]->status);
        self::assertSame('risky call (allowed: the reason, in words)', $result[0]->message);
        self::assertSame('proctor/stand-in/some-rule', $result[0]->ruleId);
        self::assertSame('a.php', $result[0]->path);
        self::assertSame(2, $result[0]->line);
    }

    public function testAMarkerOnTheLineAboveAllowsItButTwoLinesUpDoesNot(): void
    {
        $this->writeFile('a.php', "<?php\n# proctor-ignore stand-in: above\nrisky();\n# proctor-ignore stand-in: too far\n\nrisky();\n");

        $result = $this->apply([$this->warning('a.php', 3), $this->warning('a.php', 6)], self::optedIn());

        self::assertSame([Finding::STATUS_INFO, Finding::STATUS_WARNING], array_map(static fn(Finding $f): string => $f->status, $result));
        self::assertSame('risky call (allowed: above)', $result[0]->message);
        self::assertSame('risky call', $result[1]->message);
    }

    public function testABlockOrHtmlCommentCloserIsNotPartOfTheReason(): void
    {
        self::assertSame('kept', IgnoreMarkers::markerReason('x(); /* proctor-ignore stand-in: kept */', 'stand-in'));
        self::assertSame('kept', IgnoreMarkers::markerReason('<!-- proctor-ignore stand-in: kept -->', 'stand-in'));
        self::assertSame('kept', IgnoreMarkers::markerReason("// proctor-ignore stand-in: kept\r", 'stand-in'));
    }

    public function testAMarkerWithNoReasonOrForAnotherCheckAllowsNothing(): void
    {
        self::assertNull(IgnoreMarkers::markerReason('// proctor-ignore stand-in:', 'stand-in'));
        self::assertNull(IgnoreMarkers::markerReason('// proctor-ignore stand-in:   */', 'stand-in'));
        self::assertNull(IgnoreMarkers::markerReason('// proctor-ignore other: a reason', 'stand-in'));
        self::assertNull(IgnoreMarkers::markerReason('// proctor-ignore stand-in-two: a reason', 'stand-in'));
        self::assertNull(IgnoreMarkers::markerReason('// proctor-ignore: a reason', 'stand-in'));
    }

    public function testACheckThatDidNotOptInIsNeverTouched(): void
    {
        $this->writeFile('a.php', "<?php\nrisky(); // proctor-ignore stand-in: the reason\n");
        $warning = $this->warning('a.php', 2);

        $result = $this->apply([$warning], self::notOptedIn());

        self::assertSame([$warning], $result);
    }

    public function testAFailStaysAFailUnlessItsCheckOptsTheFailIn(): void
    {
        $this->writeFile('a.php', "<?php\nrisky(); // proctor-ignore stand-in: the reason\n");
        $fail = new Finding('stand-in', Finding::STATUS_FAIL, 'risky call', 'a.php', 2);

        $warningsOnly = $this->apply([$fail], self::optedIn());
        self::assertSame(Finding::STATUS_FAIL, $warningsOnly[0]->status);

        $failsToo = $this->apply([$fail], self::optedIn(static fn(Finding $f): bool => true));
        self::assertSame(Finding::STATUS_INFO, $failsToo[0]->status);
        self::assertSame('risky call (allowed: the reason)', $failsToo[0]->message);
    }

    public function testAnEolGraceExpiredFailIsNeverAllowedEvenWhenTheCheckSaysSo(): void
    {
        $this->writeFile('a.php', "<?php\nrisky(); // proctor-ignore stand-in: the reason\n");
        $fail = new Finding('stand-in', Finding::STATUS_FAIL, 'past grace', 'a.php', 2, State::EolGraceExpired);

        $result = $this->apply([$fail], self::optedIn(static fn(Finding $f): bool => true));

        self::assertSame([$fail], $result);
    }

    public function testAFindingWithNoFileOrAPathThatLeavesTheAppIsNotAllowed(): void
    {
        $this->writeFile('a.php', "<?php\n// proctor-ignore stand-in: the reason\n");
        $noFile = new Finding('stand-in', Finding::STATUS_WARNING, 'risky call');
        $outside = $this->warning('../a.php', 2);

        self::assertSame([$noFile, $outside], $this->apply([$noFile, $outside], self::optedIn()));
    }

    public function testTheRunnerAppliesMarkersBeforeOverridesSoAnOverriddenFailIsNotMarkedAway(): void
    {
        $this->writeFile('a.php', "<?php\nrisky(); // proctor-ignore stand-in: the reason\n");
        $check = self::optedIn(null, [
            $this->warning('a.php', 2),
            new Finding('stand-in', Finding::STATUS_FAIL, 'risky fail', 'a.php', 2),
        ]);
        $override = new Override('stand-in', 'waived for now', new DateTimeImmutable('2026-11-01'), 'approver');

        $findings = (new CheckRunner(
            $this->appPath,
            Policy::fromFile(__DIR__ . '/../fixtures/policy.json'),
            new DateTimeImmutable('2026-10-27'),
            [$check],
            [$override],
        ))->run();

        self::assertSame(
            ['info risky call (allowed: the reason)', 'warning risky fail (overridden: waived for now)'],
            array_map(static fn(Finding $f): string => $f->status . ' ' . $f->message, $findings),
        );
    }

    /**
     * @param list<Finding> $findings
     *
     * @return list<Finding>
     */
    private function apply(array $findings, CheckInterface $check): array
    {
        return (new IgnoreMarkers($this->appDir(), [$check]))->apply($findings);
    }

    private function warning(string $path, int $line, ?string $rule = null): Finding
    {
        return new Finding('stand-in', Finding::STATUS_WARNING, 'risky call', $path, $line, null, $rule);
    }

    /**
     * A stand-in check that opts in: warnings by default, or what $allows says.
     *
     * @param (Closure(Finding): bool)|null $allows
     * @param list<Finding>                 $findings what run() returns
     */
    private static function optedIn(?Closure $allows = null, array $findings = []): CheckInterface
    {
        return new class ($allows, $findings) implements CheckInterface, AllowsIgnoreMarker {
            /**
             * @param (Closure(Finding): bool)|null $allows
             * @param list<Finding>                 $findings
             */
            public function __construct(private readonly ?Closure $allows, private readonly array $findings) {}

            public function id(): string
            {
                return 'stand-in';
            }

            public function run(CheckContext $context): array
            {
                return $this->findings;
            }

            public function allowsIgnoreMarker(Finding $finding): bool
            {
                return $this->allows !== null ? ($this->allows)($finding) : $finding->status === Finding::STATUS_WARNING;
            }
        };
    }

    private static function notOptedIn(): CheckInterface
    {
        return new class implements CheckInterface {
            public function id(): string
            {
                return 'stand-in';
            }

            public function run(CheckContext $context): array
            {
                return [];
            }
        };
    }

    private function writeFile(string $relative, string $content): void
    {
        file_put_contents($this->appDir() . '/' . $relative, $content);
    }

    private function appDir(): string
    {
        if ($this->appPath === '') {
            $this->appPath = sys_get_temp_dir() . '/proctor-ignore-markers-' . uniqid('', true);
            self::assertTrue(mkdir($this->appPath, 0777, true));
        }

        return $this->appPath;
    }
}
