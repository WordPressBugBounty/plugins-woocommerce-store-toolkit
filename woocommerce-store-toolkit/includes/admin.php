<?php
// phpcs:disable.
use Automattic\WooCommerce\Utilities\OrderUtil;
use WST\Plugin_Installer;

require_once WOO_ST_PATH . 'includes/admin/meta_box.php';
require_once WOO_ST_PATH . 'includes/admin/dashboard.php';
require_once WOO_ST_PATH . 'includes/plugin-installer.php';

// Display admin notice on screen load
function woo_st_admin_notice( $message = '', $priority = 'updated', $screen = '' ) {

    if ( $priority == false || $priority == '' ) {
        $priority = 'updated';
    }
    if ( $message <> '' ) {
        ob_start();
        woo_st_admin_notice_html( $message, $priority, $screen );
        $output = ob_get_contents();
        ob_end_clean();
        // Check if an existing notice is already in queue
        $existing_notice = get_transient( WOO_ST_PREFIX . '_notice' );
        if ( $existing_notice !== false ) {
            $existing_notice = base64_decode( $existing_notice );
            $output          = $existing_notice . $output;
        }
        set_transient( WOO_ST_PREFIX . '_notice', base64_encode( $output ), MINUTE_IN_SECONDS );
        add_action( 'admin_notices', 'woo_st_admin_notice_print' );
    }
}

// HTML template for admin notice
function woo_st_admin_notice_html( $message = '', $priority = 'updated', $screen = '' ) {

    // Display admin notice on specific screen
    if ( ! empty( $screen ) ) {

        global $pagenow;

        if ( is_array( $screen ) ) {
            if ( in_array( $pagenow, $screen ) == false ) {
                return;
            }
        } elseif ( $pagenow <> $screen ) {
                return;
        }
}

    echo '<div id="message" class="' . esc_attr( $priority ) . '">';
    echo '<p>';
    echo wp_kses_post( $message );
    echo '</p>';
    echo '</div>';
}

// Grabs the WordPress transient that holds the admin notice and prints it
function woo_st_admin_notice_print() {

    $output = get_transient( WOO_ST_PREFIX . '_notice' );
    if ( false !== $output ) {
        $output = base64_decode( $output );

        echo '<div class="woo-st-floating-notice success" style="display: block;">' . wp_kses_data( $output ) . '</div>';

        delete_transient( WOO_ST_PREFIX . '_notice' );

        // Clear the notice after 4 seconds.
        echo '<script type="text/javascript">
            setTimeout(function(){jQuery(".woo-st-floating-notice").fadeOut("fast", function() { 
                jQuery(this).remove();
            });
            },4000);
        </script>';

    }
}

/**
 * Add a settings link to the Plugins page.
 *
 * @param array  $links The existing links.
 * @param string $file The current Plugin file.
 *
 * @return array $links The modified links.
 */
function woo_st_add_settings_link( $links, $file ) {

    $this_plugin = plugin_basename( WOO_ST_RELPATH );
    if ( $file == $this_plugin ) {
        $docs_url      = 'https://visser.com.au/knowledge-base/';
        $docs_link     = sprintf( '<a href="%s" target="_blank">' . __( 'Docs', 'woocommerce-store-toolkit' ) . '</a>', esc_url( $docs_url ) );
        $settings_link = sprintf( '<a href="%s">' . __( 'Settings', 'woocommerce-store-toolkit' ) . '</a>', esc_url( add_query_arg( 'page', 'store-toolkit', 'admin.php' ) ) );
        array_unshift( $links, $docs_link );
        array_unshift( $links, $settings_link );
    }
    return $links;
}
add_filter( 'plugin_action_links', 'woo_st_add_settings_link', 10, 2 );

/**
 * Enqueue scripts and styles for the admin area.
 *
 * @param string $hook The current admin page.
 */
function woo_st_enqueue_scripts( $hook ) {

    // Load CSS and jQuery scripts for Store Toolkit screens.
    if ( strpos( $hook, 'store-toolkit' ) !== false ) {
        // Time Picker Addon.
        wp_enqueue_script( 'jquery' );
        wp_enqueue_script( 'jquery-ui' );
        wp_enqueue_script( 'jquery-ui-datepicker' );
        wp_enqueue_style( 'jquery-ui-datepicker', plugins_url( '/css/jquery-ui-datepicker.css', WOO_ST_RELPATH ) );
    }

    // Growth Tools.
    if ( strpos( $hook, 'toplevel_page_store-toolkit' ) !== false && (isset($_GET['tab']) && strpos( $_GET['tab'], 'growth-tools' ) !== false)) { // phpcs:ignore
        wp_enqueue_script( 'woo_st_growth_tools', plugins_url( '/js/growth-tools.js', WOO_ST_RELPATH ), array( 'jquery' ), WOO_ST_VERSION );
    }

    // Quick Enhancements.
    if ( strpos( $hook, 'toplevel_page_store-toolkit' ) !== false && (isset($_GET['tab']) && strpos( $_GET['tab'], 'quick-enhancements' ) !== false)) { // phpcs:ignore
        wp_enqueue_script( 'woo_st_quick_enhancements', plugins_url( '/js/quick-enhancements.js', WOO_ST_RELPATH ), array( 'jquery' ), WOO_ST_VERSION );
    }

    // Settings.
    $pages = array( 'toplevel_page_store-toolkit', 'edit-tags.php', 'user-edit.php', 'profile.php', 'index.php', 'post.php', 'store-toolkit_page_store-toolkit-help', 'store-toolkit_page_store-toolkit-about' );

        if ( in_array( $hook, $pages ) ) {
        wp_enqueue_style( 'woo_st_styles', plugins_url( '/css/toolkit.css', WOO_ST_RELPATH ) );
        wp_enqueue_script( 'woo_st_scripts', plugins_url( '/js/toolkit.js', WOO_ST_RELPATH ), array( 'jquery' ) );
    }
}
add_action( 'admin_enqueue_scripts', 'woo_st_enqueue_scripts' );

