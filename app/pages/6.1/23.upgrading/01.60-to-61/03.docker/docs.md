---
title: Docker Upgrade Guide
description: Detailed instructions for upgrading Docker configuration in UserFrosting 6.1
---

The 6.1 Skeleton reorganizes Docker into separate development and production Compose configurations. If you use Docker, compare your current files with the [6.1 Skeleton Docker README](https://github.com/userfrosting/monorepo/blob/6.1/packages/skeleton/docker/README.md) and merge your local changes; do not copy example environment files over files containing your existing secrets.

## What changed

- A new project-root environment file (`.env`) can be used to customize Docker containers for both development and production. This includes `COMPOSE_PROJECT_NAME`, which can be used to set the container prefix. Templates (`docker/.env.example` and `app/.env.docker.production` for production) are provided to help you get started.
- `compose.yaml` includes the development Compose configuration. Production uses a separate `compose.production.yaml`.
- The service definitions are split into files in `docker/compose.development.*.yaml` and `docker/compose.production.*.yaml`, making it easier to customize each environment independently.
- Development containers run with host-mapped IDs. The PHP app uses `www-data` and the Vite frontend uses `node`; `DOCKER_UID` and `DOCKER_GID` let files in bind mounts and the shared dependencies volume remain accessible to your host account.
- Compose profiles can enable optional database, test-database, and cache services. The development stack also includes Mailpit.
- The production configuration is separate from development and builds frontend assets into the image. Keep the two environments' configuration and secrets distinct.

> [!WARNING]
> Database volume names have changed in 6.1. To keep data in existing MySQL volumes from 6.0, dump the data from the old volumes and import it into the new 6.1 volume.

## Update the development configuration

Docker Compose v2.20 or newer is required. Back up your current project-root `.env`, `app/.env`, and database before changing the Compose files.

First, update your Docker Compose and configuration files to the new 6.1 versions:

1. Update the root Compose file to the 6.1 `compose.yaml` (renamed form `compose.yml`).
2. Ensure that `compose.development.yaml` and `compose.production.yaml` are present in the project root.
3. Copy the new `.dockerignore` file to the project root.
4. Replace the existing `docker/` directory with the one from the Skeleton.
5. Copy `app/.env.docker.production` and `app/.env.docker` from the Skeleton to your project.

For a new development checkout, initialize the two environment files as follows. For an existing checkout, keep the current files and merge in the new 6.1 variables instead.

```bash
cp docker/.env.example .env
cp app/.env.docker app/.env
```

In the project-root `.env`, confirm the development mode and set the host IDs:

```txt
DOCKER_MODE=development
COMPOSE_FILE=compose.${DOCKER_MODE}.yaml
DOCKER_UID=1000
DOCKER_GID=1000
```

Get the numeric IDs for the account that owns the checkout with:

```bash
id -u
id -g
```

Before starting containers, check that the checkout and writable runtime directories are owned by the expected account. If necessary, correct their ownership; do not work around permission errors by running the application containers as root.

Once you have merged the 6.1 Compose and Docker files, validate the selected configuration and rebuild:

```bash
docker compose config
docker compose up -d --build
```

Retain your database volumes during this process. Do not use `docker compose down --volumes` as an upgrade step: it deletes persisted database and frontend dependency data.

## Using the new Docker setup and production configuration

See the updated [Docker Installation Guide](/installation/environment/docker), the new [Going Live with Docker](/going-live) chapter, and the [Skeleton Docker README](https://github.com/userfrosting/monorepo/blob/6.1/packages/skeleton/docker/README.md) for details on the new Docker setup and production configuration.
