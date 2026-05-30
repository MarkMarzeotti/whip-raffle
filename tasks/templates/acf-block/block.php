<?php
/**
 * <%= title %> Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );
<% if (innerBlocks) { %>
// InnerBlocks templating.
$allowed_blocks = get_allowed_content_blocks();

$template = array(
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Aliquam egestas turpis at lacus sollicitudin lobortis. Vivamus in risus non quam cursus vehicula. Suspendisse maximus maximus efficitur.',
		),
	),
);
<% } else { %><% } %>
// Set block classes.
<% if (topLevel) { %>$block_classes  = 'acf-block block-<%= name %>';
<% } else { %>$block_classes  = 'block-<%= name %>';
<% } %>$block_classes .= $acf_block->get_settings_classes( true );
?>
<% if (topLevel) { %>
<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>" data-theme="<?= esc_attr( $acf_block->get_theme() ); ?>">
	<div class="container<% if (innerBlocks) { %> cms<% } %>">
<% if (innerBlocks) { %>		<InnerBlocks
			template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
			allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
		/>
<% } %>	</div>
</section>
<% } else { %>
<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
<% if (innerBlocks) { %>	<InnerBlocks
		template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
		allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
		templateLock="false"
	/>
<% } %></div>
<% } %>
