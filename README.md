# clogd/extended

> This repository is a read-only split of [clogd/clogd-php](https://github.com/clogd/clogd-php).
> Please open issues and pull requests there.

The extended profiles of [CLOGD (Compact Log Directives)](https://github.com/clogd/clogd-spec) for
PHP, on top of [`clogd/core`](https://github.com/clogd/clogd-php-core):

- **Fields:** field blocks such as `{status>=500}`;
- **Patterns:** pattern items such as `~"^Deprecated"`;
- **Spans:** span blocks such as `[request{user=5}]`.

```bash
composer require clogd/extended
```

```php
use Clogd\Config;
use Clogd\Extended\Profiles;

$config = Config::builder()
    ->extensions(Profiles::all())
    ->build();
$filter = $config->filter('stderr');
```

## License

MIT
