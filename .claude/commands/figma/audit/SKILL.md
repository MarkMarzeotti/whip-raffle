---
name: figma-audit
description: "Map Figma plugin JSON to WordPress theme blocks. Use this skill whenever the user provides Figma plugin JSON output (a JSON array with objects containing name, children, props, textStyle, or characters fields), or asks to audit/map a Figma design to theme blocks, or wants to convert a design into a block mapping. Also trigger when the user mentions figma audit, figma mapping, map this design, or pastes JSON that looks like Figma component tree output. This is the first step in the Figma-to-WordPress pipeline."
user-invokable: true
argument-hint: "<page-name> <plugin-json>"
---

# figma-audit

Map Figma plugin JSON to Impulse theme blocks, producing a structured mapping file that downstream skills (`figma-post`, `figma-build`) consume.

## Input

The user provides two things:
1. **Figma plugin JSON** — pasted directly or as a file path. This is a JSON array from the Figma plugin's dev export. It is a superset of the content format — it contains component names, text content, and text styles (used for content mapping) PLUS layout properties, design tokens, and sizing info (preserved for `figma-build`).
2. **Page name** — a kebab-case identifier (e.g., `creative-ad-specs`). If not provided, ask for it.

These come via `$ARGUMENTS` in the format: `{page-name} {json}` or the user may paste them separately.

## Step 1: Load Reference Data

Read these files and ONLY these files:

1. **`dist/ai-data.json`** — The single source of truth for available blocks, ACF fields, allowed inner blocks, and block supports.
2. **`theme.json`** — Only the `settings.typography.fontSizes` section, for fontSize slug validation.

Do NOT read individual block PHP files, SCSS files, or ACF JSON files. Everything needed is in ai-data.json.

## Step 2: Parse the Plugin JSON

The Figma plugin's "Layout for Dev" export outputs a JSON tree. Each node can have both **content fields** (used for mapping) and **dev fields** (preserved for `figma-build`).

### Content Fields (used for block mapping)

| Field | Type | Meaning |
|---|---|---|
| `name` | string | Figma component/layer name — maps to block titles |
| `children` | array | Nested child elements |
| `textStyle` | string | Typography style (e.g., `"Title/T3"`, `"Body/Normal"`) — maps to core blocks |
| `variableModes` | object | Variable mode overrides — `theme` key maps to block theme attribute |

### Dev Fields (preserved in dev mapping for `figma-build`)

| Field | Type | Meaning |
|---|---|---|
| `type` | string | Figma node type (`INSTANCE`, `FRAME`, `TEXT`, `VECTOR`) |
| `layout` | object | Flexbox properties: `direction`, `wrap`, `gap`, `primaryAlign`, `counterAlign` |
| `sizingH` / `sizingV` | string | Sizing mode: `FIXED`, `FILL`, `HUG` |
| `padding` | object | `top`, `right`, `bottom`, `left` — token paths or raw px values |
| `background` | array | Fill token paths (e.g., `["general/bg"]`) |
| `borders` | object | Stroke weight, color tokens, alignment, individual widths |
| `borderRadius` | object/number | Corner radius — token paths or raw px |
| `minWidth` / `maxWidth` | string/number | Size constraints — token paths or raw px |
| `overflow` | string | `"hidden"` or `"visible"` |
| `opacity` | number | Opacity value (0-1) |
| `effects` | array | Effect types (`DROP_SHADOW`, `LAYER_BLUR`, etc.) |
| `hasImage` | boolean | Whether node has an image fill |
| `imageScaleMode` | string | `"FILL"` or `"FIT"` for image scaling |
| `position` | string | `"ABSOLUTE"` for absolutely positioned elements |

### How Content Data Appears in Dev JSON

In the dev JSON format, content data is encoded differently than the content-only export:

- **Text content**: Text nodes have `type: "TEXT"` and their `name` field often contains the text content (there is no `characters` field in dev mode). Look for `type: "TEXT"` nodes and use their `name` as the content string.
- **Theme**: Appears in `variableModes.theme` instead of `props.theme`.
- **Component props**: Not present in dev JSON — variant info is encoded in the parent `name` (e.g., `"Content Split / Desktop"`) or in `variableModes` (e.g., `"Col Span": "6"`).
- **Images**: Indicated by `hasImage: true` + `imageScaleMode` on the node, rather than an `image.imageId` field. Image IDs are NOT available in dev JSON — flag these as needing manual entry.
- **Button styles**: Buttons are identified by their structure (node with `background: ["buttons/primary/bg"]` or `["buttons/secondary/bg"]`), border tokens (`buttons/primary/border`, `buttons/secondary/border`), and text style `"Action/Button/Normal"`. Map `buttons/primary/*` → `btn-primary`, `buttons/secondary/*` → `btn-secondary`, `buttons/tertiary/*` → `btn-tertiary`, `buttons/link/*` → `btn-link`.

