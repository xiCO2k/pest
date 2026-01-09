<?php

declare(strict_types=1);

namespace Pest\TestCaseMethodFilters;

use Pest\Contracts\TestCaseMethodFilter;
use Pest\Factories\TestCaseMethodFactory;
use Pest\Plugins\Retry;
use Pest\Support\Str;
use Pest\TestSuite;

/**
 * Filters tests to only include those that previously failed.
 */
final readonly class RetryTestCaseMethodFilter implements TestCaseMethodFilter
{
    /**
     * Filter the test case methods.
     */
    public function accept(TestCaseMethodFactory $factory): bool
    {
        $failedTests = Retry::getFailedTests();

        if ($failedTests === []) {
            return false;
        }

        $methodName = Str::evaluable($factory->description ?? '');

        foreach ($failedTests as $failedTest) {
            if ($this->matches($methodName, $failedTest)) {
                // Mark this test with the retry group
                Retry::enable($factory);

                return true;
            }
        }

        return false;
    }

    /**
     * Checks if the test method name matches a failed test entry.
     */
    private function matches(string $methodName, string $failedTest): bool
    {
        // Extract the method name from the failed test
        // Format: P\Tests\...\ClassName::__pest_evaluable_description
        if (preg_match('/::(__pest_evaluable_.+)$/', $failedTest, $matches)) {
            return $matches[1] === $methodName;
        }

        return false;
    }
}
