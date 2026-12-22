---
title: Upgrade Guide
description: Update guide for UserFrosting 6.1
---

This guide covers a typical application upgrade from 6.0 to 6.1. First review [what changed](/upgrading/60-to-61/changes), especially the database migration effects. If the application runs in Docker, also follow the [Docker-specific steps](/upgrading/60-to-61/docker).

## 1. Prepare and back up

1. Upgrade to the latest 6.0 release and create a branch for the upgrade.
2. Back up the database, application files, uploaded files, and environment configuration. Test the backup by restoring it in a non-production environment.
3. Inventory custom sprinkles, Composer and npm dependencies, deployment scripts, and Docker changes. Compare customized Skeleton files with their 6.1 versions instead of replacing them blindly.
4. Ensure that PHP is at least 8.3 in development, CI, and every runtime environment. UserFrosting 6.1 supports PHP 8.3, 8.4, and 8.5.

## 2. Update project files and dependencies

Update `composer.json` requirements to match the [6.1 Skeleton manifest](https://github.com/userfrosting/monorepo/blob/6.1/packages/skeleton/composer.json). Review the Skeleton's `require-dev` updates too, especially the PHPStan 2.x packages. The runtime requirements include:

```diff
- "php": "^8.1",
+ "php": "^8.3",

...

- "userfrosting/framework": "^6.0",
- "userfrosting/sprinkle-core": "^6.0",
- "userfrosting/sprinkle-account": "^6.0",
- "userfrosting/sprinkle-admin": "^6.0"
+ "userfrosting/framework": "^6.1",
+ "userfrosting/sprinkle-core": "^6.1",
+ "userfrosting/sprinkle-account": "^6.1",
+ "userfrosting/sprinkle-admin": "^6.1"

...

- "phpstan/phpstan": "^1.1",
- "phpstan/phpstan-deprecation-rules": "^1.0",
- "phpstan/phpstan-mockery": "^1.0",
- "phpstan/phpstan-phpunit": "^1.0",
- "phpstan/phpstan-strict-rules": "^1.0",
+ "phpstan/phpstan": "^2.2",
+ "phpstan/phpstan-deprecation-rules": "^2.0",
+ "phpstan/phpstan-mockery": "^2.0",
+ "phpstan/phpstan-phpunit": "^2.0",
+ "phpstan/phpstan-strict-rules": "^2.0",
```

Add the following Composer advisory policy from the 6.1 Skeleton under the top-level `config` key. If your `composer.json` already has a `config` key, merge its `policy` entry into it instead of adding a duplicate. These three advisory ignores are temporary while UserFrosting remains on Illuminate 10. They'll be removed once Illuminate can be upgraded in the next release.

```json
"config": {
    "policy": {
        "advisories": {
            "ignore-id": {
                "PKSA-4m8w-st5d-6d84": "Temporarily ignored while UserFrosting remains on Illuminate 10; revisit when Illuminate can be upgraded.",
                "PKSA-f7y1-63y2-26n7": "Temporarily ignored while UserFrosting remains on Illuminate 10; revisit when Illuminate can be upgraded.",
                "PKSA-csyb-yc4p-mnbs": "Temporarily ignored while UserFrosting remains on Illuminate 10; revisit when Illuminate can be upgraded."
            }
        }
    }
}
```

Then resolve the updated Composer dependencies:

```bash
composer update
```

Update the UserFrosting frontend packages in `package.json` to the constraints in the [6.1 Skeleton manifest](https://github.com/userfrosting/monorepo/blob/6.1/packages/skeleton/package.json). Set the account, admin, core, and Pink-Cupcake package constraints to `^6.1`:
```diff
- "@userfrosting/sprinkle-account": "^6.0",
- "@userfrosting/sprinkle-admin": "^6.0",
- "@userfrosting/sprinkle-core": "^6.0",
- "@userfrosting/theme-pink-cupcake": "^6.0",
+ "@userfrosting/sprinkle-account": "^6.1",
+ "@userfrosting/sprinkle-admin": "^6.1",
+ "@userfrosting/sprinkle-core": "^6.1",
+ "@userfrosting/theme-pink-cupcake": "^6.1",

...

- "vite": "^8.0.16",
+ "vite": "^8.3.4",
```

Refresh the lockfile and build:

```bash
npm install
npm run vite:build
```

Review these changed Skeleton files against your project and reapply any application-specific customizations:

- `.gitignore`, `.vscode/settings.json`, `.vscode/tasks.json`, and `public/index.php`
- `app/.env.example`, `app/.env.docker`, and the new `app/.env.docker.production`
- `app/tests/Bakery/HelloCommandTest.php`
- `.github/workflows/Frontend.yml`, `.github/workflows/PHPStan.yml`, and `.github/workflows/PHPUnit.yml`
- `compose.yaml`, `compose.development.yaml`, `compose.production.yaml`, the `docker/` directory, and the new `.dockerignore`

The Skeleton's English and French locale messages moved from PHP arrays to YAML. PHP-array dictionaries still work but are deprecated; migrate your own locale files when convenient rather than treating conversion as a prerequisite for this upgrade.

## 3. Update application configuration and custom code

- Configure a stable `CSRF_SECRET` environment variable in each environment. Use `php bakery setup:csrf-secret` to initialize it securely.
- If registration CAPTCHA is part of your application, enable `site.registration.captcha` explicitly.
- Replace uses of `clear-cache` in scripts with `clean:cache`; the old command remains a deprecated alias.
- Review custom code that creates activity records. Check out the [updated activity documentation](/users/activities) for the new APIs.
- Search custom code for imports or configuration of `AlertStream`, `CacheAlertStream`, or `SessionAlertStream`. These framework classes were removed in 6.1, so the 6.0 deprecated compatibility path no longer applies.

## 4. Run migrations and verify

After updating dependencies and configuration, run the database migrations :

```bash
php bakery migrate
```

The migrations add activity subject, context, and metadata fields; allow activities without a user actor; add soft-delete columns to groups and roles; and anonymize records that were already soft-deleted. Back up the database immediately before running them. In particular, do not expect a rollback to restore the original identifiers: the anonymization migration does not restore them, and rolling back the activity schema deletes activity rows with no user actor.

Then clear the application cache and run your project's checks:

```bash
php bakery bake
```

Check registration, login and CSRF flows, user/group/role administration, activity histories, and any custom scheduled cleanup tasks. Update CI and deployment PHP versions before releasing.

> [!IMPORTANT]
> Deploy first to a staging environment restored from a recent backup. Promote the tested release only after confirming the migrations and application-specific workflows; do not make the first upgrade attempt on production.