/**
 * Check whether the current User may permanently delete Products.
 *
 * This is the single source of truth for the permanent delete capability. The row action, the
 * bulk action menu item and both request handlers all go through it, so the gate the UI
 * applies and the gate the request handlers apply can never drift apart.
 *
 * @since 2.4.6
 *
 * @return bool True if the current User may permanently delete Products, false otherwise.
 */
function woo_st_user_can_permanently_delete_products() {

    /**
     * Filter the capability required to permanently delete Products.
     *
     * Loosening this capability does not hand out blanket delete rights: every Product named
     * in the request is still checked individually with current_user_can( 'delete_post', $id ).
     *
     * @since 2.4.6 The filter itself predates this release; as of 2.4.6 it also gates both
     *              request handlers, not just the admin UI.
     *
     * @param string $capability The required capability. Default 'manage_woocommerce'.
     */
    $capability = apply_filters( 'woo_st_permanent_delete_capability', 'manage_woocommerce' );

    return current_user_can( $capability );
}

/**
 * Stop the current request with a permission error.
 *
 * Answers 403 explicitly: a bare wp_die() would answer 500, and the status is what tells a
 * permission failure apart from a server error.
 *
 * @since 2.4.6
 *
 * @return void
 */
function woo_st_permanent_delete_denied() {

    wp_die(
        esc_html__( 'Sorry, you are not allowed to permanently delete products.', 'woocommerce-store-toolkit' ),
        esc_html__( 'Permission denied', 'woocommerce-store-toolkit' ),
        array( 'response' => 403 )
    );
}

/**
 * Add a permanent delete link to the Product CPT screen.
 *
 * @param array  $actions The existing row actions.
 * @param object $post The current post object.
 *
 * @return array $actions The modified row actions.
 */
function woo_st_permanent_delete_link( $actions, $post ) {

    // Check that the User can permanently delete Products.
    if ( ! woo_st_user_can_permanently_delete_products() ) {
        return $actions;
    }

    // Limit to the Product CPT screen
    if ( $post->post_type != 'product' ) {
        return $actions;
    }

    // Do not show for the Trash screen
    $post_status = ( isset( $_REQUEST['post_status'] ) ? sanitize_text_field( $_REQUEST['post_status'] ) : false );
    if ( ! empty( $post_status ) ) {
        if ( $post_status == 'trash' ) {
            return $actions;
        }
    }

    // Check Settings option
    $permanently_delete_products = woo_st_get_option( 'permanently_delete_products', 1 );
    if ( empty( $permanently_delete_products ) ) {
        return $actions;
    }

    $post_id = absint( $post->ID ? $post->ID : false );

    $url = admin_url( 'edit.php?post_type=product&ids=' . $post_id . '&action=permanent_delete_product' );

    $actions['permanent_delete'] = '<span class="delete"><a href="' . wp_nonce_url( $url, 'woo_st-permanent_delete_' . $post_id ) . '" title="' . esc_attr__( 'Permanently delete this product', 'woocommerce-store-toolkit' ) . '" rel="permalink">' . esc_html__( 'Delete Permanently', 'woocommerce-store-toolkit' ) . '</a></span>';

    return $actions;
}
add_filter( 'post_row_actions', 'woo_st_permanent_delete_link', 10, 2 );
add_filter( 'page_row_actions', 'woo_st_permanent_delete_link', 10, 2 );

/**
 * Handle the permanent delete row action on the Product CPT screen.
 *
 * @since 2.4.6 Gated on the permanent delete capability and on the per Product delete check.
 *
 * @return void
 */
function woo_st_permanent_delete_product_action() {

    // Check the capability before the nonce, so a denial is attributable to the missing
    // capability rather than to a nonce that the User was never able to obtain.
    if ( ! woo_st_user_can_permanently_delete_products() ) {
        woo_st_permanent_delete_denied();
    }

    if ( empty( $_REQUEST['ids'] ) || is_array( $_REQUEST['ids'] ) ) {
        wp_die( esc_html__( 'No product to permanently delete has been supplied!', 'woocommerce-store-toolkit' ) );
    }

    // Get the original page
    $id = absint( wp_unslash( $_REQUEST['ids'] ) );

    check_admin_referer( 'woo_st-permanent_delete_' . $id );

    // Only Products can be deleted through this action.
    if ( 'product' !== get_post_type( $id ) ) {
        wp_die(
            esc_html__( 'Permanently delete Product failed, could not find original product:', 'woocommerce-store-toolkit' ) . ' ' . absint( $id ),
            esc_html__( 'Product not found', 'woocommerce-store-toolkit' ),
            array( 'response' => 404 )
        );
    }

    // Check that the User may delete this particular Product.
    if ( ! current_user_can( 'delete_post', $id ) ) {
        woo_st_permanent_delete_denied();
    }

    // Delete the Post. Report what actually happened: the delete can still be short circuited
    // by a third party through the pre_delete_post filter.
    $deleted = wp_delete_post( $id, true ) ? 1 : 0;

    $post_type = 'product';
    $url       = add_query_arg(
        array(
            'post_type'      => $post_type,
            'action'         => null,
            '_wpnonce'       => null,
            'ids'            => $id,
            'deleted'        => $deleted,
            // Report the Product that was not deleted, so a short circuited delete is not
            // silently indistinguishable from a request that did nothing. The name is prefixed
            // because core's own bulk edit redirects to this very screen with a generic
            // "skipped".
            'woo_st_skipped' => ( $deleted ? null : 1 ),
        ),
        'edit.php'
    );
    wp_redirect( $url );
    exit();
}
add_action( 'admin_action_permanent_delete_product', 'woo_st_permanent_delete_product_action' );

