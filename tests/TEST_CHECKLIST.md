# Local acceptance checklist
Use the new circuit_shop database only. Test with fictional customer data.
- [ ] Import setup.sql and open storefront: all four original product names and photos appear.
- [ ] Search for "laptop": only relevant result appears; no 404. Search for "not-a-product": empty state. Clear returns all four.
- [ ] Select Audio: Headphones. Sort price low to high: Smartwatch first. Check quoted search and HTML-like input display safely.
- [ ] Click a product: price, details, stock and quantity shown. Incorrect product ID returns unavailable page.
- [ ] Add two laptops to cart; quantities and total correct. Update/remove item. Try adding more than available stock: rejected.
- [ ] Checkout empty cart: redirected. Submit an invalid email/blank name: rejected. Place a valid demo order: confirmation and unique order reference shown; cart empty; stock reduces. Refresh confirmation: no duplicate order created.
- [ ] Visit Admin, create administrator via CLI, check wrong password rejected; sign in successfully. Add a product using a local image, edit price and quantity, archive then restore product, confirm catalog updates.
- [ ] Admin orders: verify saved items and total. Mark Pending → Processing → Completed. Create another order, cancel it, verify stock restored once and cancelled order cannot be reopened.
- [ ] Sign out; direct admin URLs redirect to login. Test missing/invalid CSRF token rejects POST.
- [ ] Resize browser to phone/tablet and check catalog, cart, checkout and admin table layouts.
- [ ] Use fresh setup import only if intentionally resetting test environment; re-import should not overwrite existing catalog.

## Marketplace upgrade
- [ ] Back up the working circuit_shop database and import upgrade.sql. Check that original 4 products and existing orders remain, with 16 additional demo listings.
- [ ] Import upgrade.sql again on a test copy: existing demo product SKUs are not duplicated.
- [ ] Filter Apple / Samsung, Phones / Audio, maximum price, available products, deals; combine filters and reset.
- [ ] Sort by price and newest; page 2 displays remaining products; no missing photos.
- [ ] Open branded product and verify specs and related products.
- [ ] Save and remove a wishlist item; add two products to compare; remove one; attempt to add a fifth and confirm rejection.
- [ ] Admin edit brand/specifications/compare price/featured and illustration tile.
- [ ] Cart and order workflows remain functional. Do not use real payment data.
