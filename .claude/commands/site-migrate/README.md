# Site Migration Pipeline

Automated conversion of client websites (Themify, Elementor, or any platform) into the Impulse WordPress theme.

## Prerequisites

Before running ANY migration skill, these must be in place:

### 1. Block Descriptions in `ai-data.json`

Every block in `acf-blocks/` needs a `description` field in its `block.json` that explains what the block is for, when to use it, and what it looks like. The build system must output these into `dist/ai-data.json`. Without descriptions, the scraper is guessing based on block names alone.

**TODO:** Add descriptions to all 41 blocks and update the ai-data build task to include them.

### 2. MCP Tools

The following MCP tools must exist in `includes/classes/abilities/tools/`:

| Tool | Purpose | Status |
|------|---------|--------|
| `imp-gutenberg-post` | Create/update posts with blocks | EXISTS |
| `imp-media-import` | Download image from URL, upload to WP media library, return attachment ID. Must accept alt text. Must deduplicate by source URL. | NEEDS BUILDING |
| `imp-menu` | Create nav menus with nested items, assign to theme locations. Must support CSS classes on items (for CTA buttons). Available locations: Main Nav, Footer 1, Footer 2, Footer 3, Footer 4, Utility Nav. | NEEDS BUILDING |
| `imp-acf-option` | Update any ACF options page field by name (logo, footer, social, etc.). | NEEDS BUILDING |
| `imp-site-settings` | Set front page, reading settings, permalink structure. | NEEDS BUILDING |

### 3. Source Website Must Be Live

The scraper uses Playwright to visit the live site. The site must be publicly accessible (or accessible from the machine running the migration).

### 4. Local WordPress Must Be Running

The MCP tools create content on the local WordPress install. It must be running and the MCP connection must be active.

---

## Directory Structure

All migration data lives in `./.claude/site-data/` relative to the theme root. Each migration creates this structure:

```
./.claude/site-data/
  branding.json              # Colors, fonts, spacing, buttons
  sitemap.json               # Full site structure from sitemap XML
  redirect-map.csv           # Old URL -> New URL mapping
  media-map.json             # Source image URL -> local attachment ID
  header/
    header.json              # Nav structure, CTAs
    logo.svg (or .png)       # Downloaded logo
  footer/
    footer.json              # Menus, social, company info
    logo.svg (optional)      # Footer logo if different
  pages/
    homepage/
      mapping.json           # Block mapping (same format as figma-audit output)
      screenshot-source.png  # Screenshot of the original page
      screenshot-built.png   # Screenshot of the built page (QA)
      meta.json              # Title, description, OG tags
    about/
      mapping.json
      mapping.original.json  # Backup of original (created when proposal is applied)
      screenshot-source.png
      screenshot-built.png
      meta.json
      proposals/             # UX review and designer review proposals
        ux-review/
          analysis.md        # UX problems and recommendations
          mapping.json       # Proposed new layout
          changelog.md       # Per-block change list
          screenshot-before.png
          screenshot-after.png
    ...
  media/
    downloads/               # Raw downloaded images (before upload)
```

---

## Skills & Execution Order

### Phase 1: Collect (manual, run each once)

| Order | Skill | What it does | Input | Output |
|-------|-------|-------------|-------|--------|
| 1 | `/site-migrate-collect` | Scrapes branding, header, footer, and homepage from the source site | Source URL | `branding.json`, `header/`, `footer/`, `pages/homepage/` |

This is a single skill that handles all of Phase 1. It runs sequentially:
1. Branding extraction
2. Header mapping
3. Footer mapping
4. Homepage component mapping

At the end, it presents the results for review before Phase 2.

### Phase 2: Build Homepage (manual, run once)

| Order | Skill | What it does | Input | Output |
|-------|-------|-------------|-------|--------|
| 2 | `/site-migrate-build-home` | Builds header, footer, homepage on local WP | `./.claude/site-data/` files | WordPress content + QA screenshots |

