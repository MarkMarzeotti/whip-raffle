<?php
/**
 * Video Lightbox partial.
 *
 * @param array $args  Args passed to template partial.
 *
 * @package imp
 */

$args = wp_parse_args(
	$args,
	array(
		'video_source' => 'hosted',
		'video_url'    => '',
		'id'           => uniqid(),
	)
);

$modal_id = $args['id'];

if ( 'file' === $args['video_source'] ) {
	$video_content = ! empty( $args['video_url'] )
		? '<video controls><source src="' . esc_url( $args['video_url'] ) . '" type="video/mp4"></video>'
		: '';
} else {
	$video_content = get_autoplay_ready_embed( $args['video_url'] );
}

if ( ! empty( $video_content ) ) {
	add_action(
		'wp_footer',
		function () use ( $modal_id, $video_content ) {
			?>
			<div class="modal micromodal-slide" id="<?= esc_attr( $modal_id ); ?>" aria-hidden="true">
				<div class="modal__overlay" tabindex="-1" data-micromodal-close>
					<div class="container" role="dialog" aria-modal="true" aria-labelledby="modal-1-title">
						<button class="modal__close" aria-label="<?= esc_attr__( 'Close modal', 'impulse' ); ?>" data-micromodal-close></button>
						<?= $video_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</div>
			<?php
		}
	);
}
