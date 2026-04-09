<?php
/**
 * Class used for ACF Blocks
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse;

/**
 * Class ACF Block
 */
class ACF_Block {

	/**
	 * Block settings.
	 *
	 * @var array
	 */
	public array $settings = array();

	/**
	 * WP Block
	 *
	 * @var ?WP_Block
	 */
	public ?\WP_Block $wp_block = null;

	/**
	 * Is preview
	 *
	 * @var bool
	 */
	public bool $is_preview = false;

	/**
	 * Block context (usesContext)
	 *
	 * @var array
	 */
	public array $context = array();

	/**
	 * Constructor
	 *
	 * @param array $settings Block settings and attributes.
	 * @param mixed $wp_block WP_Block object if exists.
	 * @param mixed $context Block context (usesContext).
	 */
	public function __construct( array $settings, mixed $wp_block, mixed $context ) {
		$this->settings   = $settings;
		$this->is_preview = isset( $settings['data']['_is_preview'] ) && 'true' === $settings['data']['_is_preview'];
		if ( $wp_block instanceof \WP_Block ) {
			$this->wp_block = $wp_block;
		}

		if ( is_array( $context ) ) {
			$this->context = $this->normalize_context( $context );

			// If not in preview, check if parent block is in preview via universal acf_data context.
			if ( ! $this->is_preview && isset( $this->context['acf_data']['_is_preview'] ) && 'true' === $this->context['acf_data']['_is_preview'] ) {
				$this->is_preview = true;
			}
		}

		$this->generate_styles();
	}

	/**
	 * Get block ID
	 *
	 * @return string
	 */
	public function get_id(): string {
		$block_id = $this->settings['id'];

		if ( isset( $this->settings['anchor'] ) && ! empty( $this->settings['anchor'] ) ) {
			$block_id = $this->settings['anchor'];
		}

		/**
		 * Filter for block ID.
		 *
		 * @hook imp_acf_block_get_id
		 * @param string  $block_id Block ID used typically for the section class.
		 * @param array   $settings Block settings
		 * @return string
		 */
		return apply_filters( 'imp_acf_block_get_id', $block_id, $this->settings );
	}

	/**
	 * Get block settings classes
	 *
	 * @param boolean $space_before Add a space before the return string if true.
	 * @return string
	 */
	public function get_settings_classes( $space_before = false ) {
		$classes = array();

		if ( ! empty( $this->settings['backgroundColor'] ) ) {
			$classes[] = 'has-background has-' . $this->settings['backgroundColor'] . '-background-color';
		}

		if ( ! empty( $this->settings['textColor'] ) ) {
			$classes[] = 'has-text-color has-' . $this->settings['textColor'] . '-text-color';
		}

		if ( ! empty( $this->settings['align'] ) ) {
			$classes[] = 'align' . $this->settings['align'];
		}

		if ( ! empty( $this->settings['alignText'] ) ) {
			$classes[] = 'has-text-align-' . $this->settings['alignText'];
		}

		if ( ! empty( $this->settings['alignContent'] ) ) {
			$classes[] = 'is-vertically-aligned-' . $this->settings['alignContent'];
		}

		if ( ! empty( $this->settings['contentWidth'] ) ) {
			$classes[] = 'has-content-width-' . $this->settings['contentWidth'];
		}

		if ( ! empty( $this->settings['className'] ) ) {
			$classes[] = $this->settings['className'];
		}

		$classes_string = implode( ' ', $classes );
		if ( $space_before && ! empty( $classes ) ) {
			$classes_string = ' ' . $classes_string;
		}

		return $classes_string;
	}

	/**
	 * Retrieves the theme settings slug.
	 *
	 * This method checks if the theme is supported and set in the current
	 * settings. If not, it returns `false`. If the theme is set and supported,
	 * it returns the theme value.
	 *
	 * @return string|false The theme if set, otherwise false.
	 */
	public function get_theme() {
		if ( ! isset( $this->settings['supports']['theme'] ) || ! $this->settings['supports']['theme'] ) {
			return false;
		}

		if ( isset( $this->settings['theme'] ) ) {
			return $this->settings['theme'];
		}

		// If theme supports is an array, return the first item.
		if ( is_array( $this->settings['supports']['theme'] ) && ! empty( $this->settings['supports']['theme'] ) ) {
			return $this->settings['supports']['theme'][0];
		}

		// Fallback to the first theme.
		$themes = imp_get_themes();
		if ( empty( $themes ) ) {
			return false;
		}

		return $themes[0]['slug'];
	}

