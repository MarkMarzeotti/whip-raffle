Create a new $POST_TYPE post with the $POST_STATUS status and $TITLE using the $JSON_DATA.

Use the block and field metadata from `dist/ai-data.json` as your source of truth for:
- Available blocks and their properties
- ACF field definitions (keys, types, required fields, default values). Type image must use an ID.
- Allowed inner blocks for each block
- Block templates
- Variables like $CONTENT_BLOCKS and $ALLOWED_CORE_BLOCKS

Important instructions:
1. Read `dist/ai-data.json` to understand available blocks and their ACF fields
2. Use the correct field keys and types from the ai-data.json
3. Respect allowedInnerBlocks constraints when nesting blocks
4. Use proper innerContent formatting for core blocks only (HTML for leaf blocks, null array for containers)
6. Use the MCP tool `mcp__impulse-abilities__imp-gutenberg-post` to create the post

Additional block mapping rules:
- core/list: use innerContent instead of innerBlocks. View available styles in `block-editor/block-variations.ts`
- For images, use the ID of the image provided for the given ACF field.
- For core/heading, core/paragraph, and core/list. Check the `theme.json` file for available fontSizes. Match them to the textStyle if provided.

Do NOT read individual block files or ACF JSON files - everything you need is in ai-data.json.
