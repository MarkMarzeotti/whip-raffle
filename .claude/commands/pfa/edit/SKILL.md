---
name: pfa-edit
description: Edit the taxonomy configuration for an already-wired post type in the Post Filters Archive block. Shows which taxonomies currently have pre-filter (selected_*) fields and which are filterable checkboxes, then lets you add new ones or remove existing ones. Use when a project gains a new taxonomy mid-build, when someone says "add taxonomy X to the archive for Y", "remove the state filter from the location archive", or "update the post filter block for an existing post type".
---

Edit the taxonomy wiring for an already-configured custom post type in the Post Filters Archive ACF block. You will modify two files:

- `acf-json/group_637550ef85642.json` — ACF field group for the block
- `acf-blocks/post-filters-archive/block.php` — Block template that reads ACF fields

## Step 1 — Discover wired post types and ask which to edit

Read `acf-json/group_637550ef85642.json`. In the `post_type` select field (`field_637550efbc271`), collect every entry in its `choices` object. These are the already-wired post types (slug → label).

Use `AskUserQuestion` to present them as a selectable list. Wait for the user's answer before proceeding.

## Step 2 — Discover the current configuration for the chosen post type

With the chosen `{slug}` in hand, read `acf-json/group_637550ef85642.json` and identify:

**Existing selected-taxonomy fields** — every field whose `name` starts with `selected_` AND whose `conditional_logic` contains `{"field": "field_637550efbc271", "operator": "==", "value": "{slug}"}`. For each, record its `key`, `name` (e.g. `selected_state`), and `taxonomy` value (e.g. `state`).

**Existing filterable-taxonomies field** — the field named `filterable_taxonomies_{slug}`. Record its `key` and its current `choices` object (slug → plural label).

Then read `includes/taxonomies.php` and collect every `register_taxonomy( '{tax_slug}', '{post_type}', ... )` where the post type matches `{slug}`. For each, extract:
- `tax_slug` (first arg)
- Singular label (first arg to `get_tax_args()`)
- Plural label (second arg to `get_tax_args()`)

Cross-reference to classify each taxonomy:
- Has a `selected_*` field → **pre-filter configured**
- In `filterable_taxonomies_{slug}` choices → **filterable configured**
- In neither → **not yet configured**

## Step 3 — Show current state and ask what to change

Present two `AskUserQuestion` questions (can be in one call):

**Question A — Pre-filter fields (Selected [Taxonomy])**

> "Which of these taxonomies should have a **Selected [Taxonomy]** pre-filter field? Ones marked *(currently set up)* already have a field — deselect them to remove it."

List every taxonomy for this post type as an option. Mark already-configured ones with *(currently set up)* in their label (e.g. "State (currently set up)"). Use `multiSelect: true`. Wait for their answer.

**Question B — Filterable taxonomies**

> "Which taxonomies should appear as filterable checkboxes in the archive block? Ones marked *(currently set up)* are already configured."

List every taxonomy for this post type. Mark already-configured ones with *(currently set up)* in their label. Use `multiSelect: true`. Wait for their answer.

If the user says "all" or "all of them" for either question, include every taxonomy. If "none", treat as an empty selection.

## Step 4 — Compute the diff

From the answers, determine:

**Selected-field diff:**
- **To add**: taxonomies chosen in Question A that do NOT yet have a `selected_*` field
- **To remove**: taxonomies NOT chosen in Question A that currently DO have a `selected_*` field

**Filterable-taxonomy diff:**
- **To add to choices**: taxonomies chosen in Question B not yet in `filterable_taxonomies_{slug}`
- **To remove from choices**: taxonomies NOT chosen in Question B that are currently in `filterable_taxonomies_{slug}`

If the diff is empty in all four buckets, inform the user that no changes are needed and stop.

## Step 5 — Generate unique ACF field keys (additions only)

For each new `selected_*` field to add, generate a unique ACF field key using the format `field_` + 13 hex characters (8-char Unix timestamp in hex + 5-char suffix). Ensure no two new keys collide and none match any existing key in the JSON.

## Step 6 — Modify the ACF JSON

Apply all changes to `acf-json/group_637550ef85642.json`.

### 6a — Remove de-selected selected-taxonomy fields

Delete the entire field object for each `selected_*` field the user removed.

### 6b — Add new selected-taxonomy fields

For each taxonomy to add, insert a new field after the last existing `selected_*` field gated on this post type (or after `selected_category` at `field_63755177bc274` if none exist). Use this structure:

