# Product Deletion and Image Display

## Intent
Let admins permanently remove unwanted products while preserving order history, and make uploaded product photos load in the storefront.

## Goals and non-goals
- Add an admin-only permanent delete action with a confirmation step.
- Remove the product's stored public image when its product record is deleted.
- Preserve order item snapshots; the existing nullable `order_items.product_id` foreign key detaches deleted products.
- Serve uploaded product images through Laravel's standard public storage link.
- Keep the existing reversible deactivate/activate feature.
- No recycle bin, restore flow, or unrelated catalog redesign.

## Approaches
- Product deletion: permanent deletion with confirmation, reversible deactivation, or soft delete with restore. Chosen: permanent deletion with confirmation because deactivation already covers temporary hiding and order rows preserve their product-name/price snapshots.
- Product images: dynamically stream each image through a controller, or use Laravel's public disk and `public/storage` symlink. Chosen: standard symlink; investigation found image files on `storage/app/public/products` but no `public/storage`.

## Constraints and behavior
- Only authenticated admins may delete products.
- Deletion removes the database product and its image, if present; related historical order items remain with their snapshots and a null `product_id`.
- The public catalog continues using the existing `/storage/{image_path}` URLs.
- Create the standard storage link and document `php artisan storage:link` for local setup.
- Add focused tests for delete authorization, preservation of order snapshots, image cleanup, and a linked public image URL.

## Builder decisions
Follow the existing admin route/controller/view patterns and use the public filesystem disk. Include an explicit browser confirmation before submitting the delete form.
