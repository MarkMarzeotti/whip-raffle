# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Digital Impulse's Gutenberg base WordPress theme. A custom WordPress theme using ACF blocks, component-based architecture, and Gulp/Webpack build system.

## Dependencies

- Node 22.x
- Composer
- PHP 8.2+

## Setup Commands

```bash
npm run setup              # Install all dependencies (composer & npm)
cp .env.sample .env       # Set up environment file
code .env                 # Configure APP_URL for BrowserSync
```

## Development Commands

```bash
# Building
npm run build             # Build all assets (development)
npm run build:prod        # Build for production
npm run watch             # Watch and rebuild on changes

# Development server
npm run dev               # Build and start BrowserSync
npm run serve             # Start BrowserSync (doesn't build first)

# Individual asset types
npm run styles            # Build SCSS only
npm run scripts           # Build JS/TS only
npm run icons             # Build icon font
npm run css-vars          # Generate CSS variables from theme.json

# Scaffolding
npm run block-add         # Create new ACF block
npm run component-add     # Create new component

# Testing & Linting
npm run test              # Run all tests (phpcs, eslint, tsc, stylelint)
npm run phpcs             # PHP CodeSniffer
npm run phpcbf            # PHP Code Beautifier and Fixer
npm run eslint            # Lint TypeScript/JavaScript
npm run eslint:fix        # Fix JS/TS errors
npm run stylelint         # Lint SCSS
npm run stylelint:fix     # Fix SCSS errors
npm run tsc               # TypeScript type checking (no emit)

# Versioning
npm run changelog:patch   # Create patch version changelog entry
npm run changelog:minor   # Create minor version changelog entry
npm run changelog:major   # Create major version changelog entry
npm version <patch|minor|major>  # Version and tag
```

## Architecture

### File Auto-loading

**PHP Classes** (PSR-4 autoloading via `functions.php`):
- Namespace: `Impulse\`
- Location: `includes/classes/`
- Naming: PascalCase class → `class-kebab-case.php`
- Example: `Impulse\ACF_Block_Manager` → `includes/classes/class-acf-block-manager.php`
- Subdirectories map to sub-namespaces: `Impulse\Abilities\Tools\Gutenberg_Post` → `includes/classes/abilities/tools/class-gutenberg-post.php`

**Non-class PHP files**:
- All `.php` files in `includes/` are automatically included (except those in `classes/`)

### ACF Blocks

- Location: `acf-blocks/[block-name]/`
- Required files: `block.php`, `block.json`
- Optional: `css/`, `js/` subdirectories
- ACF field groups auto-sync to: `acf-json/`
- Template: `tasks/templates/acf-block/`
- Registration: Managed by `Impulse\ACF_Block_Manager` singleton
- **MUST use class name pattern**: `block-[block-slug]`
- **MUST NOT create new files** - only edit template files
- For InnerBlocks, wrap with class `"cms"` (removes margin from first/last child)

### Components

- Location: `components/[component-name]/`
- Required: `partial.php`, `manifest.json`
- Optional: `css/`, `js/` subdirectories
- Usage: `get_component('component-name', $args)`
- Template: `tasks/templates/component/`
- Auto-enqueuing: `Impulse\Component_Loader` automatically registers and enqueues CSS/JS when component is used
- **MUST NOT modify `manifest.json`**

### Build System

**Gulp tasks** (`gulpfile.js`):
- Default task: `clean` → `css-vars` → `block-json` → `icons` → parallel(`styles`, `scripts`)
- Watch tasks run in parallel with individual watchers
- Source: `src/css/`, `src/js/`, `src/iconfont/`
- Output: `dist/`

**Webpack** (`tasks/generate-webpack-config.js`):
- Auto-generates configs for all blocks/components with JS
- Supports TypeScript with Babel
- Production mode uses TerserPlugin for minification

### Helper Functions

**`array_to_link($link, $class_name = '', $icon = '')`** - Convert ACF link array to HTML anchor tag

**`get_component($name, $args)`** - Include component and auto-enqueue its assets

**`get_svg($source)`** - Get SVG file contents (supports ID or URL)

## Code Standards

### PHP
- Follow WordPress Coding Standards (enforced via phpcs with Digital Impulse rules)
- Use BEM for CSS classes
- Use `<?=` for one-line echo statements
- ACF link fields: Always use `array_to_link($link, 'class-name')`
- Images: Use `wp_get_attachment_image()` with predefined crop sizes from `includes/setup.php` (never use 'full')
- Return image field as ID, not array

### SCSS
- Must use tabs for indentation
- Must be mobile-first with `@media-breakpoint-up` mixin
- Must use `@use "helpers/init" as *` to load assets
- Spacing: Use SCSS variables from `spacing/*` (e.g., `$spacing-page-margins`)
- Colors: Use CSS custom properties without "elements" (e.g., `var(--general-bg)` not `var(--elements-general-bg)`)
- Typography: Use mixins from `_font-styles.scss` (e.g., `@include body-small`, not `@include body-normal`)
  - Use `(false)` parameter for custom margin-bottom: `@include body-small(false)`
- Logical properties: Use `padding-block`/`margin-block` for top/bottom, `padding-inline`/`margin-inline` for left/right

### TypeScript/JavaScript
- ESLint enforced with WordPress and TypeScript plugins
- React available for block editor components

### General
- Use tabs for indentation
- BEM naming convention (except use `.container` for new container classes)
- WCAG AA compliance required
- Predefined buttons when `mainComponentName` present (e.g., `btn-primary`, `btn-secondary btn-small`)
- Icons: `<span class="icon-[name]"></span>` based on `mainComponentName`

## Theme.json

- Content width and wide width: 1784px
- Custom colors/gradients/typography disabled (use CSS variables and mixins instead)
- Fluid typography enabled

## Key Singletons

Initialized in `includes/setup.php::imp_theme_setup()`:
- `Impulse\ACF_Block_Manager` - Registers ACF blocks from `acf-blocks/`
- `Impulse\Component_Loader` - Auto-enqueues component assets
- `Impulse\Post_Filters_Archive` - Handles post filtering functionality

## Project: Whip Raffle

A car raffle platform built on this WordPress theme. Sellers list their vehicle, the platform verifies it (collecting documentation electronically — similar to Bring a Trailer and Cars & Bids), and a raffle listing is published. Buyers purchase tickets for a chance to win the car.

**Reference sites for UX/feature inspiration:**
- https://bringatrailer.com/
- https://carsandbids.com/

**Primary user types:**
- **Sellers** — submit a vehicle + documentation → platform reviews/verifies → raffle goes live
- **Buyers** — browse active raffles → purchase tickets → enter the drawing → winner selected

**Key flows to support:**
1. Seller vehicle submission with electronic document collection
2. Admin/platform verification and approval workflow
3. Public raffle listing page (rich vehicle details, media gallery, ticket purchase UI)
4. Ticket purchasing and winner selection

## Notes

- ACF field groups must be synced to `acf-json/` directory
- Navigation menus: header_nav, header_utility, footer_nav_1/2/3, footer_utility
- All blocks/components should have their assets built via Gulp before production deployment
- BrowserSync requires `APP_URL` in `.env` file