This skill:
1. Applies branding to theme SCSS variables (colors, fonts) and runs `npm run build`
2. Uploads the logo via `imp-media-import`
3. Creates nav menus via `imp-menu`
4. Sets theme options via `imp-acf-option`
5. Creates the homepage via `imp-gutenberg-post`
6. Sets it as the front page via `imp-site-settings`
7. Takes a QA screenshot and saves to `pages/homepage/screenshot-built.png`

**User reviews the homepage and provides feedback. Iterate until approved.**

### Phase 3: All Pages (manual trigger, agents handle the rest)

| Order | Skill | What it does | Input | Output |
|-------|-------|-------------|-------|--------|
| 3 | `/site-migrate-pages` | Scrapes sitemap, maps all pages, builds them | Source URL, sitemap URL | All pages built, redirect map, QA screenshots |

### Phase 4: UX Review (optional, per-page)

| Order | Skill | What it does | Input | Output |
|-------|-------|-------------|-------|--------|
| 4 | `/site-migrate-ux-review` | Reviews a page's layout and proposes an improved version | Page slug | UX analysis, proposed mapping, changelog |

Run this after a page is built to improve its layout. It analyzes the block composition for UX issues (repetitive content blocks, poor theme rhythm, missing social proof, weak CTA placement) and generates a proposal using the full block palette. The proposal preserves all original content — it rearranges, not invents.

This skill:
1. Fetches and parses the sitemap XML (tries `sitemap_index.xml`, `sitemap.xml`, `wp-sitemap.xml`)
2. Groups URLs by post type (sitemaps separate these)
3. Presents the post type groupings to the user for approval (e.g., "I found 45 pages, 23 blog posts, 12 case studies. Should I register case-studies as a CPT or use blog posts?")
4. Spawns parallel agents in batches (~5-10) to scrape + map each page
5. Once all mappings are complete, spawns parallel agents in batches to build each page
6. Each build agent takes a QA screenshot
7. Generates `redirect-map.csv`
8. Presents a summary with any warnings/failures

---

## Mapping JSON Format

The mapping files use the same format as `figma-audit` output. This is the contract between scraping and building.

```json
{
  "pageName": "about-us",
  "sourceUrl": "https://example.com/about-us/",
  "generatedAt": "2026-03-21T00:00:00.000Z",
  "meta": {
    "title": "About Us | Company Name",
    "description": "Meta description text",
    "ogTitle": "About Us",
    "ogDescription": "OG description text",
    "ogImage": "https://example.com/og-image.jpg",
    "canonical": "https://example.com/about-us/"
  },
  "blocks": [
    {
      "order": 1,
      "blockName": "acf/interior-header",
      "sourceDescription": "Hero section with background image, breadcrumb, heading, subtext",
      "attributes": {
        "theme": "light"
      },
      "acfFields": {
        "show_breadcrumb": "enabled",
        "image": null
      },
      "innerBlocks": [
        {
          "blockName": "core/heading",
          "attributes": { "level": 1, "fontSize": "t2" },
          "content": "About Us"
        },
        {
          "blockName": "core/paragraph",
          "attributes": { "fontSize": "body" },
          "content": "We are a company that does things."
        }
      ],
      "images": [
        {
          "sourceUrl": "https://example.com/wp-content/uploads/hero-bg.jpg",
          "alt": "Office building",
          "targetField": "image",
          "attachmentId": null
        }
      ],
      "notes": "Background image needs upload. Breadcrumb was present on source."
    }
  ],
  "needsDecision": [],
  "warnings": [],
  "todos": [
    "TODO: Form on this page uses HubSpot — currently mapped to Form CTA with Formidable"
  ]
}
```

### Key Differences from figma-audit Format

