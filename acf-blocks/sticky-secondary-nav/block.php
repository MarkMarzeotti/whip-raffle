<?php
/**
 * Sticky Secondary Nav Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$label     = get_field( 'label' ) ?: '';
$nav_links = get_field( 'links' );

// Set block classes.
$block_classes  = 'block-sticky-secondary-nav';
$block_classes .= $acf_block->get_settings_classes( true );
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>" data-theme="dark" data-preserve-padding>
	<div class="container">
		<div class="block-sticky-secondary-nav__wrapper">
			<?php if ( ! empty( $label ) ) : ?>
				<div class="block-sticky-secondary-nav__label">
					<?= esc_html( $label ); ?>
				</div>
			<?php endif; ?>
			<button
				class="block-sticky-secondary-nav__mobile-trigger"
				aria-expanded="false"
				aria-controls="secondary-nav-dropdown-<?= esc_attr( $acf_block->get_id() ); ?>"
			>
				<?= $label ? esc_html( $label ) : esc_html__( 'Dropdown:', 'imp' ); ?>
			</button>
			<?php if ( ! empty( $nav_links ) && is_array( $nav_links ) ) : ?>
				<div
					class="block-sticky-secondary-nav__menu-wrapper"
					id="secondary-nav-dropdown-<?= esc_attr( $acf_block->get_id() ); ?>"
					role="menu"
					aria-hidden="false"
				>
					<ul class="block-sticky-secondary-nav__menu">
						<?php foreach ( $nav_links as $nav_link ) : ?>
							<li class="block-sticky-secondary-nav__menu-item" role="menuitem">
								<?= array_to_link( $nav_link['link'], 'block-sticky-secondary-nav__menu-link' ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
