# Issue 86 disposable WooCommerce fixture

This fixture uses dedicated Docker volumes and localhost port 9316. It contains synthetic data only. From the repository root, install the development autoloader and prefixed dependencies as the project normally requires, then run:

```bash
composer install
D=(docker compose -p cc86-fixture -f tests/fixtures/woocommerce-86/compose.yml)
"${D[@]}" up -d db wordpress
# Wait until MariaDB reports that it is ready for connections.
"${D[@]}" run --rm cli wp core install --url=http://localhost:9316 --title='CC86 fixture' --admin_user=fixture --admin_password=fixture-only --admin_email=fixture@example.test --skip-email
"${D[@]}" run --rm cli wp plugin install woocommerce --version=11.4.2 --activate
"${D[@]}" run --rm cli wp plugin activate content-control
"${D[@]}" run --rm cli wp theme install storefront
"${D[@]}" run --rm cli wp eval-file wp-content/plugins/content-control/tests/fixtures/woocommerce-86/setup.php
```

On the created site, `/product/fixture-restricted/` is restricted to logged-in users; `/product/fixture-public/` is unrestricted. Test as anonymous and authenticated (fixture-subscriber / fixture-only), switching themes with `"${D[@]}" run --rm cli wp theme activate storefront` and `"${D[@]}" run --rm cli wp theme activate twentytwentyfive`. Anonymous restricted responses should show `CUSTOM_DENIAL_86` and contain neither `SECRET_LONG_86` nor `SECRET_SUMMARY_86` anywhere in HTML, including metadata and scripts. Authenticated responses should contain the secret markers; the public product should contain its `PUBLIC_*_86` markers. Check redirects and replacement pages separately through the restriction settings.

To reset **only this fixture** and remove its database and site volumes:

```bash
"${D[@]}" down --volumes --remove-orphans
```

Then repeat setup. These commands are destructive to the named fixture only; never point them at a real site. The fixture uses local-only test credentials. SOFA lookup for WooCommerce single-product hydration found no relevant posts; source and local behavior informed the compatibility handling.

Run `tests/fixtures/woocommerce-86/smoke.sh` to exercise the anonymous, authenticated, and unrelated-product responses in both themes. It writes disposable HTML and the fixture login cookie under ignored `build/issue-86-smoke/`.
