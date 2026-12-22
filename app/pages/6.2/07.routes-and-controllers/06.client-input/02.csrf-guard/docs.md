---
title: CSRF Protection
description: Cross-site request forgeries (CSRF) are a type of social engineering attack in which a malicious agent tricks a user into submitting a valid, but unintended request to your server. UserFrosting mitigates this risk with a secret token embedded into all forms on your website.
---

Cross-site request forgeries (CSRF) are a type of social engineering attack in which a malicious agent tricks a user into submitting a valid, but unintended request to your server. This can happen, for example, when a user opens a malicious email or website while they are still signed in to your website.

By exploiting the default behavior of certain types of HTML tags, the malicious source can cause your client's browser to automatically submit a particular request to your server. This request could be anything from "post a message" on an online forum, to "transfer money to account XXXXXX" in a banking system!

## Protecting Against CSRF Attacks

The simplest way to reliably defend against CSRF attacks is to require a cryptographically secure token in any part of your client-side application that can perform state-changing operations on the user's account (typically forms and JavaScript widgets that submit POST, PUT, PATCH, or DELETE requests).

The idea is that when your server receives one of these requests, it must contain the secure token issued earlier. Requests made through a legitimate portion of your application will have the secret token embedded in them, while forgeries will not.

### Injecting the Tokens Into Forms

The easiest way to add the CSRF tokens to an HTML form is by including the partial Twig template `pages/partials/csrf.html.twig`. Simply add this after the opening `<form>` tag:

```twig
<form id="sign-in" role="form" action="{{ urlFor('login') }}" method="post">
    {% include "forms/csrf.html.twig" %}

    ...
</form>
```

This will automatically add the hidden input fields `csrf_name` and `csrf_value` to your form, along with their values.

### Injecting the tokens into AJAX requests

Not all requests that require CSRF protection originate from HTML forms. For Vue and Axios requests, call the Core Sprinkle's `useCsrf` composable inside your component setup. It adds the current token pair to Axios headers and can fetch a token from `/api/csrf` when needed:

```ts
import axios from 'axios'
import { useCsrf } from '@userfrosting/sprinkle-core/composables'

const { fetchCsrfToken } = useCsrf()

async function updateUser() {
    await fetchCsrfToken()
    await axios.put('/api/users/u/bob', { display_name: 'Bob' })
}
```

> [!TIP]
> UserFrosting's Core Sprinkle injects the CSRF tokens into Axios headers automatically in every request. You do not actually need to call `useCsrf` unless you want to explicitly fetch a new token from `/api/csrf`.

For other clients, submit both token fields in the request body or send them as headers. The middleware accepts either form.

### Blacklisting routes

Sometimes, you need to bypass CSRF protection for certain requests. For example, if you want to avoid opening the session to retrieve the CSRF token, or if you are creating an API that is not meant for consumption by a user via a browser, but rather by some other application.

To bypass CSRF protection, you can map regular expressions to arrays of HTTP methods in the `csrf.blacklist` configuration setting:

```php
'csrf' => [
    'blacklist' => [
        '^/api/hoots' => [
            'POST'
        ],
        '^/api/screeches' => [
            'POST',
            'PUT'
        ]
    ]
],
```

> [!WARNING]
> Please note we require that you explicitly add the leading `/` to your blacklisted routes, to be consistent with the way the route definitions themselves are declared.

Any requests whose URL matches one of these regular expressions, and whose method matches one of the mapped methods, will be automatically exempted from loading the CSRF middleware. This means that the CSRF token will not be retrieved (for `GET` requests) or checked (for `POST`, `PUT`, `DELETE`, and `PATCH` requests).
