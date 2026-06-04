# 05 — Raffle Logic & State Machine

## States

```
pending-review → active → closed → completed
                       ↘ closed (no tickets sold, admin closes)
```

- **pending-review**: Submitted, awaiting admin content work and approval
- **active**: Tickets on sale; `raffle_total_tickets` set; optionally has end date
- **closed**: Raffle ended (sold out, time expired, or manually closed); ready for draw
- **completed**: Winner drawn and recorded

## Class: `Impulse\Raffle_Manager`
File: `includes/classes/class-raffle-manager.php`
Singleton — initialized in `includes/setup.php`

### Methods

**`activate( int $vehicle_id ): void`**
- Sets status to `active`
- Records `raffle_activated_at` in post meta (timestamp)
- Validates that `raffle_total_tickets` > 0 and `raffle_ticket_price` > 0

**`get_tickets_sold( int $vehicle_id ): int`**
- `SELECT SUM(quantity) FROM raffle_purchases WHERE vehicle_id = X AND status = 'completed'`

**`get_tickets_remaining( int $vehicle_id ): int`**
- `raffle_total_tickets` ACF field − `get_tickets_sold()`

**`check_completion( int $vehicle_id ): void`**
- Called after every confirmed ticket purchase
- If `get_tickets_remaining() <= 0` → `close( $vehicle_id )`
- Also called by WP Cron — if `raffle_end_date` is set and is in the past → `close( $vehicle_id )`

**`close( int $vehicle_id ): void`**
- Sets status to `closed`
- Records `raffle_closed_at` in post meta
- Fires `raffle_closed` action hook
- Note: does NOT draw a winner — that is always a manual admin step (see [06-winner-draw.md](06-winner-draw.md))

**`record_winner( int $vehicle_id, int $winning_number ): array|WP_Error`**
- **Does NOT generate a random number.** The winning number is always supplied externally by an admin (see [06-winner-draw.md](06-winner-draw.md))
- Looks up `raffle_ticket_numbers` for `vehicle_id` + `ticket_num = $winning_number`
- If found: stores `raffle_winner_user_id` + `raffle_winning_ticket_num` in post meta/ACF, sets status to `completed`
- If not found (number out of range or unassigned): returns `WP_Error` — admin must re-enter
- Fires `raffle_winner_selected` action hook on success
- Returns `[ 'user_id' => X, 'purchase_id' => Y ]` on success

**`calculate_seller_payout( int $vehicle_id ): float`**
- `(tickets_sold × ticket_price) × (1 − fee_pct / 100)`

## Class: `Impulse\Ticket_Manager`
File: `includes/classes/class-ticket-manager.php`

### Methods

**`record_purchase( int $vehicle_id, int $user_id, string $session_id, int $quantity ): int`**
- Inserts into `raffle_purchases` with `status = pending`
- Returns inserted row ID

**`confirm_purchase( string $session_id ): void`**
- Sets `status = completed` on the matching purchase row
- Calls `assign_ticket_numbers()` for this purchase
- Calls `Raffle_Manager::check_completion()` on the vehicle

**`assign_ticket_numbers( int $purchase_id ): void`**
- DB transaction: fetch unassigned numbers for this vehicle, pick N at random, insert into `raffle_ticket_numbers`
- Uses `SELECT ... FOR UPDATE` or table-level advisory lock to prevent race conditions

**`get_user_ticket_count( int $vehicle_id, int $user_id ): int`**
- `SUM(quantity)` for completed purchases by this user on this vehicle

**`get_user_ticket_numbers( int $vehicle_id, int $user_id ): array`**
- JOIN `raffle_purchases` + `raffle_ticket_numbers` to return array of ticket numbers

## WP Cron
File: `includes/raffle-hooks.php`

- Schedule: `hourly` (or custom `raffle_check_interval` — every 5 min for active raffles)
- Hook: `raffle_check_active_raffles`
- Callback: queries all `active` vehicles with a non-null `raffle_end_date` in the past → calls `Raffle_Manager::close()` on each
