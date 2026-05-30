---
name: site-migrate-ux-review
description: "Review a migrated page's UX and propose an improved layout using the full block palette. Use when the user wants to improve a page layout after migration, fix repetitive block patterns, add visual variety, or optimize conversion. Triggers on: ux review, review layout, improve page, optimize layout, redesign page. This is an optional enhancement step in the site migration pipeline, run after pages are built."
user-invokable: true
argument-hint: "<page-slug>"
---

# site-migrate-ux-review

Reviews a migrated page's block composition as a UX professional, identifies layout problems (repetition, monotony, missing social proof, weak CTAs), and proposes a redesigned layout using the full block palette.

## Prerequisites

Before running this skill, verify:

1. **`./.claude/site-data/pages/{slug}/mapping.json` exists** — this is the page to review. If missing, tell the user to run `/site-migrate-collect` or `/site-migrate-pages` first.
2. **`./.claude/site-data/branding.json` exists** — for brand context.
3. **`dist/ai-data.json` exists with block descriptions** — for the full block palette.
4. **Playwright is available** — for taking a screenshot of the built page (optional but recommended).

## Input

The user provides via `$ARGUMENTS`:
1. **Page slug** (required) — the slug of the page to review (e.g., `homepage`, `about-us`, `fabrication`)

If not provided, ask for it. List available pages by scanning `./.claude/site-data/pages/` subdirectories.

## Step 1: Load Context

Read these files:
- `./.claude/site-data/pages/{slug}/mapping.json` — the current layout
- `./.claude/site-data/branding.json` — brand colors, typography
- `./.claude/site-data/pages/{slug}/meta.json` — page purpose/SEO context
- `dist/ai-data.json` — full block palette with descriptions, supports, styles
- `./.claude/site-data/sitemap.json` — page hierarchy, postId, build status
- `./.claude/site-data/header/header.json` — navigation context, site structure

## Step 2: Take Screenshot (if page is built)

Check `sitemap.json` for the page entry. If it has `status: "built"` and a URL:

1. Navigate to the page with Playwright
2. Take a full-page screenshot
3. Create the proposals directory: `./.claude/site-data/pages/{slug}/proposals/ux-review/`
4. Save to `./.claude/site-data/pages/{slug}/proposals/ux-review/screenshot-before.png`

If the page is NOT built, skip this step. Use `screenshot-source.png` for visual reference if available.

## Step 3: Analyze Current Layout

Perform a systematic analysis of the mapping.json. This is the core of the skill.

### Block Categories

Not all block repetition is a problem. Categorize blocks before analyzing:

**Section headers** (OK to repeat — these naturally introduce each content section):
- `acf/intro-copy`
- `acf/supertext`

**Content blocks** (flag when the same type repeats too much):
- `acf/content-cards`
- `acf/cta-cards`
- `acf/content-media-split`
- `acf/content-split`
- `acf/narrow-content`
- `acf/tabs`
- `acf/accordion`

**Accent blocks** (breakers that add visual variety):
- `acf/quote-author`
- `acf/testimonial-slider`
- `acf/logo-slider`
- `acf/wide-media`
- `acf/narrow-cta`
- `acf/cta-box`
- `acf/featured-post`
- `acf/post-slider`
- `acf/image-slider`

**Hero blocks** (typically one per page):
- `acf/full-screen-image`
- `acf/interior-header`

**Structural blocks** (functional, not visual):
- `acf/sticky-secondary-nav`
- `acf/breadcrumbs`

### Analysis Rules

Run each rule against the `blocks[]` array. Record which rules trigger and at what severity.

