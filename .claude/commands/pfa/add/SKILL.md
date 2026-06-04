---
name: post-filter-archive-cpt
description: Wire a custom post type (CPT) into the Post Filters Archive block. Given a post type slug, adds the CPT to the post_type select choices, duplicates the taxonomy-selection and filterable-taxonomy fields with new ACF field keys and conditional logic gated on that post type, and updates block.php to map selected taxonomies into selected_tax. Use whenever a new CPT should be browsable via the post-filters-archive block, or when someone says "add X to the post filter archive", "set up the post filter block for X", "wire up X to the archive block", "configure post filters for X".
---

Wire a custom post type into the Post Filters Archive ACF block. You will modify two files:

- `acf-json/group_637550ef85642.json` — ACF field group for the block
- `acf-blocks/post-filters-archive/block.php` — Block template that reads ACF fields

## Step 1 — Discover eligible post types and ask which to wire

Read `includes/post-types.php` and collect every `register_post_type( '{slug}', ... )` call. For each, extract:
- `slug` (first arg to `register_post_type`)
- Singular label (first arg to `get_post_type_args()`)
- Whether `publicly_queryable` is explicitly set to `false` in the args array
- Whether `public` is set to anything other than the literal `true` (e.g., a variable or conditional expression)

Exclude any CPT where `publicly_queryable` is `false` OR where `public` is not the hardcoded literal `true`.

Read `acf-json/group_637550ef85642.json` and note which slugs already appear in the `post_type` field's `choices`. Exclude those too.

Use `AskUserQuestion` to present the eligible post types as a selectable list. Do not explain why any post types are absent from the list. Also include an "Other" option so the user can type a post type slug not in the list. Wait for their answer before proceeding.

Once the user chooses or enters a slug, read `includes/taxonomies.php` and find every `register_taxonomy( '{tax_slug}', '{post_type}', ... )` where `post_type` matches that slug. For each, extract:
- `tax_slug` (first arg to `register_taxonomy`)
- Singular label (first arg to `get_tax_args`)
- Plural label (second arg to `get_tax_args`)

## Step 2 — Ask which taxonomies need a pre-filter field

Present the discovered taxonomies to the user and ask:

> "Which of these taxonomies should have a **Selected [Taxonomy]** field? This lets editors pre-filter the archive to a specific term when placing the block (e.g., always show only locations in Texas). Any taxonomy not chosen will still be available as a filterable checkbox — it just won't have a pre-filter option."

List each taxonomy with its singular label so the user can choose. Wait for their answer before proceeding.

If the user says "all" or "all of them", include every taxonomy. If they say "none", skip Step 4b and Step 5c entirely.

## Step 3 — Read the current ACF JSON

Read `acf-json/group_637550ef85642.json` and note the positions of the existing conditional fields so you know where to insert the new ones:
- `selected_category` (key `field_63755177bc274`) — insert new selected fields after this
- `filterable_taxonomies` (key `field_6388b386bf39e`) — insert new filterable field after this
- `add_filters_to_url` (key `field_67b626136ad6f`) — needs OR condition added

## Step 4 — Generate unique ACF field keys

ACF field keys use the format `field_` + 13 hex characters (8-char Unix timestamp in hex + 5-char suffix).

Generate one key per selected taxonomy (for their `selected_*` fields) plus one key for `filterable_taxonomies_{slug}`. Use the current Unix timestamp as the 8-char prefix, with distinct suffixes so no two keys collide.

Example for two selected taxonomies + one filterable:
- `field_6a20ea8da1b2c` — selected_state
- `field_6a20ea8dd3e4f` — selected_short_state
- `field_6a20ea8df9a01` — filterable_taxonomies_location

## Step 5 — Modify the ACF JSON

Apply all changes to `acf-json/group_637550ef85642.json`.

### 5a — Add the post type to choices
In the `post_type` select field (`field_637550efbc271`), add:
```json
"{slug}": "{Singular Label}"
```

### 5b — Insert selected-taxonomy fields
For each taxonomy the user chose, insert a field after `selected_category` (stack them in order). Use this structure:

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

### 5c — Insert filterable-taxonomies field
Insert after `filterable_taxonomies`. Include **all** of the post type's taxonomies as choices (not just the ones with selected fields). Use this structure:

