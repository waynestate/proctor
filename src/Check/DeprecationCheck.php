<?php

declare(strict_types=1);

namespace Waynestate\Proctor\Check;

use Waynestate\Proctor\Creed\Policy;
use Waynestate\Proctor\ToolError;

/**
 * Warns while composer.lock still holds a deprecated stack package (D-174).
 *
 * A stack package announces a deprecation in the CREED policy's
 * deprecations list and may remove the API no sooner than the deprecation
 * window after the release that announced it. This check reads the lock's
 * packages and packages-dev, matches them against the list by name
 * (case-insensitively), and warns for every entry whose locked version is
 * at or above announced_in and, when the entry carries removed_in, still
 * below it.
 *
 * Every finding is a warning or a pass, never a fail, so an app that passes
 * today keeps passing while the owner sees the deprecated package.
 */
final class DeprecationCheck implements CheckInterface
{
    public function __construct(private readonly ?Policy $policy = null) {}

    public function id(): string
    {
        return 'deprecations';
    }

    public function run(CheckContext $context): array
    {
        $file = $context->appPath . '/composer.lock';
        if (!is_file($file)) {
            return [new Finding(
                $this->id(),
                Finding::STATUS_PASS,
                'no composer.lock, so no deprecated packages to find',
                'composer.lock',
            )];
        }

        $entries = $this->policy?->deprecations() ?? [];
        if ($entries === []) {
            return [new Finding(
                $this->id(),
                Finding::STATUS_PASS,
                'the CREED policy lists no deprecations',
            )];
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            throw new ToolError(sprintf('composer.lock in "%s" could not be read.', $context->appPath));
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new ToolError(sprintf('composer.lock in "%s" is not valid JSON.', $context->appPath));
        }

        $locked = $this->lockedPackages($data);
        $affected = [];
        foreach ($entries as $order => $entry) {
            $key = strtolower((string) $entry['package']);
            if (!isset($locked[$key])) {
                continue;
            }
            [$version, $dev] = $locked[$key];
            $normalized = str_starts_with($version, 'v') ? substr($version, 1) : $version;
            if (preg_match('/^\d/', $normalized) !== 1) {
                continue;
            }
            if (version_compare($normalized, (string) $entry['announced_in']) < 0) {
                continue;
            }
            $removedIn = $entry['removed_in'] ?? null;
            if ($removedIn !== null && version_compare($normalized, (string) $removedIn) >= 0) {
                continue;
            }

            $affected[] = [
                $key,
                $order,
                new Finding(
                    $this->id(),
                    Finding::STATUS_WARNING,
                    sprintf(
                        '%s %s%s still has a deprecated API (%s), announced in %s on %s; it may be removed no sooner than %s. Move to: %s (D-174)',
                        $entry['package'],
                        $version,
                        $dev ? ' (dev dependency)' : '',
                        $entry['api'],
                        $entry['announced_in'],
                        $entry['announced_on'],
                        $entry['removal_not_before'],
                        $entry['replacement'],
                    ),
                    'composer.lock',
                    1,
                    null,
                    'deprecated-api',
                ),
            ];
        }

        if ($affected === []) {
            return [new Finding(
                $this->id(),
                Finding::STATUS_PASS,
                'composer.lock holds no package with an open deprecation',
                'composer.lock',
            )];
        }

        // PHP 8 sorts stably, so equal package names keep entry order.
        usort($affected, static fn(array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_map(static fn(array $item): Finding => $item[2], $affected);
    }

    /**
     * The packages the lock pins, keyed by lowercased name, each as
     * [version, devOnly]: packages first, so a name the lock lists in both
     * sections counts as runtime. Entries without a name and a version are
     * skipped.
     *
     * @param array<string, mixed> $lock
     * @return array<string, array{0: string, 1: bool}>
     */
    private function lockedPackages(array $lock): array
    {
        $locked = [];
        foreach (['packages' => false, 'packages-dev' => true] as $section => $dev) {
            $list = $lock[$section] ?? [];
            if (!is_array($list)) {
                continue;
            }
            foreach ($list as $package) {
                if (!is_array($package)) {
                    continue;
                }
                $name = $package['name'] ?? null;
                $version = $package['version'] ?? null;
                if (!is_string($name) || $name === '' || !is_string($version)) {
                    continue;
                }
                $key = strtolower($name);
                if (!isset($locked[$key])) {
                    $locked[$key] = [$version, $dev];
                }
            }
        }

        return $locked;
    }
}
