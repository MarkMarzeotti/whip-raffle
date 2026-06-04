# Whip Raffle — Build Plan Index

Vehicle raffle platform on the Digital Impulse WordPress theme. Each plan file covers one area and can be refined independently.

## Sections

| # | File | Status |
|---|------|--------|
| 01 | [Data Model & Post Types](01-data-model.md) | Draft |
| 02 | [Ticket Storage](02-ticket-storage.md) | Draft |
| 03 | [ACF Field Groups](03-acf-fields.md) | Draft |
| 04 | [User Roles & Auth](04-user-roles.md) | Draft |
| 05 | [Raffle Logic & State Machine](05-raffle-logic.md) | Draft |
| 06 | [Winner Drawing System](06-winner-draw.md) | Draft |
| 07 | [Payment Integration](07-payment.md) | Draft |
| 08 | [Frontend Templates & Blocks](08-frontend.md) | Draft |
| 09 | [Admin Tools](09-admin-tools.md) | Draft |
| 10 | [Notifications](10-notifications.md) | Draft |
| 11 | [Build Order](11-build-order.md) | Draft |

## Key Decisions Made

- Sellers submit via Formidable form; admin handles all content/photos — sellers have no WP admin access
- Ticket storage: custom DB table (one row per purchase transaction, not per ticket)
- Ticket numbers: unique random integers assigned per ticket at purchase, stored in a separate numbers table
- Three close conditions: all sold out, time limit expires, admin manually closes
- Platform takes % cut of total ticket revenue
- Buyer auth: registered users only (Simple Membership)
- Draw system is intentionally decoupled — see [06-winner-draw.md](06-winner-draw.md)