| Rule ID | What it checks | Trigger threshold | Severity |
|---------|---------------|-------------------|----------|
| REPEAT-01 | Same **content block** type used 3+ times on page | >=3 occurrences | High |
| REPEAT-02 | Same content block type used back-to-back (ignoring section headers between them) | >1 consecutive | Medium |
| RHYTHM-01 | Max consecutive blocks with the same theme | >2 in a row | Medium |
| RHYTHM-02 | Theme variety ratio (unique themes used / total themed blocks) | <0.3 | Medium |
| VARIETY-01 | Content block type variety (unique content block types / total content blocks) | <0.4 | Medium |
| SOCIAL-01 | No social proof blocks present (homepage and service pages only) | 0 accent blocks of social proof type | High |
| CTA-01 | No CTA block (`cta-box`, `narrow-cta`, `form-cta`) in top 60% of page | true (only for pages with 5+ blocks) | Medium |
| CTA-02 | No CTA block at all on the page | true | High |
| CARDS-01 | Any single card section with more than 6 cards | true | Low |
| NAV-01 | Page has 8+ blocks but no `sticky-secondary-nav` | true | Low |
| CONTENT-01 | Lorem ipsum or obvious placeholder text detected in innerBlocks | any detected | High |
| HIERARCHY-01 | Heading fontSize variety (unique sizes / total headings) | <0.3 | Low |

### How to Run Each Rule

**REPEAT-01 & REPEAT-02:**
1. Filter the blocks array to only content blocks (per the categories above)
2. Count occurrences of each content block type → REPEAT-01 triggers if any type appears >=3 times
3. Walk the filtered list sequentially → REPEAT-02 triggers if the same type appears back-to-back

**RHYTHM-01 & RHYTHM-02:**
1. Extract the `theme` value from each block (skip blocks without theme support per `ai-data.json`)
2. **Collapse section header pairs:** When a section header block (`acf/intro-copy`, `acf/supertext`) is immediately followed by a content block with the same theme, treat them as a single visual section for theme counting purposes. They are visually one unit — the header introduces the content block. Only count the pair once.
3. Find the longest consecutive run of the same theme (using collapsed sections) → RHYTHM-01
4. Count unique themes vs total collapsed sections → RHYTHM-02

**VARIETY-01:**
1. Filter to content blocks only
2. Count unique block types / total content blocks

**SOCIAL-01:**
1. Check if any of these exist in the blocks: `acf/quote-author`, `acf/testimonial-slider`, `acf/logo-slider`, `acf/featured-post`, `acf/post-slider`
2. Only flag for homepage (`pageSlug: "home"` or `"homepage"`) and service-type pages

**CTA-01 & CTA-02:**
1. Check if any CTA blocks exist: `acf/cta-box`, `acf/narrow-cta`, `acf/form-cta`
2. For CTA-01, check if any CTA appears in the first 60% of the blocks array (by index)

**CARDS-01:**
1. For each `acf/content-cards` block, count its `innerBlocks` that are `acf/content-card`

**NAV-01:**
1. Count total blocks. Check if `acf/sticky-secondary-nav` is present.

**CONTENT-01:**
1. Walk all `innerBlocks` recursively, check paragraph and heading `content` fields
2. Look for "lorem ipsum", "dolor sit amet", "placeholder", "to be replaced", or similar markers

**HIERARCHY-01:**
1. Collect all `fontSize` values from heading innerBlocks across the page
2. Count unique / total

## Step 4: Generate Proposal

Using the analysis results, generate a redesigned layout. Apply fixes for each triggered rule.

### Fix Strategies

