---
title: Displaying Activities
description: Display translated activity history for users and other related models.
---

The Admin Sprinkle provides activity history tables for users, groups, roles, and permissions. The Pink-Cupcake theme displays the event time, actor, translated description, and any recorded old and new property values. The [Sprunje](/database/data-sprunjing) interface powers the backend for these history tables, allowing filtering, sorting, and pagination of activity records.

Of course, you can also build custom activity history views for your own models using the same backend and frontend components.

## Built-in history pages

The activity API checks permissions before returning history:

| History    | API endpoint                           | Permission check       |
|------------|----------------------------------------|------------------------|
| User       | `/api/users/u/{user_name}/activities`  | `view_user_activities` |
| Group      | `/api/groups/g/{slug}/activities`      | `view_group_field`     |
| Role       | `/api/roles/r/{slug}/activities`       | `view_role_field`      |
| Permission | `/api/permissions/p/{slug}/activities` | `uri_permissions`      |

The user history includes activity where the user is the actor, subject, or context. Group, role, and permission histories include events associated with that model as either subject or context. These filters allow one event to appear in more than one related history.

## Query a user's activity records

The `activities` relation and `lastActivity()` helpers on `User` query records where that user is the actor. They do not include records where the user appears only as the subject or context; use the Admin history endpoint above for that combined view.

```php
$activities = $user->activities;
$lastSignIn = $user->lastActivity('sign_in');
$lastSignInTime = $user->lastActivityTime('sign_in');
$secondsSinceLastSignIn = $user->getSecondsSinceLastActivity('sign_in');
```

For user listings, `User::joinLastActivity()` adds a `last_activity` timestamp column aggregated from the user's activities:

```php
$usersWithActivityTimes = User::joinLastActivity()->get();
```

The shared Admin `ActivitySprunje` resolves the registered type's translation key and composes a localized description using the activity's metadata, subject, and context. If a type has no matching translation, it falls back to the legacy description when available, or to the stored type value. The Pink-Cupcake `ActivityDescription` component displays that description and any `properties` values.

> [!WARNING]
> The API's composed description is not escaped, and the Pink-Cupcake component renders it as HTML. If you build a custom display, escape or sanitize any untrusted content included in translations or metadata before rendering it.

## Display a custom model's history

When your application uses the Admin Sprinkle, inject `ActivitySprunje` into a protected route and filter it for your model. `forAny()` matches an activity when it is associated with the model as a subject or context:

```php
$this->activitySprunje->setOptions($request->getQueryParams());
$this->activitySprunje->forAny(context: $project, subject: $project);

return $this->activitySprunje->toResponse($response);
```

You can use `forUser()`, `forContext()`, or `forSubject()` when you need only one kind of association. Protect your custom endpoint with the authorization checks appropriate to your application; the built-in permission checks in the table above do not automatically protect custom routes.

## Complete Example

This example uses the `ORDER_STATUS_CHANGED` example type from [Recording Activities](/users/activities/recording), where the order is the subject and the customer is the context. Assume your application provides an Eloquent `Order` model and a `view_order_activities` permission. You can reuse the Admin Sprinkle `ActivitySprunje` for a paginated API response.

### Backend route

Register an authenticated, non-cacheable endpoint in your route definition:

```php
use Slim\App;
use UserFrosting\Sprinkle\Account\Authenticate\AuthGuard;
use UserFrosting\Sprinkle\Core\Middlewares\NoCache;
use UserFrosting\Sprinkle\Shop\Controller\OrderActivitiesAction;

public function register(App $app): void
{
    $app->get('/api/orders/{order_id}/activities', OrderActivitiesAction::class)
        ->add(NoCache::class)
        ->add(AuthGuard::class);
}
```

The action checks the application's permission, loads the order, then filters the shared Sprunje for events associated with it:

```php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use UserFrosting\Sprinkle\Account\Authenticate\Authenticator;
use UserFrosting\Sprinkle\Account\Exceptions\ForbiddenException;
use UserFrosting\Sprinkle\Admin\Sprunje\ActivitySprunje;
use UserFrosting\Sprinkle\Shop\Database\Models\Order;

class OrderActivitiesAction
{
    public function __construct(
        protected Authenticator $authenticator,
        protected ActivitySprunje $activitySprunje,
    ) {
    }

    public function __invoke(string $order_id, Request $request, Response $response): Response
    {
        if (!$this->authenticator->checkAccess('view_order_activities')) {
            throw new ForbiddenException();
        }

        $order = Order::findOrFail($order_id);
        $this->activitySprunje->setOptions($request->getQueryParams());
        $this->activitySprunje->forAny(context: $order, subject: $order);

        return $this->activitySprunje->toResponse($response);
    }
}
```

Define `view_order_activities` in your application and add any order-specific authorization rules you need. `forAny()` includes events where the order is either the subject or the context; use `forSubject($order)` or `forContext($order)` to match only one relationship.

### Frontend component

The Pink-Cupcake theme globally registers `UFSprunjeTable` and its header and column components. Pass the order ID to this Vue component; the table fetches and paginates results from the endpoint above:

```vue
<script setup lang="ts">
import { useTranslator } from '@userfrosting/sprinkle-core/stores'

const props = defineProps<{
    orderId: string
}>()

const { translate } = useTranslator()

function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '-'
    }

    if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
        return translate(String(value))
    }

    return JSON.stringify(value) ?? '-'
}
</script>

<template>
    <UFCardBox title="Order activity">
        <UFSprunjeTable
            :dataUrl="'/api/orders/' + props.orderId + '/activities'"
            :defaultSorts="{ occurred_at: 'desc' }">
            <template #header>
                <UFSprunjeHeader sort="occurred_at">{{ $t('ACTIVITY.TIME') }}</UFSprunjeHeader>
                <UFSprunjeHeader sort="user">{{ $t('ACTIVITY.BY') }}</UFSprunjeHeader>
                <UFSprunjeHeader sort="label">{{ $t('ACTIVITY.DESCRIPTION') }}</UFSprunjeHeader>
            </template>

            <template #body="{ row }">
                <UFSprunjeColumn>{{ $tdate(row.occurred_at) }}</UFSprunjeColumn>
                <UFSprunjeColumn>
                    <span v-if="row.user">{{ row.user.full_name }} ({{ row.user.user_name }})</span>
                    <i v-else>{{ $t('USER.UNKNOWN') }}</i>
                </UFSprunjeColumn>
                <UFSprunjeColumn>
                    <div>{{ row.description }}</div>
                    <div
                        v-for="(values, property) in row.properties || {}"
                        :key="property"
                        class="uk-text-small">
                        <span class="uk-text-muted">{{ $t(property.toUpperCase()) }}: </span>
                        <strong>{{ formatValue(values.old) }}</strong>
                        &rarr;
                        <strong>{{ formatValue(values.new) }}</strong>
                    </div>
                </UFSprunjeColumn>
            </template>
        </UFSprunjeTable>
    </UFCardBox>
</template>
```

This custom view uses Vue interpolation, which escapes the description as text. If you choose to render activity descriptions as HTML, sanitize any untrusted content first.
