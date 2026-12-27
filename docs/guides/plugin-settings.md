# Plugin settings

A plugin usually has one row of configuration: a title, a description, a flag or two.
DOM-ORM stores that as a single entity with typed `#[Fragment]` fields — no table,
no migration, and the values round-trip exactly as typed, including UTF-8 and
markup-looking text.

This page is backed by a runnable example:
[`examples/plugin-settings-example.php`](https://github.com/vardumper/dom-orm/blob/main/examples/plugin-settings-example.php),
verified end-to-end in CI.

## The entity

```php
#[ORM\Item(entityType: 'settings')]
class Settings extends AbstractEntity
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
```

The normalizer calls `get{Property}()` for each fragment, so the getter name
matters: a `bool $enabled` fragment needs `getEnabled()`, not `isEnabled()`.

## Saving

Give the settings row a stable ID (`settings-main`) and persist it through a
service using `EntityManagerTrait`. Re-saving with the same ID upserts — it
replaces the existing node instead of adding a duplicate.

```php
class SettingsService
{
    use EntityManagerTrait;

    public function saveSettings(string $title, string $description, bool $enabled): void
    {
        $this->persist(new Settings($title, $description, $enabled, 'settings-main'));
    }
}
```

## Reading back

```php
$settings = (new EntityRepository(Settings::class))->find('settings-main');

echo $settings->getTitle() . ' | ' . $settings->getDescription()
    . ' | enabled=' . ($settings->getEnabled() ? 'yes' : 'no') . "\n";
```

Output:

```text
My Plugin | Ümläut <b>bold</b> ]]> and "quotes" | enabled=yes
```

Text is stored as CDATA, so `]]>` inside a value is split safely across
adjacent CDATA sections and comes back byte-for-byte. The bool is stored as
`1` / `` and denormalized back to a real `bool`.

## Try it

```bash
php examples/plugin-settings-example.php
```

The script runs in a temporary directory and cleans up after itself.
