# Circuit Market
An advanced PHP/MySQL electronics marketplace modernization of the 2024 Park Innovation electronics shop. Includes the original 4 products plus 16 branded demo listings with illustrative AI-generated studio photography.
## Live Demo

[Launch Circuit Market](https://circuit-market-demo-lynn.creativemap64.chatgpt.site)

Explore the interactive storefront, product filtering,
wishlist, product comparison, cart and simulated checkout.

The hosted demo runs in the browser. The full PHP/MySQL
implementation is available in this repository.

## Install or upgrade
Read **README-FIRST.txt**. Existing XAMPP users import **database/upgrade.sql** into their existing circuit_shop database after backing it up. Fresh installs import setup.sql then upgrade.sql. This upgrade keeps existing IDs, catalog rows, admin credentials and order records.

## Marketplace features
- Brand and category browsing, keyword search, price ceiling, in-stock and demo-deal filters, sort and pagination.
- Product detail pages, specifications, related products and illustrative comparison prices.
- Session-based wishlist and up-to-four-product comparison.
- Inventory-aware shopping cart, demo checkout, transactional order storage and stock updates.
- Admin sign-in, products and stock management, brand/specification/illustration fields and order management.
- CSRF protection, escaped output and parameterized database queries.
- Responsive layout, original four product photos and a 16-product illustration sheet.

## Admin and configuration
Your previous admin account remains in the same database. If you have not created one:
```cmd
C:\xampp\php\php.exe "C:\xampp\htdocs\Circuit-Market\create-admin.php"
```
Choose a unique username and 12+ character password. Input is visible in the terminal, so enter it privately. For local XAMPP the default database is circuit_shop, localhost, root, blank password. If your existing setup has a private config.local.php, copy it into this folder; never commit it. Environment variables DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD can override defaults.

## Demo data and limitations
Brands and model names are used as example catalog entries, not affiliations or actual offers. Prices, discounts, inventory and specifications are illustrative; verify model details before real commercial use. AI-generated product illustrations are not official photos and may differ from the named model. The app does not process real payments, send email, or contain customer accounts. Saved items and comparisons are stored in the browser session. No real customer data is included. Confirm your right to publish the original internship images and material before uploading publicly. Production deployment requires HTTPS, a restricted database user, private configuration, appropriate access controls, privacy review and payment integration.

## Testing
Static package checks were performed; PHP/MySQL execution requires your local XAMPP installation. Run tests/smoke.php via PHP CLI and follow the manual checklist. Do not represent the demo as independently production-tested.
