---
title: What's New in 6.1
description: Detailed overview of what's new in UserFrosting 6.1
---

## New features and improvements

The 6.1 release improves activity recording, account management, security, and Docker support. Most application code can remain in place, but the minimum PHP version, database schema, and some configuration and command-line interfaces change.

See the [6.1 changelog](https://github.com/userfrosting/monorepo/blob/6.1/CHANGELOG.md) for the complete release notes. The points below focus on changes to check in an existing application.

> [!WARNING]
> As of UserFrosting 6.1, **Webpack Encore** support is **deprecated** and will be removed in UserFrosting 6.2. Upgrade to Vite as soon as possible.

### Activity recording improvements

The new activity recorder provides richer, typed activity records and contextual histories for users, groups, roles, and permissions. All actions taken by a user are now recorded with proper context and metadata. This ensures better traceability and auditing of user actions, as all relevant information is captured and stored consistently.

To achieve this, activities now include a **context** and a **subject**. The subject is the model the action was performed on, while the context is an optional related model. The user remains the person who performed the activity and can now be NULL for system activities. For example, when a user comments on a post, the subject is the comment and the context is the post.

This allows for a more flexible representation of activities: they can be linked to any model in the application and displayed to users in a more meaningful and specific way (e.g., showing activities related to a specific post, comment, or user). Both subject and context are polymorphic relationships that link the activity to the relevant entities' database entries, making it easier to query and display related activities in the application.

Built-in administrative features now fully support the new activity recording system. All actions taken in the administration panel are now recorded with proper context and metadata. Actions taken by a user are still displayed on the user details page. The role and group details pages also have a new activity panel showing activities related to the respective role or group, performed by all users. More activities are recorded where relevant and with greater detail, including account activation and detailed changes to user, role, and group records.

### Account management improvements

Group association is now separated from the user record and managed through a dedicated form in the administration panel. This allows for more flexible group management and sets the stage for future enhancements to group-related features.

Groups and roles are now soft-deletable, meaning they can be marked as deleted without being permanently removed from the database. Users were already soft-deleted by default; now all soft-deleted models automatically anonymize key data to protect user privacy and allow identifiers to be reused. This means a new user can reuse the username or email of a previously deleted user. The same applies to a group or role's name and slug.

> [!NOTE]
> The ability to manage (i.e., permanently delete) soft-deleted groups, roles, and users is planned for a future release.

### Security, configuration, and commands

- **CSRF:** Tokens are now signed double-submit cookies rather than session-backed tokens. This improves security and mitigates certain race conditions in which a CSRF token could be wrongly denied. A new environment variable, `CSRF_SECRET`, is required for this feature. The `php bakery setup:csrf-secret` command initializes it and is included in `bake`, so the secret can be generated automatically. See [CSRF protection](/background/security/csrf-protection).
- **CAPTCHA:** Registration CAPTCHA now uses the cache service instead of the session. This avoids a race condition in which the CAPTCHA could fail due to session inconsistencies. The CAPTCHA is also **disabled by default**. If your application requires it, explicitly enable `site.registration.captcha` in its configuration. Note that this change doesn't necessarily weaken security, as other mechanisms still protect against automated registrations. However, CAPTCHA can be an accessibility barrier for some users, so consider this when enabling it.
- **Locale dictionaries:** YAML and JSON files are supported. PHP-array dictionaries continue to load as a deprecated compatibility option, so conversion can be planned separately from the upgrade.
- **Database setup:** `setup:db` now selects a named connection. Update scripts using `--db-driver` to use `--db-connection`.
- **Cleanup commands:** `clean:database` prunes expired records from prunable models (e.g., throttle models and expired verification tokens). The `clear-cache` command has been renamed to `clean:cache`; `clear-cache` remains as a deprecated alias. Update scripts and deployment tasks to use the current commands. See the [Bakery command reference](/cli/commands).

The release also improves registration throttling with IP- and email-based limits, supports excluding a record when checking unique identifiers, adds typed accessors to the application test case, and fixes case-only group or role name changes on case-sensitive databases. Many environment variables have been added or changed to support these features and new Docker features, such as `CACHE_DRIVER` and `MEMCACHED_HOST`, as well as the new CSRF and CAPTCHA mechanisms.

Finally, 6.1 removes the `AlertStream`, `CacheAlertStream`, and `SessionAlertStream` classes. If custom code imports or configures one of these classes, update that integration rather than relying on its deprecated 6.0 compatibility path.

### Docker

Docker configuration has been completely revamped for this release. The biggest change is a **new production-ready configuration**. It separates development and production environments, providing optimized settings and security measures for each.

A new project-root environment file (`.env`) can be used to customize Docker containers for both development and production. This includes `COMPOSE_PROJECT_NAME`, which can be used to set the container prefix, allowing multiple projects to coexist on the same host. The PHP version can also be customized, with PHP 8.5 as the default. A template (`docker/.env.example`) is provided to help you get started.

The development environment supports host UID/GID mapping, ensuring correct file permissions for mounted volumes. Compose profiles can be used to selectively start services as needed, including new optional services introduced in this release: `mariadb`, `postgres`, `redis`, and `memcached`. PHPUnit tests can now be run within the Docker environment against a real database, separate from the development database, using the appropriate service profile.

Check out the [Docker upgrade instructions](/upgrading/60-to-61/docker) for detailed guidance on updating your Docker setup. If you're new to Docker, these instructions will help you get started with the new configuration. Docker is now the recommended method for running UserFrosting in both development and production environments.

## Requirements and dependencies

The minimum PHP version is now **8.3** (up from 8.1). Update the PHP runtime used by development, CI, and production before resolving the new Composer dependencies.

> [!NOTE]
> **PHP 8.5 is recommended**. The next minor version of UserFrosting may raise the minimum PHP requirement further. PHP 8.6 is not yet fully supported.

In this release, UserFrosting also updates its PHPStan development dependencies from 1.x to 2.x. Review your own `require-dev` constraints and analysis configuration if you use PHPStan.

## Database changes

UserFrosting 6.1 adds a new activity schema and soft-delete support for groups and roles. The activity migration adds nullable polymorphic `subject` and `context` references, JSON `metadata` and `properties`, and allows activities without a user actor. Existing activity rows are retained.

The group and role migrations add `deleted_at`. Another migration anonymizes users, groups, and roles that were already soft-deleted: their unique identifiers and personal fields are replaced so those identifiers can be reused, while the database records remain for audit history.

> [!WARNING]
> This anonymization **cannot be undone by rolling back the migration**. Back up the database first and check whether your application depends on the original identifiers of deleted records.
>
> When rolling back the activity schema, note that activity records without a user actor cannot be represented by the old schema and are deleted by the migration's `down()` method. Do not treat rollback as a lossless way to reverse the upgrade.

## Before you upgrade

> [!IMPORTANT]
> Back up your application, database, and uploaded files. Test the upgrade in a development environment first. In particular, review the irreversible anonymization of existing soft-deleted records before running the migrations.

Continue with the [upgrade guide](/upgrading/60-to-61/guide) for the recommended sequence.
