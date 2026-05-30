# Figma-to-WordPress Skill Pipeline

## Overview

A multi-skill pipeline that converts Figma designs into fully built WordPress pages. Each skill runs in its own context to avoid context exhaustion.

## Pipeline Flow

```
1. figma-audit    → Mapping JSON (plugin JSON → block mapping)
2. figma-build    → New blocks/components (only if needed)
3. figma-post     → WordPress page via MCP
4. figma-qa       → Visual QA via Playwright + Figma screenshots
```

## Data Flow Between Skills

Skills communicate through files in `.claude/figma-maps/`:

```
.claude/figma-maps/
├── {page-name}.json          # Block mapping (figma-audit output, figma-post input)
├── {page-name}-summary.md    # Human-readable summary of what was mapped
├── {page-name}-build-log.md  # What was built/modified (figma-build output)
└── {page-name}-qa-report.md  # QA results (figma-qa output)
```

## Data Sources

| Source | Purpose | Used By |
|---|---|---|
| Figma plugin JSON | Semantic design data (primary input) | figma-audit |
| `dist/ai-data.json` | Block schemas, ACF fields, allowed inner blocks | figma-audit, figma-post |
| `src/css/helpers/_variables.scss` | SCSS spacing/color variables | figma-audit (validation) |
| `src/css/helpers/_font-styles.scss` | Typography mixin names | figma-audit (text style mapping) |
| `theme.json` | Font sizes for core blocks | figma-post |
| Figma MCP `get_screenshot` | Design screenshots for QA | figma-qa |
| Figma MCP `get_variable_defs` | Variable validation | figma-audit (optional) |
| Playwright MCP | Built page screenshots | figma-qa |

## Figma Plugin vs Figma MCP

**Plugin** (primary data source):
- Returns semantic component names, props, text content, text styles
- Provides WordPress media library image IDs directly
- Compact JSON, low context cost
- Team-controlled output format

**Figma MCP** (supplementary):
- `get_screenshot`: Visual reference for QA comparison
- `get_variable_defs`: Validate design tokens match theme
- `get_metadata`: Discover page structure/node IDs
- `get_code_connect_map`: Link Figma components to codebase paths

## Build Order

Build and test each skill independently before wiring them together:

1. **figma-audit** (read `01-figma-audit.md`) - Foundation, highest value
2. **figma-post** (read `02-figma-post.md`) - Extends existing content-import
3. **figma-build** (read `03-figma-build.md`) - Only needed for new blocks
4. **figma-qa** (read `04-figma-qa.md`) - Visual feedback loop
5. **figma-to-page** (read `05-figma-to-page.md`) - Orchestrator (optional)

## Team Setup Requirements

- MCP servers configured: `playwright`, `figma`, `impulse-abilities` (see `.mcp.json`)
- Figma MCP authenticated (`/mcp` then connect Figma)
- WordPress application password configured for impulse-abilities
- Figma plugin installed in Figma desktop app
- Node 22.x, Composer, PHP 8.2+
