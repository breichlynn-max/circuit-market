CIRCUIT MARKET — UPGRADE YOUR EXISTING SHOP

1. Keep your working Circuit-Shop folder and your original Projet Stage folder.
2. Extract this ZIP. Move its Circuit-Market folder directly to C:\xampp\htdocs.
3. Start Apache and MySQL in XAMPP.
4. Open http://localhost/phpmyadmin/
5. Select Import, then choose C:\xampp\htdocs\Circuit-Market\database\upgrade.sql.
   This file expects that your existing circuit_shop database already exists.
   It adds new columns and 16 demo products. It does not remove existing
   products, orders, or your admin account. Import once; repeat imports
   skip existing demo SKUs. Back up your database first for safety.
   If you are installing fresh instead, import setup.sql first, THEN upgrade.sql.
6. Open http://localhost/Circuit-Market/index.php

If you use the original downloaded nested folder, open the matching full URL:
http://localhost/Circuit-Market-Advanced/Circuit-Market/index.php

If your old site needed config.local.php, copy that private file into the new
Circuit-Market folder as well. Never upload that private file to GitHub.

All prices, comparison prices, stock and product illustrations are for demo
purposes only. The product illustrations are AI-generated and model-inspired;
they are not official product photography or exact model depictions.
Checkout stays a demo order flow (no real card processing).
Wishlist and compare are browser-session based.

Testing: PHP and MySQL are not available in the authoring environment.
Check locally with:
C:\xampp\php\php.exe "C:\xampp\htdocs\Circuit-Market\tests\smoke.php"
Use the acceptance checklist in tests/TEST_CHECKLIST.md.
