<?php

use Pest\Plugins\Snapshot;
use Pest\Repositories\SnapshotRepository;

beforeEach(fn () => Snapshot::$update = false);

it('returns false for shouldUpdate by default', function () {
    $repository = new SnapshotRepository(getcwd(), 'tests', '.pest/snapshots');

    expect($repository->shouldUpdate())->toBeFalse();
});

it('shouldUpdate returns true if the update flag is set', function () {
    Snapshot::$update = true;

    $repository = new SnapshotRepository(getcwd(), 'tests', '.pest/snapshots');

    expect($repository->shouldUpdate())->toBeTrue();
});
