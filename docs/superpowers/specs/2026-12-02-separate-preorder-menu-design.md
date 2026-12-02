# Separate Pre-order Menu

## Intent
Separate ready-stock shopping from made-to-order products so customers can browse each type from its own navigation menu.

## Goals and non-goals
- The home/Koleksi page lists active ready-stock products only.
- Add a public **Pre-order** menu and dedicated `/preorder` page listing active pre-order products only.
- Product cards continue to link to the existing detail page; cart and custom per-unit checkout behavior remain unchanged.
- Keep the existing visual style and product-card behavior.
- No new product fields, order flow, or admin configuration.

## Approaches
- Dedicated `/preorder` page with its own filtered query and shared product-card partial. Selected because it matches the requested separate menu while reusing existing detail and checkout flows.
- Query-parameter filter on the existing catalog. Rejected because both product types would remain in one catalog screen rather than having a distinct destination.

## Constraints
- Only active products appear in either public listing.
- Ready-stock products appear only in Koleksi; pre-order products appear only in Pre-order.
- Direct detail links for active pre-order products and existing custom checkout remain available.
- Keep the current card layout, image fallback, labels, and responsive styles.

## Builder decisions
Add a named public route, `products.preorders`, backed by `ProductController::preorders()`. Extract the current product-card markup into a small Blade partial reused by both pages to avoid divergent cards. Keep the existing product detail route unchanged.
