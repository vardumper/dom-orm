<?php

declare(strict_types=1);

it('runs the hand-maintained README example script end-to-end', function (): void {
    $script = \getcwd() . '/examples/tag-example.php';
    $output = [];
    $exitCode = 1;

    \exec(\PHP_BINARY . ' ' . \escapeshellarg($script) . ' 2>&1', $output, $exitCode);

    expect($exitCode)->toBe(0);
    expect(\implode("\n", $output))->toContain('Tagname (');
})->group('integration');
