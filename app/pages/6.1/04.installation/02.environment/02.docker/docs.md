---
title: Docker
description: Use Docker Compose to run UserFrosting in a local development environment.
---

Docker is the recommended way to create a local UserFrosting development environment. It provides PHP, the web server, the database, and frontend tooling in containers, so you only need Docker and access to a **command line** on your computer.

This page covers the development environment. For production deployment, see the [Going Live chapter](/going-live). If you prefer to install the tools on your computer, follow the [native installation guide](/installation/environment/native).

## Command Line Interface

The [command line interface](/installation/requirements/essential-tools-for-php#the-command-line-cli) is required to perform most tasks in this guide. Its usage depends on your operating system:

#### macOS

If you're using macOS, the **Terminal** app is already installed on your computer. You'll find it in `/System/Applications/Utilities/Terminal`.

#### Linux

Every Linux distribution includes a command line. On Ubuntu, for example, open the Activities menu and search for "terminal" or "shell".

#### Windows

The easiest way to set up a local development environment on Windows is through *Windows Subsystem for Linux* (WSL2). This runs Linux inside Windows, so use the Ubuntu terminal for the commands in this guide.

See Microsoft's guide to [setting up a WSL development environment](https://learn.microsoft.com/en-us/windows/wsl/setup/environment). In short:

1. Open *Windows Terminal*, which can be found in the [Microsoft Store](https://apps.microsoft.com/detail/9N0DX20HK701?hl=en-us&gl=US).
2. Install a WSL2 distribution with `wsl --install`.
3. During installation, create a Unix user and password.
4. Restart Windows Terminal and open an **Ubuntu** terminal.

When using WSL2, keep your project files in the Linux filesystem rather than under `/mnt/c`. See Microsoft's guide to [file storage in WSL](https://learn.microsoft.com/en-us/windows/wsl/setup/environment#file-storage).

## Install Docker

### Prerequisites

Install Docker Desktop or Docker Engine with Docker Compose **v2.20 or higher**:

- [macOS](https://docs.docker.com/desktop/install/mac-install/)
- [Windows (via WSL2)](https://docs.docker.com/desktop/install/windows-install/)
- [Linux](https://docs.docker.com/desktop/install/linux-install/)

Check that Compose is available:

```bash
docker compose version
```

### Get UserFrosting

Use Composer in a temporary container to create a project with the 6.1 Skeleton in a new `UserFrosting` directory:

```bash
docker run --rm -it -v "$(pwd):/app" composer create-project userfrosting/userfrosting UserFrosting "^6.1" --no-scripts --no-install --ignore-platform-reqs
```

> [!TIP]
> `UserFrosting` at the end of the command is the new subdirectory name. You can change it to whatever you like.

### Configure and Start the Development Environment

Change to the project directory:

```bash
cd UserFrosting
```

Create the two environment files. The root `.env` configures Docker Compose, while `app/.env` configures UserFrosting:

```bash
cp docker/.env.example .env
cp app/.env.docker app/.env
```

Set the Docker user and group IDs in the root `.env` so files created in bind mounts and the shared frontend dependency volume remain accessible to your host account:

```bash
echo "DOCKER_UID=$(id -u)"
echo "DOCKER_GID=$(id -g)"
```

Copy the two displayed lines into `.env`. If project files or runtime directories are already owned by another user, fix their ownership before starting the containers.

### Build and Start Containers, then Configure the Application

Build and start the development containers:

```bash
docker compose up -d --build
```

Install the Composer dependencies:

```bash
docker compose exec app composer update
```

Then run Bakery's setup command. It configures the application, runs migrations, and prompts you to create the initial administrator account:

```bash
docker compose exec app php bakery bake
```

Access [http://localhost:8080](http://localhost:8080) in your browser. You should see the default UserFrosting pages and be able to log in with the newly created admin account. If you see the default front page pictured below, your UserFrosting application is set up and running in the Docker environment. **Congratulations!**

![Basic front page of a UserFrosting installation](/images/front-page.png)

## Using the Docker Environment

### Start/stop containers

To stop the UserFrosting Docker containers, change to your UserFrosting directory and run:

```bash
docker compose stop
```

To start the containers again, change to your UserFrosting directory and run:

```bash
docker compose up -d
```

If you need to rebuild the containers without starting them, run:

```bash
docker compose build
```

### Running Bakery commands

Prefix all Bakery commands with `docker compose` so they run in the containers rather than on your computer. For example:

```bash
docker compose exec app php bakery list
```

### Updating frontend dependencies

The `app` and `vue-frontend` containers share a Docker-managed `node_modules` volume, separate from your host's `node_modules`. The Vue frontend waits for the dependencies to be installed by Bakery before starting Vite. On a fresh setup, `docker compose exec app php bakery bake` installs the locked dependencies as part of setup.

To install dependencies from the current lockfile, run:

```bash
docker compose exec app php bakery assets:install
```

To update dependencies and the lockfile, run:

```bash
docker compose exec app php bakery assets:update
```

After changing dependencies, restart the Vue dev server to ensure it reloads them:

```bash
docker compose restart vue-frontend
```

> [!NOTE]
> Vue Hot Module Replacement (HMR) is enabled and will automatically reload the frontend when changes are detected in the source files. You don't need to restart the Vue dev server manually when editing source files.

### Using Mailpit

Mailpit is used to capture outgoing emails from the application. You can access the Mailpit web interface at [http://localhost:8025](http://localhost:8025) to view and manage emails sent by UserFrosting.

### Running tests

To run tests in the app container with the testing environment:

```bash
docker compose exec app vendor/bin/phpunit
```

PHPUnit uses SQLite in memory by default. See [Advanced configuration](#advanced-configuration) to test against MySQL, MariaDB, or PostgreSQL.

### Advanced configuration

The default stack starts MySQL, Mailpit, the PHP app, nginx, and the Vue frontend. The optional project-root `.env` can enable additional services. Start by copying the example environment file to the project root:

```bash
cp docker/.env.example .env
```

After changing `.env`, apply the settings with `docker compose up -d`. An existing container does not receive changed environment variables until Compose recreates it. When disabling profiles, stop the old services explicitly or use `docker compose down --remove-orphans` before restarting. Avoid removing volumes unless you intend to delete data.

### Selecting the PHP version

Set `DOCKER_PHP_VERSION` in the project-root `.env` to `8.3`, `8.4`, or `8.5`. It defaults to `8.5` and applies to both development and production images. Rebuild the app image after changing the value:

```txt
DOCKER_PHP_VERSION=8.4
```

```bash
docker compose up -d --build app
```

### Docker structure

The root [`compose.yaml`](../compose.yaml) defines the core services and includes the individual service files in the `docker/` directory:

| Service                                    | Purpose                                      | Default           |
| ------------------------------------------ | -------------------------------------------- | ----------------- |
| `app`                                      | PHP application and Bakery commands          | Started           |
| `nginx`                                    | Web server for the application               | Started           |
| `vue-frontend`                             | Vite development server                      | Started           |
| `mysql`                                    | Application database                         | Started           |
| `mailpit`                                  | Captures outgoing email                      | Started           |
| `mariadb`, `pgsql`                         | Alternative application databases            | Optional profiles |
| `mysql-test`, `mariadb-test`, `pgsql-test` | Isolated, ephemeral test databases           | Optional profiles |
| `memcached`, `redis`                       | Cache services for development and debugging | Optional profiles |

### Container Names

`COMPOSE_PROJECT_NAME` can be set to customize the names of containers, images, networks, and volumes.

### Service Profiles

Set `COMPOSE_PROFILES` to a comma-separated list of the following profiles:

- `mariadb`
- `pgsql`
- `mysql-test`
- `mariadb-test`
- `pgsql-test`
- `memcached`
- `redis`

Multiple profiles can be enabled together. Profiles start services; they do **not** change the app's database or cache configuration. The appropriate variable in the `.env` file must be set to select which service the app uses as defined below.

### Application databases

MySQL is always started, even if another provider is selected. To use MariaDB or PostgreSQL instead, enable its profile and select it for the app. For example, set these values in the root `.env`:

```txt
COMPOSE_PROFILES=pgsql
DOCKER_DB_CONNECTION=pgsql
```

For MariaDB use `mariadb` in both settings. Set `DOCKER_DB_CONNECTION=mysql` (or delete the variable) to return to the default. More than one provider may be running at the same time.

MySQL, MariaDB, and PostgreSQL use separate persistent volumes. Run `docker compose exec app php bakery bake` when setting up a new application database.

`DOCKER_DB_NAME`, `DOCKER_DB_USER`, and `DOCKER_DB_PASSWORD` configure the app database and are shared by all three providers. `DOCKER_DB_ROOT_PASSWORD` sets the MySQL and MariaDB administrator password. Default values will be used if these variables are not set. The database images apply these initialization settings only to an empty data directory. Changing credentials or database names in `.env` does not update an existing volume; update the database itself or deliberately provision a new volume after backing up its data.

The database ports are exposed on the host machine, allowing external connections if needed. These can be customized in the `.env` file. Check `docker/.env.example` for the default ports.

### Provider-backed test databases

By default, PHPUnit's tests use in-memory SQLite and require no specific service to run. For a server-backed test (e.g., MySQL, MariaDB, or PostgreSQL), enable the matching test profile and select the provider separately.

For example, to run tests with MySQL:

```txt
COMPOSE_PROFILES=mysql-test
DOCKER_DB_TEST_CONNECTION=mysql
```

For MariaDB:

```txt
COMPOSE_PROFILES=mariadb-test
DOCKER_DB_TEST_CONNECTION=mariadb
```

For PostgreSQL:

```txt
COMPOSE_PROFILES=pgsql-test
DOCKER_DB_TEST_CONNECTION=pgsql
```

> [!NOTE]
> The application and test database providers may differ.

As with the application database, the test database credentials can be customized with the optional `DOCKER_DB_TEST_NAME`, `DOCKER_DB_TEST_USER`, and `DOCKER_DB_TEST_PASSWORD` variables.

> [!WARNING]
> Server-backed tests may reset the configured test database. Never point them at an application database, and do not run concurrent suites against the same test database. Test data is stored in memory and is lost when its container stops or is recreated. These services are for testing, not persistent application data.

### Selecting the cache provider

Memcached and Redis are optional, independent services. Enable the service profile **and** set `DOCKER_CACHE_DRIVER` to use it from the app. For example:

```txt
COMPOSE_PROFILES=memcached
DOCKER_CACHE_DRIVER=memcached
```

Or:

```txt
COMPOSE_PROFILES=redis
DOCKER_CACHE_DRIVER=redis
```

Both cache services may be started for debugging without selecting either as the cache driver. If available, PHPUnit will use them. These tests write to and flush Memcached and Redis, which may affect existing cache data.

The app connects to `memcached` or `redis` over the backend network automatically. Redis also publishes port `6379` on the host; Memcached has no host port. Cache data is not intended as durable storage and may be lost when the container stops. The testing configuration uses the array cache regardless of the application cache driver.

### Reset the database and containers

To remove the containers while keeping the database and frontend dependency volumes, run:

```bash
docker compose down --remove-orphans
```

To also delete the persisted database and frontend dependency volumes and start with a clean slate, add `--volumes`:

```bash
docker compose down --remove-orphans --volumes
```

> [!WARNING]
> This permanently removes the Compose project's application database volumes and frontend dependency volume. Test database data is ephemeral and disappears when its container stops. Volumes from other projects and the legacy MySQL volume may remain. Source files and sprinkles are not deleted.

## Production Environment

This setup is for local development, not production deployment. For production-specific configuration and deployment steps, see the [Going Live chapter](/going-live).
