---
name: dom-orm
description: Persist entities in a flat-file XML database with DOM-ORM (no database server). Use when the user wants settings, navigations, or tree-structured data stored without MySQL/PostgreSQL/SQLite, or asks about vardumper/dom-orm.
---

# DOM-ORM

Flat-file XML database and ORM for PHP. Stores settings and tree-structured
data without a database server. Requires PHP 8.3+. All dependencies are
mandatory (Symfony Serializer, League Flysystem/Config, Ramsey UUID/Collection).

## Install

```bash
composer require vardumper/dom-orm
```

No service provider. `EntityManagerTrait` auto-initializes on first use.

## Config

Create `config/dom-orm.php` (auto-loaded from the working directory):

```php
<?php return [
    'dom-orm' => [
        'flysystem' => [
            'adapter' => League\Flysystem\Local\LocalFilesystemAdapter::class,
            'config' => [base_path('storage/dom-orm')],
        ],
        'filename' => 'data.xml',
        'encryption_key' => env('DOM_ORM_ENCRYPTION_KEY'), // optional
    ],
];
```

For zero disk writes, use the in-memory adapter and set
`'hydrator' => 'reflection'` (the default `auto` hydrator may write cache
files under `<location>/generated`).

## Entity

```php
use DOM\ORM\Entity\AbstractEntity;
use DOM\ORM\Mapping as ORM;

#[ORM\Item(entityType: 'tag')]
class Tag extends AbstractEntity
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
```

Fragments are typed (`string`, `int`, `float`, `bool`, `DateTimeInterface`).
The normalizer calls `get{Property}()`, so a `bool $enabled` fragment needs
`getEnabled()`, not `isEnabled()`.

## Persist and query

Add the trait to any class (controller, service, job):

```php
use DOM\ORM\Traits\EntityManagerTrait;

class TagService
{
    use EntityManagerTrait;

    public function add(string $name): void
    {
        $this->persist(new Tag($name));
    }
}
```

Queries go through `EntityRepository`:

```php
use DOM\ORM\Repository\EntityRepository;

$tags = (new EntityRepository(Tag::class))->findAll();
$tag = (new EntityRepository(Tag::class))->findOneBy(['name' => 'Tagname']);
```

Re-persisting with the same ID upserts (replaces the node, no duplicate).

## Relationships

Nested data uses `#[Group(entity: Child::class, groupType: 'children')]`.
A self-referencing group (e.g. a `Block` whose children are `Block`s) persists
the whole tree with one `persist()` of the root and hydrates recursively on
`find()`. See the docs: Plugin settings and Page-builder block tree guides.

## Limits — do not use for

- More than ~100K records (single XML document, parsed into memory on write).
- Multi-process or multi-host write workloads: writes are serialized by a
  local `flock()` lock only; remote adapters are last-write-wins.
- Transactions, foreign-key integrity, or complex joins.

Performance claims require OPcache; without it, cold-cache lookups are slow.
