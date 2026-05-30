---
name: site-migrate-pages
description: "Scrape all pages from the source site sitemap, map them to blocks, and build them on local WordPress. Use after site-migrate-build-home is complete and the homepage is approved. Triggers on: migrate pages, migrate all pages, site migrate pages, build all pages. This is Phase 3 of the site migration pipeline."
user-invokable: true
argument-hint: "[sitemap-url]"
---

# site-migrate-pages

Scrapes the source site's sitemap, maps every page to Impulse blocks, builds them all on local WordPress, and generates a redirect map. Uses parallel agents for batch processing.

## Prerequisites

Before running this skill, verify:

1. **Phase 1 and 2 are complete:**
   - `./.claude/site-data/header/header.json` exists
   - `./.claude/site-data/footer/footer.json` exists
   - `./.claude/site-data/pages/homepage/mapping.json` exists
   - `./.claude/site-data/pages/homepage/screenshot-built.png` exists (homepage was built and QA'd)
   - Branding has been applied to SCSS (done in Phase 2)
2. **All MCP tools are available** (same as `build-home` prerequisites)
3. **`./.claude/site-data/media-map.json` exists** (created during Phase 2 — will be appended to)
4. **Local WordPress is running**

## Input

The user provides via `$ARGUMENTS`:
1. **Sitemap URL** (optional) — full URL to the sitemap. If not provided, try these in order:
   - `{sourceUrl}/sitemap_index.xml`
   - `{sourceUrl}/sitemap.xml`
   - `{sourceUrl}/wp-sitemap.xml`

   Where `sourceUrl` is read from `./.claude/site-data/pages/homepage/mapping.json` (`sourceUrl` field).

## Step 1: Fetch and Parse Sitemap

### 1a: Fetch Sitemap Index

Fetch the sitemap URL. If it's a sitemap index (contains `<sitemap>` entries), fetch each referenced sitemap.

### 1b: Parse All URLs

Extract all `<url><loc>` entries from all sitemaps. For each URL, record:
- Full URL
- Which sitemap it came from (the sitemap filename often indicates post type, e.g., `post-sitemap.xml`, `page-sitemap.xml`, `case-study-sitemap.xml`)

### 1c: Group by Post Type

Group URLs by their source sitemap (which corresponds to post type). Present to the user:

```
Sitemap Analysis:
- page-sitemap.xml: 45 pages
- post-sitemap.xml: 23 blog posts
- case-study-sitemap.xml: 12 case studies
- team-sitemap.xml: 8 team members

Total: 88 URLs
```

### 1d: User Decisions on Post Types

Ask the user:

> I found the following content types. How should I handle each?
>
> 1. **Pages** (45) — Will migrate as pages with block content
> 2. **Blog Posts** (23) — Will create as posts. Should I scrape the content or skip blog posts for now?
> 3. **Case Studies** (12) — Should I:
>    - Register a `case-study` CPT? (uses `includes/post-types.php`)
>    - Use blog posts with a "Case Studies" category?
>    - Skip these for now?
> 4. **Team Members** (8) — Should I:
>    - Register a `team` CPT?
>    - Create as regular pages?
>    - Skip these for now?

Wait for the user's response. Based on their decisions:
- Record which post types to migrate and which to skip
- If new CPTs are needed, note them (they'll need manual registration in `includes/post-types.php` — flag this as a TODO)
- Filter the URL list to only include approved content types

### 1e: Exclude Already-Built Pages

Remove the homepage URL from the list (already built in Phase 2). Also exclude any URLs that match header/footer navigation URLs pointing to external sites.

### 1f: Write Sitemap Data

Write `./.claude/site-data/sitemap.json`:

```json
{
  "generatedAt": "ISO-8601",
  "sourceUrl": "https://example.com",
  "sitemapUrl": "https://example.com/sitemap_index.xml",
  "postTypes": {
    "page": {
      "count": 44,
      "targetPostType": "page",
      "status": "migrate"
    },
    "post": {
      "count": 23,
      "targetPostType": "post",
      "status": "skip"
    },
    "case-study": {
      "count": 12,
      "targetPostType": "case-study",
      "status": "migrate",
      "needsCPT": true
    }
  },
  "pages": [
    {
      "sourceUrl": "https://example.com/about/",
      "slug": "about",
      "postType": "page",
      "status": "pending"
    }
  ],
  "skipped": [
    {
      "sourceUrl": "https://example.com/",
      "reason": "Homepage — already built"
    }
  ]
}
```

## Step 2: Batch Scrape All Pages

This is where parallelization happens. Spawn agents to scrape pages in batches.

### 2a: Prepare the Batch

From `sitemap.json`, get all pages with `status: "pending"`. Group into batches of 5-10 pages.

### 2b: Spawn Scrape Agents

For each batch, spawn an agent that:

1. Receives: batch of page URLs, `ai-data.json` reference
2. For each page in the batch:
   a. Navigate to the URL with Playwright
   b. Take a full-page screenshot → save to `./.claude/site-data/pages/{slug}/screenshot-source.png`
   c. Extract meta tags → save to `./.claude/site-data/pages/{slug}/meta.json`
   d. Extract DOM content (same process as homepage — see `collect.md` Step 5c)
   e. Match sections to blocks (same process as homepage — see `collect.md` Step 5d)
   f. Apply heading level correction (see `collect.md` Step 5e)
   g. Collect images (see `collect.md` Step 5f)
   h. Detect themes (see `collect.md` Step 5g)
   i. Write mapping → `./.claude/site-data/pages/{slug}/mapping.json`
3. Returns: list of completed pages, any errors, any `needsDecision` items

**Interior page-specific rules (different from homepage):**

- **First section / page header:**
  - If the page has a hero image/banner → use `acf/interior-header`
  - If the page has just a title and optional subtitle (no hero image) → use `acf/intro-copy`
  - Do NOT use `acf/full-screen-image` for interior pages (that's homepage-only)

- **Archive/listing pages** (pages that show a grid of posts/items):
  - Use `acf/post-filters-archive`
  - Set the `post_type` ACF field to match the content being listed
  - These pages typically have minimal other content — maybe just an `acf/intro-copy` above the archive

- **Content-heavy pages** (lots of text, few sections):
  - Prefer `acf/narrow-content` for long-form text content
  - Use `acf/content-split` only if there are clearly two distinct columns

- **Parent/child page hierarchy:**
  - Detect from URL structure (e.g., `/about/team/` → "team" is a child of "about")
  - Preserve this hierarchy when creating pages in WordPress (set `post_parent`)

### 2c: Monitor Progress

As agents complete:
1. Update `sitemap.json` — set each completed page's status to `"scraped"`
2. Track any failures or `needsDecision` items
3. Report progress: "Scraped 15/44 pages..."

### 2d: Collect Decisions

After all scraping is complete, aggregate all `needsDecision` items across all pages. Present them to the user in a single batch:

> The following sections across X pages need your input:
>
> 1. **about** — Section 3: "Grid of 6 icons with titles" — Options: `acf/content-cards` (icon variant), `acf/cta-cards`, needs new block
> 2. **services** — Section 2: "Pricing table with 3 tiers" — Options: `acf/content-cards`, needs new block
> 3. ...
>
> For each, please tell me which option to use (or skip the section).

Apply the user's decisions to the mappings.

## Step 3: Upload All Images

Before building any pages, upload ALL images collected across ALL pages.

1. Scan all `./.claude/site-data/pages/*/mapping.json` files for `images[]` entries
2. Deduplicate by source URL (same image used on multiple pages = upload once)
3. Check `./.claude/site-data/media-map.json` for already-uploaded images (from Phase 2)
4. Upload new images via `imp-media-import` in batches
5. Update `./.claude/site-data/media-map.json` with all new mappings
6. Update each page's `mapping.json` with attachment IDs

## Step 4: Register Custom Post Types (if needed)

If any post types have `needsCPT: true` in `sitemap.json`:

1. Present the required CPT registrations to the user:
   ```
   The following custom post types need to be registered in includes/post-types.php:
   - case-study (Case Studies) — 12 items
   - team (Team Members) — 8 items

   I can add these registrations now. Should I proceed?
   ```

2. If approved, add the CPT registration code to `includes/post-types.php` using the existing `get_post_type_args()` helper function.

3. If taxonomies are needed (e.g., case study categories), register those in `includes/taxonomies.php` using `get_tax_args()`.

## Step 5: Batch Build All Pages

Similar to scraping — spawn agents in batches to build pages.

### 5a: Prepare Build Batches

From `sitemap.json`, get all pages with `status: "scraped"`. Group into batches of 5-10.

### 5b: Spawn Build Agents

For each batch, spawn an agent that:

1. Receives: batch of page slugs, `media-map.json`, `ai-data.json` reference
2. For each page:
   a. Read `./.claude/site-data/pages/{slug}/mapping.json`
   b. Convert to Gutenberg block array (same process as `build-home.md` Step 6a)
   c. Look up image attachment IDs from `media-map.json`
   d. Validate the block array
   e. Call `imp-gutenberg-post` with:
      - `post_title` from mapping `pageName` (converted to Title Case)
      - `post_type` from `sitemap.json`
      - `post_status`: `publish`
      - `blocks`: the converted array
   f. If page has a parent (detected from URL structure), set `post_parent`
   g. Take QA screenshot → save to `./.claude/site-data/pages/{slug}/screenshot-built.png`
   h. Record the new URL for redirect mapping
3. Returns: list of created pages with old URL → new URL mappings, any errors

### 5c: Set Meta

For each built page, set SEO meta from `meta.json`:
- Meta title
- Meta description
- OG data (if SEO plugin supports it)

### 5d: Monitor Progress

As agents complete:
1. Update `sitemap.json` — set each completed page's status to `"built"`
2. Track any failures
3. Report progress: "Built 30/44 pages..."

## Step 6: Generate Redirect Map

After all pages are built:

1. For each page in `sitemap.json`:
   - Source URL: from `sourceUrl`
   - Target URL: from the new WordPress page URL
   - Status code: `301`
2. Include pages that were skipped (they may still need redirects to relevant alternatives)
3. Write `./.claude/site-data/redirect-map.csv`:
   ```csv
   source_url,target_url,status_code,notes
   /about-us/,/about-us/,301,slug preserved
   /our-services/,/services/,301,slug changed
   /portfolio/project-one/,/case-studies/project-one/,301,post type changed
   /old-page/,,301,NEEDS MANUAL TARGET — page was skipped
   ```
4. Flag any entries that need manual attention (skipped pages with no clear redirect target)

## Step 7: Present Results

### Migration Summary

```
Site Migration Complete!

Pages Built: 44/44
Images Uploaded: 87
Custom Post Types Registered: 2 (case-study, team)
Redirect Entries: 88

Errors: 2
- /services/seo/ — Could not match section 2 to any block (skipped)
- /team/john-doe/ — Image upload failed for headshot.jpg

Files:
- Redirect map: ./.claude/site-data/redirect-map.csv
- QA screenshots: ./.claude/site-data/pages/*/screenshot-built.png
```

### Outstanding Items
- Any pages that failed to build
- Any remaining `needsDecision` items
- Any TODOs (HubSpot forms, etc.)
- CPTs that need taxonomy setup
- Redirect entries needing manual targets
- Blog post content (not migrated — separate process)

### Next Steps
- Review QA screenshots for each page
- Import the redirect map into your redirect plugin
- Set up any flagged HubSpot forms
- Run a separate content import for blog posts if needed
- Run the site through a broken link checker

## Agent Prompt Template

When spawning scrape or build agents, provide this context:

### Scrape Agent Prompt
```
You are scraping pages from a source website for migration to the Impulse WordPress theme.

Source site: {sourceUrl}
Pages to scrape: {batch of URLs}

For each page:
1. Navigate to the URL with Playwright
2. Take a full-page screenshot and save to ./.claude/site-data/pages/{slug}/screenshot-source.png
3. Extract meta tags and save to ./.claude/site-data/pages/{slug}/meta.json
4. Extract DOM content using page.evaluate() — get all headings, paragraphs, images,
   links, buttons, lists, forms from the main content area (skip header/footer)
5. Match each section to a block from dist/ai-data.json (read this file for block
   descriptions and supported features)
6. Fix heading levels for ADA compliance (one h1, then h2s, then h3s, never skip)
7. Download images to ./.claude/site-data/media/downloads/
8. Write the mapping to ./.claude/site-data/pages/{slug}/mapping.json

Interior page rules:
- First section: Use acf/interior-header (if hero image) or acf/intro-copy (if just
  title/subtitle)
- Do NOT use acf/full-screen-image (homepage only)
- Archive/listing pages: Use acf/post-filters-archive
- Long-form text: Use acf/narrow-content

Theme detection from background colors:
- White/near-white -> theme: "white"
- Light gray/beige -> theme: "light"
- Dark -> theme: "dark"
- Only set theme on blocks with supports.theme in ai-data.json

Form handling:
- Use acf/form-cta with form_provider: "formidable"
- If HubSpot detected, add TODO

Images:
- Get largest from srcset, strip WP crop suffixes for original
- Preserve alt text only if set (don't generate)
- Set attachmentId: null (uploaded separately)

Use the mapping JSON format from ./.claude/site-data/pages/homepage/mapping.json as a reference.
```

### Build Agent Prompt
```
You are building WordPress pages from migration mapping files.

Pages to build: {batch of slugs}
Media map: ./.claude/site-data/media-map.json

For each page:
1. Read ./.claude/site-data/pages/{slug}/mapping.json
2. Read dist/ai-data.json for ACF field keys
3. Convert mapping to Gutenberg block array (follow figma-post format)
4. Look up image attachment IDs from media-map.json
5. Call imp-gutenberg-post with post_title, post_type, post_status, blocks
6. Set post_parent if page has a parent (from URL structure)
7. Take QA screenshot and save to ./.claude/site-data/pages/{slug}/screenshot-built.png
8. Return the old URL and new URL for redirect mapping

Block conversion rules:
- ACF fields in attrs.data with value AND _fieldname key prefix
- Field keys from ai-data.json acfFields[].key
- Block attributes (align, theme, className) directly in attrs
- Container blocks: innerContent has one null per inner block
- Core blocks: innerContent has the HTML string
- Lists: innerContent has <ul class="wp-block-list">, null per item, </ul>
- Repeater fields: {name}_{index}_{subfield} pattern, plus {name}: {count}
```

## Context Budget

This skill orchestrates agents and tracks state via `sitemap.json`. The main conversation context holds:
- `sitemap.json` (~100-500 lines depending on site size)
- `ai-data.json` reference (not fully loaded — agents load it themselves)
- Progress tracking

Each agent operates independently with its own context, keeping the main conversation lean.
