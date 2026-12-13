---
title: Going Live with Docker
description: Deploy a UserFrosting application to production with the Docker Compose configuration included.
---

UserFrosting includes a separate Docker Compose setup for production. It builds an optimized application image and serves compiled frontend assets; it is different from the development Docker setup, which includes the Vite development server and Mailpit.

This guide covers deploying that production stack. It assumes you have a server with Docker Engine and Docker Compose v2.20 or newer, a domain pointing to the server, and a [mail service](/going-live/mail-providers) for outgoing email.

> [!NOTE]
> Docker is the application runtime, not a hosting service: you still need a VPS (or another server you administer) and an SMTP service for outgoing email.

## What the production stack runs

The production Compose configuration starts the PHP application and web server, with MySQL and Memcached as the defaults. MariaDB or PostgreSQL can also be selected as database alternatives, as well as Redis as cache provider. The production config does not start the development frontend or Mailpit, as a real SMTP service is required for application email.

The production image build installs the frontend dependencies and compiles the assets with Vite. It also installs Composer dependencies without development packages. At runtime, the application uses the compiled assets and does not mount your source tree into the containers.

The web container publishes its HTTP port on the server's loopback interface only (port `8080` by default). Put a TLS-terminating reverse proxy in front of it; do not expose this HTTP endpoint directly to the public internet.

## Prepare the VPS

Choose a VPS sized for your application and traffic, assign it a public IP address, and point your site's DNS records to that address. The VPS must be reachable over SSH for administration. Allow inbound SSH and web traffic on ports 80 and 443 in your provider firewall and host firewall.

