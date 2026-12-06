# Mindzer Developer Assessment – Report

Candidate: Elyas Al Sadadi
Repository: https://github.com/BoMaith/mindzer-magento-assessment

## Summary

| Part | Status | Time spent |
|---|---|---|
| 1. Set up the project | Done (Magento 2.4.9 + sample data + Hyvä 1.5.5 + child theme) | ~3h 15m |
| 2. Fix Gift Message Plus | 6 problems found and fixed; end-to-end order test pending (see "Open items") | ~1h 30m |
| 3. Fix slow category pages | Done: ~38s → 0.2s (cached) / ~7s (uncached), ratings unchanged | ~45m |
| 4. Frequently Bought Together | Not started | – |
| 5. Supplier API | Not started | – |

I used an AI assistant (Claude) to help me learn Magento and investigate problems. Every change was tested
on my local installation, and I can explain each line.

### Time log
| Date | Part | Time | Notes |
|---|---|---|---|
| 2026-12-05 | Part 1 | ~3h 15m | WSL, Docker, Magento install problems, sample data, Hyvä, child theme |
| 2026-12-05 | Part 2 | ~45m | Bugs 1–4 |
| 2026-12-06 | Part 2 | ~45m | Bugs 5–6, order test attempt |
| 2026-12-06 | Part 3 | ~45m | Measurement, 3 fixes, verification |

---

## Part 1: Set up the project

### Environment
- Windows + WSL 2 (Ubuntu) + Docker Desktop
- markshust/docker-magento (PHP 8.5, MariaDB 12.3, OpenSearch, Valkey, RabbitMQ, Mailcatcher)
- Magento Open Source **2.4.9** with sample data, developer mode, https://magento.test
- Hyvä Theme **1.5.5** (open source license) and a child theme `Mindzer/hyva-child`
- Mindzer modules in `app/code/Mindzer/`, committed **unchanged** first (commit "Add Mindzer modules ... as provided")

### Problems I hit and how I solved them
1. **Docker installer: "This app can't run on your PC".** `uname -m` showed `x86_64`; I had downloaded the ARM64 build. Installed AMD64.
2. **`docker: command not found` in Ubuntu.** Turned on Docker Desktop → Settings → Resources → WSL Integration → Ubuntu and opened a new terminal.
3. **The setup tool now defaults to Mage-OS.** I chose Magento Open Source (`community`) because the brief asks for it.
4. **Composer HTTP 401 "authentication keys are invalid".** `curl -u PUBLIC:PRIVATE https://repo.magento.com/packages.json` returned 200, so the keys were valid.
   `cat -A ~/.composer/auth.json` showed the saved username started with terminal escape codes (`\u001b[A`, `[B`, `[C`), which were arrow
   keys I had pressed during the download. Fixed the username in `auth.json` and reran the install.
5. **Composer "could not be resolved ... affected by security advisories".** Magento 2.4.8 and 2.4.8-p3 require `web-token/jwt-framework ^3.4`,
   and every 3.4.x release has published advisories. Instead of disabling Composer's security blocking, I installed **2.4.9**, which uses
   jwt-framework 4.3.1 ("No security vulnerability advisories found").
6. **Windows browser could not open magento.test.** Added `127.0.0.1 magento.test` to `C:\Windows\System32\drivers\etc\hosts`.
7. **Certificate warning in the browser.** mkcert's local CA was only installed inside WSL; accepted it for local development.
8. **Admin required two-factor authentication.** Disabled `Magento_TwoFactorAuth` and `Magento_AdminAdobeImsTwoFactorAuth` for **local development only**.
9. **Hyvä not found by Composer.** `packagist.org/packages/list.json?vendor=hyva-themes` showed the theme is not on public Packagist.
   Registered a free "Hyvä Theme Open Source" license on hyva.io, added Hyvä's Private Packagist repository, and stored the key in global
   Composer auth (outside the repository).
10. **Child theme Tailwind files duplicated.** The first `cp -r` into a not-yet-existing `web/` folder created `web/` as a copy of `tailwind/`.
    I found it by reviewing the commit's file list and removed the duplicates in a follow-up commit.
