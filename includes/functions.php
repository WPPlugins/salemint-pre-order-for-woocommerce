<?php
/**
 * All our plugins custom functions.
 *
 * @package SaleMint\PreOrder
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory inside the active (child) theme where the plugin's templates
 * can be overridden, relative to the theme root - e.g.
 * yourtheme/salemint-pre-order-for-woocommerce/admin/product-data-panel.php.
 *
 * @since 1.0.0
 *
 * @return string Theme-relative path with a trailing slash.
 */
function salemint_preorder_theme_template_path() {
	/**
	 * Filters the theme-relative directory searched for template overrides.
	 *
	 * @param string $path Theme-relative path with a trailing slash.
	 *
	 * @since 1.0.0
	 */
	return trailingslashit( apply_filters( 'salemint_preorder_theme_template_path', 'salemint-pre-order-for-woocommerce/' ) );
}

/**
 * Get template part implementation.
 *
 * Looks at the theme directory first.
 *
 * @param string $slug Slug of template.
 * @param string $name Name of template.
 * @param array  $args Arguments to passed.
 *
 * @since 1.0.0
 *
 * @return void
 */
function salemint_preorder_get_template_part( $slug, $name = '', $args = array() ) {
	if ( $args && is_array( $args ) ) {
	  extract( $args ); //phpcs:ignore
	}

	$theme_dir    = salemint_preorder_theme_template_path();
	$candidates   = $name ? array( "{$theme_dir}{$slug}-{$name}.php" ) : array();
	$candidates[] = "{$theme_dir}{$slug}.php";

	// Look in yourtheme/salemint-pre-order-for-woocommerce/slug-name.php and yourtheme/salemint-pre-order-for-woocommerce/slug.php.
	// locate_template() expects paths relative to the theme directory.
	$template = locate_template( $candidates );

	/**
	* Change template directory path filter.
	*
	* @since 1.0.0
	*/
	$template_path = apply_filters( 'salemint_preorder_set_template_path', SALEMINT_PREORDER_TEMPLATE_PATH, $template, $args );

	// Get default slug-name.php.
	if ( ! $template && $name && file_exists( $template_path . "/{$slug}-{$name}.php" ) ) {
		$template = $template_path . "/{$slug}-{$name}.php";
	}

	if ( ! $template && ! $name && file_exists( $template_path . "/{$slug}.php" ) ) {
		$template = $template_path . "/{$slug}.php";
	}

	// Allow 3rd party plugin filter template file from their plugin.
	$template = apply_filters( 'salemint_preorder_get_template_part', $template, $slug, $name );

	if ( $template ) {
		include $template;
	}
}

/**
 * Get other templates (e.g. product attributes) passing attributes and including the file.
 *
 * @param mixed  $template_name Template Name.
 * @param array  $args          (default: array()) arguments.
 * @param string $template_path (default: '').
 * @param string $default_path  (default: '').
 *
 * @since 1.0.0
 *
 * @return void
 */
function salemint_preorder_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
	if ( $args && is_array( $args ) ) {
	  extract( $args ); //phpcs:ignore
	}

	$extension = salemint_preorder_get_extension( $template_name ) ? '' : '.php';

	$located = salemint_preorder_locate_template( $template_name . $extension, $template_path, $default_path );

	if ( ! file_exists( $located ) ) {
		_doing_it_wrong( __FUNCTION__, sprintf( '<code>%s</code> does not exist.', esc_html( $located ) ), '2.1' );

		return;
	}

	do_action( 'salemint_preorder_before_template_part', $template_name, $template_path, $located, $args );

	include $located;

	do_action( 'salemint_preorder_after_template_part', $template_name, $template_path, $located, $args );
}

/**
 * Locate a template and return the path for inclusion.
 *
 * This is the load order:
 *
 *      yourtheme       /   $template_path  /   $template_name
 *      yourtheme       /   $template_name
 *      $default_path   /   $template_name
 *
 * @param mixed  $template_name Template name.
 * @param string $template_path Theme-relative directory to look in (default: salemint_preorder_theme_template_path()).
 * @param string $default_path  Absolute fallback directory (default: the plugin's templates/ folder).
 *
 * @since 1.0.0
 *
 * @return string
 */
function salemint_preorder_locate_template( $template_name, $template_path = '', $default_path = '' ) {
	if ( ! $template_path ) {
		$template_path = salemint_preorder_theme_template_path();
	}

	if ( ! $default_path ) {
		$default_path = SALEMINT_PREORDER_TEMPLATE_PATH;
	}

	// Look within passed path within the theme - this is priority.
	$template = locate_template(
		array(
			trailingslashit( $template_path ) . $template_name,
		)
	);

	// Get default template.
	if ( ! $template ) {
		$template = $default_path . $template_name;
	}

	// Return what we found.
	return apply_filters( 'salemint_preorder_locate_template', $template, $template_name, $template_path );
}

/**
 * Get filename extension.
 *
 * @param string $file_name File name.
 *
 * @since 1.0.0
 *
 * @return false|string
 */
function salemint_preorder_get_extension( $file_name ) {
	$n = strrpos( $file_name, '.' );

	return ( false === $n ) ? '' : substr( $file_name, $n + 1 );
}