function woo_st_permanent_delete_product_bulk_admin_footer() {

    global $post_type;

    // Check that the User can permanently delete Products.
    if ( ! woo_st_user_can_permanently_delete_products() ) {
        return;
    }

    $post_status = ( isset( $_REQUEST['post_status'] ) ? sanitize_text_field( $_REQUEST['post_status'] ) : false );
    if (
        $post_type == 'product' &&
        ( $post_status <> 'trash' )
    ) {

        // Check Settings option
        $permanently_delete_products = woo_st_get_option( 'permanently_delete_products', 1 );
        if ( empty( $permanently_delete_products ) ) {
            return;
        }

?>
<script type="text/javascript">
    jQuery(document).ready(function() {
        // Add Delete Permanently to bulk actions menu on the Products screen
        jQuery('<option>').val('permanent_delete').text('<?php echo esc_js( __( 'Delete Permanently', 'woocommerce-store-toolkit' ) ); ?>').appendTo("select[name='action']");
        jQuery('<option>').val('permanent_delete').text('<?php echo esc_js( __( 'Delete Permanently', 'woocommerce-store-toolkit' ) ); ?>').appendTo("select[name='action2']");
    });
</script>
<?php
    }
}
add_action( 'admin_footer-edit.php', 'woo_st_permanent_delete_product_bulk_admin_footer' );

function woo_st_permanent_delete_product_bulk_action() {

    global $typenow;

    // load-edit.php fires for every post type's list table. The handler only ever deletes
    // Products and only ever redirects back to the Products screen, so leave every other
    // list table's bulk actions to whoever owns them.
    if ( 'product' !== $typenow ) {
        return;
    }

    $wp_list_table = _get_list_table( 'WP_Posts_List_Table' );
    $action        = $wp_list_table->current_action();

    switch ( $action ) {

        case 'permanent_delete':
            // Check the capability before the nonce: "bulk-posts" is the generic list table
            // nonce that every User who can reach edit.php already holds, so it authenticates
            // the request but it does not authorise it.
            if ( ! woo_st_user_can_permanently_delete_products() ) {
                woo_st_permanent_delete_denied();
            }

            check_admin_referer( 'bulk-posts' );

            if ( empty( $_REQUEST['post'] ) ) {
                wp_die( esc_html__( 'No products to permanently delete have been supplied!', 'woocommerce-store-toolkit' ) );
            }

            $post_ids = array_map( 'absint', (array) wp_unslash( $_REQUEST['post'] ) );

            $deleted_ids = array();
            foreach ( $post_ids as $post_id ) {
                // Skip anything that is not a Product, and any Product this User is not
                // allowed to delete. The request can name any ID, so each one is checked.
                if ( 'product' !== get_post_type( $post_id ) || ! current_user_can( 'delete_post', $post_id ) ) {
                    continue;
                }

                // Report what actually happened: the delete can still be short circuited by a
                // third party through the pre_delete_post filter.
                if ( wp_delete_post( $post_id, true ) ) {
                    $deleted_ids[] = $post_id;
                }
            }

            // Everything submitted that did not end up deleted was left alone, whichever of the
            // three reasons applied.
            $skipped = count( $post_ids ) - count( $deleted_ids );

            $post_type = 'product';
            $url       = add_query_arg(
                array(
                    'post_type'      => $post_type,
                    'action'         => null,
                    '_wpnonce'       => null,
                    'deleted'        => count( $deleted_ids ),
                    'ids'            => ( empty( $deleted_ids ) ? null : join( ',', $deleted_ids ) ),
                    // Carry the number of submitted IDs that were left alone, so the screen can
                    // say so. Without it a request where everything was skipped reports
                    // deleted=0 and shows no message at all. The name is prefixed because core's
                    // own bulk edit redirects to this very screen with a generic "skipped".
                    'woo_st_skipped' => ( $skipped > 0 ? $skipped : null ),
                ),
                'edit.php'
            );
            wp_redirect( $url );
            exit();
            break;

        default:
            return;
            break;

    }
}
add_action( 'load-edit.php', 'woo_st_permanent_delete_product_bulk_action' );

/**
 * Tell the User when a permanent delete request left some of the submitted Posts alone.
 *
 * Both handlers skip anything that is not a Product and any Product the current User may not
 * delete, and a delete can still be short circuited through the pre_delete_post filter.
 * Without this notice a request where everything was skipped reports deleted=0 and is
 * indistinguishable from a request that was never made.
 *
 * @since 2.4.6
 *
 * @return void
 */
