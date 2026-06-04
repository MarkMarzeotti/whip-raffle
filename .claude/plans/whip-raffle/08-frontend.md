# 08 — Frontend Templates & Blocks

## Template: `single-vehicle.php`
Custom single post template for the `vehicle` CPT.

Sections (top to bottom):
1. **Gallery** — use existing `image-slider` component with `vehicle_gallery` field
2. **Vehicle header** — Year / Make / Model / Condition badge
3. **Details grid** — Mileage, VIN, description
4. **Raffle status bar**:
   - Progress bar: tickets sold / total
   - Tickets remaining count
   - End date countdown (if `raffle_end_date` set) — JS countdown timer
   - Status badge: Active / Sold Out / Completed
5. **Ticket purchase panel** (conditional):
   - If `active` + user logged in: quantity selector + total price + "Buy Tickets" button
   - If `active` + user NOT logged in: "Log in to buy tickets" prompt
   - If `closed` or `completed`: "This raffle has ended"
6. **My Tickets** (logged-in buyer, active raffle): shows their ticket numbers and count
7. **Winner section** (if `completed`): winning ticket number, Random.org evidence link, winner display name

## ACF Block: `raffle-listing`
File: `acf-blocks/raffle-listing/`

A summary card for use on archive pages, home page, or any Gutenberg layout. Pulls live data for the selected vehicle.

**ACF Fields on the block:**
- `vehicle_post` — post object (filtered to `vehicle` CPT)

**Displays:**
- Lead photo (first gallery image)
- Year / Make / Model
- Price per ticket
- Tickets remaining + mini progress bar
- Status badge (Active / Sold Out / Completed)
- CTA button → single vehicle page

## Pages to Create (as WP Pages with page template or Gutenberg blocks)

### `/raffles/` — Raffle Archive
Uses the `vehicle` CPT archive. Template: `archive-vehicle.php`
- Grid of `raffle-listing` cards
- Filter by status (Active / Completed)
- Filter by vehicle type/make (taxonomy)

### `/submit-vehicle/` — Seller Submission
Formidable form. Fields:
- Contact: name, email, phone
- Vehicle: make, model, year, mileage, VIN, condition, asking price, description
- Optional: photos (Formidable file upload or instruction to email separately)

On submit → email notification to admin. Admin manually creates the vehicle post.

### `/my-tickets/` — Buyer Dashboard
Logged-in only (redirect to login if not). Queries `raffle_purchases` by `user_id`.
- Lists each raffle entered, ticket numbers held, raffle status, link to vehicle
- No purchase action here — purchases happen on the vehicle page

### `/raffle-purchase-complete/` — Post-Stripe Confirmation
Stripe redirects here with `?session_id=`. Page shows:
- "Purchase pending" state (webhook may not have fired yet)
- Refreshes or uses JS polling to confirm status
- Once confirmed: ticket numbers listed, vehicle link

## JS / SCSS

- `acf-blocks/raffle-listing/js/` — hydrate live ticket count via REST
- `single-vehicle.php` inline script or `acf-blocks/` JS for:
  - Stripe Checkout redirect (`ajax → session_url → window.location`)
  - Countdown timer for end date
  - Quantity input validation (max = tickets remaining)
