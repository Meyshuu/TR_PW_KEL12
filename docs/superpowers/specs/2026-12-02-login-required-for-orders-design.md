# Login Required for Orders

## Intent

Require a customer account before adding products to a cart or submitting any order, so new orders are associated with the customer.

## Goals and scope

- Keep the product catalog and pre-order information page publicly viewable.
- Guests see login/register prompts instead of active add-to-cart or order-submission controls.
- Require authentication for cart access and changes, checkout, and direct pre-order submission.
- Preserve existing cart and checkout behavior for authenticated customers; admin order management is unchanged.
- Existing guest orders remain untouched.

## Approaches

- **Protect only cart checkout:** leaves the direct pre-order path available to guests, so it does not meet the all-orders requirement.
- **Protect order routes with Laravel's existing `auth` middleware (selected):** use the framework's route middleware for server-side enforcement, with guest-facing login/register prompts in the existing Blade views. This avoids duplicating authorization checks in controllers.

## Behavior

Guests can browse products and open the pre-order page, but cannot add/update/remove cart items, view or submit checkout, or submit the direct pre-order form. Login/register links let them authenticate first; after authentication they can return to the product or pre-order page and submit their order. No POST action is replayed automatically. New orders will be linked to the signed-in user; an existing session cart is preserved.

## Non-goals

- Requiring accounts to browse products.
- Changing historical guest orders, pricing, or admin workflows.
- Adding a new authentication system or database schema.
