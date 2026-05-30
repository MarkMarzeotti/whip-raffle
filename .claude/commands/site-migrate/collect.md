---
name: site-migrate-collect
description: "Scrape a source website to extract branding, header, footer, and homepage data for migration. Use when the user wants to start migrating a client website to the Impulse theme. Triggers on: site migrate, migrate site, scrape site, collect site data. This is Phase 1 of the site migration pipeline."
user-invokable: true
argument-hint: "<source-url>"
---

# site-migrate-collect

Scrapes a live website to extract all data needed for migration: branding (colors, fonts), header (nav, logo, CTAs), footer (menus, social, company info), and homepage (content blocks).

## Prerequisites

Before running this skill, verify:

1. **`dist/ai-data.json` has block descriptions** — every block needs a `description` field. If missing, stop and tell the user to add them first.
2. **Playwright is available** — this skill uses Playwright MCP tools extensively.
3. **`./.claude/site-data/` directory does not exist yet** — if it does, warn the user that this will overwrite existing data and confirm before proceeding.

## Input

The user provides via `$ARGUMENTS`:
1. **Source URL** (required) — the root URL of the website to migrate (e.g., `https://example.com`)

If not provided, ask for it.

## Step 1: Initial Setup

1. Create the directory structure:
   ```
   ./.claude/site-data/
     header/
     footer/
     pages/homepage/
     media/downloads/
   ```

2. Read `dist/ai-data.json` — confirm block descriptions exist. If any block is missing a `description`, warn the user and list which blocks need them. Ask whether to proceed anyway or stop.

3. Read `theme.json` — get `settings.typography.fontSizes` for fontSize slug validation.

## Step 2: Branding Extraction

Navigate to the source URL homepage with Playwright. Also navigate to 1-2 interior pages (pick from the main nav) to confirm branding is consistent.

### Colors

Use `page.evaluate()` to extract computed styles from key elements:

```
- Body background-color
- Main heading (h1, h2) color
- Body text (p) color
- Link color (a)
- Link hover color (a:hover) — trigger hover state programmatically
- Button background-color (look for .btn, button, [type="submit"], or elements with button-like styling)
- Button hover background-color
- Button text color
- Header background-color
- Footer background-color
- Any section with a dark/colored background (look for sections with non-white bg)
```

### Mapping Colors to Theme Variables

Map extracted colors to the Impulse theme's CSS custom properties. Reference `src/css/settings/_color-variables.scss` for the variable structure. Key mappings:

| Extracted | Maps to | Notes |
|-----------|---------|-------|
| Link/button color | `--action` | Primary action color |
| Link/button hover | `--action-hover` | If not found, derive: darken action by 10% |
| Link/button active | `--action-active` | If not found, derive: darken action by 15% |
| Light section bg | `--general-bg` (light theme) | Light gray/beige backgrounds |
| Dark section bg | `--general-bg` (dark theme) | Dark backgrounds |
| White section bg | `--general-bg` (white theme) | Pure white backgrounds |
| Body text color | `--general-text` | |
| Heading text color | `--general-heading` | May be same as text |
| Secondary text | `--general-text-secondary` | If not found, derive: lighten text by 30% |

Any color not directly extractable should be derived using the logic above. Mark derived values with `"derived": true`.

### Typography

Extract from computed styles:

```
- h1-h6 font-family, font-weight
- body (p) font-family, font-weight
- button font-family, font-weight, text-transform, letter-spacing
```

Determine if headings and body use different font families.

### Buttons

Extract button styling:
```
- border-radius
- padding (top/right/bottom/left)
- font-weight
- text-transform (uppercase, none, capitalize)
- letter-spacing
- border-width and border-color (if bordered/outline style exists)
```

### Spacing

Measure typical section padding to map to theme spacing variables:
```
- Hero/first section padding-top and padding-bottom
- Standard content section padding-top and padding-bottom
- Smaller accent section padding
```

Map to closest Impulse spacing preset: `small`, `medium`, `large`, `xlarge`, `2xl`, `3xl`.

### Output

Write `./.claude/site-data/branding.json`:

