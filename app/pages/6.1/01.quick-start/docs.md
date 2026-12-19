---
title: Quick Start Guide
description: Get UserFrosting running locally with Docker or a native development environment.
---

UserFrosting is a free, open-source starting point for building user-centered web applications with PHP and Vue.js. It comes with a modern interface, user accounts, and an administration system, ready to use.

This quick start guide is aimed at experienced developers who already have a development environment set up. If that's not your case, head over to the [First Chapter](/background) to start your journey. Otherwise, choose the [Docker installation](#docker-installation) or the [native installation](#native-installation) method, depending on your setup.

> [!IMPORTANT]
> This is the documentation for **UserFrosting 6**. If you are looking for documentation for _UserFrosting 5_, [click here](https://learn.userfrosting.com/5.1/).

## Docker Installation

Install [Docker Desktop or Docker Compose v2.20 or later](https://docs.docker.com/compose/install/).

Use Composer in a temporary container to create a new `UserFrosting` project:

```bash
docker run --rm -it -v "$(pwd):/app" composer create-project userfrosting/userfrosting UserFrosting "^6.1" --no-scripts --no-install --ignore-platform-reqs
```

Change to the project directory and copy the Docker and application environment files:

```bash
cd UserFrosting
cp docker/.env.example .env
cp app/.env.docker app/.env
```

Set the host user and group IDs in the project-root `.env` so files created by the containers remain accessible on your computer:

```bash
echo "DOCKER_UID=$(id -u)"
echo "DOCKER_GID=$(id -g)"
```

Copy the two displayed lines into `.env`, then build and start the containers:

```bash
docker compose up -d --build
docker compose exec app composer update
docker compose exec app php bakery bake
```

Bakery will apply database migrations and prompt you to create the administrator account. When setup finishes, open [http://localhost:8080](http://localhost:8080) to visit your site.

![Basic front page of a UserFrosting installation](/images/front-page.png)

## Native installation

If you already have the required software installed on your system, follow these steps to set up UserFrosting natively:

- PHP **8.3 or higher** (*8.5* recommended)
- [Composer 2](https://getcomposer.org/)
- [Node.js](https://nodejs.org/en/) **20.0** or higher (*26 LTS* recommended)
- [npm](https://www.npmjs.com) **9.0** or higher

Use Composer to create a new project in a `UserFrosting` folder:

```bash
composer create-project userfrosting/userfrosting UserFrosting "^6.1"
```

> [!TIP]
> During installation, you can choose **SQLite** as the database provider if you don't have a database server available.

Composer installs the dependencies and starts the setup process. If installation fails because a requirement is missing, fix the reported issue, then run `composer install` and `php bakery bake` from the project directory. For more information about `bake`, see the [Bakery CLI](/cli) chapter.

At this point, you can run the application locally using the PHP and Vite development servers. First, change to the project directory:

```bash
cd UserFrosting
```

Start the PHP and Vite development servers in separate terminals:

**Terminal 1 - PHP:**

```bash
php bakery serve
```

**Terminal 2 - Vite:**

```bash
npm run vite:dev
```

Open [http://localhost:8080](http://localhost:8080) to visit your UserFrosting site.

## What's Next

See the detailed [Docker installation guide](/installation/environment/docker) or [native installation guide](/installation/environment/native) for more configuration options, or head over to the [Sprinkles chapter](/sprinkles) to learn about UserFrosting's modular architecture.
