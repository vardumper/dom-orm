# Changelog

All notable changes to **DOM-ORM** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Full per-release details (with commit links) are available on the
[GitHub releases page](https://github.com/vardumper/dom-orm/releases).

## [Unreleased]

### Added

- Comparison of DOM-ORM against the flat-file JSON alternatives
  [SleekDB](https://github.com/SleekDB/SleekDB) and
  [Lazer](https://github.com/Lazer-Database/Lazer-Database) in the comparison
  page, with a short Alternatives section in the README.

### Fixed

- The Dependency-Track badge URLs in the README and docs home page embedded
  an API key unnecessarily — the badge endpoint renders without one. The key
  is removed from both files. The key itself was already public in git
  history and should be rotated in Dependency-Track.
- The static "unit tests passing" badge in the README and docs home page is
  replaced with the real GitHub Actions CI workflow badge.

## [1.5.8](https://github.com/vardumper/dom-orm/releases/tag/v1.5.8) - 2026-12-27

### Fixed

- PHP 8.3 was unusable: the lockfile was resolved against a `config.platform.php`
  of 8.4.0, pulling in 8.4-only packages (`symfony/string` 8.x, Doctrine 3.x)
  and generating a platform check that fatal-errored on PHP 8.3 before any
  code ran. The platform override is now 8.3.0 and the affected packages are
  resolved to 8.3-compatible versions.
- CI: `composer install` no longer runs the git-hooks `post-install-cmd`
  script (it loads the autoloader and trips the platform check on older PHP);
  PHPMD and ECS pre-existing violations fixed so the static-analysis gate is
  green.

### Added

- Two new runnable, CI-verified guides: plugin settings
  (`examples/plugin-settings-example.php`) and a self-nesting page-builder
  block tree four levels deep (`examples/page-builder-block-tree-example.php`),
  with docs pages under `docs/guides/`.
- Honest comparison page (`docs/usage-examples/comparison.md`): DOM-ORM vs
  SQLite, JSON files, and Doctrine, including a "When not to use this"
  section (also added to the README and the docs home page).
- `llms.txt` served from the docs site only (`docs/public/llms.txt`).
- Laravel Boost skill (`resources/boost/skills/dom-orm/SKILL.md`) teaching
  only patterns verified by the CI example scripts.

### Changed

- One description everywhere: "Flat-file XML database and ORM for PHP. Stores
  settings and tree-structured data without a database server." (composer,
  README, docs). Composer keywords added (8).
- README speed claim qualified with the OPcache precondition.
- Performance docs repointed from the nonexistent `benchmarks/compare/`
  directory to the in-repo harness: `tests/Benchmark/` and `php dom-orm perf`.

## [1.5.7](https://github.com/vardumper/dom-orm/releases/tag/v1.5.7) - 2026-12-27

### Fixed

- Creating an entity without an explicit ID crashed with `ramsey/uuid` 4.x:
  `Uuid::uuid4()->getHex()` returns a `Hexadecimal` object there (a string in
  3.x), which cannot be assigned to the `string $id` property. The result is
  now cast to string, preserving the 32-character hex ID format on both
  majors. Regression tests cover format and uniqueness.
- README TLDR example: the `Tag` entity now has `getName()`/`setName()`,
  `persist()` is shown inside a service class using `EntityManagerTrait`, and
  the `EntityRepository` import is included. The example is verified by CI
  via `examples/tag-example.php`.
- Documentation: the in-memory adapter never writes the XML to disk, but the
  default `auto` hydrator may still write compiled hydrator cache files under
  `<location>/generated`. Get Started and Concurrency now state this and
  document `DOM_ORM_HYDRATOR=reflection` / `'hydrator' => 'reflection'` for
  zero disk writes.

### Changed

- CI now runs the Pest suite on PHP 8.3–8.6 and PHPStan, ECS and PHPMD on
  PHP 8.6, plus `composer audit` (failing only on critical/high advisories).
  The PHP requirement is widened to `>=8.3 <8.7` (supporting 8.6, as the
  README already claimed).
- Removed committed VitePress `cache/` and `dist/` build artifacts from the
  repository; they are now gitignored.

- Demos now self-build the query cache (chunked store + compiled hydrator
  mappers) on the first request after a fresh deploy. No CLI step is needed:
  the per-demo `putenv` config is not visible to the CLI, and the CLI cannot
  load the demo entity classes required for mapper generation.
- Demo profilers: hover tooltips (`title` attributes) on the browser load
  time, server render time, and peak memory stats.

## [1.5.0] - 2026-10-03

A performance-focused release. The read path is now chunked, hydration is
compiled, and full scans can be lazy. Measured at 50 K entities, opcache-warm,
median of 10.

### Added

- **Compiled hydrator.** Build-time generated per-entity mappers
  (`src/Storage/HydratorGenerator.php`, `src/Storage/Hydrator.php`,
  `src/Storage/HydratorFunctions.php`) that bypass runtime reflection. New
  `hydrator` config key (`auto` / `reflection` / `compiled`, default `auto`) and
  `DOM_ORM_HYDRATOR` env var. Mappers are regenerated automatically when an
  entity file changes (signature hash).
- **Chunked query cache.** The monolithic `cache.php` is now a chunked directory
  (`src/Storage/ChunkStore.php`): `meta.php` (fingerprint), `index.php` (inverted
  index), `all.php` (full payload for scans), `ids.php` (ordered id list), and 256
  shard files `{00..ff}.php` keyed by `crc32(id) & 0xff`. A point lookup loads a
  single shard; a full scan loads `all.php` in one `require`. New `cache_max_bytes`
  config key (`DOM_ORM_CACHE_MAX_BYTES`, default 64 MB).
- **Lazy result sets.** New `src/Repository/LazyCollection.php`
  (`IteratorAggregate + Countable + ArrayAccess`, O(1) `count()`) and additive
  repository methods `findAllLazy()` / `findByLazy()`. `get()` / `first()` /
  `last()` / `map()` / `filter()` hydrate on first access and cache.
- **Benchmark harness + acceptance gates.** `benchmarks/compare/phase5-bench.php`,
  `phase5-memory.php`, and `phase5-generate.php`, with results recorded in
  `benchmarks/compare/charts/PHASE5-GATES.md`.

### Changed

- `find($id)` now loads one shard instead of the whole payload.
- `findAll()` loads `all.php` (a single `require`) rather than fanning out over
  256 shards.
- Existing `findAll()` / `findBy()` keep their exact signatures and materialized
  behavior; the lazy variants are purely additive.

### Fixed

- `Vcs\GitAdapter` is now `final` with an injectable git binary
  (constructor `private readonly string $binary = 'git'`), resolving the
  pre-existing Vcs test failure. The full test suite is now green.
- `ChunkStore::findByIds()` no longer casts numeric string shard keys to
  integers (which broke `loadShard()`); it now dedupes the shard list with
  `array_unique()` before loading.
- `SchemaDenormalizer::supportsDenormalization()` detects XML by its leading
  `<` instead of running `simplexml_load_string()`, eliminating parser warnings
  for JSON/YAML payloads and a latent `TypeError` on non-string input.

### Performance

| op | before | after | speedup |
|---|---|---|---|
| `find($id)` (cached, warm) | 100.31 ms | 0.02 ms | ~5015× |
| `findAll()` (cached, warm) | 968 ms | 718 ms | ~1.35× |
| `findAllLazy()` memory (50 K) | 114 MB (materialized) | 16.3 MB | −86% |
| `findAllLazy()` memory (500 K) | ~1.1 GB (materialized) | 115.8 MB | −90% |

Compiled-hydrator parity is verified: generated vs reflection output is
byte-identical (sha256 `2b0d0bea…`).

### Deferred (documented, not shipped)

- LRU eviction (`cache_max_bytes` is configured but not yet enforced).
- Ghost objects and SAX streaming (`LazyCollection` alone meets the memory gate).

## [1.4.9] - 2025-09-13

### Added

- Split query cache (payload + index).
- Stat-first staleness check (cheap `stat()` before the SHA-256 fingerprint).
- Lazy DOM loading (the DOM is parsed only when an XPath fallback or a write needs it).
- Cache-first reads.
- CLI commands: `build-cache`, `flush-cache`, `warm-cache`.
- Drop-in `deploy/opcache.ini`.

## [1.4.8] - 2025-09-13

### Changed

- Improved demo profilers: warm/cold info and browser vs. server-side rendering times.

## [1.4.7] - 2025-09-12

### Added

- Automated staleness detection via a SHA fingerprint — prevents serving a stale
  cache when `data.xml` is modified outside DOM-ORM.

## [1.4.6] - 2025-09-12

### Changed

- Improved demos, blog article ordering, and highlight.js behavior after XML reloading.
- Dependency bumps (dependabot).

## [1.4.5] - 2025-07-13

### Changed

- Updated composer dependencies (including demos).
- Improved the filesystem demo.

## [1.4.4] - 2025-05-08

### Changed

- House-keeping only; no code changes.

## [1.4.3] - 2025-05-08

### Added

- Demo performance improvements: static HTML cache, APCu XSLT caching (virtual
  filesystem demo), and Twig file-caching (blog demo).

### Fixed

- Hash maps: recursively add groups and group items.

## [1.4.2] - 2025-05-06

### Changed

- Allow polymorphic `ORM\Group` entities via `instanceof` instead of a strict class check.

## [1.4.1] - 2025-05-01

### Added

- `reset($bucket)` method on the in-memory Flysystem adapter to clear buckets after saving.

### Changed

- Improved test suite and git hooks.

## [1.4.0] - 2025-04-25

### Added

- PHP-native types `int`, `float`, `bool`, and `array` (with tests for the new and
  nullable types).
- `demos/` folder with a first usage example and auto-deploy.
- Documentation.

### Changed

- Improved tests (fixed deprecation warnings, autoloading fixtures in bootstrap).

## [1.3.3] - 2025-04-18

### Changed

- Improved scoped persistence.
- Added documentation and improved examples.
- Improved tests.

## [1.3.2] - 2025-04-18

### Added

- Built-in VCS versioning with `git` and `hg`.
- More documentation.

## [1.3.1] - 2025-04-15

### Added

- Performance profiling.
- Query cache with B-Tree indexes. At 100 K entities: `find()` by id ~2419× and
  `findOneBy()` ~14781× faster than XPath; batch writes ~18× faster than one-by-one.

## [1.3.0] - 2025-04-15

### Added

- Unit, integration, and benchmark test suites.

### Changed

- Refactored all PHP files to a modern coding style; improved runtime performance.
- Widened dependency constraints: installable on PHP 8.3 / 8.4 / 8.5 and
  Symfony 5.4 – 8.0.
- Improved git hooks.

### Fixed

- Bugs identified and fixed.

## [1.2.2] - 2024-09-15

### Changed

- Dependency bump (`symplify/easy-coding-standard`).

## [1.2.1] - 2024-09-15

### Fixed

- Create the data file if it does not exist.

## [1.2.0] - 2024-06-23

### Added

- `EntityRepository` class for ease of use.
- `remove()` method on `EntityRepository`.
- Examples in the README.

## [1.2] - 2024-06-23

### Added

- Decoding XML back to an array and denormalizing the array back to an entity
  instance now works.

## [1.1] - 2024-06-17

### Changed

- Corrected and simplified `README.md`.

## [1.0] - 2024-03-16

### Added

- Initial release.
