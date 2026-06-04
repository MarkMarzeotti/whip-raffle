# 03 — ACF Field Groups

All field groups are created as JSON files in `acf-json/`.

## Vehicle Details
Attached to: `vehicle` CPT

| Field Key | Label | Type | Notes |
|-----------|-------|------|-------|
| `vehicle_make` | Make | text | e.g. Ford |
| `vehicle_model` | Model | text | e.g. Bronco |
| `vehicle_year` | Year | number | 4-digit |
| `vehicle_mileage` | Mileage | number | |
| `vehicle_vin` | VIN | text | |
| `vehicle_condition` | Condition | select | Excellent / Good / Fair / Project |
| `vehicle_gallery` | Gallery | gallery | Return: array of IDs |
| `vehicle_description` | Description | wysiwyg | |

## Raffle Settings
Attached to: `vehicle` CPT

| Field Key | Label | Type | Notes |
|-----------|-------|------|-------|
| `raffle_target_price` | Target Price | number | Seller's ask in dollars |
| `raffle_ticket_price` | Ticket Price | number | Cost per ticket in dollars |
| `raffle_total_tickets` | Total Tickets | number | Auto-calculated (target ÷ ticket price); admin can override |
| `raffle_end_date` | End Date/Time | date_time_picker | Optional; blank = sell-out-only mode |
| `raffle_platform_fee_pct` | Platform Fee % | number | Prefilled from global option; overridable per listing |
| `raffle_seller_user_id` | Seller User ID | number | WP user ID linked to this vehicle |
| `raffle_winner_user_id` | Winner User ID | number | Set after draw |
| `raffle_winning_ticket_num` | Winning Ticket # | number | Set after draw |
| `raffle_draw_evidence_url` | Draw Evidence URL | url | Random.org permalink or description |

## Global Options
Attached to: ACF Options page (add new options page `raffle-settings`)

| Field Key | Label | Type | Notes |
|-----------|-------|------|-------|
| `default_ticket_price` | Default Ticket Price | number | Pre-fills new listings |
| `platform_fee_percentage` | Platform Fee % | number | Default 10 |
| `stripe_webhook_secret` | Stripe Webhook Secret | text | Password field; used to verify Stripe webhooks |
| `raffle_terms_page` | Terms & Conditions Page | page_link | Linked on checkout |

## Notes

- `raffle_total_tickets` recalculates on `save_post_vehicle` whenever target price or ticket price changes (see `includes/raffle-hooks.php`)
- `raffle_seller_user_id` is set by admin when processing a vehicle submission, not by the seller themselves
