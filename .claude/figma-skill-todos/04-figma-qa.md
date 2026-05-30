# Skill: figma-qa

## Purpose

Visually compares a built WordPress page against the original Figma design using screenshots at multiple breakpoints. Produces a QA report and can auto-fix CSS issues in a bounded feedback loop.

## Skill Definition

- **Name:** `figma-qa`
- **Trigger:** After `figma-post` has created a WordPress page
- **Input:** WordPress page URL, Figma file key + node ID (for screenshot), page name
- **Output:** `.claude/figma-maps/{page-name}-qa-report.md`

## MCP Tools Used

- **Figma MCP `get_screenshot`** — Gets a screenshot of the Figma design
- **Playwright MCP** — Navigates to WordPress page and takes screenshots at different viewports

## What the Skill Must Do

### Step 1: Capture Figma Design Screenshot

Use the Figma MCP to get the design reference:

```
mcp__figma__get_screenshot
  fileKey: "{file-key}"
  nodeId: "{node-id}"
```

This returns an image of the original design.

### Step 2: Capture WordPress Page Screenshots

Use Playwright to take screenshots at theme breakpoints:

1. **Desktop (1440px):**
```
mcp__playwright__browser_resize → width: 1440, height: 900
mcp__playwright__browser_navigate → url: "{page-url}"
mcp__playwright__browser_take_screenshot → fullPage: true
```

2. **Tablet (786px):**
```
mcp__playwright__browser_resize → width: 786, height: 1024
mcp__playwright__browser_take_screenshot → fullPage: true
```

3. **Mobile (375px):**
```
mcp__playwright__browser_resize → width: 375, height: 812
mcp__playwright__browser_take_screenshot → fullPage: true
```

These breakpoints match the theme's SCSS breakpoints:
- `md: 786px` (tablet)
- `lg: 992px`
- `xl: 1200px`
- `xxl: 1400px`

### Step 3: Compare and Analyze

Compare the Figma screenshot against the desktop WordPress screenshot. Check for:

#### Layout
- [ ] Overall section ordering matches design
- [ ] Column layout matches (split ratios, alignment)
- [ ] Container width is correct (max 1784px per theme.json)
- [ ] Element alignment (left, center, right) matches design

#### Typography
- [ ] Heading sizes appear correct (visual comparison)
- [ ] Body text size appears correct
- [ ] Font weights match (headings should be bold/extra-bold)
- [ ] Line heights appear reasonable
- [ ] Text colors match theme (headings dark, body slightly lighter)

#### Spacing
- [ ] Section padding (top/bottom) appears consistent
- [ ] Element gaps match the design
- [ ] Page margins appear correct (~68px on desktop)

#### Colors & Theming
- [ ] Background colors match the theme attribute (white/light/dark)
- [ ] Text colors adjust per theme
- [ ] Button colors match style variant

#### Images & Media
- [ ] Images are present and visible
- [ ] Aspect ratios appear correct
- [ ] Image placement matches design (left/right)

#### Responsive (tablet + mobile)
- [ ] Layout stacks appropriately on mobile
- [ ] Text remains readable
- [ ] Images resize properly
- [ ] No horizontal overflow

### Step 4: Interactive Testing (if applicable)

For blocks with interactions, use Playwright to test:

- **Sliders:** Click next/prev, verify slide changes
- **Tabs/Accordions:** Click items, verify content shows/hides
- **Modals/Lightboxes:** Click trigger, verify modal opens
- **Links/Buttons:** Verify href attributes are present

```
mcp__playwright__browser_snapshot  → Get accessibility tree
mcp__playwright__browser_click     → Test interactions
```

### Step 5: Accessibility Quick Check

Using the Playwright accessibility snapshot:
- [ ] Heading hierarchy is correct (no skipped levels)
- [ ] Images have alt text (via `wp_get_attachment_image`)
- [ ] Links have descriptive text (not "click here")
- [ ] Color contrast appears sufficient (WCAG AA)
- [ ] Interactive elements are keyboard accessible

### Step 6: Generate QA Report

Output `.claude/figma-maps/{page-name}-qa-report.md`:

```markdown
# QA Report: {page-name}

**Page URL:** {url}
**Figma:** {figma-url}
**Date:** {date}

## Overall: PASS / NEEDS FIXES

## Desktop (1440px)
### Layout: PASS
- Section ordering matches design
- Column layout correct

### Typography: PASS
- Heading sizes match
- Body text correct

### Spacing: NEEDS FIX
- Section padding too small on intro-copy block
  - **File:** `acf-blocks/intro-copy/src/css/style.scss`
  - **Issue:** Missing `padding-block: $spacing-xl`
  - **Fix:** Add `padding-block: $spacing-xl` to `.block-intro-copy`

### Colors: PASS
- Theme colors applied correctly

## Tablet (786px)
### Layout: PASS
### Responsive: PASS

## Mobile (375px)
### Layout: NEEDS FIX
- Image not stacking above content in featured-post
  - **File:** `acf-blocks/featured-post/src/css/style.scss`
  - **Issue:** Missing flex-direction change at mobile
  - **Fix:** Add `flex-direction: column` below `md` breakpoint

## Accessibility
- [x] Heading hierarchy correct
- [x] Images have alt text
- [x] Links are descriptive
- [ ] WARN: Button contrast may be low on dark theme

## Interactions
- N/A (no interactive blocks on this page)

## Summary
- **Issues found:** 2
- **Auto-fixable:** 2
- **Manual review needed:** 0
```

### Step 7: Auto-Fix Loop (Optional, Max 3 Iterations)

If issues are found that can be fixed in CSS/PHP:

1. Read the specific file mentioned in the QA report
2. Apply the fix using the Edit tool
3. Run `npm run build` to recompile
4. Re-screenshot the WordPress page
5. Re-compare that specific section
6. Update the QA report

**Constraints:**
- Maximum 3 fix iterations to avoid infinite loops
- Only fix CSS spacing/layout issues automatically
- Flag anything that needs structural PHP changes for manual review
- Flag anything that might affect other pages/blocks as "manual review needed"

After fixes, run linters:
```bash
npm run stylelint     # Check SCSS
npm run phpcs         # Check PHP (if PHP was modified)
```

## WordPress Authentication for Playwright

If the page is draft or requires login, use credentials from `.env`:
```
mcp__playwright__browser_navigate → url: "{site-url}/wp-login.php"
mcp__playwright__browser_fill_form → username/password from .env
```

Reference: `.env` for credential handling.

## Context Budget

This skill's main context cost is the screenshots (images). To manage:
- Take targeted screenshots (sections, not always full page) when debugging specific issues
- Don't re-fetch the Figma screenshot on every iteration — it doesn't change
- Only read the specific SCSS/PHP files mentioned in fixes, not entire directories

Estimated context per run: ~500 tokens text + 3-4 images.
