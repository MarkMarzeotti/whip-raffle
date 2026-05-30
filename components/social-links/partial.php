<?php
/**
 * Social Links partial.
 *
 * @param array $args  Args passed to template partial.
 *
 * @package imp
 */

$args = wp_parse_args(
	$args,
	array(
		'links' => array(),
	)
);
?>

<div class="social-links">
	<?php foreach ( $args['links'] as $social ) : ?>
		<a href="<?= esc_url( $social['url'] ); ?>" class="social-links__link" target="_blank" rel="noopener"  aria-label="<?= esc_attr( $social['title'] ); ?>">
			<span class='icon-<?= esc_attr( $social['icon'] ); ?>'></span>
		</a>
	<?php endforeach; ?>
</div>
