<?php

declare(strict_types=1);

/**
 * Runnable README example: persist a Tag without an explicit ID and query it back.
 *
 * Run: php examples/tag-example.php
 * Verified by tests/Integration/ExampleScriptIntegrationTest.php (CI).
 */

require __DIR__ . '/../vendor/autoload.php';

use DOM\ORM\Entity\AbstractEntity;
use DOM\ORM\Mapping as ORM;
use DOM\ORM\Repository\EntityRepository;
use DOM\ORM\Traits\EntityManagerTrait;

#[ORM\Item(entityType: 'tag')]
class ExampleTag extends AbstractEntity
{
    public function __construct(
        #[ORM\Fragment]
        private string $name,
        ?string $id = null,
        ?\DateTimeInterface $createdAt = null
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }
}

class ExampleTagService
{
    use EntityManagerTrait;

    public function addTag(string $name): void
    {
        $this->persist(new ExampleTag($name));
    }
}

$workDir = \sys_get_temp_dir() . '/dom-orm-example-' . \bin2hex(\random_bytes(6));
\mkdir($workDir, 0777, true);
\chdir($workDir);

try {
    (new ExampleTagService())->addTag('Tagname');

    $tag = (new EntityRepository(ExampleTag::class))->findOneBy([
        'name' => 'Tagname',
    ]);

    if (!$tag instanceof ExampleTag) {
        \fwrite(STDERR, "Tag not found\n");
        exit(1);
    }

    echo $tag->getName() . ' (' . $tag->getId() . ")\n";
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
