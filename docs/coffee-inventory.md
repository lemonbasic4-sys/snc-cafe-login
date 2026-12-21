# Independent coffee ingredients

For an existing allocation-based installation, run `database/coffee-independent.sql` before deploying these changes. Existing quantities, recipe links, history, and legacy source references are preserved. The references are historical metadata; coffee operations no longer transfer from or return stock to the Ingredients tab.

New installations can use `database/schema.sql`. `database/coffee-inventory.sql` also includes the additive upgrade.

1. Open **Inventory → Coffee → Add Coffee**. Choose an existing menu item, or **Create New Coffee** to enter its name, category, price and optional photo in the menu form. New coffee creation and inventory enrollment save in one transaction, then continue to the recipe editor. Existing recipes retain ingredient names, amounts and size overrides; setup creates coffee-owned ingredient records at zero stock without moving general stock. Past orders and existing stock are preserved.
2. In the recipe editor, choose **Add Ingredient** and enter its name, fixed unit, and amount per cup together. Entering an ingredient already owned by the coffee reuses that record; duplicate recipe rows are rejected. Other coffees may have ingredients with the same name, but use separate records and balances.
3. Choose **Continue to Stock** to save the recipe and open the refill form. Coffee recipes accept only ingredients owned by that coffee. The Ingredients tab excludes these private records.
4. **Refill Ingredients** receives stock directly into the selected coffee. It does not read, reduce, or increase main ingredient stock or another drink's stock. A multi-ingredient refill is atomic and safe to retry.
5. Paid checkout automatically deducts that coffee's recipe quantities. Its available cup count reflects its own limiting ingredient. Eligible approved void returns go back into the original coffee supply using the checkout snapshot.

Each card has a compact footer: **Edit Recipe**, **Count Stock**, **History**, and **Record Waste**. Count Stock, History and Record Waste open modals; History offers a selector containing only this coffee's ingredients. Waste/correction forms apply to private balances only. Ingredient base units cannot change. Recipe changes never move stock. Configured coffee products are archived rather than permanently deleted.

Run the coffee integration and page-rendering suites only in a disposable `snc_void_qa_<hex>` database with active owner/cashier/kitchen accounts and system settings. The backup system discovers the new tables automatically.

## Physical stock counts

Use **Update Stock** beside an ingredient to enter the observed remaining quantity. **Nothing left — 0** fills zero and a depletion reason; the user must still press **Save Stock**. For multiple ingredients, use **More actions → Count All Ingredients**. Blank rows are skipped. A reason is required. Differences produce correction movements, and every count is audited, including unchanged counts. Saving is atomic and safe to retry. Counts reject a stale balance snapshot when checkout or refill changed stock after the form loaded; re-open the form and count again.

**Make Unavailable** pauses all sales for a coffee while staff check its supplies. **Make Available** restores the manual selling permission, but recipe stock must still cover a sale. Neither action changes ingredients.

Refills are additions: the dialog previews current stock + amount to add = resulting stock. Stock Count sets the actual remaining total instead.
