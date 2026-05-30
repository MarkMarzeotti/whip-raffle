<?php
/**
 * Hero Slider Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block   = new Impulse\ACF_Block( $block, $wp_block, $context );
$show_search = get_field( 'show_search' );

$block_classes  = 'acf-block block-hero-slider';
$block_classes .= $acf_block->get_settings_classes( true );
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
	<div class="swiper block-hero-slider__swiper mainslider slider style1">
		<div class="swiper-wrapper">
			<InnerBlocks
				allowedBlocks="<?= esc_attr( wp_json_encode( array( 'acf/hero-slide' ) ) ); ?>"
				template="<?= esc_attr( $acf_block->format_template( array( array( 'acf/hero-slide' ) ) ) ); ?>"
			/>
		</div>
		<div class="button-swiper">
			<div class="swiper-button-prev style-1"></div>
			<div class="swiper-button-next style-1"></div>
		</div>
	</div>

	<?php if ( $show_search ) : ?>
		<div class="block-hero-slider__search flat-filter-search home wow fadeInUp">
			<div class="container2">
				<div class="flat-tabs">
					<div class="box-tab">
						<ul class="menu-tab tab-title flex">
							<li class="item-title active">
								<span class="inner fs-18 fw-6"><?= esc_html__( 'All Raffles', 'impulse' ); ?></span>
							</li>
							<li class="item-title">
								<span class="inner fs-18 fw-6"><?= esc_html__( 'Active', 'impulse' ); ?></span>
							</li>
							<li class="item-title">
								<span class="inner fs-18 fw-6"><?= esc_html__( 'Ending Soon', 'impulse' ); ?></span>
							</li>
						</ul>
					</div>
					<div class="content-tab">
						<div class="content-inner tab-content">
							<div class="form-sl">
								<form method="get" action="<?= esc_url( get_post_type_archive_link( 'raffle' ) ?: home_url( '/' ) ); ?>">
									<div class="wd-find-select flex align-end">
										<div class="inner-group">
											<div class="form-group-1">
												<div class="group-select">
													<label><?= esc_html__( 'Make', 'impulse' ); ?></label>
													<select name="make" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Make', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
											<div class="form-group-1">
												<div class="group-select">
													<label><?= esc_html__( 'Type', 'impulse' ); ?></label>
													<select name="type" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Type', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
											<div class="form-group-1">
												<div class="group-select">
													<label><?= esc_html__( 'Model', 'impulse' ); ?></label>
													<select name="model" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Model', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
											<div class="form-group-1">
												<div class="group-select">
													<label><?= esc_html__( 'Tickets From', 'impulse' ); ?></label>
													<select name="price" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Price', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
										</div>
										<div class="form-group-2 form-style">
											<a class="icon-filter pull-right" role="button" aria-label="<?= esc_attr__( 'Advanced filters', 'impulse' ); ?>">
												<i class="icon-carus-sliders"></i>
												<i class="icon-carus-search search-icon"></i>
											</a>
										</div>
										<div class="button-search sc-btn-top">
											<button type="submit" class="sc-button">
												<i class="icon-carus-search text-color-1"></i>
												<span><?= esc_html__( 'Search', 'impulse' ); ?></span>
											</button>
										</div>
									</div>
									<div class="wd-find-select wd-search-form">
										<div class="box1 grid-4 align-center">
											<div class="form-group wg-box3">
												<div class="group-select">
													<label><?= esc_html__( 'Year From', 'impulse' ); ?></label>
													<select name="year_min" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Year', 'impulse' ); ?></option>
														<?php for ( $y = (int) gmdate( 'Y' ); $y >= 1980; $y-- ) : ?>
															<option value="<?= esc_attr( $y ); ?>"><?= esc_html( $y ); ?></option>
														<?php endfor; ?>
													</select>
												</div>
											</div>
											<div class="form-group wg-box3">
												<div class="group-select">
													<label><?= esc_html__( 'Year To', 'impulse' ); ?></label>
													<select name="year_max" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Year', 'impulse' ); ?></option>
														<?php for ( $y = (int) gmdate( 'Y' ); $y >= 1980; $y-- ) : ?>
															<option value="<?= esc_attr( $y ); ?>"><?= esc_html( $y ); ?></option>
														<?php endfor; ?>
													</select>
												</div>
											</div>
											<div class="form-group wg-box3">
												<div class="group-select">
													<label><?= esc_html__( 'Transmission', 'impulse' ); ?></label>
													<select name="transmission" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Transmission', 'impulse' ); ?></option>
														<option value="manual"><?= esc_html__( 'Manual', 'impulse' ); ?></option>
														<option value="automatic"><?= esc_html__( 'Automatic', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
											<div class="form-group wg-box3">
												<div class="group-select">
													<label><?= esc_html__( 'Condition', 'impulse' ); ?></label>
													<select name="condition" class="nice-select-native">
														<option value=""><?= esc_html__( 'Any Condition', 'impulse' ); ?></option>
														<option value="new"><?= esc_html__( 'New', 'impulse' ); ?></option>
														<option value="used"><?= esc_html__( 'Used', 'impulse' ); ?></option>
													</select>
												</div>
											</div>
										</div>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
</section>