	/**
	 * Get inner blocks acf fields.
	 *
	 * @return array
	 */
	public function get_inner_blocks_acf_fields(): array {
		if ( ! $this->wp_block instanceof \WP_Block ) {
			return array();
		}

		return imp_get_inner_blocks_acf_fields( $this->wp_block );
	}

	/**
	 * Format InnerBlock template
	 *
	 * Replace 'placeholder' with 'content' in template array if block is preview.
	 * Recursively processes nested templates and returns JSON encoded string.
	 *
	 * @param array $template InnerBlocks template array.
	 * @return string
	 */
	public function format_template( array $template ): string {
		if ( $this->is_preview ) {
			$template = $this->replace_placeholder_recursive( $template );
		}

		return wp_json_encode( $template );
	}

	/**
	 * Recursively replace placeholder with content in template array
	 *
	 * @param array $template InnerBlocks template array.
	 * @return array
	 */
	private function replace_placeholder_recursive( array $template ): array {
		return array_map(
			function ( $block ) {
				// Replace placeholder with content in attributes.
				if ( isset( $block[1]['placeholder'] ) ) {
					$block[1]['content'] = $block[1]['placeholder'];
					unset( $block[1]['placeholder'] );
				}

				// Recursively process nested blocks.
				if ( isset( $block[2] ) && is_array( $block[2] ) ) {
					$block[2] = $this->replace_placeholder_recursive( $block[2] );
				}

				return $block;
			},
			$template
		);
	}

	/**
	 * Generate Styles
	 */
	public function generate_styles() {
		$css = '';

		if ( isset( $this->settings['style']['spacing']['margin'] ) && ! is_admin() ) {
			$css .= $this->get_spacing_css( $this->settings['style']['spacing']['margin'], 'margin' );
		}

		if ( isset( $this->settings['style']['spacing']['padding'] ) && ! is_admin() ) {
			$css .= $this->get_spacing_css( $this->settings['style']['spacing']['padding'], 'padding' );
		}

		if ( ! empty( $css ) ) {
			$css          = '#' . $this->get_id() . '{' . $css . '}';
			$style_handle = sanitize_title( $this->settings['name'] ) . '-style-extras';
			add_action(
				'wp_footer',
				function () use ( $style_handle, $css ) {
					echo '<style id="' . esc_attr( $style_handle ) . '">' . esc_html( $css ) . '</style>';
				}
			);
		}
	}

	/**
	 * Get spacing CSS
	 *
	 * Generate spacing CSS for margin/padding depending on the type passed.
	 *
	 * @param array  $spacing Array from Gutenberg for spacing.
	 * @param string $type    margin or padding.
	 * @return string
	 */
	public function get_spacing_css( $spacing, $type ) {
		$css = '';

		foreach ( $spacing as $direction => $value ) {
			// Convert custom CSS properties.
			$prefix     = 'var:';
			$prefix_len = strlen( $prefix );
			$token_in   = '|';
			$token_out  = '--';

			if ( 0 === strncmp( $value, $prefix, $prefix_len ) ) {
				$unwrapped_name = str_replace(
					$token_in,
					$token_out,
					substr( $value, $prefix_len )
				);

				$value = "var(--wp--$unwrapped_name)";
			}

			if ( ! str_contains( $value, 'default' ) ) {
				$css .= "{$type}-{$direction}: {$value} !important;";
			}
		}

		return $css;
	}

	/**
	 * Normalize context by replacing ACF field keys with field names.
	 *
	 * This seems to be an issue when swapping the parent block ACF field values.
	 *
	 * @param mixed $context Context array to normalize.
	 * @return array
	 */
	private function normalize_context( $context ) {
		if ( ! is_array( $context ) ) {
			return $context;
		}

		$normalized = array();
		foreach ( $context as $key => $value ) {
			// Check if key matches ACF field key pattern (field_XXXXXXX). If so, replace with field name.
			if ( is_string( $key ) && preg_match( '/^field_[a-f0-9]+$/i', $key ) ) {
				$field = acf_get_field( $key );

				if ( $field && isset( $field['name'] ) ) {
					$key = $field['name'];
				}
			}

			// Recursively normalize nested arrays.
			if ( is_array( $value ) ) {
				$value = $this->normalize_context( $value );
			}

			$normalized[ $key ] = $value;
		}

		return $normalized;
	}
}
