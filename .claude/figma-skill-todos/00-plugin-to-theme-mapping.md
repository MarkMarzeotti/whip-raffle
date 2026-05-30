# Figma Plugin → Theme Mapping Reference

## Overview

This document defines how Figma plugin output maps to the Impulse theme's blocks, components, and design tokens. It serves as the authoritative reference for the `figma-audit` skill.

## Plugin Output Format

The Figma plugin exports a JSON tree. Each node can have:

```json
{
  "name": "Component Name",
  "props": {"Property": "Value"},
  "children": [],
  "characters": "Text content",
  "textStyle": "Category/Style",
  "image": {"imageId": 123}
}
```

### Key Fields

| Field | Type | Description |
|---|---|---|
| `name` | string | Figma layer/component name |
| `props` | object | Figma component properties (variants, toggles) |
| `children` | array | Nested child elements |
| `characters` | string | Text content of a text layer |
| `textStyle` | string | Typography style name (e.g., "Title/T4") |
| `image.imageId` | integer | **WordPress media library attachment ID** (already uploaded) |

## Block Name Mapping

### Direct Name Matches

These plugin component names map 1:1 to theme blocks:

| Plugin Name | Block | Notes |
|---|---|---|
| `Accordion` | `acf/accordion` | |
| `Breadcrumbs` | `acf/breadcrumbs` | |
| `Buttons` | `acf/buttons` | Check `Type` prop for style |
| `Content Card` | `acf/content-card` | |
| `Content Cards` | `acf/content-cards` | Check style prop for column count |
| `Content` | `acf/content` | Inner block container |
| `CTA Box` | `acf/cta-box` | |
| `CTA Card` | `acf/cta-card` | |
| `CTA Cards` | `acf/cta-cards` | |
| `Featured Post` | `acf/featured-post` | Content from selected post |
| `Form CTA` | `acf/form-cta` | |
| `Full Screen Image` | `acf/full-screen-image` | |
| `Image Slider` | `acf/image-slider` | |
| `Interior Header` | `acf/interior-header` | |
| `Intro Copy` | `acf/intro-copy` | |
| `Logo Slider` | `acf/logo-slider` | |
| `Media` | `acf/media` | Check `Type` prop |
| `Narrow Content` | `acf/narrow-content` | |
| `Narrow CTA` | `acf/narrow-cta` | |
| `Post Filters Archive` | `acf/post-filters-archive` | |
| `Post Slider` | `acf/post-slider` | |
| `Quote & Author` | `acf/quote-author` | |
| `Search Bar` | `acf/search-bar` | |
| `Sidebar` | `acf/sidebar` | Inner block container |
| `Sticky Media Content Split` | `acf/sticky-media-content-split` | |
| `Sticky Secondary Nav` | `acf/sticky-secondary-nav` | |
| `Supertext` | `acf/supertext` | |
| `Tab` | `acf/tab` | |
| `Tabs` | `acf/tabs` | |
| `Testimonial Slider` | `acf/testimonial-slider` | |
| `Wide Media` | `acf/wide-media` | |

### Composite/Parent Frame Names

Some parent frames encode block + variant via Figma properties:

| Plugin Frame Name Pattern | Block | Attribute |
|---|---|---|
| `Media Placement=Right` | Determine from children* | `align: "right"` |
| `Media Placement=Left` | Determine from children* | `align: "left"` |
| `Style=Two Columns` | (parent block) | `className: "is-style-two-columns"` |
| `Style=Three Columns` | (parent block) | `className: "is-style-three-columns"` |
| `Style=Four Columns` | (parent block) | `className: "is-style-four-columns"` |
| `Style=Full Width` | (parent block) | `className: "is-style-full-width"` |

*`Media Placement=Right` could be `acf/featured-post` or `acf/content-media-split`. Check children to disambiguate:
- Has `"Tag"` + `"Title + Description"` → `acf/featured-post`
- Has `"Content"` + `"Media"` as direct children → `acf/content-media-split`

