# Skill: figma-audit

## Purpose

Takes Figma plugin "Layout for Dev" JSON output and maps each design element to an existing theme block/component from `dist/ai-data.json`. Produces two mapping files: a content mapping (for `figma-post`) and a dev mapping with layout tokens (for `figma-build`).

## Skill Definition

- **Name:** `figma-audit`
- **Trigger:** User provides Figma plugin JSON for a page/section
- **Input:** Figma plugin "Layout for Dev" JSON (pasted or file path), page name
- **Output:**
  - `.claude/figma-maps/{page-name}.json` — Content mapping (consumed by `figma-post`)
  - `.claude/figma-maps/{page-name}-dev.json` — Dev mapping with layout tokens (consumed by `figma-build`)
  - `.claude/figma-maps/{page-name}-summary.md` — Human-readable summary

## Input Format

The plugin's "Layout for Dev" export is a superset of the content format. Each node has:

**Content fields** (used for block mapping):
- `name` — Figma component/layer name (maps to block titles); for `type: "TEXT"` nodes, also contains the text content
- `children` — Nested child elements
- `textStyle` — Typography style (e.g., `"Title/T3"`, `"Body/Normal"`)
- `variableModes` — Variable mode overrides (`theme` key maps to block theme attribute, `"Col Span"` indicates grid columns)

**Dev fields** (preserved for `figma-build`):
- `type` — Figma node type (`INSTANCE`, `FRAME`, `TEXT`, `VECTOR`)
- `layout` — Flexbox: `direction`, `wrap`, `gap`, `primaryAlign`, `counterAlign`
- `sizingH` / `sizingV` — Sizing: `FIXED`, `FILL`, `HUG`
- `padding` — Token paths or raw px (`spacing/sizes/3xl`, `spacing/sizes/page-margins`)
- `background` — Fill tokens (`["general/bg"]`, `["buttons/primary/bg"]`)
- `borders` — Stroke weight, color tokens, alignment
- `borderRadius`, `minWidth`, `maxWidth`, `overflow`, `opacity`, `effects`
- `hasImage` / `imageScaleMode` — Image fill indicators (IDs not available in dev mode)

## Full Implementation

See `.claude/commands/figma-audit/SKILL.md` for the complete skill definition with all steps, validation rules, and output formats.

## Key Differences from Content-Only JSON

- **No `characters` field** — text content comes from `type: "TEXT"` node's `name`
- **No `props` field** — theme is in `variableModes.theme`, not `props.theme`
- **No `image.imageId`** — images indicated by `hasImage: true`, IDs need manual entry
- **Buttons identified by tokens** — `background: ["buttons/primary/bg"]` → `btn-primary`, `buttons/secondary/*` → `btn-secondary`, `buttons/tertiary/*` → `btn-tertiary`, `buttons/link/*` → `btn-link`

## Context Budget

This skill reads:
- `dist/ai-data.json` (~200 lines)
- `theme.json` (typography section only)
- The plugin JSON input

Total: ~300 lines of reference + input. Well within context limits.
