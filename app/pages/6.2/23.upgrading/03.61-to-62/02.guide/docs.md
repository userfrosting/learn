---
title: Upgrade Guide
description: Update guide for UserFrosting 6.1 to 6.2.
---

This guide covers a typical application upgrade from 6.1 to 6.2. First review [what changed](/upgrading/61-to-62/changes) and then follow the steps below.

## Prepare and back up

1. Upgrade to the latest 6.1 release and create a branch for the upgrade.
2. Back up the database, application files, uploaded files, and environment configuration. Test the backup by restoring it in a non-production environment.
3. Inventory custom sprinkles, Composer and npm dependencies, deployment scripts, and Docker changes. Compare customized Skeleton files with their 6.2 versions instead of replacing them blindly.
4. Ensure that PHP is at least 8.4 in development, CI, and every runtime environment. UserFrosting 6.2 supports PHP 8.4, 8.5, and 8.6.

## Update project files and dependencies

Update `composer.json` requirements to match the [6.2 Skeleton manifest](https://github.com/userfrosting/monorepo/blob/6.2/packages/skeleton/composer.json). Review the Skeleton's `require-dev` updates too, especially the PHPStan 2.x packages. The runtime requirements include:

```diff
- "php": "^8.3",
+ "php": "^8.4",

...

- "userfrosting/framework": "^6.1",
- "userfrosting/sprinkle-core": "^6.1",
- "userfrosting/sprinkle-account": "^6.1",
- "userfrosting/sprinkle-admin": "^6.1"
+ "userfrosting/framework": "^6.2",
+ "userfrosting/sprinkle-core": "^6.2",
+ "userfrosting/sprinkle-account": "^6.2",
+ "userfrosting/sprinkle-admin": "^6.2"

...

// TODO : Review dependencies
```

// TODO : Remove this advisory policy : 
Add the following Composer advisory policy from the 6.2 Skeleton under the top-level `config` key. If your `composer.json` already has a `config` key, merge its `policy` entry into it instead of adding a duplicate. These three advisory ignores are temporary while UserFrosting remains on Illuminate 10. They'll be removed once Illuminate can be upgraded in the next release.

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

Update the UserFrosting frontend packages in `package.json` to the constraints in the [6.2 Skeleton manifest](https://github.com/userfrosting/monorepo/blob/6.2/packages/skeleton/package.json). Set the account, admin, core, and Pink-Cupcake package constraints to `^6.2`:
```diff
- "@userfrosting/sprinkle-account": "^6.1",
- "@userfrosting/sprinkle-admin": "^6.1",
- "@userfrosting/sprinkle-core": "^6.1",
- "@userfrosting/theme-pink-cupcake": "^6.1",
+ "@userfrosting/sprinkle-account": "^6.2",
+ "@userfrosting/sprinkle-admin": "^6.2",
+ "@userfrosting/sprinkle-core": "^6.2",
+ "@userfrosting/theme-pink-cupcake": "^6.2",

...

// TODO : Review dependencies
```

Refresh the lockfile and build:

```bash
npm install
npm run vite:build
```

Review these changed Skeleton files against your project and reapply any application-specific customizations:

- // TODO

## Update application configuration and custom code

- // TODO 

### Bakery Commands

If you're using custom Bakery commands in your project, review them and ensure they are compatible with Symfony Console 8.2. The previous version of UserFrosting shipped with an older version of Symfony Console (6.4), so some command definitions or usages may need to be updated.

UserFrosting 6.2 now accepts command definitions compatible with Symfony Console 8.2 syntaxt, including the new `#[AsCommand]` attribute and method classes : https://symfony.com/doc/current/console.html#creating-a-command. Command are not required anymore to extend the base `Command` class, and can be callable objects. However it is still possible to extend the base `Command` class if desired.

Services can now be safely injected into class constructors, like any other classes. The `#[Inject]` attribute is not required anymore for constructor injection.

Classes not extending the base `Command` class should return the Symfony command status constants directly (such as `Command::SUCCESS` and `Command::FAILURE`), rather than `self::SUCCESS` or `self::FAILURE`.

The `WithSymfonyStyle` trait has been removed. Inject the `SymfonyStyle` class directly in the invocation method for input/output interactions within your commands. Inject `InputInterface` or `OutputInterface` only when the command needs their lower-level APIs.

Example of the new Symfony Console 8.2 compatible command definition:
```php
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'hello:user',
    description: 'Greet a user.',
)]
final class HelloUserCommand
{
    // Injected services
    public function __construct(
        private GreetingService $greetingService,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'The user name')]
        string $name = 'World',
    ): int {
        $io->success($this->greetingService->greet($name));

        return Command::SUCCESS;
    }
}
```

To summarize:
| Symfony Console 6.4 style                  | Symfony Console 8.2 style                              |
|--------------------------------------------|--------------------------------------------------------|
| `setName()` / `setDescription()`           | `#[AsCommand(name: ..., description: ...)]`            |
| `addOption()` / `addArgument()`            | `#[Option]` / `#[Argument]` on `__invoke()` parameters |
| `execute(InputInterface, OutputInterface)` | `__invoke()`                                           |
| `$this->io` or a SymfonyStyle trait        | An injected `SymfonyStyle $io` parameter               |
| Property injection                         | Constructor injection                                  |
| `self::SUCCESS` on a non-`Command` class   | `Command::SUCCESS`                                     |


## Run migrations and verify

After updating dependencies and configuration, run the database migrations and checks :

```bash
php bakery bake
```
