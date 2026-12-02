---
title: Recording Activities
description: Register activity types and record structured events with the ActivityRecorder.
---

Recording an activity has two steps: first, define and register an enum-backed activity type with its translation keys; then, inject `ActivityRecorderInterface` and call `record()` with that type and the event details.

## Define and register an activity type

An activity type is a backed enum. Implement `ActivityTypes` to map each stored enum value to a description key and a concise label key:

```php
use UserFrosting\Sprinkle\Account\Log\ActivityTypes;

enum ShopActivityTypes: string implements ActivityTypes
{
    case ORDER_STATUS_CHANGED = 'shop_order_status_changed';

    public static function getI18nKey(string $value): ?string
    {
        return match (self::tryFrom($value)) {
            self::ORDER_STATUS_CHANGED => 'SHOP.ACTIVITY.ORDER_STATUS_CHANGED',
            default => null,
        };
    }

    public static function getLabelI18nKey(string $value): ?string
    {
        return match (self::tryFrom($value)) {
            self::ORDER_STATUS_CHANGED => 'SHOP.ACTIVITY.LABEL.ORDER_STATUS_CHANGED',
            default => null,
        };
    }
}
```

The enum case's value (`shop_order_status_changed`) is stored in the activity table. The two methods map that value to locale keys: `getI18nKey()` selects the full description, while `getLabelI18nKey()` selects a concise label used by activity tools. Add those matching keys to each locale dictionary. For example, in `app/locale/en_US/messages.yaml`:

```yaml
SHOP:
  ACTIVITY:
    ORDER_STATUS_CHANGED: "Order {{ order_number }} changed status."
    LABEL:
      ORDER_STATUS_CHANGED: "Order status changed"
```

Here, the `order_number` placeholder will be filled from the activity's `metadata`. UserFrosting also supplies the related `context` and `subject` models as placeholders for the translation.

> [!TIP]
> One enum can contain multiple activity types. Add a case for each event, map every case to its description and label keys, and return the enum class once from `getActivityTypes()`.

In your sprinkle, implement `ActivityRecipe` and return the enum class from `getActivityTypes()`:

```php
public function getActivityTypes(): array
{
    return [ShopActivityTypes::class];
}
```

## Record a successful change

The Account Sprinkle binds `ActivityRecorderInterface` to `ActivityRecorder`, so the dependency injection container supplies the implementation. Inject the interface into your controller or service through its constructor:

```php
use Illuminate\Database\Connection;
use UserFrosting\Sprinkle\Account\Log\ActivityRecorderInterface;

class OrderController
{
    public function __construct(
        protected Connection $db,
        protected ActivityRecorderInterface $activityRecorder,
    ) {
    }
}
```

After the operation succeeds, pass the actor, enum case, metadata, and any related models to `record()` through the injected property:

```php
$this->activityRecorder->record(
    user: $currentUser,
    type: ShopActivityTypes::ORDER_STATUS_CHANGED,
    metadata: ['order_number' => $order->number],
    context: $customer,
    subject: $order,
);
```

The actor (`user`) may be `null` for a system or command-line action. The context and subject are also optional. When supplying models, they must implement `MorphableModelInterface`.

To include old and new subject values in `properties`, set `withProperties: true`. The recorder reads the subject's dirty attributes, so call it before saving the changed model. Put the model save and activity insert in the same database transaction, and throw if `save()` returns `false`, so a failed change does not leave an activity record.

```php
$this->db->transaction(function () use ($order, $customer, $currentUser): void {
    $order->status = 'paid';

    $this->activityRecorder->record(
        user: $currentUser,
        type: ShopActivityTypes::ORDER_STATUS_CHANGED,
        metadata: ['order_number' => $order->number],
        context: $customer,
        subject: $order,
        withProperties: true,
    );

    if (!$order->save()) {
        throw new \RuntimeException('The order could not be saved.');
    }
});
```

If you do not need a property snapshot, record the event after the operation has completed successfully. Do not record failed attempts as successful activity events.

For the shape of an activity and its relationships, see [Activity Concepts](/users/activities/concepts). To display the resulting history, see [Displaying Activities](/users/activities/displaying-activities).
