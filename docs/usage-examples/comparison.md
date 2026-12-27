# Comparison: DOM-ORM vs SQLite, JSON files, and Doctrine

DOM-ORM is a flat-file XML database with an ORM layer. It is not a general
database replacement. This page states plainly where each option wins, using
only numbers from the [performance measurements](/performance/#measured-performance-5k-50k-records)
(5K–50K records, fresh PHP process per request, 30 iterations, medians).

## At a glance

| | DOM-ORM | SQLite (PDO / Doctrine) | JSON files | Doctrine + MySQL/PostgreSQL |
|---|---|---|---|---|
| Setup | `composer require`, zero config | `ext-pdo_sqlite` or a server | None | Server, credentials, migrations |
| Data format | Single XML document | Binary database file | JSON files | Server-side tables |
| Relationships | Nested groups (tree-shaped) | Foreign keys, joins | Manual nesting | Foreign keys, joins, eager loading |
| Concurrent writes | Local `flock()` only | WAL mode, multiple readers | Last write wins | Full transaction isolation |
| Scaling ceiling | ~100K records (tested) | Millions | Small, hand-rolled | Very large |
| PHP requirement | 8.3+ | 8.1+ (PDO) | Any | 8.1+ |

## DOM-ORM vs SQLite

SQLite is the strongest alternative for most flat-file use cases, and this
page does not pretend otherwise.

- **Point lookups, opcache warm:** DOM-ORM's cached `find()` is ~2 ms flat
  from 5K to 50K records, faster than Doctrine+SQLite (2.5–3.0 ms) and every
  networked Doctrine engine. Raw PDO SQLite is still quicker (0.3 ms) — but
  it returns raw arrays, not hydrated entities.
- **Point lookups, cold (no opcache):** DOM-ORM is slower — 109 ms at 50K
  vs 16.5 ms through Doctrine+SQLite. OPcache is a prerequisite for the
  competitive position, not a nice-to-have.
- **Bulk reads:** SQLite wins. `findAll()` is allocation-bound in DOM-ORM;
  use `findAllLazy()` to avoid materializing everything, but raw SQLite owns
  bulk scans.
- **Writes:** batch writes (`persistBatch()`) beat the networked Doctrine
  engines 3–5× per entity; Doctrine+SQLite is in the same band.
- **Choose SQLite** when you need transactions, concurrent writers, full-text
  search, or more than ~100K records. **Choose DOM-ORM** when the data is
  tree-shaped (navigations, page-builder blocks, plugin settings), you want
  the XML itself to be the human-readable source of truth, and you want ORM
  ergonomics without a database file format you can't open in an editor.

## DOM-ORM vs JSON files

JSON files are simpler, and for a single settings blob they are fine. DOM-ORM
earns its keep when the data has structure:

- **Typed entities:** fragments are typed (`string`, `int`, `float`, `bool`,
  `DateTimeInterface`) and denormalized back to real PHP types. A JSON file
  gives you `array<string, mixed>` and a hand-rolled cast layer.
- **Relationships:** nested `#[Group]` mappings persist and hydrate whole
  trees in one `persist()`/`find()`. In JSON you write the tree walker
  yourself.
- **Queries:** `findBy()`, `findOneBy()`, inverted indexes, and a query
  cache. JSON means loading and scanning the file on every request.
- **Choose JSON** for a handful of key/value settings with no queries.
  **Choose DOM-ORM** the moment you have nested structures or need to look
  things up.

## DOM-ORM vs SleekDB and Lazer

[SleekDB](https://github.com/SleekDB/SleekDB) and
[Lazer](https://github.com/Lazer-Database/Lazer-Database) are the closest
flat-file alternatives: both are dependency-free PHP libraries that store
JSON documents on disk. They are legitimate choices, and in some respects
better than DOM-ORM:

- **Concurrency:** SleekDB spreads data across multiple JSON files, which
  avoids DOM-ORM's single-file read-modify-write bottleneck. Lazer also
  works file-per-collection rather than one document.
- **Weight:** neither has third-party dependencies. DOM-ORM's Symfony /
  League / Ramsey stack is mandatory (see
  [Requirements and weight](#requirements-and-weight)).
- **PHP floor:** Lazer still supports PHP 7.2+; SleekDB requires 8.4+,
  DOM-ORM 8.3+.

Where DOM-ORM differs:

- **Data format:** XML, not JSON. The single document is human-readable,
  diffable, versionable in Git, and queryable with PHP, XPath and XSLT — the
  [virtual filesystem demo](https://github.com/vardumper/dom-orm/tree/main/demos/virtual-filesystem)
  renders directly from the XML with XSLT.
- **ORM semantics:** typed `#[Fragment]` fields denormalize to real PHP
  types, and `#[Group]` relationships persist and hydrate whole trees in
  one `persist()`/`find()`. SleekDB and Lazer are document stores with
  query syntax; relationships in Lazer are explicit references, not tree
  position.
- **Read performance:** the chunked query cache plus OPcache gives
  size-independent point lookups (~2 ms from 5K to 50K records — see
  [Performance](/performance/#measured-performance-5k–50k-records)).
  Neither alternative publishes comparable numbers.
- **Encryption:** field-level AES-256-GCM via `#[Sensitive]` is built in.

**Choose SleekDB or Lazer** if JSON documents and a dependency-free install
matter more than typed entities, or if you need PHP 7.2–8.3 support.
**Choose DOM-ORM** if the data is tree-shaped, you want the XML itself to be
the source of truth, or you want Doctrine-shaped ORM ergonomics on a
flat file.

## DOM-ORM vs Doctrine

Doctrine is the right tool for real applications with relational data. DOM-ORM
does not compete on that turf:

- Doctrine gives you transactions, migrations, DQL, lazy loading, unit of
  work, and a decade of ecosystem. DOM-ORM gives you none of those — writes
  are read-modify-write of one document under a local file lock.
- Where DOM-ORM wins is the absence of infrastructure: no server, no
  credentials, no migration step, and the data file is plain XML you can
  diff, version in Git, and inspect with any XML tool.
- The two are not mutually exclusive in spirit: DOM-ORM's API is
  Doctrine-shaped (`persist()`, repositories, `findBy()`), so switching
  persistence for a small dataset is a localized change.

## Requirements and weight

- **PHP 8.3+** (tested on 8.3–8.6). No PHP 8.2 or older.
- **Dependencies are mandatory, not optional:** Symfony Serializer, League
  Flysystem, League Config, Ramsey UUID/Collection, czproject/git-php, and
  mnapoli/silly. All dependencies are required; there is no slim core.
  If the dependency weight matters — notably for WordPress plugins — prefix
  the vendor tree with [PHP-Scoper](https://github.com/php-scoper/php-scoper)
  during your build so DOM-ORM's classes cannot collide with the host's.
- **OPcache** is required for the performance claims on this site. Without
  it, expect cold-cache numbers.

## When not to use this

- **More than ~100K records.** The whole dataset lives in one XML document
  that is parsed into memory on write; the tested ceiling is ~100K records.
  Beyond that, use SQLite or a server database.
- **Multi-process or multi-host write workloads.** Writes are serialized by
  a local `flock()` lock on the storage file. That is safe on one host with
  the local adapter, and not a distributed lock — remote adapters are
  last-write-wins unless you add external coordination. See
  [Concurrency](/features/concurrency).
- **Transactions, foreign-key integrity, or complex joins.** There are no
  transactions; relationships are tree position, not keys enforced by an
  engine.
- **PHP < 8.3**, or environments where you cannot write cache files (the
  default `auto` hydrator may write `<location>/generated` cache files;
  use `hydrator: reflection` for zero disk writes — see
  [Get started](/get-started/)).

## See also

- [Plugin settings guide](/guides/plugin-settings) — the canonical
  small-dataset use case.
- [Page-builder block tree](/guides/page-builder-block-tree) — the canonical
  tree-structured use case.
- [Performance](/performance/) — the measurements behind every claim above.
