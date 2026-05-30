<?php
/**
 * Version masking — removes or obfuscates all public WordPress and plugin
 * version signals to pass UpGuard audit findings "WordPress version exposed"
 * and "WordPress plugin versions exposed".
 *
 * @package imp
 */

/**
 * Remove the wp_generator <meta> tag from <head>.
 *
 * @return void
 */
function imp_remove_wp_generator() {
	remove_action( 'wp_head', 'wp_generator' );
}
add_action( 'init', 'imp_remove_wp_generator' );

// Suppress the WordPress version from RSS 2.0, Atom, RDF, and comments feeds.
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Produce a deterministic 8-character hex fingerprint for a version string.
 * Using a site-specific salt means the output changes whenever the real
 * version changes (preserving cache-busting) while never exposing the
 * underlying version number to the public.
 *
 * @param string $version The real version string.
 * @return string 8-character hexadecimal fingerprint.
 */
function imp_version_fingerprint( string $version ): string {
	return substr( hash( 'sha256', wp_salt( 'auth' ) . $version ), 0, 8 );
}

/**
 * Replace the ?ver= query argument on enqueued asset URLs with a salted
 * fingerprint so the real plugin or library version is never exposed.
 *
 * @param string $src Asset URL.
 * @return string
 */
function imp_mask_asset_version( string $src ): string {
	if ( false === strpos( $src, 'ver=' ) ) {
		return $src;
	}

	if ( ! preg_match( '/[?&]ver=([^&]+)/', $src, $matches ) ) {
		return $src;
	}

	$fingerprint = imp_version_fingerprint( $matches[1] );

	return preg_replace( '/([?&]ver=)[^&]+/', '${1}' . $fingerprint, $src );
}
add_filter( 'script_loader_src', 'imp_mask_asset_version', 15 );
add_filter( 'style_loader_src', 'imp_mask_asset_version', 15 );
