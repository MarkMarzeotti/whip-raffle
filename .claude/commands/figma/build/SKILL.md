---
name: figma-build
description: "Build new ACF blocks or components from Figma dev JSON when figma-audit identifies elements that don't map to existing blocks. Use this skill when the user mentions figma build, build block, build component, create block from design, or when a figma-audit mapping has entries in needsNewBlocks. This is step 3 in the Figma-to-WordPress pipeline, after figma-audit."
user-invokable: true
argument-hint: "<page-name>"
---

# figma-build

Build new ACF blocks or components when `figma-audit` identifies design elements that don't map to existing blocks in `ai-data.json`.

## Input

The user provides:
1. **Page name** (required) — kebab-case identifier matching `.claude/figma-maps/{page-name}-dev.json`

This comes via `$ARGUMENTS`. The dev mapping file must already exist (produced by `figma-audit`).

## Step 1: Read the Dev Mapping

Read `.claude/figma-maps/{page-name}-dev.json` and identify entries that need building:
- Items in `needsNewBlocks` array — these have `devJson` containing the full Figma dev tree
- Items in `blocks` array where `isNew: true`

If neither array has items needing new blocks, inform the user that nothing needs building.

## Step 2: Ask Block or Component

For each item that needs building, **always ask the user** whether it should be a block or a component. Present the element name and a brief description of its structure from the dev JSON to help them decide.

Do NOT auto-decide. The user knows the project context better.

## Step 3: Read Reference Data

Read these files:
1. **`dist/ai-data.json`** — existing block schemas for reference patterns
2. **1-2 reference blocks** — read the block.php, block.json, and style.scss of a similar existing block (see reference table below)

### Reference Block Selection

| If building... | Read these blocks |
|---|---|
| A section with text columns | `acf-blocks/content-split/` |
| A section with text + image | `acf-blocks/content-media-split/` |
| A card grid | `acf-blocks/content-cards/` + `acf-blocks/content-card/` |
| A CTA section | `acf-blocks/cta-box/` |
| A slider | `acf-blocks/image-slider/` |
| A section with inner blocks | `acf-blocks/narrow-content/` |
| A header/hero | `acf-blocks/interior-header/` |

Read the `block.php`, `src/block.json`, and `src/css/style.scss` of the reference block.

## Step 4: Scaffold

### For a Block

```bash
cp -r tasks/templates/acf-block acf-blocks/{block-name}
```

**`acf-blocks/{block-name}/src/block.json`:**
- Replace `<%= %>` placeholders
- Set `title`, `name`, `icon`, `category`
- Configure `supports` based on the design (theme, spacing, align, contentWidth)
- Set `allowedInnerBlocks` if it contains other blocks
- Add `styles` array if the design shows multiple layout variants
- Remove `script` entry if no JS is needed

**`acf-blocks/{block-name}/block.php`:**
- Use `Impulse\ACF_Block` helper
- Set `$allowed_blocks` and `$template` arrays
- Use `data-theme` attribute if block supports themes
- BEM class naming: `block-{block-name}`
- Use `<?=` for one-line echo, `esc_attr()`, `esc_html()`, `wp_kses_post()`
- Use `wp_get_attachment_image($id, 'crop-size')` for images
- Use `array_to_link($link, 'class-name')` for ACF link fields
- Wrap InnerBlocks content with `class="cms"`

**`acf-blocks/{block-name}/src/css/style.scss`:**
- Must start with `@use "helpers/init" as *;`
- Must use tabs for indentation
- Mobile-first with `@include media-breakpoint-up(md)` / `(lg)`
- BEM naming: `.block-{block-name} { &__element {} &--modifier {} }`
- Use logical properties: `padding-block`, `margin-inline`
- Convert dev JSON tokens to SCSS (see Step 5)

Remove `src/js/script.ts` if no JS interaction is needed, and remove the `script` entry from block.json.

### For a Component

```bash
cp -r tasks/templates/component components/{component-name}
```

**`components/{component-name}/partial.php`:**
- Parse args with `wp_parse_args($args, array(...))`
- BEM class naming: `.{component-name}`, `.{component-name}__element`
- Same PHP escaping rules as blocks

**`components/{component-name}/src/manifest.json`:**
- Do NOT modify unless adding external dependencies
- Remove `script` if no JS needed

**`components/{component-name}/src/css/style.scss`:**
- Same SCSS rules as blocks

## Step 5: Convert Dev JSON Tokens to SCSS

