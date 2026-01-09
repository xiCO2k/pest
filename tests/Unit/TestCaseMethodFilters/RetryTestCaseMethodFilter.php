<?php

use Pest\Factories\Attribute;
use Pest\Factories\TestCaseMethodFactory;
use Pest\Plugins\Retry;
use Pest\TestCaseMethodFilters\RetryTestCaseMethodFilter;
use Pest\TestSuite;
use PHPUnit\Framework\Attributes\Group;

beforeEach(function () {
    // Reset the static cache before each test
    $reflection = new ReflectionClass(Retry::class);
    $property = $reflection->getProperty('failedTests');
    $property->setAccessible(true);
    $property->setValue(null, null);

    // Ensure no lock file exists
    (new Retry)->terminate();
});

afterEach(function () {
    // Cleanup lock file after each test
    (new Retry)->terminate();
});

it('rejects all tests when no failed tests exist', function () {
    $filter = new RetryTestCaseMethodFilter;

    $rootPath = TestSuite::getInstance()->rootPath;
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory->description = 'it should work';

    expect($filter->accept($factory))->toBeFalse();
});

it('accepts a test that matches a failed test by description', function () {
    // Note: Str::evaluable('it should fail') produces '__pest_evaluable_it_should_fail'
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_it_should_fail',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;

    $rootPath = TestSuite::getInstance()->rootPath;
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory->description = 'it should fail';

    expect($filter->accept($factory))->toBeTrue();
});

it('rejects a test that does not match any failed test', function () {
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_it_should_fail',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;

    $rootPath = TestSuite::getInstance()->rootPath;
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory->description = 'it should pass';

    expect($filter->accept($factory))->toBeFalse();
});

it('adds the retry group attribute when accepting a test', function () {
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_it_should_fail',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;

    $rootPath = TestSuite::getInstance()->rootPath;
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory->description = 'it should fail';

    $filter->accept($factory);

    $groupAttributes = array_filter(
        $factory->attributes,
        fn (Attribute $attr) => $attr->name === Group::class
    );

    expect($groupAttributes)->toHaveCount(1);
    expect(array_values($groupAttributes)[0]->arguments)->toBe(['__pest_retry']);
});

it('handles multiple failed tests', function () {
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_first_test',
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_second_test',
        'P\\Tests\\Feature\\OtherTest::__pest_evaluable_third_test',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;
    $rootPath = TestSuite::getInstance()->rootPath;

    // First test should match
    $factory1 = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory1->description = 'first test';
    expect($filter->accept($factory1))->toBeTrue();

    // Second test should match
    $factory2 = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory2->description = 'second test';
    expect($filter->accept($factory2))->toBeTrue();

    // Non-matching test should not match
    $factory3 = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory3->description = 'fourth test';
    expect($filter->accept($factory3))->toBeFalse();
});

it('matches tests from different files with same description', function () {
    $failedTests = [
        'P\\Tests\\Feature\\LoginTest::__pest_evaluable_it_works',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;
    $rootPath = TestSuite::getInstance()->rootPath;

    // Same description from different file should also match (we match by method name only)
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/OtherTest.php', fn () => null);
    $factory->description = 'it works';
    expect($filter->accept($factory))->toBeTrue();
});

it('handles test descriptions with underscores', function () {
    // Underscores in description get doubled by Str::evaluable
    // 'test_with_underscores' -> '__pest_evaluable_test__with__underscores'
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_test__with__underscores',
    ];

    Retry::createLockFile($failedTests);

    $filter = new RetryTestCaseMethodFilter;

    $rootPath = TestSuite::getInstance()->rootPath;
    $factory = new TestCaseMethodFactory($rootPath.'/tests/Unit/ExampleTest.php', fn () => null);
    $factory->description = 'test_with_underscores';

    expect($filter->accept($factory))->toBeTrue();
});