1. **`sourceUrl`** — the original page URL (for redirect mapping)
2. **`sourceDescription`** — plain English description of what the source section looks like (helps with debugging/QA)
3. **`images[]` array per block** — tracks source URL, alt text, target ACF field, and the attachment ID (null until uploaded). This replaces inline image IDs since we're downloading from URLs, not pulling from Figma.
4. **`meta` object** — SEO metadata from the source page
5. **`todos[]`** — things that need manual attention after build (HubSpot forms, missing features, etc.)
6. **No `needsNewBlocks`** — we only map to existing blocks. If nothing fits, it goes to `needsDecision`.
7. **No `figmaSource` / `figmaName`** — replaced with `sourceUrl` / `sourceDescription`

---

## Scraping Strategy (How Each Page is Analyzed)

Each page is analyzed using **Screenshot + DOM combined (Approach C)**. This is platform-agnostic — works for Themify, Elementor, or anything else.

### Step 1: Screenshot

Take a full-page screenshot with Playwright (`page.screenshot({ fullPage: true })`). Save to `pages/{slug}/screenshot-source.png`. This is the visual reference for block matching.

### Step 2: DOM Content Extraction

Use `page.evaluate()` to extract structured content from the DOM:

```js
{
  sections: [
    {
      tag: "section",
      classes: ["hero-section"],
      computedBg: "rgb(0, 0, 0)",
      children: [
        { tag: "h1", text: "Welcome", computedStyles: { fontSize: "48px", fontWeight: "700" } },
        { tag: "p", text: "Description here", computedStyles: { fontSize: "16px" } },
        { tag: "a", text: "Learn More", href: "/about", classes: ["btn", "btn-primary"] },
        { tag: "img", src: "https://...", srcset: "...", alt: "Hero image", width: 1200, height: 600 }
      ]
    }
  ]
}
```

Key extraction rules:
- Walk the DOM looking for semantic sections (`<section>`, `<div>` with significant padding/margin, major layout containers)
- For each section, extract all headings, paragraphs, links, images, lists, buttons, forms
- Get computed background colors on sections (for theme detection: dark bg = `theme: "dark"`, light bg = `theme: "light"`, white bg = `theme: "white"`)
- For images: prefer `srcset` largest size, then `src`. Strip WordPress crop suffixes (e.g., `-300x200`) to attempt original URL. Preserve `alt` text only if it's set (don't generate alts).
- For buttons: detect by class names containing "btn", "button", "cta" OR by styling (background-color + border-radius + padding)

### Step 3: Block Matching

Using the screenshot (visual context) AND the extracted DOM content, match each section to a block from `dist/ai-data.json`.

**Matching priority:**
1. Read `ai-data.json` block descriptions to understand what each block is for
2. Compare section visual appearance (from screenshot) against block descriptions
3. Use DOM structure to confirm (e.g., two columns of content = `acf/content-split`, image + text side by side = `acf/content-media-split`)
4. For the homepage: the first/hero section should use `acf/full-screen-image`
5. For interior pages: use `acf/interior-header` if there's a hero image, `acf/intro-copy` if just heading/subtext

**Heading level correction (ADA compliance):**
The source site likely has incorrect heading hierarchy. Fix it:
- Page should have exactly one `h1` (the main title)
- Subsequent sections use `h2` for section titles
- Sub-sections use `h3`, etc.
- Never skip levels (no h1 → h3)
- Map the heading's visual size separately from its semantic level using `fontSize` (e.g., a section title that's visually large but should be `h2` gets `level: 2, fontSize: "t2"`)

**Theme detection from background colors:**
- White/near-white background → `theme: "white"`
- Light gray/beige background → `theme: "light"`
- Dark background (dark blue, black, dark gray) → `theme: "dark"`
- Only set `theme` on blocks where `supports.theme` is truthy in `ai-data.json`

**Form handling:**
- If a form is detected, use `acf/form-cta` block
- Set `form_provider: "formidable"` and use the first available Formidable form
- TODO: If the form appears to be HubSpot (look for HubSpot script tags or `hs-form` classes), add to `todos[]`: "TODO: This page uses HubSpot — currently mapped to Form CTA with Formidable"

### Step 4: Content Population

