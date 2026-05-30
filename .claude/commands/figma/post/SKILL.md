---
name: figma-post
description: "Create a WordPress post from a figma-audit mapping file. Use this skill when the user wants to create a WordPress post (page, module, or any CPT) from a mapping file in .claude/figma-maps/. Also trigger when the user mentions figma post, create post from mapping, import mapping, or build post from audit. This is the second step in the Figma-to-WordPress pipeline, after figma-audit."
user-invokable: true
argument-hint: "<post-name> [post_type=module] [post_status=publish]"
---

# figma-post

Takes a mapping file from `figma-audit` and creates a WordPress post using the `impulse-abilities` MCP tool.

## Input

The user provides via `$ARGUMENTS`:
1. **Post name** (required) — kebab-case identifier matching `.claude/figma-maps/{post-name}.json`
2. **Post type** (optional) — defaults to `module`. Common values: `module`, `page`, `post`, or any registered CPT
3. **Post status** (optional) — defaults to `publish`. Values: `draft`, `publish`

Parse `$ARGUMENTS` as: `{post-name} [post_type={type}] [post_status={status}]`

If only the post name is provided, use `module` as the post type and `publish` as the status.

## Post Type Auto-Detection

After reading the mapping file, check how many blocks are in the `blocks` array:

- **Single block** — This is almost certainly a module (a standalone block being built/tested in isolation). Default to `post_type=module` unless the user explicitly specified otherwise.
- **Multiple blocks** — This looks like a full page layout. Suggest `post_type=page` to the user and confirm before proceeding. If the user already specified a post type, use that.

## Post Title Logic

The post title depends on the post type:

- **Module** (`post_type=module`): Use the block's human-readable name as the title. Derive this from the first block's `figmaName` in the mapping (e.g., `"Content Split"`, `"Featured Post"`). This makes modules easy to find in the Module Library. If the user provides an explicit title, use that instead.
- **Page / Post / other CPTs**: Use the mapping's `pageName` field (converted from kebab-case to Title Case, e.g., `"about-us"` → `"About Us"`). The user should provide a meaningful title since these are real content — ask if one wasn't given.

## Step 1: Read the Mapping File

Read `.claude/figma-maps/{post-name}.json` produced by `figma-audit`.

Check for `needsDecision` or `needsNewBlocks` arrays — if non-empty, warn the user and ask whether to proceed or run `figma-build` first.

## Step 2: Read Block Schemas

Read `dist/ai-data.json` to get:
- ACF field keys (the mapping file uses field names, but the MCP needs field keys)
- Block support configuration
- Allowed inner blocks validation

Read `theme.json` — only the `settings.typography.fontSizes` section, for fontSize validation on core blocks.

## Step 3: Build the Block Array

Convert each entry in the mapping's `blocks` array to the Gutenberg block format expected by the MCP tool.

### Block Format

```json
{
  "blockName": "acf/featured-post",
  "attrs": {
    "name": "acf/featured-post",
    "data": {
      "post": 456,
      "_post": "field_68716bffb0360",
      "mobile_image_alignment": "",
      "_mobile_image_alignment": "field_68716c30b0361"
    },
    "align": "right",
    "theme": "light"
  },
  "innerBlocks": [],
  "innerContent": []
}
```

Key rules:
- ACF field data goes in `attrs.data` with both the value AND the field key prefixed with `_`
- Field keys come from `ai-data.json` `acfFields[].key`
- Block-level attributes (`align`, `theme`, `className`) go directly in `attrs`
- Style variations use `className: "is-style-{style-name}"`

### Core Block InnerContent

Core blocks use `innerContent` for their HTML:

```json
{
  "blockName": "core/heading",
  "attrs": {"level": 2, "fontSize": "t3"},
  "innerBlocks": [],
  "innerContent": ["<h2 class=\"has-t-3-font-size\">Heading text here</h2>"]
}
```

```json
{
  "blockName": "core/paragraph",
  "attrs": {"fontSize": "body"},
  "innerBlocks": [],
  "innerContent": ["<p class=\"has-body-font-size\">Paragraph text</p>"]
}
```

### Core List Blocks

`core/list` is a container block with `core/list-item` children. The `innerContent` array must include the wrapping `<ul>` (or `<ol>`) HTML tags around `null` placeholders for each list item. This structure is required — without the wrapping HTML tags, Gutenberg will silently drop the list.

```json
{
  "blockName": "core/list",
  "attrs": {"className": "is-style-check"},
  "innerBlocks": [
    {"blockName": "core/list-item", "attrs": {}, "innerBlocks": [], "innerContent": ["<li>First item text</li>"]},
    {"blockName": "core/list-item", "attrs": {}, "innerBlocks": [], "innerContent": ["<li>Second item text</li>"]},
    {"blockName": "core/list-item", "attrs": {}, "innerBlocks": [], "innerContent": ["<li>Third item text</li>"]}
  ],
  "innerContent": ["<ul class=\"wp-block-list is-style-check\">", null, null, null, "</ul>"]
}
```

