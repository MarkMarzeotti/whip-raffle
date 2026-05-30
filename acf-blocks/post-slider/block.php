<?php
/**
 * Post Slider Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

global $post;

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$post_ids = get_field( 'posts' ) ?: array();

$fill_most_recent_posts = get_field( 'fill_most_recent_posts' );
$post_type_fill         = get_field( 'post_type' );

// If manual selected, fetch posts by post IDs.
$post_objects = array();
if ( ! empty( $post_ids ) ) {
	$post_objects = get_posts(
		array(
			'post_type'      => 'any',
			'post__in'       => $post_ids,
			'orderby'        => 'post__in',
			'posts_per_page' => 16,
		)
	);
}

// If fill most recent posts is checked OR no posts were manually selected, fill the rest from the selected post type.
if (
	( $fill_most_recent_posts && count( $post_objects ) < 8 ) ||
	empty( $post_ids )
) {
	$excluded_ids = isset( $post ) && is_a( $post, 'WP_Post' )
		? array_merge( $post_ids, array( $post->ID ) )
		: $post_ids;

	$args = array(
		'post_type'      => $post_type_fill,
		'posts_per_page' => 8 - count( $post_objects ),
		'orderby'        => 'date',
		'exclude'        => $excluded_ids,
	);


	// If we're on a single page and can filter by related category, lets do that first.
	$category = isset( $post ) && is_a( $post, 'WP_Post' ) ? get_primary_term( $post, 'category' ) : null;
	if ( $category ) {
		$remaining_posts = get_posts(
			array_merge(
				$args,
				array(
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					'tax_query' => array(
						array(
							'taxonomy' => 'category',
							'field'    => 'term_id',
							'terms'    => $category->term_id,
						),
					),
				)
			)
		);

		$excluded_ids = array_merge( $excluded_ids, array_column( $remaining_posts, 'ID' ) );

		$post_objects = array(
			...$post_objects,
			...$remaining_posts,
		);
	}

	// If we still need more posts, get them from any category.
	$remaining_posts = get_posts(
		$args,
		array(
			'posts_per_page' => 8 - count( $post_objects ),
			'exclude'        => $excluded_ids,
		)
	);

	// Merge the two arrays.
	$post_objects = array(
		...$post_objects,
		...$remaining_posts,
	);
}

// Set block classes.
$block_classes  = 'acf-block block-post-slider';
$block_classes .= $acf_block->get_settings_classes( true );

if ( ! empty( $post_objects ) ) :
	?>

	<section
		class="<?= esc_attr( $block_classes ); ?>"
		id="<?= esc_attr( $acf_block->get_id() ); ?>"
		data-theme="<?= esc_attr( $acf_block->get_theme() ); ?>"
	>
		<div class="container">
			<div class="post-slider">
				<div class="post-slider__slides swiper-wrapper">
					<?php
					$card_theme = 'white' === $acf_block->get_theme() ? 'light' : 'white';

					foreach ( $post_objects as $post_object ) :
						?>
						<div class="post-slider__slide swiper-slide">
							<?php
							get_component(
								'post-card',
								array(
									'post'  => $post_object,
									'theme' => $card_theme,
								)
							);
							?>
						</div>
						<?php
					endforeach;
					?>
				</div>
				<?php get_component( 'slider-pagination' ); ?>
			</div>
		</div>
	</section>

	<?php
endif;
