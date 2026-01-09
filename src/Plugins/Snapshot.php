<?php

declare(strict_types=1);

namespace Pest\Plugins;

use Pest\Contracts\Plugins\HandlesArguments;
use Pest\Exceptions\InvalidOption;

/**
 * @internal
 */
final class Snapshot implements HandlesArguments
{
    use Concerns\HandleArguments;

    /**
     * Whether snapshots should be updated.
     */
    public static bool $update = false;

    /**
     * {@inheritDoc}
     */
    public function handleArguments(array $arguments): array
    {
        if (! $this->hasArgument('--update-snapshots', $arguments)) {
            return $arguments;
        }

        if ($this->hasArgument('--parallel', $arguments)) {
            throw new InvalidOption('The [--update-snapshots] option is not supported when running in parallel.');
        }

        TestSuite::getInstance()->snapshots->flush();
        self::$update = true;

        return $this->popArgument('--update-snapshots', $arguments);
    }
}
