# Back In Stock Notifier: Design (v1)

Designed on paper before any code. The original notes are in [`images/`](images/), and this file records the final decisions and the reason for each one.

| Page | Contents |
|------|----------|
| [01](images/01-features.webp) | Features v1 and first limits |
| [02](images/02-features-limits.webp) | Admin list, security, unsubscribe, uninstall |
| [03](images/03-user-admin-flow.webp) | Customer and admin flows |
| [04](images/04-data-and-folders.webp) | Data design and folder plan |
| [05](images/05-files-edge-cases.webp) | What each file does, first edge cases |
| [06](images/06-edge-cases.webp) | More edge cases |

## Problem

A WooCommerce product is out of stock, so the customer leaves and the sale is lost.

- The customer leaves an email on the out-of-stock product (or variation).
- When the stock comes back, every waiting customer gets an email automatically.
- The admin can see who is waiting for what, with the most-demanded products on top.

## Limits

1. Variations: only the variation the customer asked for triggers their email.
2. Guests and logged-in users can both subscribe; logged-in users are not asked for their email again.
3. No duplicates: one email, one product, one row.
4. Scale: 5,000 subscribers must not slow down the admin's "Update" button.
5. One email per subscription. Small stock changes (10 → 9 → 8) do not send again.
6. Secure form: nonce, sanitize, validate, spam protection.
7. Unsubscribe link removes only its own subscription.
8. GDPR export/erase: **v2**.
9. Plugin delete: data removal is an explicit choice.

## Data model

Table `{prefix}bisn_subscriptions`

| Column | Type | Why |
|--------|------|-----|
| `id` | bigint, PK | internal only, never shown in links |
| `product_id` | bigint | **variation ID** for variable products (see below) |
| `email` | varchar(100) | |
| `user_id` | bigint, NULL | NULL for guests |
| `status` | varchar(20) | `waiting` / `sent` / `unsubscribed` |
| `token` | char(32) | random, used in the unsubscribe link |
| `created_at` | datetime | |
| `notified_at` | datetime, NULL | when the email went out |

Keys:
- `UNIQUE (product_id, email)`: the **pair** must not repeat, so one person can still wait for many products (limit 3).
- `UNIQUE (token)`
- `KEY (product_id, status)`: makes "waiting subscribers of product X" fast.

**Why the variation ID:** in WooCommerce every variation is its own product, with its own ID and its own stock. Saving the variation ID as `product_id` solves limit 1 without an extra column or extra logic.

**First draft vs final:** the paper draft had `UNIQUE (email)` and no product column. That would let one email subscribe to only one product, ever, and would not record which product it was waiting for.

## Customer flow

1. Product (or chosen variation) is out of stock → the form is shown.
2. Logged-in user → the email is pre-filled.
3. Submit → `POST /bisn/v1/subscribe`:
   - nonce check
   - `sanitize_email` + `is_email` → 400 if invalid
   - product must exist (404) and really be out of stock (reject otherwise)
   - spam: honeypot field + per-IP rate limit (transient)
4. Save with `INSERT … ON DUPLICATE KEY UPDATE status = 'waiting'`, so a repeat submit never adds a row.

**Why REST:** no page reload, and the same pattern as Broken Link Scanner.

## Detecting "back in stock"

Hooks `woocommerce_product_set_stock_status` and `woocommerce_variation_set_stock_status`.

**Why these:** they fire only when the stock **status** changes (outofstock → instock), not on every quantity change. Half of limit 5 is solved by the hook choice.

## Sending emails (automatic, in the background)

The hook does **not** send emails. It only queues an Action Scheduler job for that product, so the admin's save returns at once (limit 4).

Worker, per run:
1. Take 50 `waiting` rows for the product.
2. Check again that the product is still in stock. If it ran out again, stop: rows stay `waiting`.
3. `wp_mail` each one with an unsubscribe link → `sent` + `notified_at`.
4. If more are waiting, queue the next job.

**Why automatic and not an admin button:** the paper draft had the admin press a button. If the admin forgets, customers hear late and the sale is lost. The automation is the product; the admin page is for viewing.

## Status lifecycle

```
          subscribe
              ↓
         [waiting] ── unsubscribe link ──→ [unsubscribed]
              │
   back in stock + email sent
              ↓
           [sent] ── out of stock again + subscribes again ──→ [waiting]
```

Email goes only to `waiting` rows, so stock 0 → 5 → 0 → 5 sends **once** (limit 5).

## Unsubscribe

Link: `?bisn_unsubscribe=<token>` → find the row by token → `unsubscribed`.

**Why a token and not the ID:** an ID can be guessed (45 → 46, which may be someone else's real subscription). A 32-character random token (`wp_generate_password( 32, false )`) cannot (limit 7).

## Admin page

- List: product / variation, waiting count, "View emails". Sorted by waiting count, highest first.
- View → modal with the emails (reuses the React modal + pagination pattern from Broken Link Scanner).

## Edge cases

| Case | Handling |
|------|----------|
| Product deleted | delete its rows on `before_delete_post`; a subscription to nothing means nothing |
| Back in stock, then out again quickly | worker re-checks stock before every batch |
| `wp_mail` fails | row stays `waiting`; the next job retries |
| Same email submitted 3 times | UNIQUE key → 1 row |
| Subscribe to an in-stock product (fake request) | server-side stock check |
| Bot spam | honeypot + rate limit |
| Guest later creates an account | email is the same; the row keeps working |
| Plugin deleted | "Delete data on uninstall" checkbox in settings, read by `uninstall.php` |

**Why a checkbox:** WordPress gives a plugin no chance to show a dialog while it is being deleted, so the choice has to be saved beforehand. This is how WooCommerce and Yoast handle it.

## Classes

```
src/
  Database/SubscriptionsTable.php  all SQL
  Rest/RegisterRoutes.php          /subscribe route
  Rest/SubscribeController.php     validate + save
  Frontend/SubscribeForm.php       form on the product page
  Frontend/Unsubscribe.php         token link
  Woo/StockWatcher.php             stock hook → queue job
  Background/NotifyWorker.php      send one batch
  Email/BackInStockEmail.php       subject and body
  Admin/AdminPage.php (+ React)    list + modal
uninstall.php
```
