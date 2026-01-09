<?php

use Pest\Factories\Attribute;
use Pest\Factories\TestCaseMethodFactory;
use Pest\Plugins\Retry;
use PHPUnit\Framework\Attributes\Group;

it('adds order-by and stop-on-failure in series mode', function () {
    $retry = new Retry;

    $arguments = $retry->handleArguments(['--retry']);

    expect($arguments)->toContain('--order-by=defects');
    expect($arguments)->toContain('--stop-on-failure');
    expect($arguments)->not->toContain('--retry');
});

it('does not add series options when --parallel is present', function () {
    $retry = new Retry;

    $arguments = $retry->handleArguments(['--retry', '--parallel']);

    expect($arguments)->not->toContain('--order-by=defects');
    expect($arguments)->not->toContain('--stop-on-failure');
    expect($arguments)->not->toContain('--retry');
    expect($arguments)->toContain('--parallel');
});

it('does not add series options when -p is present', function () {
    $retry = new Retry;

    $arguments = $retry->handleArguments(['--retry', '-p']);

    expect($arguments)->not->toContain('--order-by=defects');
    expect($arguments)->not->toContain('--stop-on-failure');
    expect($arguments)->not->toContain('--retry');
    expect($arguments)->toContain('-p');
});

it('returns unchanged arguments when --retry is not present', function () {
    $retry = new Retry;

    $arguments = $retry->handleArguments(['--filter=something']);

    expect($arguments)->toBe(['--filter=something']);
});

it('returns the correct group name', function () {
    expect(Retry::group())->toBe('__pest_retry');
});

it('enables retry mode on a test case method factory', function () {
    $factory = new TestCaseMethodFactory('/tmp/test.php', fn () => null);
    $factory->description = 'it should work';

    Retry::enable($factory);

    $groupAttributes = array_filter(
        $factory->attributes,
        fn (Attribute $attr) => $attr->name === Group::class
    );

    expect($groupAttributes)->toHaveCount(1);
    expect(array_values($groupAttributes)[0]->arguments)->toBe(['__pest_retry']);
});

it('creates and reads lock file correctly', function () {
    $failedTests = [
        'P\\Tests\\Unit\\ExampleTest::__pest_evaluable_it_fails',
        'P\\Tests\\Feature\\LoginTest::__pest_evaluable_it_should_work',
    ];

    // Create lock file
    Retry::createLockFile($failedTests);

    // Check it's enabled
    expect(Retry::isEnabled())->toBeTrue();

    // Read back the failed tests
    // Reset the static cache first
    $reflection = new ReflectionClass(Retry::class);
    $property = $reflection->getProperty('failedTests');
    $property->setAccessible(true);
    $property->setValue(null, null);

    $retrieved = Retry::getFailedTests();
    expect($retrieved)->toBe($failedTests);

    // Cleanup
    (new Retry)->terminate();
    expect(Retry::isEnabled())->toBeFalse();
});

it('returns empty array when no lock file exists', function () {
    // Ensure lock file doesn't exist
    (new Retry)->terminate();

    // Reset the static cache
    $reflection = new ReflectionClass(Retry::class);
    $property = $reflection->getProperty('failedTests');
    $property->setAccessible(true);
    $property->setValue(null, null);

    expect(Retry::getFailedTests())->toBe([]);
});

it('is not enabled when lock file does not exist', function () {
    // Ensure lock file doesn't exist
    (new Retry)->terminate();

    expect(Retry::isEnabled())->toBeFalse();
});
