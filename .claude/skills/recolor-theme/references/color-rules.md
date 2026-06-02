# Color relationship rules

This is the maintained rule set for recoloring the Impulse theme. It defines what
every paint role should resolve to in each theme, how to derive colors the palette
doesn't supply, and the accessibility floors that must always hold. Treat it as the
source of truth and keep it current as rules are refined.

> **This spec is implemented by `scripts/recolor.py`.** That generator is the
> default path for recoloring; this document is its specification and the reference
> for any hand edits. When you change a relationship rule here, update `recolor.py`
> to match (and vice-versa) so the two never drift.

## Table of contents

1. Accessibility floors (non-negotiable)
2. The three themes and the inversion principle
3. Inputs: the roles you assign from the palette
4. Derivation toolbox (how to make adjacent shades)
5. Role-by-role mapping
6. Worked example (the theme's own defaults)

---

## 1. Accessibility floors (non-negotiable)

WCAG AA, per CLAUDE.md. These are floors, not targets — aim higher when easy.

- **Body / normal text vs its background: ≥ 4.5:1.** Applies to `text-body`,
  `text-link`, `text-supertext`, form text/placeholder, menu items.
- **Large text & headings vs background: ≥ 3:1** (≥24px, or ≥19px bold). `text-heading`
  usually qualifies, but prefer ≥4.5:1 anyway since headings are brand-defining.
- **Button text vs button background: ≥ 4.5:1** — in BOTH resting and hover states,
  in every theme. This is the most common failure with the dark-theme inversion.
- **UI / non-text (borders, focus rings, icons that convey meaning) vs adjacent
  color: ≥ 3:1.** `general-line`, focus `general-action`, meaningful icons.
- **Decorative-only graphics** (shape-1/2, star rating) are exempt from contrast,
  but should still be visible against the surface — don't make them vanish.

If a palette color fails a floor for the role you want it in, **nudge it to an
adjacent shade until it passes** (see §4). Never ship a failing pair. Always tell
the user when you adjusted a color and why.

A quick rule of thumb before you even compute ratios: **light theme = dark text,
dark theme = light text.** If you ever find yourself putting a dark value on the
`dark` theme's surface or a light value on `white`/`light`, stop.

---

## 2. The three themes and the inversion principle

A theme is the *context a section sits in*, selected via `data-theme`.

| Theme | Surface (`general-bg`) | Text | Buttons |
|-------|------------------------|------|---------|
| `white` | white / near-white | dark | "filled" (brand-color bg, light text) |
| `light` | pale tint of a neutral/brand | dark (same as white) | "filled" (same as white) |
| `dark` | deep color (navy/near-black) | light (white/near-white) | **inverted** |

**`white` and `light` are siblings.** Their text colors are identical; only the
surface differs (white vs a pale tint), and box surfaces swap (see `general-box-bg`).
Assign them together.

**`dark` is the inversion.** On dark:
- Text becomes light (white or near-white, or white at reduced alpha for secondary text).
- A **primary button inverts**: its background becomes light (white) and its text/icon
  becomes the brand color — the mirror of the light themes, where the bg is the brand
  color and text is white. Hover still moves toward the brand-hover color.
- Secondary (outline) buttons switch their border/text from brand-color to white;
  on hover the fill becomes white and the text becomes the brand color.
- Lines/borders become white at low alpha instead of a gray tint.
- Box surfaces become white at low alpha (a subtle lift off the dark bg) instead of
  a solid tint.

Hold the inversion in mind whenever a role differs between `dark` and the light pair.

---

## 3. Inputs: the roles you assign from the palette

From the 3-5 hex values, you (with the user's confirmation) name these:

- **primary** — main brand/action color. The hue that carries the brand.
- **accent** — secondary highlight used sparingly (graphics, emphasis). May equal
  primary if only one strong color exists.
- **dark-surface** — the deep background for the `dark` theme. Use a palette color
  only if it's genuinely deep/low-lightness; otherwise derive from primary (darken
  + desaturate toward a near-neutral deep tone).
- **neutral-text** — the dark color used for body text on light themes. A supplied
  near-black/dark-gray, else derived.
- **light-surface** — the surface behind `light` sections. By default a pale,
  near-white tint (a hint of hue, not a fill). It has a **tint level** (`none` /
  `soft` / `bold`, the `--surface-tint` flag): `none` washes almost to white (the
  historical default); `soft` keeps a gentle visible wash; `bold` keeps a genuine
  pastel (e.g. a real sky blue). A bolder level is legitimate when the user wants the
  *page itself* to carry color — it is still a pale pastel, never a saturated/loud
  mid-tone fill. Whatever level is chosen, every foreground (text, links, buttons,
  states) is derived against this surface, so AA holds automatically; the level only
  changes how much hue the page shows, not the accessibility guarantees.

States `success` and `warning` are usually NOT in a brand palette; default to
sensible green/red (see §5) unless the user supplies them.

### Filling the gaps — synthesizing neutrals

A provided palette almost never includes white, grey, or black, but the theme
can't work without them. Don't leave those roles on the old colors — synthesize
them from the palette so the result is cohesive:

- **White** is always the `white` theme background. Use pure/near `#ffffff`.
- **Near-black text**: if the palette has a color with lightness < ~0.30, use the
  darkest one as body text on light themes. If it doesn't, synthesize a near-black
  faintly tinted toward the dominant/dark-surface hue (e.g. lightness ~0.11, low
  saturation) so it reads as part of the scheme rather than a flat `#000`.
- **Greys** (lines, borders, muted fills): derive by mixing the text color toward
  white (e.g. ~80% white for a light hairline on the white theme, less on light),
  and use white-at-low-alpha on the dark theme.
- **Light surface**: prefer a provided light-ish color, but push it to a genuinely
  pale tint — high lightness, gently reduced saturation — so it reads as
  "near-white with a hint of hue" and dark text clears AA on it. Lightening a
  saturated light color (a sky blue, a mint) is exactly the move here; don't use a
  mid-tone color as a page background. If nothing in the palette is lightish,
  synthesize a near-white tint of the dominant hue.
- **Use what you're given**: aim to place each provided color in a sensible role
  (primary / accent / secondary-graphics / dark-surface / light-surface) rather
  than dropping any. Synthesize only the neutrals the palette is missing.

---

## 4. Derivation toolbox

When the palette doesn't supply a color, build an adjacent one:

- **Hover (brighter):** lighten the base ~12-18% (or mix ~15% white). Used for
  primary/secondary/tertiary/icon hover backgrounds and link hover. **Watch the
  trap:** lightening a mid-tone brand color often drops white button text below
  4.5:1 on the hover state (the shipped theme's `#9061ff` hover with white text is
  only 3.93:1 — a real failure). If a lightened hover fails AA against its text,
  either lighten less, or *darken* the base for hover instead, or keep the text
  white only while the hover stays dark enough. Always re-check the hover pair, not
  just the resting pair.
- **Hover on already-light buttons (dark theme primary):** the white bg can move to
  the brand-hover color with white text, mirroring the light-theme hover.
- **Light-surface tint:** take the neutral (or primary), push lightness to ~95-97%
  and saturation very low. Result reads as "almost white with a hint of hue."
- **Box surface on light themes:** on `white`, box = the light-surface tint; on
  `light`, box = pure white. (They swap so cards separate from the page.)
- **Box surface on dark:** white at ~10% alpha (`rgba(255,255,255,0.1)`).
- **Lines:** on `white`, a light gray tint (~15% darker than surface); on `light`, a
  slightly stronger gray; on `dark`, white at ~20% alpha.
- **Overlays:** the surface color (white for white/light contexts, black or the
  deep color for dark) at the alpha already used by each overlay var — preserve the
  existing alpha values, just swap the base color.
- **Supertext / secondary text:** the heading color (light themes) or white (dark)
  at ~70-80% alpha.
- **Accessible nudge:** if a pairing fails AA, move the *text* color toward the
  surface's opposite end (darken text on light, lighten text on dark) in small steps
  and re-check, or darken/lighten the *surface* if the text is brand-critical.

Keep derived shades in the same hue family as their source so the scheme stays
coherent — adjust lightness/saturation/alpha, not hue (except when desaturating a
loud color into a usable neutral surface).

---

## 5. Role-by-role mapping

Format: **role** — `white` / `light` / `dark`. "→" means derived.

### Backgrounds & surfaces
- **general-bg**, **general-body-bg** — near-white / light-surface tint / dark-surface.
- **general-box-bg** — light-surface tint / white / white@10% alpha.
- **general-box-bg-sticky-media** — light-surface tint / faint neutral@~7% / black@~17%.
- **general-form-field-bg** — light-surface tint / white / white.

**When the light-surface is tinted (`soft`/`bold`), foreground panels change.** The
mappings above (a tinted card on the white page, a white card on the light page) read
fine when the surface is near-white, but become a jarring jump once the page carries
real color. So when tinted: derive each panel as a *gentle offset from its own page*
instead — `general-box-bg`/`-sticky-media` on white become a faint hint of the tint
(≈`mix(white, light-surface, 0.4)`), the box on the light page lifts just slightly
toward white (≈`mix(light-surface, white, 0.35)`) so it still separates, and the
white-theme form field stays crisp **white** (a field should read as a clean place to
type, not carry the page tint). A card should barely lift off the surface, not contrast
with it. At `none` the historical mappings are unchanged.

### Text
- **text-heading** — neutral-dark or a deep primary-derived navy / same / white.
- **text-body** — neutral-text (dark gray) / same / white.
- **text-supertext** — heading@~80% alpha / same / white@~70%.
- **text-form-placeholder-text** — a mid neutral (must still read in fields) / same / same.

### Links
- **text-link** — primary / primary / white.
- **text-link-hover** — primary-hover (lighter) / same / primary-hover.

### Primary action (theme-agnostic accents)
- **general-action** — primary / primary / primary.
- **general-action-hover** — primary-hover / same / same.

### Buttons — PRIMARY (filled)
- **buttons-primary-bg** — primary / primary / **white** (inverted).
- **buttons-primary-bg-hover** — primary-hover / same / primary-hover.
- **buttons-primary-text** — white (or whatever clears AA on primary) / same / **primary** (inverted).
- **buttons-primary-text-hover** — white / same / white.
- **buttons-primary-icon** — matches text / matches text / **primary** (inverted).
- **buttons-primary-icon-hover** — white / same / white.
- **buttons-primary-border / -hover** — transparent (`rgba(255,255,255,0)`) resting;
  hover border = primary-hover. (Borders mostly transparent on filled buttons.)

### Buttons — SECONDARY (outline)
- **buttons-secondary-bg** — transparent all themes.
- **buttons-secondary-bg-hover** — primary / primary / **white** (inverted).
- **buttons-secondary-border / -text / -icon** — primary / primary / **white** (inverted).
- **buttons-secondary-*-hover** (border/text/icon) — on hover the fill appears, so
  text/icon become the color that contrasts the fill: white on light themes,
  **primary** on dark.

### Buttons — TERTIARY (text/underline style)
- **buttons-tertiary-bg / -bg-hover / -border** — transparent all themes.
- **buttons-tertiary-text / -icon** — primary / primary / white.
- **buttons-tertiary-text-hover / -icon-hover / -border-hover** — primary-hover all themes.

### Buttons — ICON BUTTON (filled circle)
- **buttons-icon-button-bg** — primary / primary / primary (NOT inverted; stays filled).
- **buttons-icon-button-bg-hover** — primary-hover all themes.
- **buttons-icon-button-icon / -icon-hover** — white all themes (must clear AA on primary).
- **buttons-icon-button-border / -hover** — transparent resting; primary-hover on hover.

### Lines & accents
- **general-line** — light gray tint / stronger gray / white@20%.
- **general-accent** — accent / accent / accent (a mid color that works on all
  surfaces; if accent is too light/dark for one theme, pick an adjacent shade that
  reads on all three).

### Semantic states
State colors must clear 4.5:1 as *text* on each surface — and the obvious bright
red/green usually DON'T on a light background. The shipped defaults actually fail:
`#50b133` green is only ~2.7:1 on white, and `#e51332` red is ~4.2:1 on the light
tint. So pick darker, richer state colors for the light themes and lighter ones for
dark:
- **text-warning** — a deep red that clears 4.5:1 on white/light (≈`#c20e2a` or
  darker) / same / a lighter red for the dark surface (≈`#ff7d8f`).
- **text-success** — a deep green that clears 4.5:1 on white/light (≈`#2f7d22` or
  darker — NOT the bright `#50b133`) / same / a lighter green on dark (≈`#7ed35f`).
- Use the palette's own state colors if supplied, but still verify and darken/lighten
  them to pass; tell the user if you adjusted.

### Form fields (specific rule)
**Form fields stay LIGHT with DARK text in every theme, including dark — unless the
user overrides it** (`--dark-form-field dark`). A field reads as an input
affordance, so it should look like a place to type (light) rather than blend into a
dark surface. So:
- `general-form-field-bg`: light surface tint / white / **white** (dark theme too).
- `text-form-placeholder-text`: a dark neutral that clears 4.5:1 on that light field,
  in all three themes.

Caveat to know: the shared `form-input` mixin colors *typed* text with
`var(--text-body)`, which is light on the dark theme. With a light field that makes
typed text hard to read. Fixing typed text fully needs a one-line theme change (a
dedicated input-text variable in the mixin) — out of scope for a pure recolor, but
worth flagging to the user. The placeholder (which the recolor controls) is set
dark and reads correctly.

### Graphics (decorative — visible but exempt from text contrast)
- **graphics-shape-1 / shape-2** — accent or a tint of it / same / same.
- **graphics-iconography** — accent (or primary) / same / white on dark.
- **graphics-star-rating** — a warm/gold tone (~`#f3c63c`) all themes, or a palette
  color if one fits; keep consistent across themes.
- **graphics-stepped-tabs-complete** — primary / primary / white.

### Overlays (preserve existing alpha, swap base)
- **general-overlay-solid** — white@.6 / light-surface@.6 / black@.6.
- **general-overlay-gradient-stop-1 / -2** — white tints / light-surface tints /
  black tints, at the existing alphas.
- **general-overlay-gradient-alt-stop-1 / -2** — solid surface → surface@.7 per theme
  (white→white@.7 / light→light@.7 / dark-surface→dark-surface@.7).

### Menu items
- **text-menu-item** — heading color / same / white.
- **text-menu-item-hover** — primary / primary / white@70%.
- **text-menu-item-current-page** — primary / primary / white@70%.

---

## 6. Worked example (the theme's own defaults)

The shipped palette, to anchor the mapping. Primary = `#6929ff` (purple),
primary-hover = `#9061ff`, accent/blue = `#5189b1`, neutral-text = `#424449`,
heading-navy = `#102e85`, dark-surface = `#0b2266`, light-surface = `#eff3fb`.

- Primary button: `white`/`light` → bg `#6929ff`, text `#fff`; `dark` → bg `#fff`,
  text `#6929ff`. (The inversion in action.)
- Secondary button: `white`/`light` → border+text `#6929ff` on transparent; `dark`
  → border+text `#fff`; hover fills with `#6929ff` (light) / `#fff` (dark).
- Body text: `#424449` on light themes, `#fff` on dark. Heading: `#102e85` / `#fff`.
- Box surface: `#eff3fb` on white, `#fff` on light, `rgba(255,255,255,0.1)` on dark.
- Lines: `#d7d9e8` / `#b0b4cf` / `rgba(255,255,255,0.2)`.

Use this as the structural template; substitute the user's roles into the same
relationships.