```json
{
  "generatedAt": "ISO-8601",
  "sourceUrl": "https://example.com",
  "colors": {
    "action": { "value": "#0066cc", "source": "computed", "element": "a" },
    "actionHover": { "value": "#004d99", "source": "derived", "method": "darken 10%" },
    "actionActive": { "value": "#003d7a", "source": "derived", "method": "darken 15%" },
    "bgLight": { "value": "#f5f5f5", "source": "computed", "element": "section.light-bg" },
    "bgDark": { "value": "#1a1a2e", "source": "computed", "element": "footer" },
    "bgWhite": { "value": "#ffffff", "source": "computed", "element": "body" },
    "textPrimary": { "value": "#333333", "source": "computed", "element": "p" },
    "textSecondary": { "value": "#666666", "source": "derived", "method": "lighten text 30%" },
    "headingColor": { "value": "#1a1a1a", "source": "computed", "element": "h1" }
  },
  "typography": {
    "headingFamily": "Montserrat",
    "headingWeight": 700,
    "bodyFamily": "Open Sans",
    "bodyWeight": 400
  },
  "buttons": {
    "borderRadius": "4px",
    "textTransform": "uppercase",
    "fontWeight": 600,
    "letterSpacing": "0.5px",
    "hasOutlineVariant": true
  },
  "spacing": {
    "heroSection": { "value": "120px", "mapsTo": "2xl" },
    "contentSection": { "value": "80px", "mapsTo": "large" },
    "smallSection": { "value": "40px", "mapsTo": "medium" }
  }
}
```

## Step 3: Header Extraction

Navigate to the homepage (or reuse existing page if still open).

### Logo

1. Find the logo element — look for `<img>` inside header/nav areas, or `<svg>` logos, or elements with classes containing "logo"
2. Download the image file to `./.claude/site-data/header/`
3. Prefer SVG if available, fallback to PNG/JPG
4. Capture the alt text if set

### Navigation

Extract the full nav structure by walking the menu DOM:

1. Find the primary navigation (`<nav>`, `<ul>` inside header, or elements with menu/nav classes)
2. Walk all menu items recursively, capturing:
   - Label text
   - URL (href)
   - Parent/child relationships (submenus)
   - Any CSS classes that suggest it's a CTA button (look for "btn", "button", "cta", background-color styling, border-radius)

### CTA Detection

Identify navigation items that are visually styled as buttons (not just text links):
- Has a background-color or border that differs from regular nav items
- Has border-radius
- Has padding that makes it look like a button

Label the first one as `btn-primary`, second as `btn-secondary`. If only one, it's `btn-primary`.

### Search

Note whether a search icon/form exists in the header. We will add our search icon to all sites regardless, but note the original state.

### Output

Write `./.claude/site-data/header/header.json`:

```json
{
  "generatedAt": "ISO-8601",
  "logo": {
    "file": "logo.svg",
    "alt": "Company Name",
    "path": "./.claude/site-data/header/logo.svg"
  },
  "navigation": [
    {
      "label": "About",
      "url": "/about/",
      "children": [
        { "label": "Team", "url": "/about/team/", "children": [] },
        { "label": "History", "url": "/about/history/", "children": [] }
      ]
    },
    {
      "label": "Services",
      "url": "/services/",
      "children": []
    },
    {
      "label": "Blog",
      "url": "/blog/",
      "children": []
    }
  ],
  "ctas": [
    { "label": "Contact Us", "url": "/contact/", "style": "btn-primary" },
    { "label": "Get a Quote", "url": "/quote/", "style": "btn-secondary" }
  ],
  "hasSearch": true,
  "notes": []
}
```

## Step 4: Footer Extraction

### Logo

Check if the footer has a different logo. If so, download to `./.claude/site-data/footer/`.

### Menus

Extract all visible menu groups in the footer. Each group maps to a footer menu location:

