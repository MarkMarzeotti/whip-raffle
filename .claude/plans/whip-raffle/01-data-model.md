# 01 — Data Model & Post Types

## Custom Post Types

### `vehicle` — the raffle listing
File: `includes/post-types.php` (extend existing)

- `public: true`
- Supports: title, editor, thumbnail, custom-fields
- Archive at `/raffles/`
- Custom statuses (registered via `register_post_status`):
  - `pending-review` — submitted, awaiting admin action
  - `active` — tickets on sale
  - `closed` — raffle ended, winner being drawn or no winner possible
  - `completed` — winner drawn and notified

### Custom Post Statuses
File: `includes/raffle-hooks.php`

```php
register_post_status( 'pending-review', [ 'label' => 'Pending Review', ... ] );
register_post_status( 'active', [ 'label' => 'Active', ... ] );
register_post_status( 'closed', [ 'label' => 'Closed', ... ] );
register_post_status( 'completed', [ 'label' => 'Completed', ... ] );
```

## Custom Taxonomies
File: `includes/taxonomies.php` (extend existing)

- `vehicle_make` — hierarchical (Ford, Chevrolet, Porsche, etc.)
- `vehicle_type` — hierarchical (Car, Truck, SUV, Motorcycle, Other)
