<?php
/**
 * Case study card small
 *
 * @var array $args  Passed args, expects post_id
 *
 * @package imp
 */

$args = wp_parse_args(
	$args,
	array(
		'title'   => '',
		'message' => '',
	)
);
?>

<div class="edit-acf-block">
	<h4 class="edit-acf-block__title"><?= esc_html( $args['title'] ); ?></h4>
	<?php if ( ! empty( $args['message'] ) ) : ?>
		<p class="edit-acf-block__message"><?= esc_html( $args['message'] ); ?></p>
	<?php endif; ?>
	<button class="components-button is-primary">Edit Block</button>
</div>
