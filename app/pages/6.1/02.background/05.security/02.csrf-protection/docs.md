---
title: CSRF Protection
description: Cross-Site Request Forgery (CSRF) attacks trick authenticated users into executing unwanted actions. UserFrosting provides built-in CSRF protection to prevent these attacks.
---

## What is CSRF?

Cross-Site Request Forgery (CSRF) is an attack that forces an authenticated user to execute unwanted actions on a web application. If a user is authenticated to your site, an attacker can trick their browser into making requests to your application on their behalf.

For example, imagine a user is logged into your banking application. They then visit a malicious website that contains this hidden form:

```html
<form action="https://yourbank.com/transfer" method="POST" id="evil">
    <input type="hidden" name="to" value="attacker-account">
    <input type="hidden" name="amount" value="10000">
</form>
<script>document.getElementById('evil').submit();</script>
```

Because the user is already authenticated (their browser has the session cookie), this request would succeed unless you have CSRF protection in place.

## How UserFrosting Protects Against CSRF

UserFrosting uses a **signed double-submit cookie** to protect against these attacks. The server puts a signed CSRF token pair in a cookie, and state-changing requests must submit the matching pair in the request body or headers. The server verifies the cookie signature with a app specific secret; the token is not stored in the user's session.

We'll see in [a later chapter](/routes-and-controllers/client-input/csrf-guard) how to include CSRF tokens in your forms and AJAX requests.

## When CSRF Protection Applies ?

CSRF protection is relevant to:
- **POST** requests
- **PUT** requests  
- **DELETE** requests
- **PATCH** requests

**GET** requests are not protected, as they shouldn't modify state anyway.

If a CSRF token is missing or invalid, the system should reject the request with a 400 Bad Request error. This protects your application but means you need to ensure:

1. Every form includes the CSRF token fields
2. AJAX requests include the token pair in the body or headers
3. `CSRF_SECRET` is configured and shared by all application instances
4. Client-side applications can refresh the token when needed

> [!WARNING]
> Never disable CSRF protection in production. If you're having issues with CSRF validation, fix the root cause rather than disabling this critical security feature.

For stateless APIs that use token-based authentication (like OAuth or JWT), CSRF protection is typically not needed because there are no cookies involved. However, if your API endpoints rely on session cookies for authentication, CSRF protection is essential.