function woo_st_permanent_delete_skipped_notice() {

    // Only the Products list table, which is the one screen either handler redirects to. The
    // $typenow global is not specific enough here: it is set from the request on every admin
    // screen, so any ?post_type=product URL would qualify.
    $screen = get_current_screen();
    if ( ! $screen || 'edit-product' !== $screen->id ) {
        return;
    }

    // The message is only meaningful to someone who could have made the request.
    if ( ! woo_st_user_can_permanently_delete_products() ) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only notice rendered from this plugin's own redirect; nothing is changed here.
    $skipped = ( isset( $_GET['woo_st_skipped'] ) ? absint( wp_unslash( $_GET['woo_st_skipped'] ) ) : 0 );

    if ( empty( $skipped ) ) {
        return;
    }

    $message = sprintf(
        /* translators: %s: number of submitted items that were not permanently deleted. */
        _n(
            '%s item was not permanently deleted: it is not a product, you are not allowed to delete it, or the deletion was blocked.',
            '%s items were not permanently deleted: they are not products, you are not allowed to delete them, or the deletions were blocked.',
            $skipped,
            'woocommerce-store-toolkit'
        ),
        number_format_i18n( $skipped )
    );

    printf(
        '<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
        esc_html( $message )
    );
}
add_action( 'admin_notices', 'woo_st_permanent_delete_skipped_notice' );

/**
 * Warn the store owner when CRON nuke is on and the stored CRON secret key is too short.
 *
 * A plugin update does not run the activation hook, so a site that used a short key before 2.4.7 keeps it. The CRON
 * endpoint refuses every request with that key, so this notice tells the store owner that the scheduled job stopped.
 * The Settings tab shows its own warning, so this notice does not show there. The notice goes away when the store
 * owner saves the settings, because the save replaces the short key. The CRON job URL must then use the new key.
 *
 * @since 2.4.7
 *
 * @return void
 */
function woo_st_cron_short_secret_key_notice() {

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }

    if ( 1 !== (int) woo_st_get_option( 'enable_cron', 0 ) ) {
        return;
    }

    if ( woo_st_secret_key_is_strong( woo_st_get_option( 'secret_key', '' ) ) ) {
        return;
    }

    // Read only check of the current screen; nothing is changed here.
    $page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $tab  = ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( 'store-toolkit' === $page && 'settings' === $tab ) {
        return;
    }

    $settings_url = add_query_arg(
        array(
            'page' => 'store-toolkit',
            'tab'  => 'settings',
        ),
        admin_url( 'admin.php' )
    ) . '#cron-exports';

    printf(
        '<div id="woo-st-cron-short-key-notice" class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
        esc_html(
            sprintf(
                /* translators: %d: the minimum number of characters in the CRON secret key. */
                __( 'Store Toolkit: CRON nuke is on, but the CRON secret key is missing or has fewer than %d characters. Store Toolkit refuses every CRON request. Save the settings to generate a new key, then put the new key in the URL of your CRON job.', 'woocommerce-store-toolkit' ),
                WOO_ST_MIN_SECRET_KEY_LENGTH
            )
        ),
        esc_url( $settings_url ),
        esc_html__( 'Go to the Store Toolkit settings', 'woocommerce-store-toolkit' )
    );
}
add_action( 'admin_notices', 'woo_st_cron_short_secret_key_notice' );

/**
 * Let WordPress strip the permanent delete report from the URL once it has been shown.
 *
 * Core does this for its own "deleted", "updated" and friends, so without it a page refresh
 * would show the warning again.
 *
 * @since 2.4.6
 *
 * @param array $args The query arguments WordPress removes from the current URL.
 *
 * @return array The modified query arguments.
 */
function woo_st_permanent_delete_removable_query_args( $args ) {

    $args[] = 'woo_st_skipped';

    return $args;
}
add_filter( 'removable_query_args', 'woo_st_permanent_delete_removable_query_args' );