## Step 3: Map Elements to Blocks

Walk the JSON tree and map each meaningful element to blocks from `ai-data.json`.

### Block Name Resolution

Match the plugin `name` against ai-data block `title` values. The block name for the mapping is `acf/{slug}` where `slug` is the ai-data `name` field.

Direct matches (plugin name → ai-data title → block slug):
- `"Accordion"` → `acf/accordion`
- `"Breadcrumbs"` → `acf/breadcrumbs`
- `"Buttons"` → `acf/buttons`
- `"Content Card"` → `acf/content-card`
- `"Content Cards"` → `acf/content-cards`
- `"Content"` → `acf/content`
- `"CTA Box"` → `acf/cta-box`
- `"CTA Card"` → `acf/cta-card`
- `"CTA Cards"` → `acf/cta-cards`
- `"Featured Post"` → `acf/featured-post`
- `"Form CTA"` → `acf/form-cta`
- `"Full Screen Image"` → `acf/full-screen-image`
- `"Image Slider"` → `acf/image-slider`
- `"Interior Header"` → `acf/interior-header`
- `"Intro Copy"` → `acf/intro-copy`
- `"Logo Slider"` → `acf/logo-slider`
- `"Media"` → `acf/media`
- `"Narrow Content"` → `acf/narrow-content`
- `"Narrow CTA"` → `acf/narrow-cta`
- `"Post Filters Archive"` → `acf/post-filters-archive`
- `"Post Slider"` → `acf/post-slider`
- `"Quote & Author"` → `acf/quote-author`
- `"Search Bar"` → `acf/search-bar`
- `"Sidebar"` → `acf/sidebar`
- `"Sticky Media Content Split"` → `acf/sticky-media-content-split`
- `"Sticky Secondary Nav"` → `acf/sticky-secondary-nav`
- `"Supertext"` → `acf/supertext`
- `"Tab"` → `acf/tab`
- `"Tabs"` → `acf/tabs`
- `"Testimonial Slider"` → `acf/testimonial-slider`
- `"Wide Media"` → `acf/wide-media`

If a name contains `=` (like `"Media Placement=Right"`), it's a parent frame encoding a variant. Extract the property and value, then determine the actual block from children:
- Children include `"Tag"` + `"Title + Description"` → `acf/featured-post`
- Children include `"Content"` + `"Media"` as siblings → `acf/content-media-split`
- Children include `"Content"` + `"Content"` → `acf/content-split`
- Children include `"Content"` + `"Sidebar"` → `acf/content-sidebar`

**Content & Media Split inner block order:** For `acf/content-media-split`, the `innerBlocks` order depends on alignment:
- `align: "left"` (media on left) → `acf/media` first, then `acf/content`
- `align: "right"` (media on right) → `acf/content` first, then `acf/media`

### Property Mapping

**Theme:** In dev JSON, the theme appears in `variableModes.theme` (e.g., `"variableModes": {"theme": "white"}`). Only set if the block supports themes (check `supports.theme` in ai-data.json). Values: `"light"`, `"dark"`, `"white"`, `"gray"`.

**Alignment:** Extract from the parent node's `name`:
- Name contains `"Media Placement=Right"` → `align: "right"`
- Name contains `"Media Placement=Left"` → `align: "left"`
- Name contains `"Alignment=Center"` → `align: "center"`

**Style variations:** Map to `className: "is-style-{name}"`:
- `"Style=Two Columns"` → `className: "is-style-two-columns"`
- `"Style=Three Columns"` → `className: "is-style-three-columns"`
- `"Style=Four Columns"` → `className: "is-style-four-columns"`
- `"Style=Full Width"` → `className: "is-style-full-width"`
- Verify the style exists in the block's `styles` array in ai-data.json.

**Column spans:** In dev JSON, column widths appear as `variableModes["Col Span"]`. Values like `"6"` mean 6/12 columns (50%). Use this to understand layout proportions.