11. **Git:** the setup tool's `.gitignore` ignored all of `src/`; I replaced it so only `src/app/code`, `src/app/design` and `composer.json/lock`
    are tracked. Push failed with 403 until the fine-grained GitHub token got "Contents: read and write" on this repository.
12. **`mkdir: Permission denied` in the module.** `ls -ld` showed some folders from the supplied zip were read-only (`dr-xr-sr-x`).
    Fixed with `chmod -R u+rwX src/app/code/Mindzer`.

### Child theme
`app/design/frontend/Mindzer/hyva-child`: `registration.php`, `theme.xml` (parent `Hyva/default`), Hyvä's `web/tailwind` copied from the
container, parent theme included in `hyva.config.json` (`example_src` → `src`), CSS built with `npm run build` (Tailwind v4), applied to
the Default Store View.

---

## Part 2: Fix the Gift Message Plus module

Method for every problem: reproduce → find the cause (logs, stack trace, database, core code) → smallest correct fix → test again → one commit.

### Bug 1: Cart page shows an error (reported by the client)
- **Symptom:** `/checkout/cart/` showed "Class Mindzer\GiftMessagePlus\Model\GiftConfig does not exist".
- **How I found it:** the stack trace showed the error while the layout created a view model argument. `grep -rn GiftConfig` found it only in `etc/di.xml`.
- **Root cause:** `di.xml` injected a non-existent class `Model\GiftConfig` into `CartGiftSummary`'s `$config` argument. The real class is `Model\Config`.
- **Fix:** removed the wrong argument; the constructor's type hint (`Config $config`) is resolved automatically by Magento's DI.

### Bug 2: Gift form missing on the product page (reported by the client)
- **Symptom:** no gift message box on the product page and no visible error.
- **How I found it:** `var/log/system.log` (developer mode): "Broken reference: the 'mindzer.gift.form' element cannot be added as child to
  'product.info.gift.options', because the latter doesn't exist". Searching all layout XML in `vendor/` found no container with that name.
- **Root cause:** `catalog_product_view.xml` referenced a container that doesn't exist in Magento or Hyvä, so the block was silently dropped.
- **Fix:** used the existing Hyvä container `product.info.additional` (rendered by `product-info.phtml` below the add-to-cart area). The fields use
  `form="product_addtocart_form"`, the id of Hyvä's add-to-cart form, so they are submitted with it.

### Bug 3: Gift message and wrapping were never saved (not reported)
- **Symptom:** after adding a product with a message and wrapping, `quote_item.mindzer_gift_message` was NULL and `mindzer_gift_wrap` was 0.
- **How I found it:** checked the database directly, then compared the plugin method name with the public methods of
  `Magento\Quote\Model\Quote\Item\Processor` (`init`, `prepare`, `merge`).
- **Root cause:** the plugin method was `afterPrepareItem`, but the core method is `prepare()`. Plugins are matched by name, so it was silently never called
  (`setup:di:compile` did not report it).
- **Fix:** renamed it to `afterPrepare`. Verified: the parent quote item now stores the message and wrap flag.

### Bug 4: Wrapping fee charged but not shown (not reported)
- **Symptom:** Grand Total was $10 higher than Subtotal, with no "Gift Wrapping" line.
- **How I found it:** in the browser console, `window.checkoutConfig.totalsData.total_segments` had no `mindzer_giftwrap` segment;
  `SHOW COLUMNS FROM quote_address` had no column for the fee; Hyvä's `php-cart/totals.phtml` only renders segments that have a matching child
  renderer (`x-if="segment.code === ..."`).
- **Root cause:** (1) the fee amount only existed in memory during totals collection and was never saved, so `fetch()` returned nothing when the cart
  was displayed later; (2) there was no Hyvä renderer for the `mindzer_giftwrap` code.
- **Fix:** added `mindzer_giftwrap_amount` / `base_mindzer_giftwrap_amount` to `quote_address` (db_schema + whitelist); added a renderer
  (`templates/cart/totals/gift-wrap.phtml`) through `hyva_checkout_cart_index.xml`; set `sales/totals_sort/mindzer_giftwrap = 35` so it appears after Subtotal.

