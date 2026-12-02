# Direct Pre-order Form

## Intent
When a customer opens **Pre-order**, show the order form immediately instead of a product-card catalog. This removes the browsing step and lets customers submit a custom design request directly.

## Goals
- Public `/preorder` opens a form with no product catalog or product selector.
- Customers add one or more units; each unit requires a reference photo and design description.
- Collect customer name, WhatsApp number, delivery address, and optional note.
- Label the request item **Produk Custom**. Do not display a fixed price or subtotal because the admin quotes via WhatsApp after reviewing the request.
- Save a normal order request and its unit customizations so the admin can review it in the existing order panel.
- Confirmation displays the order number and explains that the admin will confirm the price via WhatsApp.

## Non-goals
- Product dropdown/cards on the preorder form.
- In-panel quote entry, quote acceptance, or payment processing.
- Changing ready-stock catalog and checkout behavior.

## Approaches
- A form with a dropdown of active preorder products would preserve per-product pricing but still require product selection. Not selected; the user wants a direct custom request form.
- A generic **Produk Custom** request with a WhatsApp quote removes product selection and matches the supplied checkout-form reference. Selected.
- An in-panel quote workflow would record prices and make them visible to the buyer, but requires additional quote/status behavior. Not selected for this simple version.

## Design and constraints
- Reuse the current per-unit description/photo fields and customer contact fields, with unit add/remove behavior and existing upload validation.
- The new form submission creates an order item with `product_name` set to **Produk Custom**, no linked product, and quantity equal to submitted units.
- Represent unquoted amounts as `null`, not zero. Make order subtotal and order-item unit price nullable while preserving existing saved amounts. Update admin, confirmation, and customer order views to show that the price is pending.
- Keep product-specific detail and checkout paths available; the Pre-order navigation goes directly to the custom request form.
- Admin reviews the request and contacts the customer via the configured WhatsApp channel; the quote itself is not recorded in the application.
