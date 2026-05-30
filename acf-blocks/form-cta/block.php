<?php
/**
 * Form CTA Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

// InnerBlocks templating.
$allowed_blocks = get_allowed_content_blocks();

$template = array(
	array(
		'core/heading',
		array(
			'placeholder' => 'Nisi ut mauris mauris erat massa vel sapien.',
			'fontSize'    => 't2',
			'level'       => 2,
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Massa vel sapien pellentesque vulputate lectus. Ut semper sit morbi tempus porta elementum. Elementum sed sed mauris semper faucibus pretium leo justo. Viverra sed proin odio elementum aliquet urna neque ultrices.',
		),
	),
);

$form                 = get_field( 'form' ) ?? 1;
$form_provider        = get_field( 'form_provider' ) ?? '';
$portal_id            = get_field( 'portal_id' ) ?? '';
$form_id              = get_field( 'form_id' ) ?? '';
$headline             = get_field( 'headline' );
$background_image     = get_field( 'background_image' );
$hubspot_form_version = get_field( 'hubspot_form_version', 'option' ) ?? 'v3';

$theme = $acf_block->get_theme();

// Set block classes.
$block_classes  = 'acf-block block-form-cta';
$block_classes .= $acf_block->get_settings_classes( true );
if ( ! empty( $background_image ) ) {
	$block_classes .= ' block-form-cta--has-background-image';
	$theme          = 'dark';
}
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>" data-theme="<?= esc_attr( $theme ); ?>">
	<?php if ( ! empty( $background_image ) ) : ?>
		<figure class="block-form-cta__background-image">
			<?= wp_get_attachment_image( $background_image, 'full-width' ); ?>
		</figure>
	<?php endif; ?>
	<div class="container">
		<div class="block-form-cta__wrapper">
			<div class="block-form-cta__subtitle">
				<?php if ( ! empty( $headline ) ) : ?>
					<p class="block-form-cta__supertext">
						<?= esc_html( $headline ); ?>
					</p>
				<?php endif; ?>
			</div>
			<div class="block-form-cta__form-wrapper">
				<div class="block-form-cta__content cms">
					<InnerBlocks
						template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
						allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
					/>
				</div>
				<div class="block-form-cta__form">
					<?php
					if ( ! is_admin() ) {
						if ( 'formidable' === $form_provider && ! empty( $form ) && class_exists( 'FrmFormsController' ) ) {
							get_component(
								'formidable',
								array(
									'form' => $form,
								)
							);
						} elseif ( 'hubspot' === $form_provider && ! empty( $portal_id ) && ! empty( $form_id ) ) {
							if ( 'v2' === $hubspot_form_version ) {
								get_component(
									'hubspot-legacy',
									array(
										'block_id'  => $acf_block->get_id(),
										'portal_id' => $portal_id,
										'form_id'   => $form_id,
									)
								);
							} else {
								get_component(
									'hubspot',
									array(
										'block_id'  => $acf_block->get_id(),
										'portal_id' => $portal_id,
										'form_id'   => $form_id,
									)
								);
							}
						} else {
							echo '<strong>Form not found.</strong>';
						}
					} else {
						$message = 'Form not found';
						if (
							$acf_block->is_preview ||
							( 'hubspot' === $form_provider && ! empty( $portal_id ) && ! empty( $form_id ) )
						) {
							$message = 'Hubspot form will be displayed here';
						} elseif ( 'formidable' === $form_provider && ! empty( $form ) ) {
							$message = 'Formidable form will be displayed here';
						}
						?>
						<strong class="edit-acf-block"><?= esc_html( $message ); ?></strong>
						<?php
					}
					?>
				</div>
			</div>
		</div>
	</div>
</section>
