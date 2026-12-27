# Page-builder block tree

Page builders nest blocks inside blocks: a section contains a heading, which
contains text, which contains a button. In DOM-ORM that is a self-referencing
`#[Group]` — one entity class whose children are the same class. A single
`persist()` of the root writes the whole tree; a single `find()` of the root
hydrates it back, recursively.

This page is backed by a runnable example:
[`examples/page-builder-block-tree-example.php`](https://github.com/vardumper/dom-orm/blob/main/examples/page-builder-block-tree-example.php),
verified end-to-end in CI.

## The self-nesting entity

```php
#[ORM\Item(entityType: 'block')]
class Block extends AbstractEntity
{
    /** @param list<Block>|array<int, array<string, mixed>> $children */
    public function __construct(
        #[ORM\Fragment]
        private string $type,
        #[ORM\Fragment]
        private string $label,
        #[ORM\Group(entity: Block::class, groupType: 'children')]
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

    /** @return list<Block>|array<int, array<string, mixed>> */
    public function getChildren(): array
    {
        return $this->children;
    }
}
```

`groupType` is the XML element name for the child list (`<group type="children">`).
The `array` property type accepts both hydrated `Block` instances and the raw
array form the denormalizer produces before hydration — see
[Relationships → One-to-many](/relationships/#one-to-many) for the typed
nullable variant of this pattern.

## Building and saving the tree

```php
$tree = new Block('section', 'Hero', [
    new Block('heading', 'Welcome', [
        new Block('text', 'Level 3', [
            new Block('button', 'Click me', [], 'btn-1'),
        ], 'text-1'),
    ], 'heading-1'),
], 'root-1');

(new BlockService())->saveTree($tree);
```

where `BlockService` uses `EntityManagerTrait` and calls `$this->persist($root)`.
No per-child save calls: the serializer walks the group recursively.

The stored XML nests accordingly:

```xml
<item id="root-1" type="block">
  <fragment name="type"><![CDATA[section]]></fragment>
  <fragment name="label"><![CDATA[Hero]]></fragment>
  <group type="children">
    <item id="heading-1" type="block">
      ...
      <group type="children">
        <item id="text-1" type="block">
          ...
          <group type="children">
            <item id="btn-1" type="block">
              <fragment name="type"><![CDATA[button]]></fragment>
              <fragment name="label"><![CDATA[Click me]]></fragment>
            </item>
          </group>
        </item>
      </group>
    </item>
  </group>
</item>
```

## Reading the tree back

```php
$found = (new EntityRepository(Block::class))->find('root-1');

$count = static function (Block $block) use (&$count): int {
    $total = 1;
    foreach ($block->getChildren() as $child) {
        if ($child instanceof Block) {
            $total += $count($child);
        }
    }

    return $total;
};

echo 'tree blocks: ' . $count($found) . "\n";
```

Output:

```text
tree blocks: 4
```

Re-saving the same tree with the same IDs upserts each node in place — it does
not duplicate the tree.

## Try it

```bash
php examples/page-builder-block-tree-example.php
```

The script runs in a temporary directory and cleans up after itself.
