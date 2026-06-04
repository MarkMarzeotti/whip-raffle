# 06 — Winner Drawing System

The draw is the highest-trust moment on the site. It must be:
- **Transparent** — everyone can see every ticket number before the draw
- **Independently verifiable** — the winning number comes from a source outside our control
- **Auditable** — the result is permanently recorded with evidence

This system is intentionally decoupled from the rest of the raffle logic. No automatic drawing. A human initiates it.

---

## How Ticket Numbers Work

Each purchased ticket is assigned a unique random integer in the range **1 to N** (where N = total tickets for that vehicle). Numbers are assigned at payment confirmation, not at checkout. Multiple-ticket buyers receive multiple scattered numbers.

Before the draw, the full list of ticket numbers + buyer usernames can be published (anonymized or full — TBD) on the raffle listing page so anyone can verify their numbers are in the pool.

---

## Drawing Options (pick one per raffle)

### Option A — Random.org (Recommended default)
Admin visits [random.org/integers](https://www.random.org/integers/) live on stream, generates 1 number between 1 and N, shows the result on camera. Then enters the number into the admin draw form.

**Pros**: Widely recognized as trustworthy, no code to maintain, works live on FB/Instagram.  
**Cons**: Requires a human to read the number correctly.

The system can also call the Random.org API directly from the admin draw screen, pre-filled with the correct range, and display the result with a permalink to the Random.org result page as permanent evidence.

### Option B — Live On-Screen Event
Use a physical spinner, wheel, or drum on camera. Numbers written on ping-pong balls or similar. Admin enters the winning number after the draw.

**Pros**: Most theatrical, great for social.  
**Cons**: Doesn't scale, error-prone for large N.

### Option C — Provably Fair (Future)
Before the raffle closes, admin commits to a secret seed by publishing `SHA256(seed)` on the raffle page. After close, they reveal the seed. Winning number = `abs(SHA256(seed + close_timestamp)) % N + 1`. Anyone can verify.

**Pros**: Mathematically provable, no live draw needed.  
**Cons**: Technical, harder to explain to buyers.

---

## Admin Draw UI

File: metabox on `vehicle` edit screen (extends `includes/admin.php`)

Only visible when raffle status is `closed`. Shows:
- Total tickets issued: **N**
- Ticket range: **1 – N**
- "Generate via Random.org" button — calls Random.org API with correct range, displays number + a link to the result page to screenshot
- OR manual number entry field: "Enter winning number"
- On submit:
  - Validates number is in range 1–N
  - Looks up `raffle_ticket_numbers` to find the winning purchase + user
  - Stores `raffle_winner_user_id` in ACF field
  - Stores `raffle_winning_ticket_num` and `raffle_draw_evidence_url` (Random.org permalink or description) in post meta
  - Sets status to `completed`
  - Fires `raffle_winner_selected` action (triggers notifications)

---

## Public Transparency

On the single vehicle page (after raffle closes):
- Show the winning ticket number
- Show the Random.org evidence link (if used)
- Show the winner's display name (username or first name, TBD)
- Full ticket number roster available (anonymized if needed) — all buyers can verify their numbers were in the pool

---

## Files

- Draw UI metabox: `includes/admin.php` (new metabox section)
- Draw logic: `includes/classes/class-raffle-manager.php` → `draw_winner( $vehicle_id, $winning_number )`
- Random.org API call: `includes/raffle-payment.php` or a dedicated `includes/raffle-draw.php`
- Evidence storage: post meta fields `raffle_winning_ticket_num`, `raffle_draw_evidence_url`

---

## Open Questions

- Should the ticket number roster be public (anyone can see who holds which numbers) or private (only admin)?
- Should we anonymize buyer names in the public roster, showing only a partial name or user ID?
- Do we want to support Option C (provably fair) from launch, or add it later?