1. Identify distinct menu columns/groups in the footer
2. For each group, extract the heading/title (if any) and all links
3. Map to footer locations: `footer_nav_1`, `footer_nav_2`, `footer_nav_3`, `footer_nav_4`
4. Look for legal/utility links (Privacy Policy, Terms, Accessibility, Sitemap) — these go in `footer_utility`
5. If legal links are scattered (not in a dedicated section), collect them and note they should go in utility nav

### Company Info

Look for:
- Address text
- Phone number
- Email address
- Company blurb/description
- Copyright text (capture the template, e.g., "(c) {year} Company Name")

### Social Media

Look for social media links (by icon, class name, or URL pattern):
- Facebook, Twitter/X, LinkedIn, Instagram, YouTube, TikTok, Pinterest, etc.
- Extract the full URL for each

### Mega Menu Detection

If any nav dropdown contains more than just a simple list of links (has images, descriptions, multiple columns, featured content), flag it as needing the Mega Menu functionality.

### Unmapped Elements

Call out anything in the footer that doesn't have a direct mapping in our theme:
- Newsletter signup forms
- Award badges/certification images
- Partner logos
- App store links
- Embedded maps
- Chat widgets

Flag these in `notes` with a description of what they are so the user can decide what to do.

### Output

Write `./.claude/site-data/footer/footer.json`:

```json
{
  "generatedAt": "ISO-8601",
  "logo": {
    "file": null,
    "usesHeaderLogo": true
  },
  "menus": {
    "footer_nav_1": {
      "title": "Company",
      "items": [
        { "label": "About Us", "url": "/about/" },
        { "label": "Careers", "url": "/careers/" }
      ]
    },
    "footer_nav_2": {
      "title": "Services",
      "items": [
        { "label": "Web Design", "url": "/services/web-design/" }
      ]
    },
    "footer_nav_3": null,
    "footer_nav_4": null,
    "footer_utility": {
      "title": null,
      "items": [
        { "label": "Privacy Policy", "url": "/privacy-policy/" },
        { "label": "Terms of Service", "url": "/terms/" }
      ]
    }
  },
  "companyInfo": {
    "address": "123 Main St, Suite 100, City, ST 12345",
    "phone": "(555) 123-4567",
    "email": "info@example.com",
    "blurb": "Short company description if present",
    "copyright": "(c) {year} Company Name. All rights reserved."
  },
  "social": {
    "facebook": "https://facebook.com/company",
    "linkedin": "https://linkedin.com/company/company",
    "instagram": "https://instagram.com/company",
    "twitter": null,
    "youtube": null
  },
  "megaMenuItems": [],
  "unmappedElements": [
    "Newsletter signup form in footer column 3 — no current block mapping. Consider implementing in the future.",
    "BBB accreditation badge — image only, no block mapping."
  ],
  "notes": []
}
```

## Step 5: Homepage Component Mapping

This is the most complex step. Uses Screenshot + DOM combined.

### 5a: Take Screenshot

Navigate to the homepage. Take a full-page screenshot:
```
page.screenshot({ fullPage: true })
```
Save to `./.claude/site-data/pages/homepage/screenshot-source.png`.

### 5b: Extract Meta

Use `page.evaluate()` to extract from `<head>`:
```js
{
  title: document.querySelector('title')?.textContent,
  metaDescription: document.querySelector('meta[name="description"]')?.content,
  ogTitle: document.querySelector('meta[property="og:title"]')?.content,
  ogDescription: document.querySelector('meta[property="og:description"]')?.content,
  ogImage: document.querySelector('meta[property="og:image"]')?.content,
  canonical: document.querySelector('link[rel="canonical"]')?.href
}
```

Save to `./.claude/site-data/pages/homepage/meta.json`.

### 5c: Extract DOM Content

Use `page.evaluate()` to walk the page DOM and extract structured content. Target the main content area (skip header/footer — already handled).

For each visually distinct section on the page, extract:
- Background color (computed)
- All headings (tag, text, computed font-size)
- All paragraphs (text)
- All images (src, srcset, alt, width, height)
- All links/buttons (text, href, styling)
- All lists (items, ordered/unordered)
- Forms (action, fields — for flagging)
- Layout structure (number of columns, image + text arrangement)

### 5d: Match Sections to Blocks

