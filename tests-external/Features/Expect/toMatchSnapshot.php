<?php

use PHPUnit\Framework\ExpectationFailedException;
use Pest\Plugins\Snapshot;
use Pest\TestSuite;

beforeEach(function () {
    $this->snapshotable = <<<'HTML'
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1>Snapshot</h1>
                </div>
            </div>
        </div>
    HTML;
});

test('pass with dataset', function ($data) {
    TestSuite::getInstance()->snapshots->save($this->snapshotable);
    [$filename] = TestSuite::getInstance()->snapshots->get();

    expect($filename)->toStartWith('tests/.pest/snapshots-external/')
        ->toEndWith('pass_with_dataset_with_data_set_____my_datas_set_value___.snap')
        ->and($this->snapshotable)->toMatchSnapshot();
})->with(['my-datas-set-value']);

describe('within describe', function () {
    test('pass with dataset', function ($data) {
        TestSuite::getInstance()->snapshots->save($this->snapshotable);
        [$filename] = TestSuite::getInstance()->snapshots->get();

        expect($filename)->toStartWith('tests/.pest/snapshots-external/')
            ->toEndWith('pass_with_dataset_with_data_set_____my_datas_set_value___.snap')
            ->and($this->snapshotable)->toMatchSnapshot();
    });
})->with(['my-datas-set-value']);

// Tests for update-snapshots behavior with filters
test('toMatchSnapshot with update=true does NOT flush all snapshots', function () {
    $otherSnapshotDir = getcwd() . '/tests/.pest/snapshots-external/Features/Expect/OtherTests';

    mkdir($otherSnapshotDir, recursive: true);

    $unrelatedSnapshot = $otherSnapshotDir . '/unrelated_test.snap';
    file_put_contents($unrelatedSnapshot, 'This snapshot should NOT be deleted');

    Snapshot::$update = true;

    expect(fn () => expect('Test content')->toMatchSnapshot())
        ->not->toThrow(ExpectationFailedException::class);

    expect(file_exists($unrelatedSnapshot))->toBeTrue();

    Snapshot::$update = false;
    rmdir($otherSnapshotDir);
});

test('toMatchSnapshot with update=true DOES update the snapshot', function () {
    Snapshot::$update = true;

    expect('Original content')->toMatchSnapshot();
    expect('Second snapshot')->toMatchSnapshot();

    expect('Updated content')->toMatchSnapshot();
    expect('Updated second snapshot')->toMatchSnapshot();

    Snapshot::$update = false;

    expect('Updated content')->toMatchSnapshot();
    expect('Updated second snapshot')->toMatchSnapshot();
});

test('toMatchSnapshot with update=false throws exception when content differs', function () {
    $snapshotDir = getcwd() . '/tests/.pest/snapshots-external/Features/Expect/toMatchSnapshot';
    $snapshotFile = $snapshotDir . '/toMatchSnapshot_with_update_false_throws_exception_when_content_differs.snap';

    file_put_contents($snapshotFile, 'content');

    try {
        expect('Wrong content')->toMatchSnapshot();

        $this->fail('Expected an exception for mismatched content');
    } catch (ExpectationFailedException $e) {
        expect($e->getMessage())->toContain('Failed asserting that two strings are identical');
    }
});
