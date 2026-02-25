<?php
/**
 * Helper / utility functions for UAS Schema Generator.
 *
 * @package UAS_Schema_Generator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Sanitize a plain text field value.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function uas_schema_sanitize_text( $value ) {
    return sanitize_text_field( wp_unslash( (string) $value ) );
}

/**
 * Sanitize a URL value.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function uas_schema_sanitize_url( $value ) {
    return esc_url_raw( wp_unslash( (string) $value ) );
}

/**
 * Sanitize and clamp a rating value (1–5).
 *
 * @param mixed $value Raw value.
 * @return float
 */
function uas_schema_sanitize_rating( $value ) {
    $rating = floatval( $value );
    if ( $rating < 1 ) {
        $rating = 1.0;
    } elseif ( $rating > 5 ) {
        $rating = 5.0;
    }
    return $rating;
}

/**
 * Sanitize a positive float.
 *
 * @param mixed $value Raw value.
 * @return float
 */
function uas_schema_sanitize_float( $value ) {
    return floatval( $value );
}

/**
 * Sanitize a positive integer.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function uas_schema_sanitize_int( $value ) {
    return intval( $value );
}

/**
 * Sanitize rich text (allow basic HTML).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function uas_schema_sanitize_rich_text( $value ) {
    return wp_kses_post( wp_unslash( (string) $value ) );
}

/**
 * Check if Rank Math SEO plugin is active.
 *
 * @return bool
 */
function uas_schema_rankmath_active() {
    return defined( 'RANK_MATH_VERSION' ) || is_plugin_active( 'seo-by-rank-math/rank-math.php' );
}

/**
 * Check if Yoast SEO plugin is active.
 *
 * @return bool
 */
function uas_schema_yoast_active() {
    return defined( 'WPSEO_VERSION' ) || is_plugin_active( 'wordpress-seo/wp-seo.php' );
}

/**
 * Retrieve the plugin global settings array.
 *
 * @return array
 */
function uas_schema_get_settings() {
    $defaults = array(
        'globally_disable' => 0,
        'debug_mode'       => 0,
        'minify_json'      => 0,
    );
    $settings = get_option( 'uas_schema_settings', array() );
    return wp_parse_args( $settings, $defaults );
}

/**
 * Determine whether schema output is globally disabled.
 *
 * @return bool
 */
function uas_schema_is_disabled() {
    $settings = uas_schema_get_settings();
    return ! empty( $settings['globally_disable'] );
}

/**
 * Encode schema data as JSON-LD string.
 *
 * @param array $schema Schema array.
 * @return string
 */
function uas_schema_encode( array $schema ) {
    $settings = uas_schema_get_settings();
    $flags    = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    if ( empty( $settings['minify_json'] ) ) {
        $flags |= JSON_PRETTY_PRINT;
    }

    // Allow Pro/add-on plugins to filter the encoded schema.
    $schema = apply_filters( 'uas_schema_data', $schema );

    return wp_json_encode( $schema, $flags );
}
