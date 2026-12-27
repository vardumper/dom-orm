<?php

declare(strict_types=1);

/**
 * Runnable example: a self-nesting page-builder block tree, four levels deep,
 * persisted with a single persist() of the root and queried back.
 *
 * Run: php examples/page-builder-block-tree-example.php
 * Verified by tests/Integration/ExampleScriptIntegrationTest.php (CI).
 */

require __DIR__ . '/../vendor/autoload.php';

use DOM\ORM\Entity\AbstractEntity;
use DOM\ORM\Mapping as ORM;
use DOM\ORM\Repository\EntityRepository;
use DOM\ORM\Traits\EntityManagerTrait;

#[ORM\Item(entityType: 'block')]
class ExampleBlock extends AbstractEntity
{
    /**
     * @param list<ExampleBlock>|array<int, array<string, mixed>> $children
     */
    public function __construct(
        #[ORM\Fragment]
        private string $type,
        #[ORM\Fragment]
        private string $label,
        #[ORM\Group(entity: self::class, groupType: 'children')]
        private array $children = [],
        ?string $id = null,
        ?\DateTimeInterface $createdAt = null
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @return list<ExampleBlock>|array<int, array<string, mixed>>
     */
    public function getChildren(): array
    {
        return $this->children;
    }
}

class ExampleBlockService
{
    use EntityManagerTrait;

    public function saveTree(ExampleBlock $root): void
    {
        $this->persist($root);
    }
}

$workDir = \sys_get_temp_dir() . '/dom-orm-example-' . \bin2hex(\random_bytes(6));
\mkdir($workDir, 0777, true);
\chdir($workDir);

try {
    $tree = new ExampleBlock('section', 'Hero', [
        new ExampleBlock('heading', 'Welcome', [
            new ExampleBlock('text', 'Level 3', [
                new ExampleBlock('button', 'Click me', [], 'btn-1'),
            ], 'text-1'),
        ], 'heading-1'),
    ], 'root-1');

    (new ExampleBlockService())->saveTree($tree);

    $found = (new EntityRepository(ExampleBlock::class))->find('root-1');

    if (!$found instanceof ExampleBlock) {
        \fwrite(STDERR, "Block tree not found\n");
        exit(1);
    }

    $count = static function (ExampleBlock $block) use (&$count): int {
        $total = 1;
        foreach ($block->getChildren() as $child) {
            if ($child instanceof ExampleBlock) {
                $total += $count($child);
            }
        }

        return $total;
    };

    echo 'tree blocks: ' . $count($found) . "\n";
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
