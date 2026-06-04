# 02 — Ticket Storage

## Schema

Two tables. Created on `after_switch_theme` in `includes/raffle-install.php`.

### `{prefix}raffle_purchases`
One row per transaction. A buyer purchasing 10 tickets = 1 row.

```sql
CREATE TABLE {prefix}raffle_purchases (
  id              bigint(20)    NOT NULL AUTO_INCREMENT,
  vehicle_id      bigint(20)    NOT NULL,
  user_id         bigint(20)    NOT NULL,
  quantity        int(11)       NOT NULL DEFAULT 1,
  stripe_session  varchar(255)  NOT NULL,
  stripe_intent   varchar(255)  DEFAULT NULL,
  status          varchar(50)   NOT NULL DEFAULT 'pending',
  -- status values: pending | completed | refunded
  created_at      datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY vehicle_id (vehicle_id),
  KEY user_id (user_id),
  KEY stripe_session (stripe_session)
);
```

### `{prefix}raffle_ticket_numbers`
One row per ticket number. Created at payment confirmation, not at checkout open.

```sql
CREATE TABLE {prefix}raffle_ticket_numbers (
  id           bigint(20)  NOT NULL AUTO_INCREMENT,
  vehicle_id   bigint(20)  NOT NULL,
  purchase_id  bigint(20)  NOT NULL,
  ticket_num   int(11)     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY vehicle_ticket (vehicle_id, ticket_num),
  KEY purchase_id (purchase_id)
);
```

## Ticket Number Assignment

Ticket numbers are in the range **1 to `raffle_total_tickets`** (not sequential — assigned randomly).

On `Ticket_Manager::confirm_purchase()`:
1. Lock the vehicle row (or use a DB transaction) to prevent duplicate numbers
2. Fetch already-assigned numbers for this vehicle
3. Generate N unique random integers from the remaining pool
4. Insert rows into `raffle_ticket_numbers`

Because numbers are random (not sequential), a buyer who purchases 10 of 500 tickets gets 10 numbers scattered across 1–500, not 1–10. This is important for trust — early buyers don't have a structural advantage.

## Querying

- **Tickets sold**: `SUM(quantity)` from `raffle_purchases` where `vehicle_id` + `status = completed`
- **Tickets remaining**: `raffle_total_tickets` ACF field − tickets sold
- **Winner lookup**: given drawn number → `SELECT purchase_id FROM raffle_ticket_numbers WHERE vehicle_id = X AND ticket_num = Y` → get `user_id` from `raffle_purchases`
- **Buyer's ticket count**: `SUM(quantity)` filtered by `user_id`
- **Buyer's ticket numbers**: JOIN both tables on `purchase_id`

## Auditability

All ticket numbers are stored permanently. Even after a raffle completes, admins (and optionally the public) can see every ticket number and its owner. This is a key trust feature — nothing is ephemeral.
