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

it('runs the plugin settings example script end-to-end', function (): void {
    $script = \getcwd() . '/examples/plugin-settings-example.php';
    $output = [];
    $exitCode = 1;

    \exec(\PHP_BINARY . ' ' . \escapeshellarg($script) . ' 2>&1', $output, $exitCode);

    expect($exitCode)->toBe(0);
    expect(\implode("\n", $output))->toContain('My Plugin | Ümläut <b>bold</b> ]]> and "quotes" | enabled=yes');
})->group('integration');

it('runs the page-builder block tree example script end-to-end', function (): void {
    $script = \getcwd() . '/examples/page-builder-block-tree-example.php';
    $output = [];
    $exitCode = 1;

    \exec(\PHP_BINARY . ' ' . \escapeshellarg($script) . ' 2>&1', $output, $exitCode);

    expect($exitCode)->toBe(0);
    expect(\implode("\n", $output))->toContain('tree blocks: 4');
})->group('integration');
