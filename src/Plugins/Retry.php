<?php

declare(strict_types=1);

namespace Pest\Plugins;

use Pest\Contracts\Plugins\HandlesArguments;
use Pest\Contracts\Plugins\Terminable;
use Pest\Factories\Attribute;
use Pest\Factories\TestCaseMethodFactory;
use Pest\TestSuite;
use PHPUnit\Framework\Attributes\Group;

/**
 * @internal
 */
final class Retry implements HandlesArguments, Terminable
{
    use Concerns\HandleArguments;

    /**
     * The temporary folder.
     */
    private const string TEMPORARY_FOLDER = __DIR__
        .DIRECTORY_SEPARATOR
        .'..'
        .DIRECTORY_SEPARATOR
        .'..'
        .DIRECTORY_SEPARATOR
        .'.temp';

    /**
     * The retry group name.
     */
    private const string GROUP = '__pest_retry';

    /**
     * The cached failed tests.
     *
     * @var list<string>|null
     */
    private static ?array $failedTests = null;

    /**
     * Enables retry mode for the given test.
     */
    public static function enable(TestCaseMethodFactory $factory): void
    {
        $factory->attributes[] = new Attribute(
            Group::class,
            [self::GROUP],
        );
    }

    /**
     * Creates the lock file with failed tests.
     *
     * @param  list<string>  $failedTests
     */
    public static function createLockFile(array $failedTests): void
    {
        if (Environment::name() === Environment::CI) {
            return;
        }

        if (Parallel::isWorker()) {
            return;
        }

        $lockFile = self::TEMPORARY_FOLDER.DIRECTORY_SEPARATOR.'retry.lock';

        file_put_contents($lockFile, json_encode($failedTests, JSON_THROW_ON_ERROR));
    }

    /**
     * Checks if "retry" mode is enabled.
     */
    public static function isEnabled(): bool
    {
        $lockFile = self::TEMPORARY_FOLDER.DIRECTORY_SEPARATOR.'retry.lock';

        return file_exists($lockFile);
    }

    /**
     * Returns the group name.
     */
    public static function group(): string
    {
        return self::GROUP;
    }

    /**
     * Gets the failed tests from the lock file or cache.
     *
     * @return list<string>
     */
    public static function getFailedTests(): array
    {
        if (self::$failedTests !== null) {
            return self::$failedTests;
        }

        // Try lock file first (for workers)
        $lockFile = self::TEMPORARY_FOLDER.DIRECTORY_SEPARATOR.'retry.lock';
        if (file_exists($lockFile)) {
            $contents = file_get_contents($lockFile);
            if ($contents !== false) {
                $data = json_decode($contents, true);
                if (is_array($data)) {
                    self::$failedTests = array_values($data);

                    return self::$failedTests;
                }
            }
        }

        return [];
    }

    /**
     * Loads failed tests from the result cache.
     *
     * @return list<string>
     */
    public static function loadFailedTestsFromCache(string $rootPath): array
    {
        if (self::$failedTests !== null) {
            return self::$failedTests;
        }

        self::$failedTests = self::readFailedTestsFromCache($rootPath);

        return self::$failedTests;
    }

    /**
     * Reads failed tests from the PHPUnit result cache.
     *
     * @return list<string>
     */
    private static function readFailedTestsFromCache(string $rootPath): array
    {
        $cacheFile = self::findResultCacheFile($rootPath);

        if ($cacheFile === null) {
            return [];
        }

        $contents = file_get_contents($cacheFile);
        if ($contents === false) {
            return [];
        }

        $data = json_decode($contents, true);
        if (! is_array($data) || ! isset($data['defects'])) {
            return [];
        }

        $failedTests = [];
        foreach ($data['defects'] as $testName => $status) {
            // Status 7 = failure, 8 = error
            if ($status >= 7) {
                $failedTests[] = $testName;
            }
        }

        return $failedTests;
    }

    /**
     * Finds the PHPUnit result cache file path.
     */
    private static function findResultCacheFile(string $rootPath): ?string
    {
        // Check Pest's default .temp/test-results first
        $tempResults = $rootPath.DIRECTORY_SEPARATOR.'.temp'
                     .DIRECTORY_SEPARATOR.'test-results';
        if (file_exists($tempResults)) {
            return $tempResults;
        }

        // Check Pest's .temp directory for .phpunit.result.cache
        $tempPath = $rootPath.DIRECTORY_SEPARATOR.'.temp'
                  .DIRECTORY_SEPARATOR.'.phpunit.result.cache';
        if (file_exists($tempPath)) {
            return $tempPath;
        }

        // Check root directory
        $rootCache = $rootPath.DIRECTORY_SEPARATOR.'.phpunit.result.cache';
        if (file_exists($rootCache)) {
            return $rootCache;
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function handleArguments(array $arguments): array
    {
        if (! $this->hasArgument('--retry', $arguments)) {
            return $arguments;
        }

        $arguments = $this->popArgument('--retry', $arguments);

        // Series mode gets additional options
        if (! $this->hasArgument('--parallel', $arguments) && ! $this->hasArgument('-p', $arguments)) {
            $arguments = $this->pushArgument('--order-by=defects', $arguments);
            $arguments = $this->pushArgument('--stop-on-failure', $arguments);
        }

        return $arguments;
    }

    /**
     * {@inheritDoc}
     */
    public function terminate(): void
    {
        if (Parallel::isWorker()) {
            return;
        }

        $lockFile = self::TEMPORARY_FOLDER.DIRECTORY_SEPARATOR.'retry.lock';

        if (file_exists($lockFile)) {
            unlink($lockFile);
        }
    }
}
