<?php

use Pest\Exceptions\InvalidOption;
use Pest\Plugins\Snapshot;

beforeEach(fn () => Snapshot::$update = false);

it('does not set update flag when there is no --update-snapshots argument', function () {
    (new Snapshot)->handleArguments([]);

    expect(Snapshot::$update)->toBeFalse();
});

it('sets update flag when --update-snapshots argument exists', function () {
    (new Snapshot)->handleArguments(['--update-snapshots']);

    expect(Snapshot::$update)->toBeTrue();
});

it('throws exception when --update-snapshots is used with --parallel', function () {
    expect(fn () => (new Snapshot)->handleArguments(['--update-snapshots', '--parallel']))
        ->toThrow(InvalidOption::class, 'The [--update-snapshots] option is not supported when running in parallel.');
});
