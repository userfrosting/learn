---
title: Dev Environment
description: Getting UserFrosting up and running in your development environment.
---

The process of setting up UserFrosting so that you can begin work in your [local development environment](/background/develop-locally-serve-globally) is known as **installation**. This is a separate process from [deployment](/going-live), when you push your fully developed application to a live server. Please be sure that you understand this distinction before proceeding further! UserFrosting is not like Wordpress, for example, where you can "install" directly to your production server.

Now that we've covered the basic stack and tools requirements, it's time to get a working copy of UserFrosting up and running on your *local development environment*. Docker is the recommended route for a new setup; choose native installation if you prefer to manage PHP, Composer, and Node.js yourself.

Choose the route that best fits your setup:

- **Recommended:** [Set up with Docker](/installation/environment/docker)
- [Set up the tools natively](/installation/environment/native)
- [Install UserFrosting with an existing native environment](/installation/environment/native/install)

> [!WARNING]
> There are a number of "one-click" installers available, which can set up your machine with a complete web application stack in just a few minutes: **XAMPP**, **MAMP**, **WampServer**, etc. **These are not officially supported by UserFrosting and we do not recommend using them.** For "one-click" dev environment, we recommend **Docker**.