For each matched block:
1. Extract text content from the DOM (headings, paragraphs, list items)
2. Map to inner blocks (`core/heading`, `core/paragraph`, `core/list`, `acf/buttons`)
3. Extract image URLs and alt text → populate `images[]` array with `attachmentId: null`
4. Extract button/link text and URLs → map to `acf/buttons` repeater data
5. Detect alignment from layout (image left vs right for `acf/content-media-split`)

---

## Image Pipeline

Images are handled in two phases:

### During Scraping (Phase 1 / Phase 3 scrape step)
- Extract image `src`/`srcset` URLs from the DOM
- Attempt to find the original (non-cropped) URL by stripping WP size suffixes
- Record in the mapping's `images[]` array with `attachmentId: null`
- Download the image file to `./.claude/site-data/media/downloads/`

### During Building (Phase 2 / Phase 3 build step)
- Before building any page, upload all images from `./.claude/site-data/media/downloads/` via `imp-media-import`
- Store the source URL → attachment ID mapping in `./.claude/site-data/media-map.json`
- When building blocks, look up the attachment ID from `media-map.json`
- Deduplicate: if the same image URL appears on multiple pages, only upload once

---

## Redirect Mapping

Generated during Phase 3 after all pages are built.

Format: `redirect-map.csv`
```csv
source_url,target_url,status_code
/old-page/,/new-page/,301
/old-post/slug/,/blog/slug/,301
```

Rules:
- Every source URL from the sitemap gets an entry
- If the slug is preserved, source and target may be the same (skip those)
- If a post type changed (e.g., portfolio → case-studies), update the URL structure
- 301 for all permanent redirects

---

## QA Process

After each page is built:
1. Take a screenshot of the newly built page using Playwright
2. Save to `pages/{slug}/screenshot-built.png`
3. Save the source screenshot alongside at `pages/{slug}/screenshot-source.png`
4. No automated comparison — the user reviews visually
5. Any issues noted by the user are fixed manually

---

## What This Pipeline Does NOT Do

- **Custom CSS** — No source CSS is carried over. Everything maps to existing theme styles.
- **Custom post type migration** — CPTs are not imported unless explicitly approved by the user. Blog posts may be handled via a separate content import process.
- **Content generation** — Alt text, meta descriptions, or content is never generated. Only what exists on the source site is used.
- **Animations/transitions** — Not migrated. Source site animations are silently dropped.
- **Widget/sidebar content** — Sidebars visible on pages are mapped to `acf/sidebar` block. Footer widgets are handled in the footer mapping. Any missing content is flagged.
- **Blog post content** — Individual blog post content is not scraped in this pipeline. Use a separate content import process for blog post bodies.

---

## Skill Breakdown

Each skill is documented in its own file:

| File | Skill | Description |
|------|-------|-------------|
| `collect.md` | `/site-migrate-collect` | Phase 1: Scrape branding, header, footer, homepage |
| `build-home.md` | `/site-migrate-build-home` | Phase 2: Build header, footer, homepage on local WP |
| `pages.md` | `/site-migrate-pages` | Phase 3: Scrape sitemap, map + build all pages, generate redirects |
| `ux-review.md` | `/site-migrate-ux-review` | Phase 4: Review a page's UX and propose an improved layout |

---

## Future Enhancements

- **TODO:** Elementor `_elementor_data` parsing (Approach D) — direct extraction of structured content from Elementor's post meta when database access is available. Would dramatically improve content extraction accuracy for Elementor sites.
- **TODO:** HubSpot form detection and mapping to HubSpot provider in `acf/form-cta`
- **TODO:** Approach C parallelization — run scrape agents fully in parallel instead of batched sequential
- **TODO:** Blog post content migration via WP REST API or database export
- **TODO:** Designer review skill — conversational flow where a designer reviews a UX proposal (or the original page) and describes changes via chat. The AI applies changes to the mapping and writes to `proposals/designer-review/` using the same three-file format (analysis.md, mapping.json, changelog.md). This complements the automated UX review with human design judgment.
