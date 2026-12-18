# Landingi Toggle Bundle

[![CI](https://github.com/landingi/toggle-bundle/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/landingi/toggle-bundle/actions/workflows/ci.yml)

Check whether an account has a feature flag. The bundle combines the account's
features (or its agency's features) with the features from its own package.

## Upgrading to v2

v2 requires PHP `^8.5` and Predis `^3.8`. Choose a compatible Symfony and
Doctrine DBAL combination.

| Symfony | Doctrine DBAL |
| --- | --- |
| 5.4, 6.4, 7.4 | `^3.10` or `^4.6` |
| 8.2 | `^4.6` |

Symfony HTTP Foundation 8.2 conflicts with DBAL versions below 4.3.
Queue can stay on Symfony 5.4 and upgrade the bundle, DBAL and Predis together.
Once v2 is available, a Symfony 5.4 application can use the following command.

```sh
composer require landingi/toggle-bundle:^2.0 doctrine/dbal:^3.10 predis/predis:^3.8 --with-all-dependencies
```

Keep the existing `AccessVoter::vote()` calls. Register
`Landingi\ToggleBundle\LandingiToggleBundle` in `config/bundles.php` if it is
not already registered. Use the same Symfony line for FrameworkBundle, UID and YAML.

## Configuration

Set `dbal.connection_name` in `config/packages/landingi_toggle.yaml` to an
existing Doctrine connection, preferably a read-only one. Always set
`cache.enabled` explicitly.

### Database only

With caching disabled, `DbSource` reads from the database on every lookup.
You can remove both `ttl` and `redis_connection`. No Redis server is needed.

```yaml
landingi_toggle:
    dbal:
        connection_name: mysql
    cache:
        enabled: false
```

### Redis cache

With caching enabled, `CachingSource` reads through `RedisSource`, falls back
to `DbSource` on a miss, and caches nonempty results by account UUID.

```yaml
landingi_toggle:
    dbal:
        connection_name: mysql
    cache:
        enabled: true
        ttl: 60
        redis_connection:
            host: '%env(REDIS_HOST)%'
            schema: tcp
            port: 6379
```

After Symfony merges configuration files, an enabled cache requires a TTL in
seconds and a nonempty Redis host. Any supplied TTL must be an integer, even
when caching is disabled. The optional `schema` and `port` default to `tcp` and
`6379`. Keep the YAML key `schema`. The bundle now passes its value to Predis
as `scheme`, so check any existing TLS settings during the upgrade.

## Usage

Symfony can inject the public `AccessVoter` service into an application service.

```php
use Landingi\ToggleBundle\AccessVoter;

final class ExampleService
{
    public function __construct(private readonly AccessVoter $accessVoter)
    {
    }

    public function canExport(string $accountUuid): bool
    {
        return $this->accessVoter->vote($accountUuid, 'EXPORT');
    }
}
```

## Development

Build the PHP 8.5 CLI image and open a shell with the repository mounted at `/app`.

```sh
docker compose build
docker compose run --rm toggle-bundle
```

Inside the container, run `make install`, then `make ci`. The tests use in-memory
SQLite and a recording Predis client. They require no external services.
The library leaves `composer.lock` untracked.

| Command | Purpose |
| --- | --- |
| `make test` | Run all PHPUnit tests |
| `make unit`, `make functional` | Run one test suite |
| `make analyse` | Run PHPStan and Easy Coding Standard |
| `make fix` | Apply coding standard fixes |
| `make validate`, `make audit` | Validate Composer metadata or check security advisories |
| `make coverage`, `make coverage-html` | Print coverage or write `build/coverage/index.html` |

GitHub Actions runs the supported combinations on pull requests and pushes to
`master`. The Symfony 8.2 job also runs the analysis and Composer checks.
