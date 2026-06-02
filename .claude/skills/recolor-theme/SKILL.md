---
name: recolor-theme
description: >-
  Recolor this Impulse WordPress theme from a set of colors. The user provides a
  palette (usually 3-5 hex values); a generator analyzes the colors, applies them
  to the paint variables in src/css/helpers/_variables.scss across all three themes
  (white, light, dark), synthesizing the neutrals (white/grey/black) and shades the
  palette doesn't include, then produces a VISUAL preview to review by eye. Use this
  whenever the user gives colors and wants to recolor, rebrand, restyle, or change
  the look of the site/theme — even without saying "_variables.scss" or "paints".
  Triggers on "here's our brand colors", "apply this palette", "make the theme
  blue/green", "rebrand the colors", "use these colors", or a pasted list of hex
  values. COLORS ONLY (not fonts). It auto-assigns roles (never using a loud color
  as a page background), fills gaps with derived shades, and guarantees WCAG AA
  contrast in every theme — so you never get dark text on a dark background.
---

# Recolor Theme

The user gives you a handful of colors and wants the site to use them. They are
**not** thinking in hex values or variable names — they're thinking "make it look
like this." So the job is: analyze the palette, apply it, and show them a picture
they can react to. Then refine based on plain-language feedback. A generator script
does all the color math; you drive the conversation and the review loop.

Keep it hands-off. The user should never have to name a variable, pick which color
is "primary," or read a hex code unless they want to.

## The loop

### 1. Name the colors and ask which is primary

The user can't picture hex codes, so don't ask about them in hex. First get plain
names for each color:

```bash
python3 .claude/skills/recolor-theme/scripts/recolor.py --colors "<hex values>" --describe
```

This prints each color as a human name (e.g. `#ffb703 — vivid amber`). Then **ask
the user which color should be primary, and which the accent**, using those names:

> "Which of these should be the main/primary color (buttons, links)? — the vivid
> amber, the vivid orange, the light cyan, the vivid cyan, or the deep navy? And
> which is the accent (used sparingly)?"

Skip this only if the user already stated the roles in their request. Keep it to
that one quick question — primary and accent. Everything else (the dark surface, the
text near-black, the light background tint) the generator infers and you can adjust
later from the preview if needed. Map their chosen names back to the hex values
yourself when you build the command.

### 2. Apply

Run the generator with the chosen roles. It fills in the neutrals and shades the
palette lacks, applies everything to all three themes, guarantees WCAG AA, and
writes a synthetic preview:

```bash
python3 .claude/skills/recolor-theme/scripts/recolor.py \
  --colors "<hex values>" --primary "<hex>" --accent "<hex>" \
  --file src/css/helpers/_variables.scss --apply \
  --preview /tmp/recolor-preview.html
```

What it handles for you: no vivid color ever becomes a page background; palettes
rarely include white/grey/black so it synthesizes them (near-black text, grey lines,
a pale light-surface tint from a provided light color); form fields stay light with
dark text on every theme (the rule); and it nudges any failing pair until it clears
AA, then self-checks. Every paint variable gets a value — nothing is left on the old
color.

### 3. Let the user SEE it — three ways

Offer the preview that fits. Default to the fast synthetic one, and offer the live
options for real fidelity:

- **Synthetic preview** (instant, all three themes, no build):
  ```bash
  open /tmp/recolor-preview.html
  ```
  Renders white/light/dark columns with headings, body+link, the four button
  styles, a card, a form field, states, and accent swatches.

- **WordPress styleguide page** — a real page built from the theme's own ACF blocks
  (one section per `theme`: white / light / dark), so you see actual components with
  their real per-block CSS. **Build it with the existing `content-import` skill — do
  not hand-write `core/html`.** After applying the palette and building
  (`npm run css-vars && npm run styles`), invoke the content-import skill:
  - `POST_TYPE` = `page`, `TITLE` = `Theme Styleguide`, `POST_STATUS` = `draft`
  - `JSON_DATA` = the curated block layout in
    `.claude/skills/recolor-theme/assets/styleguide-content.json` (a representative
    set of theme blocks, each tagged with a theme so all three contexts appear).
  - Reuse the existing page if one already exists (content-import / the
    `imp-gutenberg-post` `get` action by title) so you don't create duplicates.

  content-import reads `dist/ai-data.json` for the correct block names and ACF field
  keys and creates the page via MCP, returning its URL — open that. This is the
  highest-fidelity preview (real blocks, real component CSS, header/footer).