// HPOS Order Filters
function woo_st_custom_order_filters( $order_type, $which ) {

    if ( $which != 'top' ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    woo_st_shop_order_filters();
}
add_action( 'woocommerce_order_list_table_restrict_manage_orders', 'woo_st_custom_order_filters', 10, 2 );

function woo_st_restrict_manage_posts() {

    global $typenow;

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( in_array( $typenow, wc_get_order_types( 'order-meta-boxes' ) ) ) {
        woo_st_shop_order_filters();
    }
}
add_action( 'restrict_manage_posts', 'woo_st_restrict_manage_posts' );

function woo_st_shop_order_filters() {

    if ( apply_filters( 'woo_st_shop_order_billing_country_filter', true ) ) {
        woo_st_shop_order_billing_country_filter();
    }
    if ( apply_filters( 'woo_st_shop_order_shipping_country_filter', true ) ) {
        woo_st_shop_order_shipping_country_filter();
    }
    if ( apply_filters( 'woo_st_shop_order_payment_gateway_filter', true ) ) {
        woo_st_shop_order_payment_gateway_filter();
    }
}

function woo_st_shop_order_billing_country_filter() {

    $wc_countries = ( class_exists( 'WC_Countries' ) ? new WC_Countries() : false );
    $countries    = ( method_exists( $wc_countries, 'get_countries' ) ? $wc_countries->get_countries() : false );
    if ( empty( $countries ) ) {
        return;
    }

    $selected = ( isset( $_GET['_customer_billing_country'] ) ? sanitize_text_field( $_GET['_customer_billing_country'] ) : false );
?>
<select name="_customer_billing_country">
    <option value=""><?php _e( 'All billing countries', 'woocommerce-store-toolkit' ); ?></option>
<?php foreach ( $countries as $prefix => $country ) { ?>
    <option value="<?php echo esc_attr( $prefix ); ?>"<?php selected( $prefix, $selected ); ?>><?php echo esc_html( $country ); ?></option>
<?php } ?>
</select>
<?php
}

function woo_st_shop_order_shipping_country_filter() {

    $wc_countries = ( class_exists( 'WC_Countries' ) ? new WC_Countries() : false );
    $countries    = ( method_exists( $wc_countries, 'get_countries' ) ? $wc_countries->get_countries() : false );
    if ( empty( $countries ) ) {
        return;
    }

    $selected = ( isset( $_GET['_customer_shipping_country'] ) ? sanitize_text_field( $_GET['_customer_shipping_country'] ) : false );
?>
<select name="_customer_shipping_country">
    <option value=""><?php _e( 'All shipping countries', 'woocommerce-store-toolkit' ); ?></option>
<?php foreach ( $countries as $prefix => $country ) { ?>
    <option value="<?php echo esc_attr( $prefix ); ?>"<?php selected( $prefix, $selected ); ?>><?php echo esc_html( $country ); ?></option>
<?php } ?>
</select>
<?php
}

function woo_st_shop_order_payment_gateway_filter() {

    $payment_gateways = woo_st_get_payment_gateways();
    if ( empty( $payment_gateways ) ) {
        return;
    }

    $selected = ( isset( $_GET['_customer_payment_method'] ) ? sanitize_text_field( $_GET['_customer_payment_method'] ) : false );
?>
<select name="_customer_payment_method">
    <option value=""><?php _e( 'All payment methods', 'woocommerce-store-toolkit' ); ?></option>
<?php foreach ( $payment_gateways as $payment_gateway ) { ?>
<?php
$payment_gateway_label = woo_st_format_payment_gateway_label( $payment_gateway->id );
?>
    <option value="<?php echo esc_attr( $payment_gateway->id ); ?>"<?php selected( $payment_gateway->id, $selected ); ?>><?php echo esc_html( $payment_gateway_label ); ?></option>
<?php } ?>
</select>
<?php
}

function woo_st_request_query( $vars ) {

    global $typenow;

    if ( in_array( $typenow, wc_get_order_types( 'order-meta-boxes' ) ) ) {
        // Billing country
        if (
            isset( $_GET['_customer_billing_country'] ) &&
            $_GET['_customer_billing_country'] != ''
        ) {
            $vars['meta_query'] = array(
                array(
                    'key'     => '_billing_country',
                    'value'   => sanitize_text_field( $_GET['_customer_billing_country'] ),
                    'compare' => '=',
                ),
            );
        }

        // Shipping country
        if (
            isset( $_GET['_customer_shipping_country'] ) &&
            $_GET['_customer_shipping_country'] != ''
        ) {
            $vars['meta_query'] = array(
                array(
                    'key'     => '_shipping_country',
                    'value'   => sanitize_text_field( $_GET['_customer_shipping_country'] ),
                    'compare' => '=',
                ),
            );
        }

        // Payment method
        if (
            isset( $_GET['_customer_payment_method'] ) &&
            $_GET['_customer_payment_method'] != ''
        ) {
            $vars['meta_query'] = array(
                array(
                    'key'     => '_payment_method',
                    'value'   => sanitize_text_field( $_GET['_customer_payment_method'] ),
                    'compare' => '=',
                ),
            );
        }
    }

    return $vars;
}
add_filter( 'request', 'woo_st_request_query' );

// HPOS Order query args
function woo_st_order_list_table_query_args( $query_args ) {

    // Billing country
    if (
        isset( $_GET['_customer_billing_country'] ) &&
        $_GET['_customer_billing_country'] != ''
    ) {
        $query_args['field_query'] = array(
            array(
                'field'   => 'billing_country',
                'value'   => sanitize_text_field( $_GET['_customer_billing_country'] ),
                'compare' => '=',
            ),
        );
    }

    // Shipping country
    if (
        isset( $_GET['_customer_shipping_country'] ) &&
        $_GET['_customer_shipping_country'] != ''
    ) {
        $query_args['field_query'] = array(
            array(
                'field'   => 'shipping_country',
                'value'   => sanitize_text_field( $_GET['_customer_shipping_country'] ),
                'compare' => '=',
            ),
        );
    }

    // Payment method
    if (
        isset( $_GET['_customer_payment_method'] ) &&
        $_GET['_customer_payment_method'] != ''
    ) {
        $query_args['field_query'] = array(
            array(
                'field'   => 'payment_method',
                'value'   => sanitize_text_field( $_GET['_customer_payment_method'] ),
                'compare' => '=',
            ),
        );
    }

    return $query_args;
}
add_filter( 'woocommerce_shop_order_list_table_prepare_items_query_args', 'woo_st_order_list_table_query_args', 10, 1 );

function woo_st_get_custom_post_type_ids( $post_type = false ) {

    if ( empty( $post_type ) ) {
        return;
    }

    $posts_per_page = apply_filters( 'woo_st_get_custom_post_type_ids_posts_per_page', 10 );
    $args           = array(
        'post_type'      => $post_type,
        'post_status'    => 'any',
        'posts_per_page' => $posts_per_page,
        'fields'         => 'ids',
        'orderby'        => 'rand',
    );
    $post_ids       = new WP_Query( $args );
    if ( ! empty( $post_ids->posts ) ) {
        return $post_ids->posts;
    }
}

function woo_st_get_user_orders( $user_id = 0, $args = array(), $return = 'ids' ) {

    if ( empty( $user_id ) ) {
        return;
    }

    $defaults = array(
        'limit'       => -1,
        'customer_id' => $user_id,
        'return'      => 'ids',
    );

    $args        = wp_parse_args( $args, $defaults );
    $order_query = new WC_Order_Query( $args );
    $order_ids   = $order_query->get_orders();
    if ( 'found_posts' === $return ) {
        return count( $order_ids );
    }

    return ( ! empty( $order_ids ) ? $order_ids : false );
}

function woo_st_get_order_refunds( $order_id = 0, $args = array() ) {

    if ( empty( $order_id ) ) {
        return;
    }

    $post_type = 'shop_order_refund';
    $defaults  = array(
        'numberposts' => -1,
        'post_type'   => $post_type,
        'post_status' => ( function_exists( 'wc_get_order_statuses' ) ? array_keys( wc_get_order_statuses() ) : false ),
        'post_parent' => $order_id,
    );
    $args      = wp_parse_args( $args, $defaults );

    $refunds = get_posts( $args );
    if ( ! empty( $refunds ) ) {
        foreach ( $refunds as $key => $refund ) {
            $refunds[ $key ]->meta = get_post_custom( $refund->ID );
        }
    }
    return $refunds;
}

function woo_st_get_payment_gateways() {

    global $woocommerce;

    $output = false;

    // Test that payment gateways exist with WooCommerce 1.6 compatibility
    if ( version_compare( $woocommerce->version, '2.0.0', '<' ) ) {
        if ( $woocommerce->payment_gateways ) {
            $output = $woocommerce->payment_gateways->payment_gateways;
        }
    } elseif ( $woocommerce->payment_gateways() ) {
            $output = $woocommerce->payment_gateways()->payment_gateways();
    }
    // Add Other to list of payment gateways
    $output['other'] = (object) array(
        'id'           => 'other',
        'title'        => __( 'Other', 'woocommerce-store-toolkit' ),
        'method_title' => __( 'Other', 'woocommerce-store-toolkit' ),
    );
    return $output;
}

function woo_st_admin_footer_text( $footer_text = '' ) {

    if ( ! current_user_can( 'manage_options' ) ) {
        return $footer_text;
    }

    if ( apply_filters( 'woo_st_admin_footer_text', true ) ) {
        if ( ! empty( $footer_text ) ) {
            $footer_text .= ' | ';
        }
        $footer_text .= __( 'Stopwatch', 'woocommerce-store-toolkit' ) . ': ' . timer_stop( 0, 3 ) . ' ' . __( 'seconds', 'woocommerce-store-toolkit' );
    }

    return $footer_text;
}

// HTML active class for the currently selected tab on the Store Toolkit screen
function woo_st_admin_active_tab( $tab_name = null, $tab = null ) {

    if ( isset( $_GET['tab'] ) && ! $tab ) {
        $tab = sanitize_text_field( $_GET['tab'] );
    } else {
$tab = 'overview';
    }

    $output = '';
    if ( isset( $tab_name ) && $tab_name ) {
        if ( $tab_name == $tab ) {
            $output = ' nav-tab-active';
        }
    }
    return $output;
}

// HTML template for each tab on the Store Toolkit screen
function woo_st_tab_template( $tab = '' ) {

    if ( ! $tab ) {
        $tab = 'overview';
    }

    switch ( $tab ) {
        case 'overview':
            // Required data for Sales Snapshot widget.
            $sales_revenue_today      = wc_price( woo_st_get_total_sales( 'today' ) );
            $sales_revenue_yesterday  = wc_price( woo_st_get_total_sales( 'yesterday' ) );
            $sales_revenue_this_week  = wc_price( woo_st_get_total_sales( 'this_week' ) );
            $sales_revenue_last_week  = wc_price( woo_st_get_total_sales( 'last_week' ) );
            $sales_revenue_this_month = wc_price( woo_st_get_total_sales( 'this_month' ) );
            $sales_revenue_last_month = wc_price( woo_st_get_total_sales( 'last_month' ) );
            $sales_revenue_this_year  = wc_price( woo_st_get_total_sales( 'this_year' ) );
            $sales_revenue_last_year  = wc_price( woo_st_get_total_sales( 'last_year' ) );

            // Required data for Store Snapshot widget.
            $orders_processing = wc_orders_count( 'processing' );
            $orders_on_hold    = wc_orders_count( 'on-hold' );
            $orders_completed  = wc_orders_count( 'completed' );
            $orders_refunded   = wc_orders_count( 'refunded' );
            $customer_count    = woo_st_get_total_number_of_customers();
            $product_count     = woo_st_return_count( 'product' );
            $coupon_count      = woo_st_return_count( 'coupon' );
            $review_count      = woo_st_get_total_number_of_product_reviews();

            break;
        case 'nuke':
            // Check if a previous nuke failed mid-drop
            $in_progress = woo_st_get_option( 'in_progress', false );
            if ( ! empty( $in_progress ) ) {
                $message = sprintf(
                    __( 'It looks like a previous nuke failed to clear that dataset, this is common in large catalogues and is likely due to WordPress hitting a memory limit or server timeout. Don\'t stress, <a href="%1$s">retry %2$s nuke?</a>', 'woocommerce-store-toolkit' ),
                    esc_url(
                        add_query_arg(
                            array(
                                'action'  => 'nuke',
                                'dataset' => $in_progress,
                            )
                        )
                    ),
                    ucfirst( $in_progress )
                );
                woo_st_admin_notice_html( $message, 'error' );
                delete_option( WOO_ST_PREFIX . '_in_progress' );
            }

            $products = woo_st_return_count( 'product' );
            if ( ! empty( $products ) ) {
                $product_statuses = woo_st_get_product_statuses();
            }
            $images     = woo_st_return_count( 'product_image' );
            $tags       = woo_st_return_count( 'product_tag' );
            $categories = woo_st_return_count( 'product_category' );
            if ( ! empty( $categories ) ) {
                $term_taxonomy   = 'product_cat';
                $args            = array(
                    'hide_empty' => 0,
                );
                $categories_data = get_terms( $term_taxonomy, $args );
            }
            $orders = woo_st_return_count( 'order' );
            if ( ! empty( $orders ) ) {
                $order_statuses   = woo_st_get_order_statuses();
                $orders_date      = false;
                $date_format      = 'd/m/Y';
                $orders_date_from = woo_st_get_order_first_date( $date_format );
                $orders_date_to   = date( $date_format );
            }
            $tax_rates            = woo_st_return_count( 'tax_rate' );
            $download_permissions = woo_st_return_count( 'download_permission' );
            $coupons              = woo_st_return_count( 'coupon' );
            $shipping_classes     = woo_st_return_count( 'shipping_class' );
            $woocommerce_logs     = woo_st_return_count( 'woocommerce_log' );
            $attributes           = woo_st_return_count( 'attribute' );

            $brands              = woo_st_return_count( 'product_brand' );
            $vendors             = woo_st_return_count( 'product_vendor' );
            $store_exports_csv   = woo_st_return_count( 'store_export_csv' );
            $store_exports_tsv   = woo_st_return_count( 'store_export_tsv' );
            $store_exports_xls   = woo_st_return_count( 'store_export_xls' );
            $store_exports_xlsx  = woo_st_return_count( 'store_export_xlsx' );
            $store_exports_xml   = woo_st_return_count( 'store_export_xml' );
            $store_exports_rss   = woo_st_return_count( 'store_export_rss' );
            $credit_cards        = woo_st_return_count( 'credit_card' );
            $google_product_feed = woo_st_return_count( 'google_product_feed' );

            $posts           = woo_st_return_count( 'post' );
            $post_categories = woo_st_return_count( 'post_category' );
            $post_tags       = woo_st_return_count( 'post_tag' );
            $links           = woo_st_return_count( 'link' );
            $comments        = woo_st_return_count( 'comment' );
            $media_images    = woo_st_return_count( 'media_image' );

            $show_table = false;
            if ( $products || $images || $tags || $categories || $orders || $store_exports_csv || $credit_cards || $attributes ) {
                $show_table = true;
            }
            break;

        case 'post_types':
            $args        = array();
            $output      = 'objects';
            $post_types  = get_post_types( $args, $output );
            $post_counts = array();
            $post_ids    = array();
            if ( ! empty( $post_types ) ) {
                foreach ( $post_types as $key => $post_type ) {
                    $count_posts         = wp_count_posts( $key );
                    $post_counts[ $key ] = array_sum( (array) $count_posts );
                    $post_ids[ $key ]    = woo_st_get_custom_post_type_ids( $key );
                }
            }
            break;

        case 'quick-enhancements':
            $autocomplete_order                    = get_option( WOO_ST_PREFIX . '_autocomplete_order', 0 );
            $unlock_related_orders                 = get_option( WOO_ST_PREFIX . '_unlock_related_orders', 0 );
            $show_used_coupons                     = get_option( WOO_ST_PREFIX . '_show_used_coupons', 0 );
            $change_add_to_cart                    = get_option( WOO_ST_PREFIX . '_change_add_to_cart', 0 );
            $change_add_to_cart_text               = get_option( WOO_ST_PREFIX . '_change_add_to_cart_0', '' );
            $add_empty_cart_button                 = get_option( WOO_ST_PREFIX . '_add_empty_cart_button', 0 );
            $adjust_number_products_on_archive     = get_option( WOO_ST_PREFIX . '_adjust_number_products_on_archive', 0 );
            $default_wc_number_products_on_archive = wc_get_default_products_per_row() * wc_get_default_product_rows_per_page();
            $number_products_on_archive            = get_option( WOO_ST_PREFIX . '_adjust_number_products_on_archive_0', $default_wc_number_products_on_archive );
            $delete_images_on_product_delete       = get_option( WOO_ST_PREFIX . '_delete_images_on_product_delete', 0 );
            $place_order_button                    = get_option( WOO_ST_PREFIX . '_place_order_button', 0 );
            $place_order_button_text               = get_option( WOO_ST_PREFIX . '_place_order_button_0', '' );
            $enable_unit_pricing                   = get_option( WOO_ST_PREFIX . '_enable_unit_pricing', 0 );
            break;

        case 'settings':
            $troubleshooting_url = 'https://visser.com.au/kb-categories/store-toolkit/';

            $permanently_delete_products = woo_st_get_option( 'permanently_delete_products', 1 );

            $enable_cron = woo_st_get_option( 'enable_cron', 0 );
            $secret_key  = woo_st_get_option( 'secret_key', '' );
            break;

    }

    // Security: Complete Secure Implementation for LFI prevention
    // Reference: https://github.com/Rymera-Web-Co/woocommerce-store-toolkit/issues/63
    if ( $tab ) {
        // Whitelist of allowed tabs
        $allowed_tabs = array(
            'overview',
            'nuke',
            'post_types',
            'quick-enhancements',
            'settings',
            'tools',
            'growth-tools',
        );

        // Validate tab is in whitelist
        if ( ! in_array( $tab, $allowed_tabs, true ) ) {
            $tab = 'overview'; // Default to safe value
        }

        // Construct safe file path
        $file_path = WOO_ST_PATH . 'templates/admin/tabs-' . $tab . '.php';

        // Verify file exists in the intended directory
        if ( file_exists( $file_path ) && strpos( realpath( $file_path ), realpath( WOO_ST_PATH . 'templates/admin/' ) ) === 0 ) {
            include_once $file_path;
        } else {
            // Error handling
            $message = sprintf( __( 'We couldn\'t load the export template file <code>%1$s</code> within <code>%2$s</code>, this file should be present.', 'woocommerce-store-toolkit' ), 'tabs-' . esc_attr( $tab ) . '.php', WOO_ST_PATH . 'templates/admin/...' );
            woo_st_admin_notice_html( $message, 'error' );
            ob_start();
            ?>
<p><?php _e( 'You can see this error for one of a few common reasons', 'woocommerce-store-toolkit' ); ?>:</p>
<ul class="ul-disc">
    <li><?php _e( 'WordPress was unable to create this file when the Plugin was installed or updated', 'woocommerce-store-toolkit' ); ?></li>
    <li><?php _e( 'The Plugin files have been recently changed and there has been a file conflict', 'woocommerce-store-toolkit' ); ?></li>
    <li><?php _e( 'The Plugin file has been locked and cannot be opened by WordPress', 'woocommerce-store-toolkit' ); ?></li>
</ul>
<p><?php _e( 'Jump onto our website and download a fresh copy of this Plugin as it might be enough to fix this issue. If this persists get in touch with us.', 'woocommerce-store-toolkit' ); ?></p>
<?php
            ob_end_flush();
        }
    }
}

function woo_st_admin_order_column_headers( $columns ) {

    // Check if another Plugin has registered this column
    if ( ! isset( $columns['user'] ) ) {
        $pos     = array_search( 'order_total', array_keys( $columns ) );
        $columns = array_merge(
            array_slice( $columns, 0, $pos ),
            array( 'user' => __( 'User ID', 'woocommerce-store-toolkit' ) ),
            array_slice( $columns, $pos )
        );
    }
    return $columns;
}

function woo_st_admin_order_column_content( $column, $post_or_order_object ) {

    if ( $column == 'user' ) {

        $order   = ( $post_or_order_object instanceof WC_Order ) ? $post_or_order_object : wc_get_order( $post_or_order_object );
        $user_id = $order->get_user_id();
        if ( ! empty( $user_id ) ) {
            $url = get_edit_user_link( $user_id );
            echo '<a href="' . esc_url( $url ) . '">';
            echo esc_html( sprintf( '#%d', $user_id ) );
            echo '</a>';
        } else {
            echo '-';
        }

        // Allow Plugin/Theme authors to add their own content within this column
        do_action( 'woo_st_admin_order_user_column_content', $order );

    }
}

function woo_st_add_user_column( $columns ) {

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return $columns;
    }

    $last_column = array_slice( $columns, -1, 1, true );
    array_pop( $columns );
    $columns['woocommerce_orders'] = __( 'Orders', 'woocommerce-store-toolkit' );
    $columns                      += $last_column;
    return $columns;
}