```json
{
  "key": "{SELECTED_KEY}",
  "label": "Selected {Singular Taxonomy Label}",
  "name": "selected_{tax_slug}",
  "aria-label": "",
  "type": "taxonomy",
  "instructions": "",
  "required": 0,
  "conditional_logic": [[{"field": "field_637550efbc271", "operator": "==", "value": "{slug}"}]],
  "wrapper": {"width": "33", "class": "", "id": ""},
  "taxonomy": "{tax_slug}",
  "add_term": 1,
  "save_terms": 0,
  "load_terms": 0,
  "return_format": "id",
  "field_type": "select",
  "allow_null": 1,
  "bidirectional": 0,
  "multiple": 0,
  "bidirectional_target": []
}
```

### 6c — Update filterable-taxonomies choices

In the existing `filterable_taxonomies_{slug}` field, update the `choices` object to exactly match the user's Question B selection. Add newly chosen taxonomies as `"{tax_slug}": "{Plural Label}"` and remove deselected ones.

### 6d — Update add_filters_to_url conditions

The `add_filters_to_url` field (`field_67b626136ad6f`) must have one OR condition group per CPT filterable field that is still active (has at least one choice). After your changes:
- If `filterable_taxonomies_{slug}` still has choices, ensure its condition group is present.
- If `filterable_taxonomies_{slug}` was emptied entirely (zero choices remain), remove its condition group.

Do not touch condition groups belonging to other post types' filterable fields.

### 6e — Update modified timestamp

Set `"modified"` to the current Unix timestamp (integer).

## Step 7 — Modify block.php

In `acf-blocks/post-filters-archive/block.php`:

### 7a — Remove de-selected taxonomy entries from $args

Remove the line `'selected_{tax_slug}' => get_field( 'selected_{tax_slug}' ) ?? false,` for each removed taxonomy.

### 7b — Add new taxonomy entries to $args

For each new selected taxonomy, add inside the `$args` array:
```php
'selected_{tax_slug}' => get_field( 'selected_{tax_slug}' ) ?? false,
```

### 7c — Remove de-selected selected_tax mappings

Remove the entire block:
```php
if ( $args['selected_{tax_slug}'] ) {
    $args['selected_tax']['{tax_slug}'] = $args['selected_{tax_slug}'];
}
```
for each removed taxonomy.

### 7d — Add new selected_tax mappings

For each new selected taxonomy, add after the last existing `selected_tax` mapping block:
```php
if ( $args['selected_{tax_slug}'] ) {
    $args['selected_tax']['{tax_slug}'] = $args['selected_{tax_slug}'];
}
```

## Verification

After writing both files, confirm:
- The ACF JSON is valid JSON (no trailing commas, balanced brackets)
- Removed `selected_*` fields no longer appear in the JSON
- New `selected_*` fields are present, each conditional on `post_type == "{slug}"`
- `filterable_taxonomies_{slug}` choices exactly match the user's Question B selection
- `add_filters_to_url` has the correct set of condition groups — one per active filterable field
- `block.php` has `$args` entries and `selected_tax` mappings for exactly the active selected taxonomies, and none for removed ones

## Step 8 — Optionally create or update a card component

Check `components/post-filters-archive/src/js/components/cards/` for an existing card file for this post type (a `.tsx` whose class name or filename matches the post type's singular label).

Ask the user:
- If a card already exists: "A card component for {Singular Label} already exists. Do you want to create a fresh one from a different starting point, or leave it as-is?"
- If no card exists: "Do you want to create a custom card component for the {Singular Label} post type? If yes, choose a starting point and a name for the new card."

If the user declines, stop here. Otherwise, proceed exactly as `pfa/add` Steps 7a–7c:

### 8a — Create the card TSX file

Read every `.tsx` file in `components/post-filters-archive/src/js/components/cards/` and present them as copy options. Ask for a PascalCase component name (e.g. `Location`). This name becomes:
- TSX file: `{Name}.tsx` in `components/post-filters-archive/src/js/components/cards/`
- CSS BEM root class: `pfa-card-{kebab-name}`

Copy the chosen source card to the new path. Replace every occurrence of:
- The source component name with the new name (including `displayName`)
- The source CSS BEM prefix with the new one

### 8b — Wire the card in PostsGrid.tsx

File: `components/post-filters-archive/src/js/components/PostsGrid.tsx`

1. Add an import alongside existing card imports:
   ```tsx
   import {Name} from './cards/{Name}';
   ```

2. Inside `switch (settings.layout)`'s `default` case, add a post-type guard before the `return <Default …>` line:
   ```tsx
   if (settings.postType === '{slug}') {
       return <{Name} post={post} key={post.ID} />;
   }
   ```
   Stack multiple guards if prior runs have already added some; `<Default>` always stays last.

### 8c — Add SCSS for the new card

File: `components/post-filters-archive/src/css/components/_post.scss`

Append a new BEM block at the bottom. Copy the SCSS structure from the chosen source card's class (e.g. `.pfa-card-default { … }`), replace the class name with `pfa-card-{kebab-name}`, and leave all property values in place for the user to customise.
