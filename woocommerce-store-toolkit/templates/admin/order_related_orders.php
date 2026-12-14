<?php
use Automattic\WooCommerce\Utilities\OrderUtil;

if ( ! empty( $orders ) ) {
    /*
     * Which editor an Order opens in depends on where the store keeps its Orders, so the storage
     * mode is read once here rather than per Order.
     *
     * WooCommerce's own OrderUtil::get_order_admin_edit_url() would answer the same question, but
     * it loads the whole Order to do it — under High-Performance Order Storage it calls
     * wc_get_order() on every call just to read the Order's type. This list is unbounded by
     * default, and HPOS Order caching is off unless a store opts in, so on a shopper with a few
     * hundred Orders that is a few hundred Order reads added to one admin page load. Measured on a
     * dev store: 25 related Orders cost 78 queries through the helper against 1 this way.
     *
     * It also cannot return an empty string the way the helper can for an Order type that has no
     * admin screen, which would render href="" and quietly reopen the Order already on screen —
     * the very fault this template is being fixed for.
     *
     * templates/admin/user_orders.php builds its Order links the same way.
     */
    $hpos_enabled = OrderUtil::custom_orders_table_usage_is_enabled();

    echo '<ul>';
    foreach ( $orders as $related_order_id ) {
        $related_order_id = absint( $related_order_id );
        $edit_url         = $hpos_enabled
            ? admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $related_order_id )
            : admin_url( 'post.php?post=' . $related_order_id . '&action=edit' );

        echo '<li>';
        echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html( sprintf( '#%s', $related_order_id ) ) . '</a>';
        echo '</li>';
    }
    echo '</ul>';
    echo '<hr/>';
    echo '<p class="description">';
    echo '<strong>*</strong> ';
    // translators: %s is the matching criteria.
    echo wp_kses_post( sprintf( __( 'Orders matched by <code>%s</code>', 'woocommerce-store-toolkit' ), $matching ) );
    echo '</p>';
} else {
    esc_html_e( 'No other Orders were found.', 'woocommerce-store-toolkit' );
}