```json
{
  "key": "{FILTERABLE_KEY}",
  "label": "Filterable Taxonomies",
  "name": "filterable_taxonomies_{slug}",
  "aria-label": "",
  "type": "checkbox",
  "instructions": "",
  "required": 0,
  "conditional_logic": [[{"field": "field_637550efbc271", "operator": "==", "value": "{slug}"}]],
  "wrapper": {"width": "50", "class": "", "id": ""},
  "choices": {"{tax_slug}": "{Plural Label}", ...one entry per taxonomy...},
  "default_value": [],
  "return_format": "value",
  "allow_custom": 0,
  "allow_in_bindings": 1,
  "layout": "vertical",
  "toggle": 0,
  "save_custom": 0,
  "custom_choice_button_text": "Add new choice"
}
```

### 5d — Add OR condition to add_filters_to_url
`add_filters_to_url` must appear whenever **any** post type's filterable taxonomies field is non-empty. Append a condition group for the new filterable field. ACF evaluates top-level arrays as OR:

```json
"conditional_logic": [
  [{"field": "field_6388b386bf39e", "operator": "!=empty"}],
  [{"field": "{FILTERABLE_KEY}", "operator": "!=empty"}]
]
```

If there is already more than one condition group present (from a previous run of this skill), append rather than replace.

### 5e — Update modified timestamp
Set `"modified"` to the current Unix timestamp (integer).

## Step 6 — Modify block.php

In `acf-blocks/post-filters-archive/block.php`:

**6a — Add each selected-taxonomy field to `$args`**, one entry per taxonomy the user chose:
```php
'selected_{tax_slug}' => get_field( 'selected_{tax_slug}' ) ?? false,
```

**6b — Override filterable_taxonomies based on post type.** ACF conditional logic only hides UI — both fields still have values (the hidden one is just empty/default). After the `$args` array, add this override once (skip if it's already present from a prior run):

```php
if ( 'post' !== $args['post_type'] ) {
    $args['filterable_taxonomies'] = get_field( 'filterable_taxonomies_' . $args['post_type'] ) ?? array();
}
```

**6c — Map each selected taxonomy into `selected_tax`.** After the existing `if ( $args['selected_category'] )` block, add one block per selected taxonomy:
```php
if ( $args['selected_{tax_slug}'] ) {
    $args['selected_tax']['{tax_slug}'] = $args['selected_{tax_slug}'];
}
```

## Verification

After writing both files, confirm:
- The ACF JSON is valid JSON (no trailing commas, balanced brackets)
- The post type slug appears in `post_type.choices`
- One `selected_*` field exists per chosen taxonomy, each conditional on `post_type == "{slug}"`
- `filterable_taxonomies_{slug}` exists with all taxonomies as choices
- `add_filters_to_url` has one condition group per registered CPT's filterable field
- `block.php` has all selected fields in `$args`, the filterable override, and all `selected_tax` mappings

## Step 7 — Optionally create a card component

Ask the user: "Do you want to create a custom card component for the {Singular Label} post type? If yes, choose a starting point and a name for the new card."

Read `components/post-filters-archive/src/js/components/cards/` and list every `.tsx` file found there as a copy option.

Also ask for a PascalCase component name (e.g., `Location`). This name becomes:
- TSX file: `{Name}.tsx` in `components/post-filters-archive/src/js/components/cards/`
- CSS BEM root class: `pfa-card-{kebab-name}` (e.g., `pfa-card-location`)

If the user declines, stop here.

### 7a — Create the card TSX file

Copy the chosen source card to the new path. In the copy, replace every occurrence of:
- The source component name with the new name (e.g., `Default` → `Location`, including the `displayName` assignment)
- The source CSS BEM prefix with the new one (e.g., `pfa-card-default` → `pfa-card-location`)

Leave all JSX structure, props, and logic intact — the user will customise the markup themselves.

### 7b — Wire the card in PostsGrid.tsx

File: `components/post-filters-archive/src/js/components/PostsGrid.tsx`

1. Add an import at the top alongside the existing card imports:
   ```tsx
   import {Name} from './cards/{Name}';
   ```

2. Inside the `switch (settings.layout)` block's `default` case, add a post-type guard **before** the `return <Default …>` line:
   ```tsx
   default: {
       if (settings.postType === '{slug}') {
           return <{Name} post={post} key={post.ID} />;
       }

       return <Default post={post} key={post.ID} />;
   }
   ```
   Stack multiple guards inside the `default` case if prior runs have already added some — each CPT gets its own `if` block in order, with `<Default>` always last.

   The layout switch runs first so an explicitly chosen layout always wins; the post-type fallback only applies when no specific layout is selected.

### 7c — Add SCSS for the new card

File: `components/post-filters-archive/src/css/components/_post.scss`

Append a new BEM block at the bottom of the file. Copy the SCSS structure from whichever source card the user chose (`.pfa-card-default { … }` or `.pfa-card-wide { … }`), replace the class name with `pfa-card-{kebab-name}`, and leave all property values in place for the user to customise.
