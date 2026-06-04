# 10 — Notifications

All emails sent via `wp_mail()`. WP Mail SMTP is already installed — configure it to route through a transactional email provider (SendGrid, Mailgun, Postmark).

## Triggers & Recipients

| Event | Recipient | Subject |
|-------|-----------|---------|
| Vehicle submission form submitted | Admin | "New vehicle submission: [Make Model Year]" |
| Raffle activated (admin approves) | Seller (if user linked) | "Your [Make Model Year] raffle is now live!" |
| Ticket purchase confirmed | Buyer | "You're in! Your [Make Model] tickets" |
| Raffle sold out (all tickets sold) | Admin | "Raffle sold out: [Make Model Year] — ready to draw" |
| Raffle expired (end date passed) | Admin | "Raffle expired: [Make Model Year] — ready to draw" |
| Winner drawn | Winner | "You won the [Make Model Year] raffle!" |
| Winner drawn | Seller | "Your [Make Model Year] raffle is complete — here's what happens next" |

## Email Content

**Buyer ticket confirmation:**
- Vehicle name + link
- Tickets purchased: N
- Their ticket numbers (listed)
- Raffle end date (if set)
- Link to /my-tickets/

**Winner email:**
- Vehicle details
- Winning ticket number
- Next steps for claiming the vehicle (TBD — manual process)
- Contact info or instructions

**Seller completion email:**
- Vehicle details
- Total revenue collected
- Platform fee deducted
- Their payout amount
- Next steps (TBD — how they receive payment)

## Implementation

File: `includes/raffle-notifications.php` (new, auto-included)

Hook into:
- `raffle_winner_selected` action → send winner + seller emails
- `raffle_closed` action → send admin notification
- `Ticket_Manager::confirm_purchase()` return → send buyer confirmation
- Formidable form submission hook → send admin notification of new vehicle submission

## Open Questions

- What are the next steps after a winner is drawn? (how does the vehicle/payment transaction happen?)
- Should buyers be notified when a raffle they're in is about to expire?
- Should there be a waitlist for sold-out raffles?
