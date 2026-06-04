# 11 — Build Order

Build in dependency order. Each phase can be refined in its plan file before implementation.

## Phase 1 — Foundation
- [ ] `includes/raffle-install.php` — Create `raffle_purchases` and `raffle_ticket_numbers` DB tables
- [ ] `includes/post-types.php` — Register `vehicle` CPT + custom post statuses
- [ ] `includes/taxonomies.php` — Register `vehicle_make`, `vehicle_type`

## Phase 2 — Data
- [ ] `acf-json/` — ACF field group JSON for Vehicle Details, Raffle Settings, Global Options
- [ ] Add ACF options page for raffle global settings

## Phase 3 — Core Logic
- [ ] `includes/classes/class-raffle-manager.php` — State machine, close/draw logic
- [ ] `includes/classes/class-ticket-manager.php` — Purchase recording, ticket number assignment
- [ ] `includes/raffle-hooks.php` — WP hooks, post status transitions, WP Cron setup

## Phase 4 — Payment
- [ ] `includes/raffle-payment.php` — Stripe Checkout session, webhook endpoint, refund handling

## Phase 5 — Admin Tools
- [ ] Extend `includes/admin.php` — Raffles menu, vehicle list columns, row actions
- [ ] Raffle metabox (stats + draw tool) on vehicle edit screen
- [ ] Purchases admin list table

## Phase 6 — Frontend
- [ ] `single-vehicle.php` — Vehicle display + ticket purchase panel
- [ ] `acf-blocks/raffle-listing/` — Summary card block
- [ ] `archive-vehicle.php` — Raffle archive/listing page
- [ ] `/my-tickets/` page template
- [ ] `/raffle-purchase-complete/` page template
- [ ] `/submit-vehicle/` Formidable form (configure in WP admin, not code)

## Phase 7 — Notifications
- [ ] `includes/raffle-notifications.php` — All email triggers

## Phase 8 — QA
- [ ] End-to-end test with Stripe test mode
- [ ] Edge cases: oversell race condition, raffle with no tickets sold, invalid draw numbers
- [ ] Verify ticket number uniqueness under concurrent purchases
- [ ] Verify Random.org draw flow

## Notes

- Do NOT ship until Stripe webhook is tested end-to-end in test mode
- Phase 6 frontend can be developed with dummy data before payment is live
- The draw tool (Phase 5) should be reviewed by the client before going live — it's the highest-trust feature
