---
title: 6.0.x to 6.1.x
description: Complete upgrade guide for migrating from UserFrosting 6.0 to 6.1
---

# UserFrosting 6.0 to 6.1

UserFrosting 6.1 is a minor release with new activity recording, account-management improvements, and a redesigned Docker setup. It also raises the minimum supported PHP version from 8.1 to 8.3, so check your PHP runtime before updating dependencies.

This upgrade guide is organized into three steps:

- Review [what changed in 6.1](/23.upgrading/01.60-to-61/01.changes), including the database migration effects.
- Follow the general [upgrade procedure](/23.upgrading/01.60-to-61/02.guide).
- If you use Docker, apply the separate [Docker configuration changes](/23.upgrading/01.60-to-61/03.docker).

Before starting, update to the latest 6.0 release, back up your application and database, and test the upgrade in a non-production environment. Do not deploy the migration until you have reviewed the anonymization behavior described in the changes page.
