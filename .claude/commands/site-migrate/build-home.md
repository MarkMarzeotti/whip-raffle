---
name: site-migrate-build-home
description: "Build the header, footer, and homepage on local WordPress from collected site migration data. Use when the user has completed site-migrate-collect and wants to build the homepage. Triggers on: build homepage, build home, migrate homepage, site migrate build. This is Phase 2 of the site migration pipeline."
user-invokable: true
argument-hint: ""
---

# site-migrate-build-home

Takes the data collected by `/site-migrate-collect` (in `./.claude/site-data/`) and builds the header, footer, and homepage on the local WordPress install.

## Prerequisites

Before running this skill, verify:

1. **`./.claude/site-data/` exists with completed Phase 1 data** — must contain `branding.json`, `header/header.json`, `footer/footer.json`, `pages/homepage/mapping.json`. If any are missing, tell the user to run `/site-migrate-collect` first.
2. **MCP tools are available** — see "MCP Tool Verification" below.
3. **Local WordPress is running** and MCP connection is active.

### MCP Tool Verification

**CRITICAL: Before doing ANY work, verify that every required MCP tool is available.** Call each tool with a no-op or check that it appears in the available tools list. Required tools:

- `imp-gutenberg-post`
- `imp-media-import`
- `imp-menu`
- `imp-acf-option`
- `imp-site-settings`

**If ANY tool is missing or returns a connection error: STOP IMMEDIATELY.** Do NOT attempt to work around missing tools using wp-cli, REST API, direct PHP, or any other method. Tell the user exactly which tools are missing and that they need to be built/enabled before this skill can run. Do NOT proceed with partial functionality.

This is a hard stop — not a suggestion. The migration pipeline depends on these tools working correctly. Workarounds produce inconsistent results that are harder to debug than just building the missing tool.

## Step 1: Read All Migration Data

Read these files:
- `./.claude/site-data/branding.json`
- `./.claude/site-data/header/header.json`
- `./.claude/site-data/footer/footer.json`
- `./.claude/site-data/pages/homepage/mapping.json`
- `dist/ai-data.json` (for ACF field keys)
- `theme.json` (for fontSize validation)

## Step 2: Apply Branding to Theme

This step maps the extracted branding data into the theme's SCSS variables and font loading so that all built pages render with the client's colors and typography. This MUST happen before building any content — otherwise QA screenshots will show default Impulse branding, not the client's.

### 2a: Update Color Variables

Read `src/css/helpers/_variables.scss`. This file defines ~80 paint variables across 3 themes (white, light, dark). Each variable follows the pattern `$paint-name-theme: #hex`.

Map `branding.json` colors to these variables:

| branding.json key | SCSS variables affected |
|-------------------|----------------------|
| `colors.action` | `$text-link-white`, `$text-link-light`, `$buttons-primary-bg-white`, `$buttons-primary-bg-light`, `$buttons-primary-border-white`, `$buttons-primary-border-light` |
| `colors.actionHover` | `$buttons-primary-bg-hover-white`, `$buttons-primary-bg-hover-light`, `$buttons-primary-border-hover-white`, `$buttons-primary-border-hover-light` |
| `colors.actionActive` | `$buttons-primary-bg-active-white`, `$buttons-primary-bg-active-light` |
| `colors.bgLight` | `$general-bg-light` (the light theme background) |
| `colors.bgDark` | `$general-bg-dark` (the dark theme background) |
| `colors.textPrimary` | `$text-body-white`, `$text-body-light` |
| `colors.headingColor` | `$text-heading-white`, `$text-heading-light` |
| `colors.textSecondary` | `$text-body-secondary-white`, `$text-body-secondary-light` |

**Important:** Read the FULL `_variables.scss` file to understand the complete variable structure before making changes. The mapping above covers the primary variables — there are secondary/tertiary button colors, link colors, overlay colors, etc. that should be derived from the primary action color when not explicitly provided.

For dark theme variants: action colors on dark backgrounds are typically white or light-colored. Keep the dark theme defaults unless the source site clearly shows different dark-theme colors.

### 2b: Update Font Variables

In `src/css/helpers/_variables.scss`, update the font family and weight variables:

```scss
// Before (default Impulse)
$font-family-heading: inter;
$font-family-body: inter;
$font-weight-heading: 700;
$font-weight-body: 400;

// After (from branding.json)
$font-family-heading: {branding.typography.headingFamily};
$font-family-body: {branding.typography.bodyFamily};
$font-weight-heading: {branding.typography.headingWeight};
$font-weight-body: {branding.typography.bodyWeight};
```