- **Homepage or a page the user names** (the palette on real content):
  ```bash
  APP_URL=$(grep -E '^APP_URL=' .env | cut -d= -f2-)
  open "$APP_URL/"                       # or "$APP_URL/<path-the-user-gives>"
  ```

The synthetic view needs no build and shows everything at once (great for fast
iteration); the WordPress styleguide and live pages need the Local site running and
a build, but show real theme rendering. Use whichever the user asks for — they have
all three.

### 4. Ask what doesn't work — per theme

Invite plain-language feedback, one theme at a time, and offer the escape hatches:

- "Anything off in the **white** theme, or good?"
- "How about the **light** theme?"
- "And the **dark** theme?"
- Every round: **modify** (tweak from here) or **start over** (new palette / roles).

### 5. Translate their words into a re-run

When they say "the buttons should be the blue, not the amber" or "the light
background is too heavy," translate it into flags and re-run — they never touch hex:

```bash
python3 .claude/skills/recolor-theme/scripts/recolor.py \
  --colors "..." --primary "#219ebc" \
  --file src/css/helpers/_variables.scss --apply --preview /tmp/recolor-preview.html
```

Overrides: `--primary --accent --dark-surface --text --light-surface --success
--warning` (each a hex; supply only what's changing), plus `--dark-form-field dark`
to opt the dark theme into a dark field instead of the default light one. Re-preview
and ask again. Loop until they're happy.

**Tinted / pastel backgrounds.** By default the light-theme page is near-white — a
hint of hue, not a fill. When the user wants the *page itself* to carry color ("make
the background a soft blue," "I want a pink page, not white," "the pastels should
actually show, not just the buttons"), reach for `--surface-tint`:

- `--surface-tint soft` — a gentle wash of the light-surface hue.
- `--surface-tint bold` — a genuine pastel page (e.g. a real `#bde0fe` blue).

Pair it with `--light-surface "<hex>"` to choose *which* color tints the page (it
defaults to the lightest palette color). You don't have to do anything else: the
generator re-derives links, button text, and success/warning shades to clear AA on
the deeper surface, keeps cards a gentle lift off the page (instead of a jarring jump)
and form fields crisp white — all in the same run. This is the move that used to force
hand-editing `_variables.scss`; it no longer does. Don't hand-tune surfaces or
re-derive AA-safe text shades by hand for the tinted case — the flag covers it, and
hand edits also desync the auto-generated preview.

### 6. Finish

Make sure it's built so the live site reflects the final colors:

```bash
npm run css-vars && npm run styles
```

Let them know it's applied across all three themes (sections switch context via
`data-theme="white|light|dark"`).

## Notes

- Run from the theme root. Without `--apply` the generator is a dry run (writes
  nothing).
- If the user wants something the flags can't express (a hand-picked color for one
  specific element, a rule the generator doesn't encode), read
  `references/color-rules.md` and edit `_variables.scss` directly, then verify with
  `scripts/contrast_check.py`.

## Bundled resources

- `scripts/recolor.py` — analyzes the palette, fills gaps, applies all paints
  across the three themes, guarantees AA, and emits the visual preview. The default
  path; reach for it first.
- `scripts/contrast_check.py` — standalone WCAG AA audit (per-pair pass/fail table)
  for verifying hand edits.
- `assets/styleguide-content.json` — curated layout of real theme blocks (cycling
  white/light/dark) handed to the `content-import` skill to build the WordPress
  styleguide page. Edit this to change which components the styleguide shows.
- `references/color-rules.md` — the maintained spec the generator implements: every
  role's per-theme mapping, neutral synthesis, the AA floors, the dark-theme
  inversion, and accessible hover/state rules. **Keep `recolor.py` and this file in
  sync** when a rule changes.
