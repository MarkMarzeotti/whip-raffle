# Skill: figma-build

## Purpose

When `figma-audit` identifies design elements that don't map to existing blocks or components, this skill builds them following the theme's coding standards and scaffolding system. It uses the dev JSON (with layout tokens and sizing data) to generate accurate SCSS.

## Skill Definition

- **Name:** `figma-build`
- **Trigger:** The dev mapping file has entries in `needsNewBlocks` or `blocks` with `isNew: true`
- **Input:** `.claude/figma-maps/{page-name}-dev.json` (dev mapping with layout tokens from `figma-audit`)
- **Output:** New block/component files, updated mapping files, build log

## When This Skill Is Needed

Only when `figma-audit` flags items that don't match any existing block in `ai-data.json`. For most pages using an established design system, this skill won't be needed.

## Block vs Component

**Always ask the user** whether a new element should be a block or component. Do not auto-decide.

## Full Implementation

See `.claude/commands/figma-build/SKILL.md` for the complete skill definition with all steps, token mapping tables, scaffolding instructions, and SCSS writing guidelines.

## Key Token Mapping (Quick Reference)

The dev JSON contains Figma variable paths. Convert to SCSS:

| Token path pattern | SCSS output |
|---|---|
| `spacing/sizes/{name}` | `$spacing-{name}` |
| `spacing/margin-bottom/{name}` | `$spacing-margin-bottom-{name}` |
| `{color-path}` (e.g., `general/bg`, `text/heading`) | `var(--{path-with-dashes})` |
| `attributes/border/radius` | `$border-radius` |
| `attributes/border/line-width` | `$line-width` |
| `Title/T{n}` textStyle | `@include t{n}` |
| `Body/Normal` textStyle | `@include body` |
| `variableModes["Col Span"]: "6"` | 6/12 grid columns (50%) |

## Context Budget

This skill reads:
- `.claude/figma-maps/{page-name}-dev.json` (~50-200 lines, needsNewBlocks)
- `dist/ai-data.json` (~200 lines for reference)
- 1-2 reference block directories (~100 lines each)
- Template files (~50 lines)

Total: ~500 lines. Well within context limits.
