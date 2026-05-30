---
name: wp-update
description: "Update WordPress site content using MCP tools. Handles menus, logos, site settings, ACF options, page content, and media. Use when the user asks to change, update, add, remove, or modify anything on the WordPress site. Examples: update navigation, change logo, edit page content, update footer, change site title."
user-invokable: true
argument-hint: "<natural language description of what to update>"
---

# wp-update

Interprets natural language requests to update WordPress site content and executes the changes using MCP tools.

## Available MCP Tools

You have five tools to work with. **Verify each tool you plan to use is available before doing any work.** If a tool is missing, STOP and tell the user.

| Tool | Purpose |
|------|---------|
| `imp-menu` | Get or set navigation menus (header_nav, footer_nav_1/2/3/4, footer_utility) |
| `imp-acf-option` | Get or update ACF options page fields (logo, footer, socials, contact info) |
| `imp-site-settings` | Update site title, tagline, or static front page |
| `imp-gutenberg-post` | Create or update page/post content with blocks |
| `imp-media-import` | Upload images from URLs to the media library |

## Step 1: Understand the Request

Parse `$ARGUMENTS` as a natural language description of what to update. Identify:

1. **What** is being changed (menu, logo, page content, site setting, footer, etc.)
2. **How** it should change (add, remove, replace, reorder, etc.)
3. **Which tool(s)** are needed

### Request-to-Tool Routing

| User wants to... | Tool(s) | Action |
|---|---|---|
| Update navigation / menu items | `imp-menu` | `get` current menu, modify items, `set` updated menu |
| Change logo (header or footer) | `imp-media-import` + `imp-acf-option` | Upload new image, update `header_logo` or `footer_logo` with attachment ID |
| Update contact info (phone, email, address) | `imp-acf-option` | Update `phone_number`, `email_address`, or `address` |
| Change social media links | `imp-acf-option` | Update `socials` repeater |
| Update footer content (copyright, newsletter, address) | `imp-acf-option` | Update `copyright`, `newsletter`, or `address` |
| Change site title or tagline | `imp-site-settings` | Update `blogname` or `blogdescription` |
| Set a static front page | `imp-site-settings` | Update `front_page_id` |
| Edit page content / blocks | `imp-gutenberg-post` | Update post with `post_id` |
| Create a new page | `imp-gutenberg-post` | Create post without `post_id` |
| Upload an image | `imp-media-import` | Download from URL, returns attachment ID |

## Step 2: Read Current State

**Always read current state before making changes.** This ensures you understand what exists and can make targeted updates without losing data.

- **Menus**: Call `imp-menu` with `action: "get"` and the relevant `location` to retrieve current items.
- **ACF options**: Call `imp-acf-option` with `action: "get"` and the field names you need to inspect.
- **Page content**: If editing an existing page, you need the `post_id`. Ask the user if you don't have it.
- **Block schemas**: Read `dist/ai-data.json` when creating or updating page content with blocks.

## Step 3: Confirm the Change

Before executing, briefly describe what you're about to do in plain language. For example:

> "I'll update the header navigation to remove 'Blog' and add 'Resources' after 'About'."

For destructive or large changes (replacing all menu items, changing logos, rewriting page content), **ask for confirmation**. For small, obvious changes (fixing a typo, adding one menu item), proceed directly.

## Step 4: Execute the Change

### Menu Updates

1. `get` the current menu by location
2. Modify the items array (add, remove, reorder, rename, nest/unnest)
3. `set` the updated menu back using the same `menu_name` and `location`

The `get` response returns items in the same format `set` expects:
```json
{
  "label": "About",
  "url": "https://example.com/about/",
  "type": "post_type",
  "post": "About",
  "children": []
}
```

When modifying, preserve the existing item structure. For items linked to posts, keep the `post` field. For custom links, keep the `url` field.

**Menu locations**: `header_nav`, `footer_nav_1`, `footer_nav_2`, `footer_nav_3`, `footer_nav_4`, `footer_utility`

### ACF Option Updates

Call `imp-acf-option` with `action: "update"` and key-value pairs:

```json
{
  "action": "update",
  "fields": {
    "phone_number": "(555) 123-4567",
    "email_address": "hello@example.com"
  }
}
```

**Available option fields:**
- `header_logo` — image attachment ID
- `footer_logo` — image attachment ID
- `phone_number` — text
- `email_address` — text
- `address` — textarea (supports line breaks)
- `copyright` — text
- `newsletter` — group with `heading` (text) and `description` (textarea)
- `socials` — repeater with `title` (text), `url` (url), `icon` (icon picker)
- `hubspot_form_version` — select ("v2" or "v3")
- `enable_author_pages` — true/false
- `pp_title` — text (password protected page title)
- `pp_subtitle` — text (password protected page subtitle)

For **image fields** (`header_logo`, `footer_logo`): the value must be an attachment ID (integer). If the user provides a URL, first upload it with `imp-media-import`, then use the returned attachment ID.

### Site Settings Updates

Call `imp-site-settings` with the fields to update:

```json
{
  "blogname": "New Site Title",
  "blogdescription": "New tagline"
}
```

### Page Content Updates

For creating or updating pages with blocks:

1. Read `dist/ai-data.json` for block schemas and ACF field keys
2. Read `theme.json` `settings.typography.fontSizes` for core block font sizes
3. Build the blocks array following the Gutenberg block format
4. Call `imp-gutenberg-post` with `post_id` (for updates) or without (for new posts)

**Block format rules:**
- ACF field data goes in `attrs.data` with both the value AND the field key prefixed with `_`
- Field keys come from `ai-data.json` `acfFields[].key`
- Block-level attributes (`align`, `theme`, `className`) go directly in `attrs`
- `core/list`: use `innerContent` instead of `innerBlocks`
- Images: use attachment IDs, not URLs
- Link fields (e.g. `buttons_0_link`): pass as a **native object**, NOT a JSON string. Correct: `{"title":"About","url":"/about/","target":""}`. Wrong: `"{\"title\":\"About\",...}"`
- For `core/heading`, `core/paragraph`, `core/list`: check `theme.json` for available `fontSizes`

### Media Uploads

Call `imp-media-import` with the image URL:

```json
{
  "url": "https://example.com/image.jpg",
  "alt": "Description of image",
  "title": "Image Title"
}
```

For bulk uploads, use the `images` array parameter instead.

The tool returns an attachment ID — use this when setting image fields in ACF options or block content.

## Step 5: Report the Result

After executing, report what changed in one or two sentences. Include any IDs or URLs returned by the tools that the user might need.

**When creating or updating a page/post, always include the URL in your response** so the user can preview the result immediately.

If anything failed, explain what went wrong and suggest next steps.

## Rules

- **Read before write** — always fetch current state before modifying.
- **Preserve existing data** — when updating menus or repeaters, don't drop items the user didn't ask to change.
- **One concern at a time** — if the user asks for multiple unrelated changes, execute them sequentially and report each result.
- **Don't guess IDs** — if you need a post ID or attachment ID you don't have, ask the user or look it up.
- **No workarounds** — use only the MCP tools listed above. Do not use wp-cli, REST API, direct PHP, or database queries as alternatives.
- **Images need upload** — never pass a URL where an attachment ID is expected. Upload first with `imp-media-import`.