Also update `$font-family-menu-item`, `$font-family-button`, `$font-family-tab-item`, and `$font-family-supertext` — these typically match either heading or body font.

### 2c: Update Google Fonts Loading

In `includes/scripts.php`, update the Google Fonts URL to load the client's fonts instead of Inter:

```php
// Before
$google_fonts_url = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap';

// After (example for Montserrat + Open Sans)
$google_fonts_url = 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Open+Sans:wght@400;500;600;700&display=swap';
```

Include the weights needed: at minimum the heading weight and body weight, plus 500 and 600 for UI elements (buttons, nav items).

If the source site uses a non-Google font (Adobe Fonts, self-hosted, system font), note this in the build summary and flag for manual font setup. Set the SCSS variables to the font name anyway — the font loading will need to be handled differently.

### 2d: Build Assets

Run `npm run build` to compile the updated SCSS into CSS. This ensures all subsequent screenshots reflect the client's branding.

Verify the build succeeds. If it fails (e.g., SCSS syntax error from the variable updates), fix the issue before proceeding.

## Step 3: Upload Media

Before building any content, upload all images that were downloaded during collection.

### Logo

Upload the header logo from `./.claude/site-data/header/`:
1. Call `imp-media-import` with the logo file path and alt text
2. Record the attachment ID
3. If a separate footer logo exists in `./.claude/site-data/footer/`, upload that too

### Homepage Images

Read `./.claude/site-data/pages/homepage/mapping.json` and find all entries in `images[]` arrays across all blocks:
1. For each image with `attachmentId: null`:
   - Call `imp-media-import` with the `sourceUrl` and `alt`
   - Record the returned attachment ID
2. Write/update `./.claude/site-data/media-map.json` with all source URL → attachment ID mappings:
   ```json
   {
     "https://example.com/wp-content/uploads/hero.jpg": { "attachmentId": 123, "alt": "Hero image" },
     "https://example.com/wp-content/uploads/team.jpg": { "attachmentId": 124, "alt": "Team photo" }
   }
   ```
3. Update the homepage `mapping.json` — fill in all `attachmentId` values and the corresponding `acfFields` image values

## Step 4: Build Header

### 3a: Set Logo

Call `imp-acf-option` to set:
- Header logo → the uploaded logo attachment ID
- Any other header-related ACF options fields

### 3b: Create Navigation Menu

Read `./.claude/site-data/header/header.json` and call `imp-menu`:

1. **Create the Main Nav menu** with all items from `navigation[]`:
   - Preserve parent/child hierarchy
   - Set the menu location to `header_nav` (Main Nav)

2. **Handle CTAs** from `ctas[]`:
   - Add each CTA as a menu item
   - Apply CSS class from `style` field (`btn-primary`, `btn-secondary`)
   - CTAs go at the top level of the nav, typically at the end

3. **Search**: Our theme always includes search. No action needed — it's built into the header template.

### 3c: Handle Mega Menus

If `header.json` has `megaMenuItems[]` entries:
1. For each mega menu item, create a `mega_menu` post via `imp-gutenberg-post` with `post_type: "mega_menu"`
2. Link the mega menu post to the corresponding nav menu item via ACF fields
3. This may require extending `imp-menu` to support mega menu associations — if the tool can't handle it, flag it for manual setup

## Step 5: Build Footer

### 4a: Create Footer Menus

Read `./.claude/site-data/footer/footer.json` and create each menu:

For each non-null menu in `menus`:
1. Call `imp-menu` to create the menu with its items
2. Assign to the correct location:
   - `footer_nav_1` → Footer 1
   - `footer_nav_2` → Footer 2
   - `footer_nav_3` → Footer 3
   - `footer_nav_4` → Footer 4
   - `footer_utility` → Utility Nav

### 4b: Set Footer Options

Call `imp-acf-option` to set footer-related ACF options:
- Footer logo (if different from header, use uploaded footer logo ID; if same, use header logo ID)
- Company info (address, phone, email, blurb) — map to the corresponding ACF fields on the options page
- Copyright text
- Social media URLs (each platform → its ACF field)

### 4c: Flag Unmapped Elements

If `footer.json` has `unmappedElements[]`, present them to the user:

> The following footer elements from the source site don't have direct mappings in our theme:
> - Newsletter signup form — consider implementing in the future
> - BBB accreditation badge — image only
>
> These have been skipped. Would you like to address any of them?

## Step 6: Build Homepage

### 5a: Convert Mapping to Block Array

Read `./.claude/site-data/pages/homepage/mapping.json` and convert to the Gutenberg block format. Follow the same conversion rules as `figma-post`:

**ACF blocks:**
```json
{
  "blockName": "acf/full-screen-image",
  "attrs": {
    "name": "acf/full-screen-image",
    "data": {
      "background_image": 123,
      "_background_image": "field_673b79955fdcc"
    },
    "align": "center"
  },
  "innerBlocks": [...],
  "innerContent": [null, null, ...]
}
```

**Core blocks:**
```json
{
  "blockName": "core/heading",
  "attrs": { "level": 1, "fontSize": "t2" },
  "innerBlocks": [],
  "innerContent": ["<h1 class=\"has-t-2-font-size\">Welcome to Company</h1>"]
}
```

**Key conversion rules:**
- ACF field names → field keys (look up in `ai-data.json` `acfFields[].key`)
- Both value AND `_{field_name}` key entry in `attrs.data`
- Image fields use the attachment ID from `media-map.json`
- Repeater fields use the `{name}_{index}_{subfield}` pattern
- Block attributes (`align`, `theme`, `className`) go directly in `attrs`
- Container blocks: `innerContent` has one `null` per inner block
- Core blocks: `innerContent` has the HTML string
- Lists: `innerContent` has `<ul class="wp-block-list">`, `null` per item, `</ul>`

**Form CTA blocks:**
- Set `form_provider: "formidable"`
- Set `form` to the first available Formidable form ID (query via MCP if possible, otherwise set to empty and flag)
- If the source had a HubSpot form, add to `todos[]`

### 5b: Validate

Before creating the post, validate:
- All `blockName` values exist in `ai-data.json` or are core blocks
- All ACF field keys match `ai-data.json` definitions
- All `innerBlocks` are within parent's `allowedInnerBlocks`
- Image fields are integers (attachment IDs) — no nulls remaining
- Repeater data follows correct naming pattern
- Core block `innerContent` has valid HTML
- Heading levels follow correct hierarchy (single h1, then h2s, etc.)

If any images still have `null` attachment IDs, warn the user and ask whether to proceed without them or stop.

### 5c: Create the Homepage

Call `imp-gutenberg-post` with:
- `post_title` — Use the site name or "Home" (read from `meta.json` title field, strip the site suffix)
- `post_type` — `page`
- `post_status` — `publish`
- `blocks` — the converted block array

### 5d: Set as Front Page

Call `imp-site-settings` to:
- Set "Your homepage displays" to "A static page"
- Set "Homepage" to the newly created page ID
- Verify permalink structure is set to `/%postname%/` (standard for our theme)

### 5e: Set Meta

If the MCP supports it (or via wp-cli), set:
- Meta title (via Yoast/RankMath if available, or `wp_postmeta`)
- Meta description
- OG image (upload the OG image if it's a different image, set via SEO plugin)

## Step 7: QA Screenshot

1. Navigate to the newly built homepage URL with Playwright
2. Take a full-page screenshot
3. Save to `./.claude/site-data/pages/homepage/screenshot-built.png`

## Step 8: Present Results

Show the user:

### Build Summary
- Branding applied (colors, fonts, build succeeded)
- Logo uploaded (attachment ID)
- Main Nav created with X items (Y CTAs)
- Footer menus created (which locations)
- Theme settings applied (list what was set)
- Homepage created at [URL] with X blocks
- Set as front page

### QA
- Screenshots saved:
  - Source: `./.claude/site-data/pages/homepage/screenshot-source.png`
  - Built: `./.claude/site-data/pages/homepage/screenshot-built.png`
- "Please review the built homepage and compare with the source. Let me know what needs adjustment."

### Outstanding Items
- Any `needsDecision` items from the mapping
- Any warnings or TODOs
- Any unmapped footer elements
- Any images that couldn't be uploaded

### Next Steps
- Review and iterate on the homepage
- When approved, run `/site-migrate-pages` for the full site migration

## Context Budget

This skill reads:
- `./.claude/site-data/` files (~500 lines total across all JSON files)
- `dist/ai-data.json` (~200 lines)
- `theme.json` (fontSize/spacing sections)

MCP tool calls are the primary work, not file reads. Context should stay manageable.