**Buttons:** In dev JSON, buttons are identified by structure rather than props:
- A node named `"Inline Buttons"` is an `acf/buttons` block
- Individual button nodes have `background` tokens that indicate style:
  - `buttons/primary/bg` or `buttons/primary/border` → `btn-primary`
  - `buttons/secondary/bg` or `buttons/secondary/border` → `btn-secondary`
  - `buttons/tertiary/bg` or `buttons/tertiary/border` → `btn-tertiary`
  - `buttons/link/bg` or `buttons/link/border` → `btn-link`
- Button text comes from the child `type: "TEXT"` node's `name` field
- Button names like `"Button 1"`, `"Button 2"` indicate the repeater index

**Media:** Look for nodes named `"Media"` with children. Media type is inferred from child structure (image fills vs video URLs).

**Images:** In dev JSON, images are indicated by `hasImage: true` on the node. Image IDs are NOT available in dev JSON — add a warning that image fields need manual entry, and set the value to `null` in the mapping.

### Text Style → Inner Block Mapping

In dev JSON, text nodes have `type: "TEXT"` and a `textStyle` field. The text content is in the node's `name` field. These become inner blocks inside container blocks:

| `textStyle` | Inner Block | Attributes |
|---|---|---|
| `Title/T1` | `core/heading` | `level: 1, fontSize: "t1"` |
| `Title/T2` | `core/heading` | `level: 2, fontSize: "t2"` |
| `Title/T3` | `core/heading` | `level: 3, fontSize: "t3"` |
| `Title/T4` | `core/heading` | `level: 4, fontSize: "t4"` |
| `Title/T5` | `core/heading` | `level: 5, fontSize: "t5"` |
| `Title/T6` | `core/heading` | `level: 6, fontSize: "t6"` |
| `Body/Normal` | `core/paragraph` | `fontSize: "body"` |
| `Body/Small` | `core/paragraph` | `fontSize: "body-small"` |
| `Body/Medium` | `core/paragraph` | `fontSize: "body-medium"` |
| `Body/Extra Small` | `core/paragraph` | `fontSize: "body-extra-small"` |
| `Supertext` or `Title/Supertext/Normal` | `core/paragraph` | `fontSize: "supertext"`. When the parent block allows `acf/supertext` (e.g., `acf/content-split`), wrap in `acf/supertext`. Otherwise (e.g., inside `acf/content`), emit as a plain `core/paragraph` with `fontSize: "supertext"`. |
| `Supertext/Large` | `core/paragraph` | `fontSize: "supertext-large"` |

**Non-block text styles** — these are part of their parent block's rendering, NOT separate inner blocks:
- `Action/Button/Normal` or `Action/Button/Small` — button/tag/label text (rendered by the block PHP)
- `Action/Menu Item` — navigation text
- `Action/Tab Item` — tab label
- `Action/Accordion` — accordion label

### Dynamic Content Blocks

These blocks pull content from WordPress at render time. The plugin JSON shows placeholder text that should be ignored — only map configuration attributes:

| Block | Map Only |
|---|---|
| `acf/featured-post` | `theme`, `align`, `mobile_image_alignment` |
| `acf/post-slider` | `theme`, ACF config fields (`post_type`, `posts`, `fill_most_recent_posts`) |
| `acf/post-filters-archive` | `theme`, all ACF config fields |
| `acf/breadcrumbs` | Nothing — fully auto-generated |

Add a `notes` field explaining that content comes from WordPress, not the design.

### Ambiguity Resolution

If an element doesn't clearly map to an existing block:
1. Check if it's a child/inner block of a parent (e.g., `"Content"` inside a split layout)
2. Check `ai-data.json` for any block whose `title` partially matches
3. If still unclear, add to `needsDecision` with a description of what it looks like and suggested options
4. Ask the user before proceeding

## Step 4: Review with User

Before finalizing the mapping, present the user with a concise summary of what was mapped and ask if there are any additional features worth noting. This catches design details that aren't obvious from the JSON alone.

Show:
1. A numbered list of the blocks you mapped (block name + figma name)
2. Any items already flagged for `needsDecision`

Then ask:

> Are there any additional features or details to note for these blocks? For example:
> - **Variations** — Does this section have alternate layouts or states in Figma (e.g., a version with/without an image, light vs. dark)?
> - **Hover/interaction states** — Any hover effects, animations, or transitions?
> - **Responsive behavior** — Specific mobile/tablet differences beyond standard responsive stacking?
> - **Conditional content** — Elements that should show/hide based on certain conditions?
> - **Other notes** — Anything else that should be captured in the mapping?

