# 09 — Admin Tools

## File: `includes/admin.php` (extend existing)

## "Raffles" Admin Menu

Top-level menu item: "Raffles" with submenus:
- All Vehicles → filtered vehicle list
- Pending Review → `post_status=pending-review`
- Active Raffles → `post_status=active`
- Completed → `post_status=completed`
- Purchases → custom page showing `raffle_purchases` table with search/filter

## Vehicle List Table Enhancements

Add custom columns to the `vehicle` CPT admin list:
- **Status** — badge (Pending / Active / Closed / Completed)
- **Tickets** — `X sold / Y total`
- **Revenue** — `X sold × ticket_price`
- **Payout** — `calculate_seller_payout()`
- **End Date** — if set, show date; show "Expired" if past and still active

Row actions:
- **Approve & Activate** — moves from `pending-review` to `active` (calls `Raffle_Manager::activate()`)
- **Close Raffle** — moves to `closed` (calls `Raffle_Manager::close()`)
- **View Purchases** — link to purchase list filtered to this vehicle

## Metabox: Raffle Tools
On the `vehicle` edit screen. Always visible. Shows:

**Stats section** (live, read from DB):
- Tickets sold / total
- Revenue collected
- Seller payout estimate
- Buyer count (unique users)

**Draw section** (only visible when status = `closed`):
- Total tickets: N
- Range: 1 – N
- "Fetch number from Random.org" button (calls Random.org API, shows result + permalink)
- OR: Manual number entry field
- "Record Winner" button → calls `Raffle_Manager::draw_winner()`
- After draw: shows winner name, email, ticket number

**Recalculate button**:
- Recalculates `raffle_total_tickets` from current target price / ticket price

## Purchases Admin Page

Custom admin table page (`wp-admin/admin.php?page=raffle-purchases`) using `WP_List_Table`:
- Columns: Vehicle, Buyer, Qty, Ticket Numbers, Amount, Status, Date
- Filterable by vehicle, user, status
- Row action: **Refund** — initiates Stripe refund + frees ticket numbers

## Notifications on Save
When admin saves a vehicle post with pricing fields:
- Admin notice: "Raffle: 500 tickets at $20.00 each = $10,000.00 target"
- Validates: target price divisible by ticket price (or shows fractional warning)
