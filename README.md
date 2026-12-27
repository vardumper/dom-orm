<h1 align="center">DOM ORM</h1>

<p align="center" dir="auto">
    <a href="https://packagist.org/packages/vardumper/dom-orm" rel="nofollow">
        <img src="https://poser.pugx.org/vardumper/dom-orm/v/stable" alt="Latest Stable Version" />
    </a>
    <a href="https://packagist.org/packages/vardumper/dom-orm" rel="nofollow">
        <img src="https://img.shields.io/packagist/dt/vardumper/dom-orm" alt="Total Downloads" />
    </a>
    <img src="https://img.shields.io/badge/license-mit-red" alt="License" />
    <a href="https://github.com/vardumper/dom-orm/actions/workflows/ci.yaml"><img src="https://github.com/vardumper/dom-orm/actions/workflows/ci.yaml/badge.svg" alt="CI" style="max-width: 100%;"></a>
    <img src="https://raw.githubusercontent.com/vardumper/dom-orm/refs/heads/main/coverage.svg">
    <a href="https://dtrack.erikpoehler.us/projects/4e028df9-0be3-4c3d-b383-7b1468262c27"><img src="https://dtrack.erikpoehler.us/api/v1/badge/vulns/project/4e028df9-0be3-4c3d-b383-7b1468262c27" ></a>
</p>

Flat-file XML database and ORM for PHP. Stores settings and tree-structured data without a database server.

## Features

- A PHP-native object-relational-mapper - without the need of a database.
- It operates mainly in-memory to reduce file reads/writes as much as possible.
- With OPcache warm, for small datasets (<100K), cached find-by-ID lookups beat all Doctrine ORM drivers (MariaDB, MySQL, Postgres, SQLite, etc.) — see [Performance](docs/performance/index.md).
- Very Lightweight, zero-setup persistence — entities live in a single XML file, the single source of truth.
- In-Memory (process runtime), Local file and Remote Storage via Flysystem (S3, Azure, Google Cloud, (S)FTP).
- Relationships: one-to-one, one-to-many, many-to-one, and many-to-many.
- Lazy Resultsets, fast reads, Schema evolution
- Git / Mercurial versioning out of the box.
- Field-level AES-256-GCM encryption via `#[Sensitive]`, with searchable HMAC hashes.
- Export to JSON, YAML, and XML.
- Works with PHP 8.3, 8.4, 8.5 and 8.6

## When not to use this

- **More than ~100K records.** The whole dataset lives in one XML document
  that is parsed into memory on write; the tested ceiling is ~100K records.
  Beyond that, use SQLite or a server database.
- **Multi-process or multi-host write workloads.** Writes are serialized by
  a local `flock()` lock on the storage file. That is safe on one host with
  the local adapter, and not a distributed lock — remote adapters are
  last-write-wins unless you add external coordination. See
  [Concurrency](docs/features/concurrency.md).
- **Transactions, foreign-key integrity, or complex joins.** There are no
  transactions; relationships are tree position, not keys enforced by an
  engine.
- **PHP < 8.3**, or environments where you cannot write cache files (the
  default `auto` hydrator may write `<location>/generated` cache files;
  use `hydrator: reflection` for zero disk writes).

See the [comparison page](docs/usage-examples/comparison.md) for an honest
DOM-ORM vs SQLite / JSON / Doctrine breakdown.

## Alternatives

Flat-file JSON alternatives worth knowing: [SleekDB](https://github.com/SleekDB/SleekDB)
(multi-file JSON, PHP 8.4+) and [Lazer](https://github.com/Lazer-Database/Lazer-Database)
(JSON documents, PHP 7.2+). Both are dependency-free; DOM-ORM trades that
for typed entities, tree-structured relationships, and an XML source of
truth. See [Comparison](docs/usage-examples/comparison.md#dom-orm-vs-sleekdb-and-lazer).

## Installation

```bash
composer require vardumper/dom-orm
```

## TLDR;
Entity:
```php
// src/Entity/Tag.php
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
Persistence:
```php
use DOM\ORM\Traits\EntityManagerTrait;

class TagService
{
    use EntityManagerTrait;

    public function addTag(string $name): void
    {
        $this->persist(new Tag($name));
    }
}
```
Storage:
```xml
<item type="tag" id="e34cbf80edaf490aa39113254b6cdfa9">
  <fragment name="name"><![CDATA[Tagname]]></fragment>
  <fragment name="createdAt"><![CDATA[2024-06-17T06:30:37+00:00]]></fragment>
</item>
```
Query (and hydrate):
```php
use DOM\ORM\Repository\EntityRepository;

$tag = (new EntityRepository(Tag::class))->findOneBy(['name' => 'Tagname']);
echo $tag->getName();
```

A complete, runnable version of this example lives in [`examples/tag-example.php`](examples/tag-example.php) and is verified by CI.

## Documentation

Extensive Documentation has been made [available here](https://vardumper.github.io/dom-orm/).

## Demos
 - [Virtual Filesystem](https://dom-orm.erikpoehler.com/virtual-filesystem/)
 - [Blog](https://dom-orm.erikpoehler.com/blog/)