| Problem | Strategy |
|---------|----------|
| **REPEAT-01/02**: Same content block 3x (e.g., `content-cards` 3x) | Break up the repetition by varying block types. Options: (a) Convert one card section to `acf/cta-cards` for a different visual style. (b) Extract 1 highlighted item from a card section into `acf/content-media-split` and keep the rest as cards. (c) Group related items into `acf/tabs` or `acf/accordion` instead of a flat card grid. (d) Use `acf/sticky-media-content-split` for a scrollytelling section. Pick the option that best fits the content. |
| **RHYTHM-01/02**: No theme variation | Reassign themes to create visual rhythm. Pattern: white → light → dark → white. Use dark theme for emphasis/differentiation sections. Never more than 2 consecutive same-theme sections (a section header + its content block count as one section). |
| **VARIETY-01**: Low block variety | Replace some content blocks with alternatives that fit the same content. A text-heavy section → `acf/narrow-content`. A categorized list → `acf/tabs`. An image-heavy section → `acf/wide-media` or `acf/image-slider`. |
| **SOCIAL-01**: No social proof | Insert `acf/logo-slider` (client/partner logos) or `acf/testimonial-slider` between major content sections. Place AFTER the first content section and BEFORE the final CTA for maximum impact. Mark with `notes: "Content needs to be sourced — ask client for logos/testimonials."` |
| **CTA-01**: CTA only at bottom | Add `acf/narrow-cta` at approximately the 40-60% mark of the page. Use content/language that mirrors the main CTA but feels contextual to the surrounding section. |
| **CARDS-01**: Too many cards (>6) | Extract the 1 most important card as a `acf/content-media-split` feature section. Keep the remaining cards in the `content-cards` block. This creates a "featured + grid" pattern. |
| **NAV-01**: Long page, no nav | Add `acf/sticky-secondary-nav` after the hero block. Generate anchor links from the h2 headings of each subsequent section. |
| **CONTENT-01**: Placeholder text | Cannot fix via layout. Flag prominently in `analysis.md` and `warnings[]`. Note exactly which blocks contain placeholder text. |

### Core Rules for Proposal Generation

1. **Preserve ALL original content** — every piece of text and every image from the original mapping MUST appear in the proposal. Content can be rearranged, split across blocks, or combined, but nothing is deleted or invented.

2. **Images are preserved** — every `images[]` entry from the original mapping must appear somewhere in the proposal. Images can be moved to different blocks if the layout changes.

3. **Social proof blocks are placed empty** — `acf/testimonial-slider`, `acf/logo-slider`, etc. are placed with their block structure but acfFields indicate content is needed. Always include a `notes` field explaining what content needs to be sourced.

4. **Use only blocks from `ai-data.json`** — no new blocks. Check `supports` to ensure theme/style compatibility.

5. **Traceability via `proposalSource`** — every block in the proposal gets a `proposalSource` field:
   - `"original:N"` — block carried over from original index N (possibly with modified theme/style)
   - `"split:N"` — block content was split from original index N (a subset)
   - `"new"` — block was added by the proposal (social proof, CTA, nav)

6. **Section headers are preserved** — `acf/intro-copy` blocks that introduce content sections should generally be kept. They can have their theme changed but shouldn't be removed or merged unless the content naturally fits as a heading inside the next block.

### Proposal Mapping Format

The output `mapping.json` uses the exact same format as site-migrate mapping files, with these additions:

```json
{
  "generatedAt": "ISO-8601",
  "sourceUrl": "...",
  "pageTitle": "...",
  "pageSlug": "...",
  "postType": "page",
  "postStatus": "draft",
  "proposalMeta": {
    "reviewType": "ux-review",
    "reviewedAt": "ISO-8601",
    "originalMapping": "./mapping.json",
    "originalBlockCount": 9,
    "proposedBlockCount": 12,
    "rulesTriggered": ["REPEAT-01", "RHYTHM-01", "SOCIAL-01", "CONTENT-01"],
    "issueCount": 4
  },
  "meta": { ... },
  "blocks": [
    {
      "index": 0,
      "blockName": "acf/full-screen-image",
      "proposalSource": "original:0",
      "description": "...",
      ...
    },
    {
      "index": 5,
      "blockName": "acf/logo-slider",
      "proposalSource": "new",
      "description": "Client/partner logo carousel for social proof",
      "notes": "Content needs to be sourced — ask client for partner/client logos.",
      "acfFields": { "logos": null },
      "images": []
    }
  ],
  "needsDecision": [],
  "warnings": ["Blocks 1 and 5 contain lorem ipsum placeholder text — needs real content."],
  "imageCount": { ... }
}
```

