---
title: What's New in 6.2
description: Detailed overview of what's new in UserFrosting 6.2
---

## New features and improvements

The 6.2 release improves... // TODO

See the [6.2 changelog](https://github.com/userfrosting/monorepo/blob/6.2/CHANGELOG.md) for the complete release notes. The points below focus on changes to check in an existing application.

> [!WARNING]
> As of UserFrosting 6.2, **Webpack Encore** support is **removed**. Upgrade to Vite if you are still using Webpack Encore for asset management.

### Dependency updates

#### PHP Version support

UserFrosting 6.2 now requires PHP 8.4 or higher (dropping 8.3), and officially supports PHP 8.6. Ensure that your development, CI, and production environments are running a compatible PHP version before upgrading.

#### Symfony Console 8.2

UserFrosting now requires Symfony Console 8.2, which brings various improvements and deprecations. Ensure that your application and any custom commands are compatible with this version.



## Database changes

// TODO

## Before you upgrade

> [!IMPORTANT]
> Back up your application, database, and uploaded files. Test the upgrade in a development environment first.

Continue with the [upgrade guide](/upgrading/61-to-62/guide) for the recommended sequence.
