<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit();
}

$prefix = 'woo_st';

/*
 * The options this file clears today. It is not the full set the plugin writes — the Quick
 * Enhancement toggles, their extra-data rows and the cron/settings rows all still survive an
 * uninstall, as they always have.
 *
 * `_unlock_variations` and its `_0` sibling belong to the removed "Variation Edit Screen" Quick
 * Enhancement. Nothing writes them any more, so uninstall is the one place left that can clear them.
 */
$woo_st_options_to_delete = array(
    $prefix . '_secret_key',
    $prefix . '_unlock_variations',
    $prefix . '_unlock_variations_0',
);

/**
 * Delete the listed options from the site that is current when this is called.
 *
 * @param array $options Option names to delete.
 */
function woo_st_uninstall_delete_options( $options ) {
    foreach ( $options as $option ) {
        delete_option( $option );
    }
}

/*
 * Options are per site, so on a network uninstall (WordPress runs this file once for the whole
 * network) every site has to be visited or the rows survive on all but the current one.
 *
 * Only the IDs are used, so the site and site-meta caches are left unprimed.
 */
if ( is_multisite() ) {
    $woo_st_site_ids = get_sites(
        array(
            'fields'                 => 'ids',
            'number'                 => 0,
            'update_site_cache'      => false,
            'update_site_meta_cache' => false,
        )
    );

    foreach ( $woo_st_site_ids as $woo_st_site_id ) {
        switch_to_blog( $woo_st_site_id );
        woo_st_uninstall_delete_options( $woo_st_options_to_delete );
        restore_current_blog();
    }
} else {
    woo_st_uninstall_delete_options( $woo_st_options_to_delete );
}
