---
title: Activity Concepts
description: Understand activity actors, types, related models, and stored details.
---

An activity describes an event in your application. UserFrosting stores each event in the `activities` table, so you can show a history for a person or another model.

## The parts of an activity

- **Actor (`user`)** — the user who caused the event. It can be `null` for system, command-line, or unauthenticated actions.
- **Type (`type`)** — a stable string value identifying the action, such as `order_status_changed`. The recorder accepts a PHP `BackedEnum` case. To have the type translated and listed by the built-in activity tools, register an enum that implements `ActivityTypes` through your sprinkle's `ActivityRecipe`.
- **Subject (`subject`)** — the model the action was performed on, such as the order whose status changed.
- **Context (`context`)** — an optional related model that helps explain the event, such as the customer associated with that order.

The subject and context are polymorphic relationships, so they can refer to different model classes. The built-in UserFrosting models support these relationships; a custom model used here must implement `MorphableModelInterface`.

For example, when a user changes an order's status, the user is the actor, the order is the subject, and the customer can be the context. An activity can then appear in the user's, order's, or customer's history.

## Metadata and changed properties

`metadata` is an optional array of translation placeholders. When UserFrosting composes the activity description, it passes this metadata to the translator along with the related `context` and `subject`. Use metadata for the values needed by the translated sentence, not as a general-purpose place for secrets or unrelated application data.

`properties` is an optional set of old and new values derived from the subject's dirty Eloquent attributes. It is collected only when you call the recorder with `withProperties: true`. The recorder skips model-hidden fields and fields named `password` or containing `token` or `secret`, but you should still choose the subject and values with care; this is not a complete audit snapshot of your model.

For example, suppose order `ORD-1042` changes from `pending` to `paid`. The activity type's description translation can use a metadata placeholder, while `properties` records the changed order attribute:

```text
# Pseudocode: {order_number} is filled from metadata
description translation: "Order {order_number} changed status."
metadata:                 order_number = "ORD-1042"
properties:               status.old = "pending"
                          status.new = "paid"
```

The description renders as “Order ORD-1042 changed status.” The Pink-Cupcake activity display can also translate the property label and values when matching locale entries exist, rendering “Status: Pending &rarr; Paid”; otherwise, it shows the stored values.

For how to create and register activity types, see [Recording Activities](/users/activities/recording).