### Bug 5: Store-view settings ignored (not reported)
- **Symptom:** disabling the module for the Default Store View (`config:set --scope=stores`) had no effect; the gift form still showed.
- **Root cause:** `Config::isEnabled()` / `getWrapFee()` accepted `$storeId` but called `ScopeConfig` without a scope, so only the global default was read.
- **Fix:** pass `ScopeInterface::SCOPE_STORE` and `$storeId`. Verified that the form disappears and reappears with the store-level setting.

### Bug 6: Gift data never copied to the order (not reported)
- **How I found it:** the observer listens to `sales_quote_submit_before`, but `QuoteManagement::submitQuote()` dispatches
  `sales_model_service_quote_submit_before` (checked with grep in `vendor/magento/module-quote/Model/QuoteManagement.php`).
- **Root cause:** wrong event name, so the observer never runs and order items never get the gift message or wrap flag.
- **Fix:** changed `events.xml` to `sales_model_service_quote_submit_before`.

### Open items for Part 2
- **End-to-end order test is pending.** The open-source Hyvä theme ships without a checkout ("No Checkout module installed").
  Next step: install the free Hyvä Luma Fallback Checkout, place an order and confirm that the order items and the admin "Gift Messages" section
  show the data (Bug 6 fix).
- **Fee on the order (suspected, not yet verified):** the fee is included in the order grand total, but there is no column for it on `sales_order`,
  no order/invoice/credit memo total collector and no admin totals line. Invoices may therefore not include the $10. Needs to be verified once checkout works.

---

## Part 3: Slow category pages

### What was slowing the pages down
The Mindzer_EcoRating module ("Eco Ratings in this category" panel) had three problems:
1. **An expensive calculation that never changed the result.** For every product, `EmissionCalculator` ran a 250,000-sample Monte Carlo
   simulation and sorted the samples (~0.38s per product; 50 products in Women > Tops ≈ 19s). Its "confidence" was always 0.9316, because
   the CO2 value cancels out (samples = co2 × random × random, spread divided by co2). The penalty only applies below 0.5, so it never applied.
2. **N+1 loading.** The block loaded each product fully with `productRepository->getById(..., forceReload = true)`, and the calculator loaded every
   variant of every configurable product the same way: hundreds of full product loads per page.
3. **`cacheable="false"` on the block**, which disables the full-page cache for the whole category page
   (`x-magento-cache-debug: MISS` on every request, `cache-control: no-cache, no-store`).

### Evidence
- Women > Tops with the module: 38.0s / 35.5s / 41.6s. With the module disabled: 4.6s / 4.2s.
- Headers showed a MISS on every request, with no-cache headers.
- EmissionCalculator alone with CO2 = 0.5, 3, 8, 20 → 0.9316 every time, 0.35–0.40s per call.
- 50 products in the panel × ~0.38s ≈ 19s; the rest was product/variant loading.

### What I changed (one commit per fix, measured after each)
| Step | Change | Load time (warm) |
|---|---|---|
| Before | – | ~35–41s, never cached |
| Fix 1 | Removed the simulation (constant result, so no rating can change) | ~21.6s |
| Fix 2 | Products in one collection and variants in one collection per product, with only the 5 needed attributes | ~7.3s |
| Fix 3 | Removed `cacheable="false"` | **0.2s** (cache HIT); ~7s on the first visit after a cache clear |

### How I made sure nothing broke
Before any change I saved the panel HTML for Women > Tops (`eco-before.html`). After each fix I fetched it again and ran `diff`:
all 50 ratings and material lists were identical after every step.

### Possible further improvements (not done)
- Cache the panel block itself (block_html per category/store), so the first visit after a cache clear is also fast.
- Precompute ratings (product attribute filled by cron or an indexer) instead of calculating them on page view.
- The panel rates every product in the category, not just the visible page. I kept that because it's a business decision.

---

## Parts 4 and 5
Not started.
