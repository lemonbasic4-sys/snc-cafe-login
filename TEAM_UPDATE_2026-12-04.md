# SNC Café team update

December 4, 2026

## Admin workspace

- The sidebar collapses to an icon rail on desktop and opens as a drawer on mobile. The desktop state persists across pages. The sidebar remains scrollable with its scrollbar hidden. Collapse and expand use a 450 ms transition, shortened to 150 ms with Reduce Motion enabled.
- Main content is centered on wide screens and capped at 1280 px. The top bar spans the available workspace.
- Page headers use the SNC Bistre palette, a subtle dotted pattern, action icons, and a fade-up entrance. Primary actions use warm gold and secondary actions use a Bistre outline. Reduce Motion uses a short fade without translation.
- The shared design covers Dashboard, Menu Management, Manage Recipe, Discounts, Inventory, Stock History, Staff Management, Approvals, Sales & Transactions, Analytics & Reports, Audit Trail, System Settings, Notifications, and Order Details.
- The dashboard uses matching section and KPI icons, warm beige table headers, and badges for sales amounts and portal names. Best-Selling Products displays the uploaded product photo in a 56 × 42 px frame, with the SNC Dreamcatcher icon as the default.
- The Void Requests view has clickable Pending, Approved, Rejected, and All Requests cards. Status cards follow the cream, gold, and Bistre palette. Void and Discount Requests share tab styling. The void list also has a search field and an illustrated empty state.

## Cashier and Kitchen

- Both workspaces use full-width layouts with Bistre top bars, warm gold actions, and section icons. Cashier order tables use beige headers. Kitchen tickets use ivory headers.
- The Cashier Current Order panel keeps the heading, amount due, and checkout actions visible on desktop while the order details scroll. Payment fields and cash shortcuts are grouped together. Quantity controls are larger, and checkout feedback appears next to the actions.
- Cashier product cards have a consistent photo area with automatic cropping and a Dreamcatcher fallback.
- The standalone Admin Live Operations page, dashboard summary, and API were removed. Admin Order Details returns to Sales & Transactions. Cashier Active Orders and the Kitchen queue continue to serve their respective roles.

## Tables and product photos

- Admin and Cashier list tables updated in this release show up to 10 records per page. Previous and Next appear when applicable. Printed receipts and report tables display their full contents.
- Owners can add or replace a product photo in Menu Management through Add Item or Edit Item. Accepted formats are JPEG, PNG, and WebP, up to 2 MB and 4096 × 4096 pixels. Saving an item without a new upload keeps its current photo.
- Product photos are stored in MariaDB and also appear in Manage Recipe and Best-Selling Products when applicable. Menu Management uses the peso sign for price badges, including ₱0.00.

## Database setup and menu seed

For a fresh setup using the team's database bundle, import these files in order:

1. [Create the schema](database_ni_jus10/01-schema.sql)
2. [Seed the user accounts](database_ni_jus10/02-user_accounts.sql)
3. [Seed the menu products](database_ni_jus10/03-product_seeds.sql)

The bundle targets `snc-sample-jus10` and includes the `menu_item_images` table. Existing installations that only need photo support can apply the [product image migration](database/menu-item-images.sql) to the configured database.

The printed menu seed contains **36 products across 8 categories**. The 33 items with listed prices are available. Creamy Spinach, Sinigang na Inihaw na Liempo, and Tinolang Manok sa Kamyas start at **₱0.00** and are temporarily unavailable. Set the correct price in Menu Management before making them available. Products with matching names and different Platter or Rice Meal prices have distinct names. Re-running the product seed preserves edits to existing products.

## Verification

- PHP and JavaScript syntax checks passed for the relevant changes.
- Edge component checks covered sidebar transitions, wide-screen centering, page-hero animation, table pagination, staff workspace styling, and equal-sized POS photo frames.
- Local HTTP checks returned 404 for the removed Admin Live Operations page and API. A local database round-trip verified image bytes. A disposable database setup verified all 36 seeded products, their availability, and preservation of edited prices on re-import.
- Full signed-in browser checks for every admin page, upload through the Menu Management form, and end-to-end POS checkout remain pending.