This is the critical mapping step. The dev JSON contains Figma variable paths that must be converted to SCSS equivalents.

### Spacing Tokens

| Dev JSON token path | SCSS variable |
|---|---|
| `spacing/sizes/page-margins` | `$spacing-page-margins` |
| `spacing/sizes/column-gap` | `$spacing-column-gap` |
| `spacing/sizes/row-gap` | `$spacing-row-gap` |
| `spacing/sizes/none` | `0` |
| `spacing/sizes/3xs` | `$spacing-3xs` |
| `spacing/sizes/2xs` | `$spacing-2xs` |
| `spacing/sizes/xs` | `$spacing-xs` |
| `spacing/sizes/sm` | `$spacing-sm` |
| `spacing/sizes/md` | `$spacing-md` |
| `spacing/sizes/lg` | `$spacing-lg` |
| `spacing/sizes/xl` | `$spacing-xl` |
| `spacing/sizes/2xl` | `$spacing-2xl` |
| `spacing/sizes/3xl` | `$spacing-3xl` |

**Conversion rule:** `spacing/sizes/{name}` → `$spacing-{name}`

### Margin-Bottom Tokens

| Dev JSON token path | SCSS variable |
|---|---|
| `spacing/margin-bottom/t1` | `$spacing-margin-bottom-t1` |
| `spacing/margin-bottom/t3` | `$spacing-margin-bottom-t3` |
| `spacing/margin-bottom/body-norm` | `$spacing-margin-bottom-body-norm` |
| `spacing/margin-bottom/supertext` | `$spacing-margin-bottom-supertext` |
| `spacing/margin-bottom/list` | `$spacing-margin-bottom-list` |
| `spacing/margin-bottom/list-inner-gap` | `$spacing-margin-bottom-list-inner-gap` |

**Conversion rule:** `spacing/margin-bottom/{name}` → `$spacing-margin-bottom-{name}`

Note: margin-bottom tokens are typically handled by typography mixins automatically. Only use directly when overriding.

### Color Tokens

| Dev JSON token path | SCSS output |
|---|---|
| `general/bg` | `var(--general-bg)` |
| `text/heading` | `var(--text-heading)` |
| `text/body` | `var(--text-body)` |
| `text/supertext` | `var(--text-supertext)` |
| `buttons/primary/bg` | `var(--buttons-primary-bg)` |
| `buttons/primary/text` | `var(--buttons-primary-text)` |
| `buttons/primary/border` | `var(--buttons-primary-border)` |
| `buttons/secondary/*` | `var(--buttons-secondary-*)` |
| `buttons/tertiary/*` | `var(--buttons-tertiary-*)` |
| `buttons/link/*` | `var(--buttons-link-*)` |
| `graphics/iconography` | `var(--graphics-iconography)` |

**Conversion rule:** Replace `/` with `-`, prefix with `var(--)`: `{path}` → `var(--{path-with-dashes})`

### Attribute Tokens

| Dev JSON token path | SCSS variable |
|---|---|
| `attributes/border/radius` | `$border-radius` |
| `attributes/border/radius-lg` | `$border-radius-lg` |
| `attributes/border/line-width` | `$line-width` |
| `attributes/sizing/button-min-width` | Use raw value or theme variable |

### Typography (textStyle -> SCSS mixin)

| Dev JSON `textStyle` | SCSS mixin |
|---|---|
| `Title/T1` | `@include t1` |
| `Title/T2` | `@include t2` |
| `Title/T3` | `@include t3` |
| `Title/T4` | `@include t4` |
| `Title/T5` | `@include t5` |
| `Title/T6` | `@include t6` |
| `Body/Normal` | `@include body` |
| `Body/Small` | `@include body-small` |
| `Body/Medium` | `@include body-medium` |
| `Body/Extra Small` | `@include body-extra-small` |
| `Title/Supertext/Normal` | `@include supertext` |
| `Supertext/Large` | `@include supertext-large` |
| `Action/Button/Normal` | `@include action-button` |
| `Action/Button/Small` | `@include action-button-small` |

Use `(false)` parameter to suppress default margin-bottom: `@include body-small(false)`

### Layout Properties

