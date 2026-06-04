# 04 — User Roles & Auth

## Philosophy

No custom WP admin role for sellers. All content editing (photos, description, raffle settings) is done by admin. Sellers are standard registered users linked to a vehicle post via `raffle_seller_user_id` ACF field.

## User Types

### Buyer
- Standard WP subscriber (or Simple Membership level: "Buyer")
- Can: view raffles, purchase tickets, view their own ticket history
- Cannot: edit any post, access WP admin

### Seller
- Same WP account as a buyer (sellers are users whose email/info is attached to a vehicle listing)
- No elevated WP permissions — the link is purely in the vehicle post meta (`raffle_seller_user_id`)
- The seller's contact info, payout info, etc. is collected via the Formidable submission form — not stored in WP user meta necessarily (or can be added as user meta by admin)

### Admin
- Standard WP administrator
- Approves submissions, uploads photos, edits all content, initiates draws, manages raffles

## Registration & Login

**Simple Membership** handles:
- Buyer registration (free)
- Login wall — guests can browse but are prompted to log in before buying tickets
- Password reset
- Account page

## Vehicle Submission Flow (no WP login required to submit)

1. Seller fills out Formidable form at `/submit-vehicle/` (can be anonymous or logged-in)
2. Admin receives email notification with submission details
3. Admin creates the `vehicle` post, sets status to `pending-review`
4. If seller wants to track their raffle, admin creates/links a WP user account and sets `raffle_seller_user_id`
5. Admin uploads photos, writes description, sets pricing
6. Admin approves → status moves to `active`

## Open Questions

- Should sellers be able to submit only if logged in (so we can auto-link the user), or allow anonymous submissions?
- Do sellers get a dashboard to see their raffle status, or is that handled via email updates?
