---
name: figma-qa
description: "Visually compare a built WordPress page against the original Figma design using screenshots at matching viewports. Produces a QA report and can auto-fix CSS issues. Use when the user mentions figma qa, qa report, compare figma, visual qa, design qa, or wants to verify a built page matches the Figma design. This is step 4 in the Figma-to-WordPress pipeline, after figma-post."
user-invokable: true
argument-hint: "<page-url> [page-name]"
---

# figma-qa

Visually compare a built WordPress page against the original Figma design using screenshots at matching viewports. Produces a QA report and can auto-fix CSS issues in a bounded feedback loop.

## Input

The user provides via `$ARGUMENTS`:
1. **WordPress page URL** (required) — the live page to screenshot
2. **Page name** (optional) — kebab-case identifier for the report file. If not provided, derive from the URL slug.

Parse `$ARGUMENTS` as: `{page-url} [{page-name}]`

## Step 0: Ask for Figma Frames

Ask the user for the Figma frame URLs or file-key + node-id pairs for each available breakpoint:

> To compare against the Figma design, please provide the Figma frame URLs (or file-key + node-id) for each breakpoint you have:
> 1. **Desktop** frame URL
> 2. **Mobile** frame URL (if available)

Wait for the user's response. They may provide:
- One or both breakpoints
- Full Figma URLs (e.g., `figma.com/design/:fileKey/:fileName?node-id=:nodeId`) — parse these by extracting `fileKey` and converting `-` to `:` in `nodeId`
- Or separate file-key + node-id values

Record which breakpoints were provided. The skill will only compare the breakpoints that have a Figma frame.

## Step 1: Get Figma Frame Dimensions and Screenshots

For each Figma frame the user provided, first get the metadata to read its width:

```
mcp__figma__get_metadata
  fileKey: "{file-key}"
  nodeId: "{node-id}"
```

Extract the frame width from the metadata response (the `width` property on the node). This is the exact viewport width to use in Playwright.

Then get a screenshot:

```
mcp__figma__get_screenshot
  fileKey: "{file-key}"
  nodeId: "{node-id}"
```

Store the screenshots and their widths as references — do NOT re-fetch them on subsequent iterations.

## Step 2: Capture WordPress Page Screenshots

Use Playwright to take full-page screenshots, **matching each Figma frame's exact width**.

First navigate to the page:
```
mcp__playwright__browser_navigate → url: "{page-url}"
```

Then for each Figma frame, resize to its width and screenshot:

```
mcp__playwright__browser_resize → width: {figma-frame-width}, height: 900
mcp__playwright__browser_take_screenshot → fullPage: true
```

This ensures an apples-to-apples comparison — the browser viewport matches the exact width the designer used in Figma.

Theme SCSS breakpoint reference (for context when analyzing responsive issues):
- `md: 786px` (tablet)
- `lg: 992px`
- `xl: 1200px`
- `xxl: 1400px`

## Step 3: Compare and Analyze

For each breakpoint that has both a Figma frame and a WordPress screenshot, compare them. Check for:

### Layout
- [ ] Overall section ordering matches design
- [ ] Column layout matches (split ratios, alignment)
- [ ] Container width is correct (max 1784px per theme.json)
- [ ] Element alignment (left, center, right) matches design

### Typography
- [ ] Heading sizes appear correct (visual comparison)
- [ ] Body text size appears correct
- [ ] Font weights match (headings should be bold/extra-bold)
- [ ] Line heights appear reasonable
- [ ] Text colors match theme (headings dark, body slightly lighter)

### Spacing
- [ ] Section padding (top/bottom) appears consistent
- [ ] Element gaps match the design
- [ ] Page margins appear correct (~68px on desktop)

### Colors & Theming
- [ ] Background colors match the theme attribute (white/light/dark)
- [ ] Text colors adjust per theme
- [ ] Button colors match style variant

### Images & Media
- [ ] Images are present and visible
- [ ] Aspect ratios appear correct
- [ ] Image placement matches design (left/right)

### Responsive (if multiple breakpoints provided)
- [ ] Layout stacks appropriately on smaller viewport
- [ ] Text remains readable
- [ ] Images resize properly
- [ ] No horizontal overflow

## Step 4: Interactive Testing (if applicable)

For blocks with interactions, use Playwright to test:

- **Sliders:** Click next/prev, verify slide changes
- **Tabs/Accordions:** Click items, verify content shows/hides
- **Modals/Lightboxes:** Click trigger, verify modal opens
- **Links/Buttons:** Verify href attributes are present

```
mcp__playwright__browser_snapshot  → Get accessibility tree
mcp__playwright__browser_click     → Test interactions
```

## Step 5: Accessibility Quick Check

Using the Playwright accessibility snapshot:
- [ ] Heading hierarchy is correct (no skipped levels)
- [ ] Images have alt text (via `wp_get_attachment_image`)
- [ ] Links have descriptive text (not "click here")
- [ ] Color contrast appears sufficient (WCAG AA)
- [ ] Interactive elements are keyboard accessible

## Step 6: Generate QA Report

Write `.claude/figma-maps/{page-name}-qa-report.md`:

```markdown
# QA Report: {page-name}

**Page URL:** {url}
**Date:** {date}

## Overall: PASS / NEEDS FIXES

## {breakpoint-label} ({figma-frame-width}px)
**Figma frame:** {figma-url-or-node-id}

### Layout: PASS / NEEDS FIX
- {findings}

### Typography: PASS / NEEDS FIX
- {findings}

### Spacing: PASS / NEEDS FIX
- {findings}
  - **File:** `{path-to-scss-or-php}`
  - **Issue:** {description}
  - **Fix:** {proposed fix}

### Colors: PASS / NEEDS FIX
- {findings}

<!-- Repeat the above section for each breakpoint provided (e.g., Desktop + Mobile) -->

## Accessibility
- [x/  ] Heading hierarchy correct
- [x/  ] Images have alt text
- [x/  ] Links are descriptive
- [x/  ] Color contrast sufficient
- [x/  ] Keyboard accessible

## Interactions
- {test results or N/A}

## Summary
- **Breakpoints compared:** {list of breakpoints}
- **Issues found:** {count}
- **Auto-fixable:** {count}
- **Manual review needed:** {count}
```

For each issue marked NEEDS FIX, include:
- **File:** the specific file path (e.g., `acf-blocks/intro-copy/src/css/style.scss`)
- **Issue:** what's wrong
- **Fix:** the proposed CSS/PHP change

## Step 7: Auto-Fix Loop (Optional, Max 3 Iterations)

If issues are found that can be fixed in CSS/PHP:

1. Read the specific file mentioned in the QA report
2. Apply the fix using the Edit tool
3. Run `npm run build` to recompile
4. Re-screenshot the WordPress page (only the affected breakpoint)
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

If the page is draft or requires login, read `.env` for `APP_URL` and credentials:
```
mcp__playwright__browser_navigate → url: "{site-url}/wp-login.php"
mcp__playwright__browser_fill_form → username/password from .env
```

## Context Budget

This skill's main context cost is the screenshots (images). To manage:
- Take targeted screenshots (sections, not always full page) when debugging specific issues during the fix loop
- Don't re-fetch the Figma screenshot on every iteration — it doesn't change
- Only read the specific SCSS/PHP files mentioned in fixes, not entire directories

Estimated context per run: ~500 tokens text + 3-4 images.
