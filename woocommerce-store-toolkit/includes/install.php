<?php
/**
 * Install functions for Store Toolkit.
 *
 * @package woocommerce-store-toolkit
 */

/**
 * The shortest CRON secret key that Store Toolkit accepts.
 *
 * @since 2.4.7
 */
const WOO_ST_MIN_SECRET_KEY_LENGTH = 32;

/**
 * Run the install routine on plugin activation.
 *
 * @since 2.4.7 Also runs on an activation outside wp-admin, for example through WP-CLI.
 */
function woo_st_install() {

    woo_st_create_options();
}

/**
 * Trigger the creation of Admin options for this Plugin.
 *
 * @since 2.4.7 Also replaces an empty or short CRON secret key.
 */
function woo_st_create_options() {

    $prefix = 'woo_st';

    // Generate a unique CRON secret key for each new installation, and replace an empty or short one.
    if ( ! woo_st_secret_key_is_strong( get_option( $prefix . '_secret_key', '' ) ) ) {
        update_option( $prefix . '_secret_key', woo_st_generate_secret_key() );
    }
}

/**
 * Generate a new CRON secret key.
 *
 * @since 2.4.7
 *
 * @return string A random 64 character key.
 */
function woo_st_generate_secret_key() {

    return wp_generate_password( 64, false );
}

/**
 * Check that a CRON secret key is long enough to protect the CRON nuke endpoint.
 *
 * @since 2.4.7
 *
 * @param mixed $key The secret key.
 * @return bool True when the key has at least WOO_ST_MIN_SECRET_KEY_LENGTH characters.
 */
function woo_st_secret_key_is_strong( $key ) {

    return is_string( $key ) && strlen( $key ) >= WOO_ST_MIN_SECRET_KEY_LENGTH;
}