function woo_st_user_column_values( $value, $column_name, $user_id ) {

    if ( $column_name <> 'woocommerce_orders' ) {
        return $value;
    }

    $value  = '0';
    $args   = array(
        'fields' => 'ids',
    );
    $orders = woo_st_get_user_orders( $user_id, $args );
    if ( ! empty( $orders ) ) {
        $value = count( $orders );
    }

    return $value;
}

function woo_st_extend_woocommerce_system_status_report() {

    global $_wp_additional_image_sizes;

    $image_sizes = get_intermediate_image_sizes();
    ob_start();
    ?>
<table class="wc_status_table widefat" cellspacing="0">
    <thead>
        <tr>
            <th colspan="2" data-export-label="Templates"><?php _e( 'Image Sizes', 'woocommerce-store-toolkit' ); ?><?php echo wc_help_tip( __( 'This section shows all available WordPress Image Sizes.', 'woocommerce-exporter' ) ); ?></th>
        </tr>
    </thead>
    <tbody>
<?php if ( ! empty( $image_sizes ) ) { ?>
    <?php foreach ( $image_sizes as $image_size ) { ?>
        <tr>
            <td><?php echo esc_html( $image_size ); ?></td>
            <td>
        <?php if ( isset( $_wp_additional_image_sizes[ $image_size ] ) ) { ?>
                <?php echo esc_html( print_r( $_wp_additional_image_sizes[ $image_size ], true ) ); ?>
        <?php } else { ?>
<?php
    // Check for default WordPress Image Sizes
    $size_info = array();
    switch ( $image_size ) {

        case 'thumbnail':
            $size_info = array(
                'width'  => get_option( 'thumbnail_size_w' ),
                'height' => get_option( 'thumbnail_size_h' ),
                'crop'   => get_option( 'thumbnail_crop' ),
            );
            break;

        case 'medium':
            $size_info = array(
                'width'  => get_option( 'medium_size_w' ),
                'height' => get_option( 'medium_size_h' ),
            );
            break;

        case 'medium_large':
            $size_info = array(
                'width'  => get_option( 'medium_large_size_w' ),
                'height' => get_option( 'medium_large_size_h' ),
            );

        case 'large':
            $size_info = array(
                'width'  => get_option( 'large_size_w' ),
                'height' => get_option( 'large_size_h' ),
            );
            break;

    }
?>
                <?php echo esc_html( ! empty( $size_info ) ? print_r( $size_info, true ) : '-' ); ?>
        <?php } ?>
            </td>
        </tr>
    <?php } ?>
<?php } else { ?>
        <tr>
            <td colspan="2"><?php _e( 'No Image Sizes were available.', 'woocommerce-store-toolkit' ); ?></td>
        </tr>
<?php } ?>
    </tbody>
</table>
<?php
    ob_end_flush();
}
add_action( 'woocommerce_system_status_report', 'woo_st_extend_woocommerce_system_status_report' );
