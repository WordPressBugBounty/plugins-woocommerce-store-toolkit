<ul class="subsubsub">
	<li><a href="#general-settings"><?php _e( 'General Settings', 'woocommerce-store-toolkit' ); ?></a> |</li>
	<li><a href="#cron-nuke"><?php _e( 'CRON Nuke', 'woocommerce-store-toolkit' ); ?></a></li>
</ul>
<!-- .subsubsub -->
<br class="clear" />

<form method="post">
	<table class="form-table">
		<tbody>

			<tr id="general-settings">
				<td colspan="2" style="padding:0;">
					<h3><div class="dashicons dashicons-admin-settings"></div>&nbsp;<?php _e( 'General Settings', 'woocommerce-store-toolkit' ); ?></h3>
					<p class="description"><?php _e( 'Manage options across Store Toolkit from this screen.', 'woocommerce-store-toolkit' ); ?></p>
				</td>
			</tr>
			<tr>
				<th>
					<label for="permanently_delete_products"><?php _e( 'Products bulk action: Delete Permanently', 'woocommerce-store-importer' ); ?></label>
				</th>
				<td>
					<select id="permanently_delete_products" name="permanently_delete_products">
						<option value="1"<?php selected( $permanently_delete_products, 1 ); ?>><?php _e( 'Show Delete Permanently button and menu item', 'woocommerce-store-importer' ); ?></option>
						<option value="0"<?php selected( $permanently_delete_products, 0 ); ?>><?php _e( 'Hide Delete Permanently button and menu item', 'woocommerce-store-importer' ); ?></option>
					</select>
					<p class="description"><?php _e( 'Store Toolkit adds a Delete Permanently button and Bulk actions menu item to the Products screen. By default this option is turned on.', 'woocommerce-store-toolkit' ); ?></p>
				</td>
			</tr>

			<tr id="cron-exports">
				<td colspan="2" style="padding:0;">
					<hr />
					<h3><div class="dashicons dashicons-clock"></div>&nbsp;<?php _e( 'CRON Nuke', 'woocommerce-store-toolkit' ); ?></h3>
<?php if( $enable_cron == 1 ) { ?>
					<p style="font-size:0.8em;"><div class="dashicons dashicons-yes"></div>&nbsp;<strong><?php _e( 'CRON Nuke is enabled', 'woocommerce-store-toolkit' ); ?></strong></p>
<?php if ( ! woo_st_secret_key_is_strong( $secret_key ) ) { ?>
                    <?php /* translators: %d: the minimum number of characters in the CRON secret key. */ ?>
                    <p id="woo-st-cron-no-key" class="description" style="color:#b32d2e;"><strong><?php echo esc_html( sprintf( __( 'The CRON secret key is missing or has fewer than %d characters, so Store Toolkit refuses every CRON request. Save the settings to generate a new key, then put the new key in the URL of your CRON job.', 'woocommerce-store-toolkit' ), WOO_ST_MIN_SECRET_KEY_LENGTH ) ); ?></strong></p>
<?php } ?>
<?php } ?>
					<p class="description"><?php printf( __( 'Store Toolkit supports nuking via a command line request, to do this you need to prepare a specific URL and pass it the following required inline parameters. For sample CRON requests and supported arguments consult our <a href="%s" target="_blank">online documentation</a>.', 'woocommerce-store-toolkit' ), $troubleshooting_url ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="enable_cron"><?php _e( 'Enable CRON', 'woocommerce-store-toolkit' ); ?></label></th>
				<td>
					<select id="enable_cron" name="enable_cron">
						<option value="1"<?php selected( $enable_cron, 1 ); ?>><?php _e( 'Yes', 'woocommerce-store-toolkit' ); ?></option>
						<option value="0"<?php selected( $enable_cron, 0 ); ?>><?php _e( 'No', 'woocommerce-store-toolkit' ); ?></option>
					</select>
					<p class="description"><?php _e( 'Enabling CRON allows developers to schedule automated nukes and connect with Store Toolkit remotely.', 'woocommerce-store-toolkit' ); ?></p>
				</td>
			</tr>
			<tr>
				<th>
					<label for="secret_key"><?php _e( 'CRON secret key', 'woocommerce-store-toolkit' ); ?></label>
				</th>
				<td>
					<input name="secret_key" type="text" id="secret_key" value="<?php echo esc_attr( $secret_key ); ?>" class="large-text code" />
                    <p class="description"><?php /* translators: %d: the minimum number of characters in the CRON secret key. */ echo esc_html( sprintf( __( 'This secret key limits access to authorised developers who provide a matching key when working with Store Toolkit. The key must have at least %d characters: if you clear it or enter a shorter key, a new key is generated when you save.', 'woocommerce-store-toolkit' ), WOO_ST_MIN_SECRET_KEY_LENGTH ) ); ?></p>
				</td>
			</tr>

		</tbody>
	</table>
	<!-- .form-table -->
	<p class="submit">
		<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php _e( 'Save Changes', 'woocommerce-store-toolkit' ); ?>" />
	</p>
	<input type="hidden" name="action" value="save-settings" />
	<?php wp_nonce_field( 'woo_st_save_settings' ); ?>
</form>