Key points:
- `innerContent` starts with the opening `<ul>` tag — always include `wp-block-list` as the first class, followed by any style classes (e.g., `<ul class="wp-block-list is-style-check">`), then one `null` per list item, then the closing `</ul>` tag
- Each `core/list-item` is a leaf block with `<li>` HTML in its own `innerContent`
- For ordered lists, use `<ol>` / `</ol>` and set `"ordered": true` in attrs

### Container Blocks with InnerBlocks

ACF container blocks use `innerBlocks` and `null` entries in `innerContent` — one `null` per inner block:

```json
{
  "blockName": "acf/content",
  "attrs": {"name": "acf/content", "data": {}},
  "innerBlocks": [
    {"blockName": "core/heading", "attrs": {"level": 2, "fontSize": "t3"}, "innerBlocks": [], "innerContent": ["<h2>Title</h2>"]},
    {"blockName": "core/paragraph", "attrs": {}, "innerBlocks": [], "innerContent": ["<p>Text</p>"]}
  ],
  "innerContent": [null, null]
}
```

The `innerContent` array has one `null` entry per inner block. Note: unlike `core/list`, ACF container blocks do not need wrapping HTML tags — just `null` entries.

### ACF Repeater Fields

For repeater fields (like `buttons` in `acf/buttons`):

```json
{
  "blockName": "acf/buttons",
  "attrs": {
    "name": "acf/buttons",
    "data": {
      "buttons_0_link": {"title": "Learn More", "url": "https://example.com", "target": ""},
      "_buttons_0_link": "field_62bb4e55f24cc",
      "buttons_0_style": "btn-primary",
      "_buttons_0_style": "field_62bb4e65f24cd",
      "buttons_1_link": {"title": "Contact Us", "url": "https://example.com", "target": ""},
      "_buttons_1_link": "field_62bb4e55f24cc",
      "buttons_1_style": "btn-tertiary",
      "_buttons_1_style": "field_62bb4e65f24cd",
      "buttons": 2,
      "_buttons": "field_62bb4e32f24cb"
    }
  },
  "innerBlocks": [],
  "innerContent": []
}
```

Pattern: `{repeater_name}_{index}_{sub_field_name}` for each row, plus `{repeater_name}: {count}`.

## Step 4: Handle Special Cases

### Blocks That Pull Dynamic Content

Some blocks don't get content from the mapping — they pull from WordPress:
- `acf/featured-post` — content comes from selected post (`post` field is a post ID)
- `acf/post-slider` — content comes from relationship field or recent posts
- `acf/post-filters-archive` — dynamic archive listing
- `acf/breadcrumbs` — auto-generated from page hierarchy

For these, only set the ACF configuration fields, not content.

### Blocks with Spacing

If the mapping specifies spacing, set it in `attrs.style`:
```json
{
  "attrs": {
    "style": {
      "spacing": {
        "padding": {"top": "var:preset|spacing|large", "bottom": "var:preset|spacing|large"}
      }
    }
  }
}
```

Spacing preset values from `theme.json`: `small`, `medium`, `large`, `xlarge`, `2xl`, `3xl`.

## Step 5: Create the Post

Call the MCP tool:

```
mcp__impulse__imp-gutenberg-post
```

With parameters:
- `post_title` — determined by post title logic (see above): block name for modules, page title for pages/posts
- `post_type` — from user input or auto-detection (default: `module`)
- `post_status` — from user input (default: `publish`)
- `blocks` — the array built in Step 3

## Step 6: Report Result

Output:
- The post URL
- Post type and status used
- A summary of blocks created (count and names)
- Any warnings or issues encountered

## Validation Before Submission

- [ ] All `blockName` values are valid (exist in ai-data.json or are core blocks)
- [ ] All ACF field keys match ai-data.json definitions
- [ ] All `innerBlocks` are within parent's `allowedInnerBlocks`
- [ ] Image field values are integers (attachment IDs)
- [ ] Repeater field data follows the `{name}_{index}_{subfield}` pattern
- [ ] Core block `innerContent` has valid HTML
- [ ] No duplicate block order issues

## Context Budget

This skill reads:
- `.claude/figma-maps/{post-name}.json` (mapping file, ~50-200 lines)
- `dist/ai-data.json` (~200 lines for field key lookup)
- `theme.json` (spacing/fontSize sections only)

Total: ~500 lines. Well within context limits.

## Debugging

If the MCP tool returns an error:
- Check that the WordPress site is running and accessible
- Verify the application password in `.mcp.json` is valid
- Check the MCP log file for detailed errors
- Validate JSON structure matches the expected schema