Using BOTH the screenshot (visual reference) and the extracted DOM content, match each section to a block from `dist/ai-data.json`.

Read `dist/ai-data.json` and use block descriptions, supported features, styles, and allowed inner blocks to determine the best match.

**Homepage-specific rules:**
- First/hero section: Use `acf/full-screen-image`. This is the standard homepage hero.
- If the hero has no background image, still use `acf/full-screen-image` — the image field can be set later.

**General matching rules:**
- Two equal columns of text content → `acf/content-split`
- Image on one side, text on the other → `acf/content-media-split` (set `align` based on image position: image left = `align: "left"`, image right = `align: "right"`)
- Grid of cards (3-4 items with image/title/description) → `acf/content-cards` with `acf/content-card` inner blocks. Set style based on column count.
- Single testimonial or quote → `acf/quote-author`
- Testimonial carousel/slider → `acf/testimonial-slider`
- Logo bar/carousel → `acf/logo-slider`
- Full-width text section with optional supertext → `acf/intro-copy`
- Narrow centered text content → `acf/narrow-content`
- CTA banner with form → `acf/form-cta` (set `form_provider: "formidable"`, add TODO for HubSpot if detected)
- CTA banner without form → `acf/narrow-cta` or `acf/cta-box`
- Tabbed content → `acf/tabs` with `acf/tab` inner blocks
- Accordion/FAQ → `acf/accordion`
- Blog post preview section → `acf/post-slider`
- Image gallery → `acf/image-slider`
- Large standalone image → `acf/wide-media`
- Content with a sidebar → `acf/content-sidebar`

**If a section doesn't match any block:** Add to `needsDecision` with a description of what it looks like and suggested options from the block list.

### 5e: Heading Level Correction

The source site likely has incorrect heading hierarchy. Fix heading levels for ADA compliance:

1. The page title (usually the hero heading) should be `h1` (level 1). There should be exactly ONE `h1` per page.
2. Each subsequent section's main heading should be `h2` (level 2).
3. Sub-headings within sections should be `h3` (level 3).
4. Never skip levels (no h2 → h4).
5. The `fontSize` attribute controls visual size independently from semantic level. A visually large section heading that's semantically `h2` might get `fontSize: "t2"`.

### 5f: Image Collection

For each image found:
1. Get the largest available version:
   - Parse `srcset` and pick the largest width
   - If no srcset, use `src`
   - Try stripping WordPress crop suffixes (e.g., `-300x200`, `-1024x683`) from the filename to find the original
2. Record the source URL, alt text (only if set — do NOT generate alts), and which ACF field it maps to
3. Download the image to `./.claude/site-data/media/downloads/`
4. Add to the block's `images[]` array with `attachmentId: null`

### 5g: Theme Detection

For each section, detect the theme from its background color:
- White or near-white (#fff, #fafafa, etc.) → `theme: "white"`
- Light gray, beige, or light color → `theme: "light"`
- Dark color (navy, black, charcoal, dark gray) → `theme: "dark"`
- Only set `theme` on blocks where `supports.theme` is truthy in `ai-data.json`

### 5h: Write Mapping

Write `./.claude/site-data/pages/homepage/mapping.json` using the format specified in `README.md`.

## Step 6: Review with User

Present the results:

### Branding Summary
- Colors found (action, backgrounds, text)
- Fonts found (heading, body)
- Any derived values

### Header Summary
- Logo downloaded
- Navigation structure (count of items, depth)
- CTAs identified

### Footer Summary
- Menu structure
- Social links found
- Any unmapped elements

### Homepage Summary
- Numbered list of blocks mapped (block name + source description)
- Any `needsDecision` items
- Image count (downloaded vs needing manual assignment)
- Any warnings or TODOs

Ask the user to review and confirm before proceeding to Phase 2.

## Context Budget

This skill reads:
- `dist/ai-data.json` (~200 lines)
- `theme.json` (fontSize section only)
- Source website via Playwright (multiple pages)

The skill is long-running but most context is in Playwright interactions, not file reads. Output files are written incrementally and don't accumulate in context.