Install Docker Engine and the Docker Compose plugin by following [Docker's installation instructions for your VPS operating system](https://docs.docker.com/engine/install/). Verify the installed Docker Compose version is v2.20 or newer:

```bash
docker compose version
```

You do not need to install PHP, Node.js, or the application's database on the VPS; the Docker production image and Compose services provide them. However, you will install Nginx on the host as a reverse proxy in the [HTTPS section](#set-up-https-with-nginx-and-lets-encrypt) later.

Connect to the VPS over SSH and check out or upload your application's release using your normal deployment method. The remaining commands in this guide should be run from the root of that project on the VPS:

```bash
ssh deploy@example.com
cd /path/to/your/application
```

Use an account that is authorized to run Docker commands. On systems where that requires `sudo`, prefix the `docker compose` commands below with `sudo`. Membership in the `docker` group grants root-equivalent control of the host, so only grant it to trusted administrators.

## Configure the production environment

From the root of your UserFrosting project, create the project-level Docker environment file and the production application environment file:

```bash
cp docker/.env.example .env
cp app/.env.docker.production app/.env
```

In the project-root `.env`, select production mode and set unique database passwords:

```txt
DOCKER_MODE=production
DOCKER_DB_ROOT_PASSWORD=replace-with-a-unique-root-secret
DOCKER_DB_PASSWORD=replace-with-a-unique-app-secret
```

The production Compose configuration requires `DOCKER_DB_PASSWORD`; set `DOCKER_DB_ROOT_PASSWORD` as well when using the default MySQL service. Keep the `.env` files private and out of version control. Use a secret manager or generate strong, unique values rather than reusing development credentials.

Edit `app/.env` and replace the example values:

```txt
MAIL_MAILER=smtp
SMTP_HOST=smtp.example.com
SMTP_USER=your-smtp-username
SMTP_PASSWORD=replace-with-your-smtp-password-or-api-key
SMTP_PORT=587
SMTP_AUTH=true
SMTP_SECURE=tls
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="Site Administrator"

URI_PUBLIC=https://example.com
CSRF_SECRET=replace-this-with-a-long-random-secret
```

Set `URI_PUBLIC` to the public HTTPS address of your site and use your SMTP provider's actual connection settings and credentials. Replace `CSRF_SECRET` with a long, unique random secret. The Compose configuration injects the database connection and cache settings into the PHP container from the project-root `.env`; you do not need to duplicate those settings in `app/.env`.

The SMTP settings above belong in `app/.env`. Use the host, username, password or API key, port, and encryption mode provided by your SMTP service; for example, port 587 commonly uses `tls`, while port 465 commonly uses `ssl`. Set a sender address authorized by that provider. Keep these credentials private and do not commit `app/.env`. See the [mail providers guide](/going-live/mail-providers) for background on choosing a service, but verify provider-specific details against its current documentation.

The stack defaults to MySQL and Memcached. To use PostgreSQL and Redis instead, for example, set the following in the project-root `.env`:

```txt
COMPOSE_PROFILES=pgsql,redis
DOCKER_DB_CONNECTION=pgsql
DOCKER_DB_PORT=5432
DOCKER_CACHE_DRIVER=redis
```

MariaDB is selected similarly with `COMPOSE_PROFILES=mariadb` and `DOCKER_DB_CONNECTION=mariadb`. Keep the selected database and enabled profile in sync. The database services are on the private backend network and are not published as public host ports. You can set `DOCKER_HTTP_PORT` in `.env` if the default loopback port `8080` is already in use.

> [!NOTE]
> If running more than one web container on the same host, ensure each uses a unique HTTP port to avoid conflicts. You can set `DOCKER_HTTP_PORT` in the project-root `.env` to assign a different port for each instance.

## First deployment

After configuring both environment files, build and start the production services:

```bash
docker compose up -d --build
```

Apply database migrations:

```bash
docker compose exec app php bakery migrate --force
```

On a new installation, create the initial administrator account:

```bash
docker compose exec app php bakery create:admin-user
```

Use individual Bakery commands in production rather than `php bakery bake`. The production image already compiles frontend assets during its build, and the runtime container is not intended to rebuild them.

## Set up HTTPS with Nginx and Let's Encrypt

This example runs Nginx and Certbot on the VPS host, in front of the Docker web container. Make sure your domain's DNS points to the VPS and that the host firewall and any provider firewall allow inbound ports 80 and 443. Let's Encrypt must be able to reach the server on port 80 to verify the domain.

Install Nginx and Certbot. On Ubuntu, install Nginx with `apt` and Certbot using the [current Ubuntu instructions](https://ubuntu.com/server/docs/how-to/security/obtain-tls-certificates/) or [Certbot's official instructions](https://certbot.eff.org/instructions).

```bash
sudo apt update
sudo apt install nginx
sudo snap install --classic certbot
```

Create a host Nginx site configuration, for example `/etc/nginx/sites-available/example.conf`. Replace `example.com` and `www.example.com` with the domain names that have DNS records pointing to this VPS. The upstream address is the Docker web container's loopback-only port:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name example.com www.example.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Enable the site, check the configuration, and start Nginx:

```bash
sudo ln -s /etc/nginx/sites-available/example.conf /etc/nginx/sites-enabled/example.conf
sudo nginx -t
sudo systemctl enable --now nginx
```

Request a certificate for each domain you serve. Certbot's Nginx plugin will configure HTTPS; choose its HTTP-to-HTTPS redirect option when prompted:

```bash
sudo certbot --nginx -d example.com -d www.example.com
```

After Certbot updates the Nginx configuration, verify and reload it:

```bash
sudo nginx -t
sudo systemctl reload nginx
sudo certbot renew --dry-run
```

Certbot sets up automatic renewal on supported installations; the dry run checks that renewal can succeed. The host Nginx proxy handles public HTTPS and forwards traffic to Docker over HTTP on loopback. Keep the Compose port binding restricted to loopback, and leave `URI_PUBLIC` set to the site's public `https://` URL.

The existing [SSL/HTTPS guide](/going-live/vps-production-environment/ssl) is marked outdated and describes an older, non-Docker host setup. Its paths and configuration do not apply to this stack; use it only as general background and follow current Nginx and Certbot documentation for your server.

## Updates and data safety

Before deploying an update, back up the database and any persistent application files, and make sure you know how to restore them. Schedule a maintenance window if the update includes migrations that should not run while users are making changes.

One possible update sequence for a Git-based deployment is:

```bash
docker compose stop
git pull
docker compose up -d --build
docker compose exec app php bakery migrate --force
```

Use your normal release process instead of `git pull` if you deploy source another way. Rebuilding the images installs the updated dependencies and recompiles the frontend. Check the application and web server logs after migrations, then restore normal traffic through the reverse proxy.

The production stack keeps database data and application cache, logs, sessions, and storage in named Docker volumes. Recreating or rebuilding containers normally preserves these volumes. **Do not use `docker compose down --volumes` in production** unless you intentionally want to delete the project's named volumes, including its database. Back up uploaded or generated files in the application storage volume if your application uses them; a database backup alone may not include those files.

Changing database password values in `.env` does not rotate credentials in an already-initialized database volume. Update the database account itself using a planned credential-rotation procedure, and keep the application's environment settings in sync.