## Step 5: Write Output Files

Create the proposals directory and write three files:

### 5a: `analysis.md`

```markdown
# UX Review: {Page Title}

## Page Context
- **Source URL:** {sourceUrl}
- **Page type:** {Homepage | Interior | Service | ...}
- **Current block count:** {N}
- **Block types used:** {list}

## Issues Found ({count})

### 1. {Rule ID}: {Short description} — Severity: {High|Medium|Low}
{What the problem is, with specifics from the page}
**Recommendation:** {What the proposal does to fix it}

### 2. ...

## Overall Assessment
**Rating:** {Poor | Fair | Good}
{2-3 sentence summary of the page's UX state and what the proposal improves}
```

### 5b: `mapping.json`

The complete proposed layout — a valid mapping.json that can be fed directly to the build pipeline. Includes `proposalMeta` and `proposalSource` fields as described above.

### 5c: `changelog.md`

```markdown
# Changelog: {Page Title} UX Review

## Summary
- **Original:** {N} blocks
- **Proposed:** {M} blocks
- **Rules triggered:** {list}

## Block-by-Block Changes

### Original Block 0: acf/full-screen-image → KEPT
No changes. Hero section preserved as-is.

### Original Block 1: acf/intro-copy → KEPT (theme changed)
Theme changed from white to white (no change needed).

### Original Block 2: acf/content-cards (7 cards) → SPLIT
- 1 card ("Custom Fabrication") elevated to new acf/content-media-split (Proposal Block 3)
- Remaining 6 cards kept as acf/content-cards (Proposal Block 4)
- Rationale: Creates a featured item + grid pattern, breaks card monotony

### NEW: acf/logo-slider → ADDED (Proposal Block 6)
Client/partner logo carousel inserted after fabrication section.
Content needs to be sourced.
Rationale: SOCIAL-01 — no social proof on homepage

[... continue for all blocks]
```

## Step 6: Present Results

Show the user a concise summary:

```
UX Review Complete: {Page Title}

Issues found: {N} ({X} high, {Y} medium, {Z} low)

Key changes proposed:
1. {Most impactful change}
2. {Second change}
3. {Third change}

Blocks: {original count} → {proposed count}

Items needing your input:
- {Social proof content needed}
- {Placeholder text in blocks X, Y}

Files written:
- .claude/site-data/pages/{slug}/proposals/ux-review/analysis.md
- .claude/site-data/pages/{slug}/proposals/ux-review/mapping.json
- .claude/site-data/pages/{slug}/proposals/ux-review/changelog.md

Review the proposal. When ready, I can rebuild the page from the proposed mapping.
```

Ask the user to review the analysis and changelog. Do NOT automatically rebuild — wait for explicit approval.

## Step 7: Apply Proposal (only when user approves)

When the user says to apply the proposal:

1. Back up the original: copy `mapping.json` → `mapping.original.json`
2. Copy the proposal: copy `proposals/ux-review/mapping.json` → `mapping.json`
3. If images need uploading (new blocks with `attachmentId: null`), upload via `imp-media-import` and update the mapping
4. Rebuild the page using the appropriate build process:
   - Homepage: follow `build-home.md` Step 6 (convert mapping to block array, call `imp-gutenberg-post`)
   - Other pages: follow the build agent process from `pages.md` Step 5b
5. Take an "after" screenshot → save to `proposals/ux-review/screenshot-after.png`
6. Present before/after comparison to the user

## Context Budget

This skill reads:
- `pages/{slug}/mapping.json` (~100-500 lines)
- `branding.json` (~40 lines)
- `meta.json` (~10 lines)
- `ai-data.json` (~200 lines)
- `sitemap.json` (~50-130 lines)
- `header/header.json` (~50 lines)

Total: ~450-930 lines. Well within context limits. The main work is analytical — no agents needed for a single page review.