## Property Mapping

### Theme

| Plugin `props.theme` | Block `theme` attribute |
|---|---|
| `light` | `light` |
| `dark` | `dark` |
| `white` | `white` |
| `gray` | `gray` |

### Alignment

| Plugin prop | Block attribute |
|---|---|
| `props["Media Placement"]` = `Right` | `align: "right"` |
| `props["Media Placement"]` = `Left` | `align: "left"` |
| `props["Alignment"]` = `Center` | `align: "center"` |
| `props["Alignment"]` = `Left` | `align: "left"` |

### Button Styles

| Plugin `props.Type` | ACF field `style` value | CSS class |
|---|---|---|
| `Primary` | `btn-primary` | `.btn-primary` |
| `Secondary` | `btn-secondary` | `.btn-secondary` |
| `Tertiary` | `btn-tertiary` | `.btn-tertiary` |

Size prop:
| Plugin `props.Size` | Additional class |
|---|---|
| `Normal` | (none) |
| `Small` | `btn-small` |

### Media Type

| Plugin `props.Type` (on Media) | ACF field `media_type` |
|---|---|
| `Image` | `image` |
| `Video` | `video` |
| `Slider` | `slider` |

### Content Card Display

| Plugin `props.Display` | ACF field `display` |
|---|---|
| `Default` | `default` |
| (other variants) | Match to `ai-data.json` select options |

### Media Type in Content Card

| Plugin `props["Media Type"]` | ACF field `media_type` |
|---|---|
| `Image` | `image` |
| `Icon` | `icon` |

## Typography Mapping

### Text Styles → Core Blocks

| Plugin `textStyle` | Block | Attributes |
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
| `Supertext` | `core/paragraph` | `fontSize: "supertext"` (inside `acf/supertext`) |
| `Supertext/Large` | `core/paragraph` | `fontSize: "supertext-large"` |

### Text Styles → SCSS Mixins (for figma-build)

| Plugin `textStyle` | SCSS Mixin |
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
| `Supertext` | `@include supertext` |
| `Supertext/Large` | `@include supertext-large` |
| `Action/Button/Small` | `@include action-button-small` |
| `Action/Button` | `@include action-button` |

### Non-Block Text Styles

Some text styles indicate a UI element, not a standalone block:
- `Action/Button/Small` — Tag/label text (e.g., "Featured Post")
- `Action/Menu Item` — Navigation text
- `Action/Tab Item` — Tab label

These are part of their parent block's rendering, not separate core blocks.

## Image Handling

The plugin provides `image.imageId` which is the **WordPress media library attachment ID**. This means:

- Use the ID directly in ACF image fields (no upload needed)
- In `attrs.data`: `"image": 123, "_image": "field_key_here"`
- The block PHP will call `wp_get_attachment_image($id, 'crop-size')` automatically

No Figma image export or WordPress upload step is needed.

## Icon Mapping

| Plugin `props.Icon` | Theme icon class |
|---|---|
| `chevron-right` | `icon-chevron-right` |
| `chevron-left` | `icon-chevron-left` |
| `chevron-down` | `icon-chevron-down` |
| `arrow-right` | `icon-arrow-right` |
| `arrow-left` | `icon-arrow-left` |
| `search` | `icon-search` |
| (etc.) | Check `src/css/helpers/_icon-variables.scss` |

## Blocks That Pull Dynamic Content

These blocks don't use content from the plugin JSON — they pull from WordPress:

| Block | What It Pulls | Plugin JSON Useful For |
|---|---|---|
| `acf/featured-post` | Selected post (title, excerpt, image, date) | `theme`, `align` attributes only |
| `acf/post-slider` | Related posts or recent posts | Configuration fields only |
| `acf/post-filters-archive` | Dynamic post archive | Configuration fields only |
| `acf/breadcrumbs` | Page hierarchy | Nothing — auto-generated |

For these, only map the ACF configuration fields, not the content text.