Wait for the user's response before proceeding. Incorporate their input:
- Add variation/feature notes to the relevant block's `notes` field in the mapping
- If a variation implies a different block style or attribute, update the mapping accordingly
- If a variation requires a new block, add it to `needsNewBlocks`
- If the user says "no" or "none", proceed as-is

## Step 5: Validate

Before writing output, check:
- Every `blockName` exists in ai-data.json (match against `acf/{name}`)
- Every inner block is allowed by its parent's `allowedInnerBlocks` (in ai-data.json)
- Image values are integers (attachment IDs)
- fontSize values match slugs from `theme.json` `settings.typography.fontSizes`
- `theme` attribute is only set on blocks where `supports.theme` is truthy
- `align` values match what the block's `supports.align` allows

## Step 6: Write Mapping File

Create directory `.claude/figma-maps/` if it doesn't exist.

Write `.claude/figma-maps/{page-name}.json`:

```json
{
  "pageName": "page-name",
  "figmaSource": "Plugin JSON",
  "generatedAt": "ISO-8601 timestamp",
  "blocks": [
    {
      "order": 1,
      "blockName": "acf/block-slug",
      "figmaName": "Original Plugin Name",
      "attributes": {
        "align": "right",
        "theme": "light",
        "className": "is-style-two-columns"
      },
      "acfFields": {
        "field_name": "value",
        "image": 123
      },
      "innerBlocks": [
        {
          "blockName": "core/heading",
          "attributes": {"level": 2, "fontSize": "t3"},
          "content": "Heading text from the design"
        },
        {
          "blockName": "core/paragraph",
          "attributes": {"fontSize": "body"},
          "content": "Paragraph text from the design"
        }
      ],
      "notes": "Optional notes about this mapping"
    }
  ],
  "needsDecision": [
    {
      "figmaName": "Unknown Element",
      "description": "What it looks like and why it's ambiguous",
      "suggestedOptions": ["acf/block-a", "acf/block-b", "new block needed"]
    }
  ],
  "needsNewBlocks": [],
  "warnings": [
    "Warning message about anything that needs attention"
  ]
}
```

## Step 7: Write Dev Mapping File

Write `.claude/figma-maps/{page-name}-dev.json` — the raw dev JSON organized by block for `figma-build` consumption.

For each block in the content mapping (`blocks` array), extract its corresponding dev JSON subtree and store it keyed by order:

```json
{
  "pageName": "page-name",
  "generatedAt": "ISO-8601 timestamp",
  "blocks": [
    {
      "order": 1,
      "blockName": "acf/content-split",
      "figmaName": "Content Split / Desktop",
      "isNew": false,
      "devJson": { /* full dev JSON subtree for this block */ }
    }
  ],
  "needsNewBlocks": [
    {
      "figmaName": "Pricing Table",
      "devJson": { /* full dev JSON subtree — critical for figma-build */ }
    }
  ]
}
```

Key rules:
- `isNew: false` for blocks that exist in `ai-data.json` — dev data is informational only
- `isNew: true` for blocks in `needsNewBlocks` — dev data is the primary input for `figma-build`
- The `devJson` field contains the **complete** dev JSON subtree for that block, preserving all layout/token/sizing data
- Items in `needsNewBlocks` MUST include their `devJson` — without it, `figma-build` cannot generate SCSS

## Step 8: Write Summary

Write `.claude/figma-maps/{page-name}-summary.md`:

```markdown
# Figma Audit: {Page Title}

## Mapped Blocks ({count})
1. **acf/block-name** — "Figma Name" (key attributes)
2. ...

## Needs Decision ({count})
- **"Element Name"** — {description}. Options: {list}

## Needs New Blocks ({count})
- **"Element Name"** — {why it doesn't match any existing block}

## Warnings
- {any warnings}

## Output Files
- `.claude/figma-maps/{page-name}.json` — Content mapping (for `figma-post`)
- `.claude/figma-maps/{page-name}-dev.json` — Dev mapping with layout tokens (for `figma-build`)
- `.claude/figma-maps/{page-name}-summary.md` — This file

## Next Steps
- Run `figma-post` to create the WordPress page from this mapping
- {if needsNewBlocks} Run `figma-build` first to create missing blocks
```

## Step 9: Present Results

Show the user:
1. A brief summary of how many blocks were mapped
2. Any items needing decisions (ask immediately)
3. Any warnings (especially images needing manual entry)
4. The paths to all output files
5. What to do next (run `figma-post` or `figma-build`)