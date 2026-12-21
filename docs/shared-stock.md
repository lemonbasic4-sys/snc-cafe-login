# Shared stock by weight

Apply `database/shared-stock.sql` for an existing installation. It is included in `database/schema.sql` for new installations. This migration only adds setup records; it does not change any balances.

Menu Management → Add Item offers Per piece, Shared stock by weight, and Coffee ingredients. Shared weight creates an empty gram supply and automatic recipes that block checkout until portions are configured. Continue to Stock Setup asks for measured starting grams and the portion for each size, then presents a review before saving. A single-size item uses one Standard portion.

For an existing item, use Product Stock → its stock actions → Use shared stock by weight. The confirmed setup retains original per-piece records and history unchanged. Those records are no longer used for checkout and cannot be manually adjusted. No piece-to-gram conversion is inferred. Existing general ingredients are not transferred or deleted.

Manage Stock shows the shared grams, Add Stock, Update Stock, portions, and Stock History. Add Stock adds a delivery; Update Stock records the measured quantity remaining. Portion edits affect future orders without moving stock. All size estimates use the same balance and are not additive.

Inventory tabs are Product Stock, Shared Stock, and Coffee. Shared Stock lists products already configured for shared weight, using the same `shared_stock_products` and ingredient balances as Product Stock. Its Manage Stock action opens the existing management page. The old Ingredients tab URL now opens Shared Stock; unused general ingredient rows and their history remain stored unchanged.

All changes validate owner permissions and save atomically with audit records. Repeated submissions do not duplicate stock. Counts reject stale balances, and setup changes reject stale revisions. Checkout validates the combined gram demand across all sizes; approved void returns use the original checkout usage snapshot.

Run `tests/coffee-setup-workflow.php` for a disposable-database integration suite covering coffee and shared-weight flows. It clones database structure only, seeds isolated fixtures, and removes its QA database on completion.
