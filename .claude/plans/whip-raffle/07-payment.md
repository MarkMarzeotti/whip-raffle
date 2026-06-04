# 07 — Payment Integration

## Strategy

WP Simple Pay Pro 3 is already installed and has Stripe configured. Rather than creating a WP Simple Pay form per vehicle (unmanageable at scale), write a custom Stripe Checkout session flow that reuses WP Simple Pay's stored API keys.

## File: `includes/raffle-payment.php`
Auto-included via the standard `includes/` auto-loader.

## Checkout Flow

1. Buyer selects quantity on the raffle page and clicks "Buy Tickets"
2. JS POSTs to `wp_ajax_raffle_buy_tickets` with: `vehicle_id`, `quantity`, `nonce`
3. PHP handler validates:
   - Nonce valid
   - User is logged in
   - Vehicle status is `active`
   - `quantity >= 1`
   - `quantity <= get_tickets_remaining()`
4. Creates Stripe Checkout Session:
   - Line item: `ticket_price × quantity`
   - Metadata: `vehicle_id`, `user_id`, `quantity`
   - Success URL: `/raffle-purchase-complete/?session_id={CHECKOUT_SESSION_ID}`
   - Cancel URL: back to vehicle page
5. Calls `Ticket_Manager::record_purchase()` with `status = pending`
6. Returns JSON `{ session_url }` → JS redirects

## Webhook Handler

**Endpoint**: `POST /wp-json/raffle/v1/webhook`  
Registered via `register_rest_route()` in `raffle-payment.php`

Handles:
- `checkout.session.completed` → `Ticket_Manager::confirm_purchase( $session_id )`
- `checkout.session.expired` → delete pending row from `raffle_purchases`

**Signature verification**: reads `stripe_webhook_secret` from ACF options → `\Stripe\Webhook::constructEvent()`

## API Key Access

WP Simple Pay Pro stores Stripe keys in wp_options. Access via:
```php
$secret_key = get_option( 'simpay_settings' )['keys']['secret_key'] ?? '';
// OR use their helper if available:
$secret_key = simpay_get_secret_key();
```

## Race Condition: Overselling

Between the time a user opens checkout and the webhook fires, another buyer could fill the remaining tickets. Two safeguards:

1. **At checkout creation**: check `get_tickets_remaining()` before creating session; reject if insufficient
2. **At `confirm_purchase()`**: check again inside a DB transaction before `assign_ticket_numbers()`; if tickets are now insufficient, refund via Stripe API and mark purchase `refunded`

## Refunds

Admin-initiated only. Add a "Refund" action to the purchase list in admin tools (see [09-admin-tools.md](09-admin-tools.md)). Calls `\Stripe\Refund::create()` and sets purchase `status = refunded`. Ticket numbers are freed (deleted from `raffle_ticket_numbers`).
