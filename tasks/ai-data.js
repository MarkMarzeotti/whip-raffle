import gulp from 'gulp';
import glob from 'glob';
import fs from 'fs';
import path from 'path';

/**
 * Parse PHP array syntax to JSON array
 */
function parsePhpArrayToJson(phpArrayString) {
	// Check if it contains spread operator or array functions that can't be easily parsed
	if (phpArrayString.includes('...') || phpArrayString.includes('array_diff(')) {
		// Replace $CONTENT_BLOCKS reference but keep as string for complex operations
		return phpArrayString.replace(/get_allowed_content_blocks\(\)/g, '$CONTENT_BLOCKS');
	}

	// Remove whitespace and newlines for simple arrays
	let cleaned = phpArrayString.replace(/\s+/g, ' ').trim();

	// Handle array(...) syntax
	cleaned = cleaned.replace(/array\s*\(/gi, '[').replace(/\)$/, ']');

	// Extract quoted strings
	const matches = cleaned.match(/'([^']+)'/g);
	if (matches) {
		return matches.map(match => match.replace(/'/g, ''));
	}

	return [];
}

/**
 * Generate AI data file from blocks and components
 */
function generateAIData(cb) {
	// Extract content blocks from includes/block-editor.php
	const contentBlocks = extractContentBlocks();
	const allowedCoreBlocks = extractAllowedCoreBlocks();

	// Track clone references found during field processing
	const cloneRefs = new Set();

	const data = {
		variables: {
			$CONTENT_BLOCKS: contentBlocks,
			$ALLOWED_CORE_BLOCKS: allowedCoreBlocks
		},
		blocks: [],
		components: [],
		cloned_fields: {},
		generatedAt: new Date().toISOString()
	};

	// Process blocks
	const blockFiles = glob.sync('./acf-blocks/*/src/block.json');

	blockFiles.forEach((blockPath) => {
		try {
			const blockJson = JSON.parse(fs.readFileSync(blockPath, 'utf8'));
			const blockName = blockJson.name;

			const blockData = {
				title: blockJson.title,
				name: blockJson.name,
				description: blockJson.description || '',
				supports: {},
				attributes: blockJson.attributes || {},
				styles: blockJson.styles || []
			};

			// Post type support
			const postTypes = blockJson.acf && blockJson.acf.postTypes;
			blockData.postTypes = (postTypes && postTypes.length > 0) ? postTypes : 'all';

			// Copy supports, excluding spacing
			if (blockJson.supports) {
				Object.keys(blockJson.supports).forEach(key => {
					if (key !== 'spacing') {
						blockData.supports[key] = blockJson.supports[key];
					}
				});
			}

			// Find corresponding ACF field group
			const acfFiles = glob.sync('./acf-json/group_*.json');
			const acfFieldGroup = acfFiles.find(file => {
				const acfData = JSON.parse(fs.readFileSync(file, 'utf8'));
				return acfData.title === `Block: ${blockJson.title}`;
			});

			if (acfFieldGroup) {
				const acfData = JSON.parse(fs.readFileSync(acfFieldGroup, 'utf8'));
				blockData.acfFields = filterACFFields(acfData.fields, cloneRefs);
			}

			// Check if mode is preview and get innerBlocks info
			if (blockJson.acf && blockJson.acf.mode === 'preview') {
				// Get allowed innerBlocks from block.php
				const blockPhpPath = blockPath.replace('/src/block.json', '/block.php');
				if (fs.existsSync(blockPhpPath)) {
					const blockPhpContent = fs.readFileSync(blockPhpPath, 'utf8');

					// Extract $allowed_blocks variable assignment
					const allowedBlocksMatch = blockPhpContent.match(/\$allowed_blocks\s*=\s*([^;]+);/);
					if (allowedBlocksMatch) {
						let funcCall = allowedBlocksMatch[1].trim();

						// Replace get_allowed_content_blocks() with $CONTENT_BLOCKS
						if (funcCall === 'get_allowed_content_blocks()') {
							blockData.allowedInnerBlocks = '$CONTENT_BLOCKS';
						} else if (funcCall.includes('get_allowed_content_blocks()')) {
							// Handle variations like array_diff(get_allowed_content_blocks(), ...)
							funcCall = funcCall.replace(/get_allowed_content_blocks\(\)/g, '$CONTENT_BLOCKS');
							blockData.allowedInnerBlocks = funcCall;
						} else {
							// Parse PHP array to JSON array
							const parsed = parsePhpArrayToJson(funcCall);
							blockData.allowedInnerBlocks = parsed.length > 0 ? parsed : funcCall;
						}
					}

					// Extract $template array with better parsing
					const templateMatch = blockPhpContent.match(/\$template\s*=\s*array\(([\s\S]*?)\);(?=\s*\n)/);
					if (templateMatch) {
						try {
							// Extract block names from template array
							const templateContent = templateMatch[1];
							const blockMatches = templateContent.match(/'([^']+\/[^']+)'/g);
							if (blockMatches) {
								blockData.template = blockMatches.map(match => match.replace(/'/g, ''));
							}
						} catch (e) {
							// Template parsing failed, skip
							console.error(`Failed to parse template for ${blockName}:`, e);
						}
					}
				}
			}

			data.blocks.push(blockData);
		} catch (err) {
			console.error(`Error processing block ${blockPath}:`, err);
		}
	});

	// Resolve cloned fields
	if (cloneRefs.size > 0) {
		data.cloned_fields = resolveCloneRefs(cloneRefs);
	}

	// TODO: Process components

	// Write to dist folder
	const outputPath = './dist/ai-data.json';
	fs.writeFileSync(outputPath, JSON.stringify(data));

	console.log(`✓ Generated ${outputPath} with ${data.blocks.length} blocks`);
	cb();
}

/**
 * Filter ACF fields to only include relevant properties
 */
function filterACFFields(fields, cloneRefs) {
	if (!fields) return [];

	return fields.map(field => {
		const filtered = {
			key: field.key,
			label: field.label,
			name: field.name,
			type: field.type
		};

		// Add optional fields if they exist
		if (field.instructions) filtered.instructions = field.instructions;
		if (field.required) filtered.required = field.required;
		if (field.default_value !== undefined) filtered.default_value = field.default_value;

		// Track clone references
		if (field.type === 'clone' && field.clone) {
			filtered.clone = field.clone;
			if (field.prefix_name) filtered.prefix_name = field.prefix_name;
			field.clone.forEach(ref => cloneRefs.add(ref));
		}

		// Recursively filter sub_fields for repeater/group fields
		if (field.sub_fields) {
			filtered.sub_fields = filterACFFields(field.sub_fields, cloneRefs);
		}

		return filtered;
	});
}

/**
 * Resolve clone references to their actual fields
 */
function resolveCloneRefs(cloneRefs) {
	const acfFiles = glob.sync('./acf-json/group_*.json');
	const resolved = {};

	// Load all ACF files once
	const allGroups = acfFiles.map(file => JSON.parse(fs.readFileSync(file, 'utf8')));

	cloneRefs.forEach(ref => {
		if (ref.startsWith('group_')) {
			// Clone references an entire field group - find it and return its fields
			const group = allGroups.find(g => g.key === ref);
			if (group && group.fields) {
				resolved[ref] = {
					title: group.title,
					fields: filterACFFields(group.fields, new Set())
				};
			}
		} else if (ref.startsWith('field_')) {
			// Clone references a specific field - search all groups for it
			for (const group of allGroups) {
				const found = findFieldByKey(group.fields, ref);
				if (found) {
					resolved[ref] = filterACFFields([found], new Set())[0];
					break;
				}
			}
		}
	});

	return resolved;
}

/**
 * Recursively find a field by key in a fields array
 */
function findFieldByKey(fields, key) {
	if (!fields) return null;

	for (const field of fields) {
		if (field.key === key) return field;
		if (field.sub_fields) {
			const found = findFieldByKey(field.sub_fields, key);
			if (found) return found;
		}
	}

	return null;
}

/**
 * Extract content blocks from includes/block-editor.php
 */
function extractContentBlocks() {
	try {
		const blockEditorPath = './includes/block-editor.php';
		if (!fs.existsSync(blockEditorPath)) {
			console.warn('Could not find includes/block-editor.php');
			return [];
		}

		const content = fs.readFileSync(blockEditorPath, 'utf8');

		// Match the get_allowed_content_blocks function and extract the array
		const functionMatch = content.match(/function get_allowed_content_blocks\(\)[\s\S]*?return array\(([\s\S]*?)\);/);

		if (functionMatch) {
			const arrayContent = functionMatch[1];
			const blocks = arrayContent
				.split(',')
				.map(line => line.trim())
				.filter(line => line.startsWith("'"))
				.map(line => line.replace(/'/g, ''));

			return blocks;
		}

		return [];
	} catch (err) {
		console.error('Error extracting content blocks:', err);
		return [];
	}
}

/**
 * Extract allowed core blocks from includes/block-editor.php
 */
function extractAllowedCoreBlocks() {
	try {
		const blockEditorPath = './includes/block-editor.php';
		if (!fs.existsSync(blockEditorPath)) {
			console.warn('Could not find includes/block-editor.php');
			return [];
		}

		const content = fs.readFileSync(blockEditorPath, 'utf8');

		// Match the allowed_block_types_all filter and extract the return array
		const filterMatch = content.match(/add_filter\(\s*'allowed_block_types_all'[\s\S]*?return array\(([\s\S]*?)\);/);

		if (filterMatch) {
			const arrayContent = filterMatch[1];
			const blocks = arrayContent
				.split(',')
				.map(line => line.trim())
				.filter(line => line.startsWith("'"))
				.map(line => line.replace(/'/g, ''));

			return blocks;
		}

		return [];
	} catch (err) {
		console.error('Error extracting allowed core blocks:', err);
		return [];
	}
}

gulp.task('ai-data', generateAIData);
