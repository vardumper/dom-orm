<?php

declare(strict_types=1);

/**
 * Runnable example: persist plugin settings with typed fragments and query them back.
 *
 * Run: php examples/plugin-settings-example.php
 * Verified by tests/Integration/ExampleScriptIntegrationTest.php (CI).
 */

require __DIR__ . '/../vendor/autoload.php';

use DOM\ORM\Entity\AbstractEntity;
use DOM\ORM\Mapping as ORM;
use DOM\ORM\Repository\EntityRepository;
use DOM\ORM\Traits\EntityManagerTrait;

#[ORM\Item(entityType: 'settings')]
class ExampleSettings extends AbstractEntity
{
    public function __construct(
        #[ORM\Fragment]
        private string $title,
        #[ORM\Fragment]
        private string $description,
        #[ORM\Fragment]
        private bool $enabled,
        ?string $id = null,
        ?\DateTimeInterface $createdAt = null
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getEnabled(): bool
    {
        return $this->enabled;
    }
}

class ExampleSettingsService
{
    use EntityManagerTrait;

    public function saveSettings(string $title, string $description, bool $enabled): void
    {
        $this->persist(new ExampleSettings($title, $description, $enabled, 'settings-main'));
    }
}

$workDir = \sys_get_temp_dir() . '/dom-orm-example-' . \bin2hex(\random_bytes(6));
\mkdir($workDir, 0777, true);
\chdir($workDir);

try {
    (new ExampleSettingsService())->saveSettings('My Plugin', 'Ümläut <b>bold</b> ]]> and "quotes"', true);

    $settings = (new EntityRepository(ExampleSettings::class))->find('settings-main');

    if (!$settings instanceof ExampleSettings) {
        \fwrite(STDERR, "Settings not found\n");
        exit(1);
    }

    echo $settings->getTitle() . ' | ' . $settings->getDescription() . ' | enabled=' . ($settings->getEnabled() ? 'yes' : 'no') . "\n";
} finally {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($workDir . '/storage', FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        $item->isDir() ? \rmdir($item->getPathname()) : \unlink($item->getPathname());
    }

    \rmdir($workDir . '/storage');
    \rmdir($workDir);
}