| Dev JSON property | SCSS output |
|---|---|
| `layout.direction: "VERTICAL"` | `flex-direction: column` |
| `layout.direction: "HORIZONTAL"` | `flex-direction: row` (default, often omit) |
| `layout.wrap: "WRAP"` | `flex-wrap: wrap` |
| `layout.gap: "spacing/sizes/sm"` | `gap: $spacing-sm` |
| `layout.primaryAlign: "CENTER"` | `justify-content: center` |
| `layout.primaryAlign: "MIN"` | `justify-content: flex-start` (default, omit) |
| `layout.primaryAlign: "MAX"` | `justify-content: flex-end` |
| `layout.primaryAlign: "SPACE_BETWEEN"` | `justify-content: space-between` |
| `layout.counterAlign: "CENTER"` | `align-items: center` |
| `layout.counterAlign: "MIN"` | `align-items: flex-start` (default, omit) |
| `layout.counterAlign: "MAX"` | `align-items: flex-end` |
| `sizingH: "FILL"` | `width: 100%` or `flex: 1` |
| `sizingH: "HUG"` | `width: auto` (default, omit) |
| `sizingH: "FIXED"` | Explicit width (use container or grid) |
| `sizingV: "HUG"` | `height: auto` (default, omit) |
| `overflow: "hidden"` | `overflow: hidden` |
| `position: "ABSOLUTE"` | `position: absolute` |

### Column Spans (variableModes)

`variableModes["Col Span"]` indicates a 12-column grid fraction:
- `"6"` → 50% width — `repeat(2, 1fr)` or `cols(6) cols(6)`
- `"4"` → 33% width — `cols(4)`
- `"8"` → 67% width — `cols(8)`
- `"3"` → 25% width — `cols(3)`

### Raw Value Fallbacks

When a property has no token (raw number instead of string path), convert to rem

Check `src/css/helpers/_variables.scss` for the exact match if unsure.

## Step 6: Build and Lint

```bash
npm run build        # Compile all assets
npm run test         # Run all linters (phpcs, eslint, stylelint, tsc)
```

If linting fails, fix the issues. Common problems:
- Tab/space indentation (must use tabs)
- Missing escaping on PHP output
- SCSS nesting issues
- Missing `@use "helpers/init" as *`

## Step 7: Update the Mapping Files

After building:
1. Move items from `needsNewBlocks` to `blocks` in the content mapping (`.json`)
2. Set their `blockName` to the new `acf/{block-name}`
3. Update `isNew` to `false` in the dev mapping (`-dev.json`)
4. Flag ACF field group creation as a manual step

## Step 8: Write Build Log

Output `.claude/figma-maps/{page-name}-build-log.md`:

```markdown
# Build Log: {page-name}

## New Blocks Created
- **acf/{block-name}** — {description}
  - Files: block.php, src/block.json, src/css/style.scss
  - ACF field group: NEEDS MANUAL CREATION in wp-admin
  - Supports: theme, spacing, align

## New Components Created
- **{component-name}** — {description}
  - Files: partial.php, src/css/style.scss

## Lint Results
- phpcs: PASS/FAIL
- eslint: PASS/FAIL
- stylelint: PASS/FAIL

## Manual Steps Required
1. Create ACF field group for `acf/{block-name}` in wp-admin
2. Sync field group to `acf-json/`
3. Run `npm run build` to regenerate `dist/ai-data.json`
```

## Step 9: Present Results

Show the user:
1. What was built (block/component name, files created)
2. Lint results
3. Manual steps needed (ACF field group creation)
4. Updated mapping file paths
5. What to do next (create ACF fields, then run `figma-post`)

## SCSS Writing Guidelines

When writing style.scss, follow these principles from existing blocks:

1. **Don't over-specify** — The theme handles most spacing through its container system. Only add CSS for layout that differs from the default flow.
2. **Use grid for multi-column layouts** — `display: grid; grid-template-columns: repeat(2, 1fr);` is the standard pattern.
3. **Responsive stacking** — Columns should stack on mobile. Use `@include media-breakpoint-up(sm/md/lg)` for the grid display.
4. **Don't duplicate token behavior** — Typography mixins already include margin-bottom. Don't add extra margin for text elements.
5. **Theme colors are automatic** — The `data-theme` attribute on the section handles color switching via CSS custom properties. Don't hardcode colors.
6. **Container is provided** — The `.container` class handles page margins. Don't add page-margin padding to the block itself.

## Context Budget

This skill reads:
- `.claude/figma-maps/{page-name}-dev.json` (~50-200 lines, just needsNewBlocks)
- `dist/ai-data.json` (~200 lines for reference)
- 1-2 reference block directories (~100 lines each)
- Template files (~50 lines)

Total: ~500 lines. Well within context limits.