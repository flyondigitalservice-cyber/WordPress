# Local patches to Tap WooCommerce V2

Upstream: https://github.com/Tap-Payments/Tap-WooCommerce-V2 at `dad5ed1` (v2.1.1, 2026-08-24).
Patched version: `2.1.1-flyon.4`. The unmodified upstream import is its own commit, so
`git diff` against it shows exactly what changed.

## Why

The upstream webhook (`/wc-api/tap_webhook`) trusted whatever JSON was posted to it.
Anyone could send `{"id":"chg_x","status":"CAPTURED","amount":<order total>,...,"reference":{"order":<id>}}`
and a pending order would move to **Processing** without any payment. Verified on a
test WooCommerce 11.3 store: the original plugin accepted the fake message, the patched one returns 400
and leaves the order pending.

## What changed (all in `tap.php`)

1. **Webhook re-verifies with Tap.** The posted body is only used for the transaction id
   (`chg_…` / `auth_…`). The plugin then fetches that charge or authorization from the Tap API
   with the store's secret key and acts only on Tap's response. Malformed or unverifiable
   requests get HTTP 400 and are logged under WooCommerce → Status → Logs → `tap`.
2. **Transaction must belong to the order.** The webhook, thank-you callback, cancel recheck and
   unpaid-order recheck all require Tap's `reference.order` to equal the WooCommerce order id
   (`tap_response_references_order()`), so a payment for one order can't be reused on another
   order with the same total.
3. **AJAX `tap_save_charge_id` hardened.** Only accepts well-formed Tap ids, only for Tap orders
   that are still pending/failed.
4. **HPOS + checkout blocks declared compatible** (`before_woocommerce_init`), so WooCommerce no
   longer flags the plugin as incompatible.
5. **Cleanups:** removed `apache_request_headers()`/`getallheaders()` (unused, fatal on some
   servers), the `webhook_debug` option write, a direct `update_post_meta()` on the order (breaks
   under HPOS), and deprecated `$order->id` / `$order->currency` property access. Added
   `Requires Plugins: woocommerce` and a direct-access guard.
6. **Tap's refusal reason is no longer thrown away.** When Tap refuses to create a charge, the
   plugin used to show only "Payment could not be initiated. Please try again." Now Tap's
   reason (e.g. `Invalid API Key (code 2104)`) is shown in that notice, added as an order note
   and logged with the mode, currency and amount (`tap_describe_api_error()`).
7. **Phone numbers sent to Tap are digits only.** `+971 50 123 4567`, `050 1234567` and
   `00971501234567` all become `501234567`, and the country code is sent separately
   (`tap_normalize_phone()`). Applies in both redirect and popup modes. The calling code is
   only stripped when the number is written internationally (`+`/`00`) or is longer than a
   national number (> 10 digits), and Italian numbers keep their leading 0, so Italian mobiles
   starting 39x and landlines starting 0 survive. Checked against typical formats for all 14
   checkout countries (AE, SA, QA, KW, OM, JO, EG, TR, GB, FR, DE, IE, IT, US).
8. **Charge request JSON is no longer corrupted.** Upstream ran `stripslashes()` over the JSON
   body (to undo `\/` in URLs), which broke the request whenever a value contained `"` or `\`.
   Now encoded once with `JSON_UNESCAPED_SLASHES`.
9. **"No response from Tap" now says why**: connection error with the cURL message, or the HTTP
   status and whether the body was empty or not JSON. Tap's `{"error":{...}}` replies (singular,
   used for malformed requests) are read as well as `{"errors":[...]}`.

## Updating from upstream later

Don't let a newer upstream zip overwrite this without re-applying the patches above. Check
upstream's webhook first: if it now verifies with Tap itself, these patches may no longer be needed.
