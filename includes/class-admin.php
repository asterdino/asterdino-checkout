<?php
/**
 * Admin-only pieces: custom settings controls, their sanitizing, and the
 * "switch checkout page to the shortcode" action.
 *
 * @package NeatCheckout
 */

namespace NeatCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller.
 */
final class Admin {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'woocommerce_admin_field_neatco_field_rules', array( __CLASS__, 'field_rules' ) );
		add_action( 'woocommerce_admin_field_neatco_custom_fields', array( __CLASS__, 'custom_fields' ) );
		add_action( 'woocommerce_admin_field_neatco_icon_picker', array( __CLASS__, 'icon_picker' ) );

		add_filter( 'woocommerce_admin_settings_sanitize_option_neatco_field_rules', array( __CLASS__, 'sanitize_rules' ), 10, 3 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_neatco_custom_fields', array( __CLASS__, 'sanitize_custom' ), 10, 3 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_neatco_icon_style', array( __CLASS__, 'sanitize_icon' ), 10, 3 );

		add_action( 'admin_post_neatco_use_shortcode', array( __CLASS__, 'use_shortcode' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Whether the current screen is our settings tab.
	 */
	private static function on_tab(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
		return isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === $_GET['page'] && 'neat_checkout' === $_GET['tab'];
		// phpcs:enable
	}

	/**
	 * Admin script and style for the Fields section.
	 */
	public static function assets(): void {
		if ( ! self::on_tab() ) {
			return;
		}
		wp_enqueue_script( 'neatco-admin', NEATCO_URL . 'assets/js/admin.js', array(), Checkout::asset_version( 'assets/js/admin.js' ), true );
		wp_register_style( 'neatco-admin', false, array(), NEATCO_VERSION );
		wp_enqueue_style( 'neatco-admin' );
		wp_add_inline_style(
			'neatco-admin',
			'.neatco-table{max-width:980px}.neatco-table td,.neatco-table th{vertical-align:top;padding:8px}.neatco-table input[type=text],.neatco-table select,.neatco-table textarea{width:100%}.neatco-table textarea{min-height:60px}.neatco-icons{display:flex;flex-wrap:wrap;gap:8px}.neatco-icons label{display:flex;flex-direction:column;align-items:center;gap:4px;padding:10px 14px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;cursor:pointer}.neatco-icons input{margin:0}.neatco-icons label:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1}'
		);
	}

	/**
	 * Table of standard field rules.
	 *
	 * @param array $value Field config.
	 */
	public static function field_rules( $value ): void {
		$rules = Field_Editor::rules();
		$modes = array(
			'default'  => __( 'WooCommerce default', 'neat-checkout' ),
			'optional' => __( 'Show, optional', 'neat-checkout' ),
			'required' => __( 'Show, required', 'neat-checkout' ),
			'hidden'   => __( 'Hide', 'neat-checkout' ),
		);
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e( 'Address fields', 'neat-checkout' ); ?></th>
			<td class="forminp">
				<table class="widefat striped neatco-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Field', 'neat-checkout' ); ?></th>
							<th><?php esc_html_e( 'Visibility', 'neat-checkout' ); ?></th>
							<th><?php esc_html_e( 'Custom label (optional)', 'neat-checkout' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( Field_Editor::core_labels() as $name => $label ) : ?>
							<?php $rule = $rules[ $name ] ?? array(); ?>
							<tr>
								<td><strong><?php echo esc_html( $label ); ?></strong></td>
								<td>
									<select name="<?php echo esc_attr( $value['id'] . '[' . $name . '][mode]' ); ?>">
										<?php foreach ( $modes as $mode => $mode_label ) : ?>
											<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $rule['mode'] ?? 'default', $mode ); ?>><?php echo esc_html( $mode_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<td><input type="text" name="<?php echo esc_attr( $value['id'] . '[' . $name . '][label]' ); ?>" value="<?php echo esc_attr( $rule['label'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $label ); ?>"></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<input type="hidden" name="<?php echo esc_attr( $value['id'] . '[__present]' ); ?>" value="1">
				<p class="description"><?php esc_html_e( 'Some payment methods (for example card payments) need the first and last name; hide them only if you are sure.', 'neat-checkout' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Custom fields repeater.
	 *
	 * @param array $value Field config.
	 */
	public static function custom_fields( $value ): void {
		$name     = $value['id'];
		$fields   = Field_Editor::custom();
		$types    = array(
			'text'     => __( 'Text', 'neat-checkout' ),
			'textarea' => __( 'Text area', 'neat-checkout' ),
			'select'   => __( 'Dropdown', 'neat-checkout' ),
			'checkbox' => __( 'Checkbox', 'neat-checkout' ),
			'notice'   => __( 'Notice (text only)', 'neat-checkout' ),
		);
		$sections = array(
			'contact'    => __( 'Contact', 'neat-checkout' ),
			'delivery'   => __( 'Delivery address', 'neat-checkout' ),
			'additional' => __( 'Additional information', 'neat-checkout' ),
			'payment'    => __( 'Above payment', 'neat-checkout' ),
		);

		$row = static function ( string $index, array $field ) use ( $name, $types, $sections ): void {
			$base = $name . '[rows][' . $index . ']';
			$text = 'select' === ( $field['type'] ?? '' ) ? implode( "\n", (array) ( $field['options'] ?? array() ) ) : (string) ( $field['content'] ?? '' );
			?>
			<tr class="neatco-row">
				<td>
					<input type="hidden" name="<?php echo esc_attr( $base . '[id]' ); ?>" value="<?php echo esc_attr( $field['id'] ?? '' ); ?>">
					<select name="<?php echo esc_attr( $base . '[type]' ); ?>">
						<?php foreach ( $types as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $field['type'] ?? 'text', $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td><input type="text" name="<?php echo esc_attr( $base . '[label]' ); ?>" value="<?php echo esc_attr( $field['label'] ?? '' ); ?>"></td>
				<td>
					<select name="<?php echo esc_attr( $base . '[section]' ); ?>">
						<?php foreach ( $sections as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $field['section'] ?? 'additional', $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td><textarea name="<?php echo esc_attr( $base . '[text]' ); ?>" rows="2"><?php echo esc_textarea( $text ); ?></textarea></td>
				<td style="text-align:center"><input type="checkbox" name="<?php echo esc_attr( $base . '[required]' ); ?>" value="1" <?php checked( ! empty( $field['required'] ) ); ?>></td>
				<td><button type="button" class="button-link button-link-delete neatco-remove"><?php esc_html_e( 'Remove', 'neat-checkout' ); ?></button></td>
			</tr>
			<?php
		};
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e( 'Fields', 'neat-checkout' ); ?></th>
			<td class="forminp">
				<table class="widefat striped neatco-table neatco-repeater">
					<thead>
						<tr>
							<th style="width:15%"><?php esc_html_e( 'Type', 'neat-checkout' ); ?></th>
							<th style="width:22%"><?php esc_html_e( 'Label / title', 'neat-checkout' ); ?></th>
							<th style="width:18%"><?php esc_html_e( 'Position', 'neat-checkout' ); ?></th>
							<th><?php esc_html_e( 'Dropdown options or notice text', 'neat-checkout' ); ?></th>
							<th style="width:8%"><?php esc_html_e( 'Required', 'neat-checkout' ); ?></th>
							<th style="width:8%"></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $fields as $i => $field ) {
							$row( (string) $i, $field );
						}
						?>
					</tbody>
				</table>
				<template class="neatco-template"><?php $row( '__i__', array() ); ?></template>
				<input type="hidden" name="<?php echo esc_attr( $name . '[__present]' ); ?>" value="1">
				<p><button type="button" class="button neatco-add"><?php esc_html_e( 'Add field', 'neat-checkout' ); ?></button></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Icon picker with previews.
	 *
	 * @param array $value Field config.
	 */
	public static function icon_picker( $value ): void {
		$current = (string) Options::get( 'icon_style' );
		$custom  = Cart_Icon::custom();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $value['title'] ?? '' ); ?></th>
			<td class="forminp">
				<div class="neatco-icons">
					<?php foreach ( Cart_Icon::names() as $icon ) : ?>
						<label title="<?php echo esc_attr( 'custom' === $icon ? __( 'Your icon', 'neat-checkout' ) : ucwords( str_replace( '-', ' ', $icon ) ) ); ?>">
							<?php echo wp_kses( Cart_Icon::svg( $icon ), Cart_Icon::kses() ); ?>
							<input type="radio" name="<?php echo esc_attr( $value['id'] ); ?>" value="<?php echo esc_attr( $icon ); ?>" <?php checked( $current, $icon ); ?>>
						</label>
					<?php endforeach; ?>
				</div>
				<p style="margin-top:12px">
					<label for="neatco_icon_upload"><strong><?php esc_html_e( 'Upload your own icon', 'neat-checkout' ); ?></strong></label><br>
					<input type="file" id="neatco_icon_upload" name="neatco_icon_upload" accept=".svg,image/svg+xml,.png,image/png,.webp,image/webp">
				</p>
				<p class="description"><?php esc_html_e( 'SVG (recommended), PNG or WebP, up to 100 KB, ideally square. SVG icons are cleaned for safety and take your accent color automatically. PNG and WebP are shown as they are, at 24×24 pixels, so upload them at least 48×48.', 'neat-checkout' ); ?></p>
				<?php if ( $custom ) : ?>
					<p><label><input type="checkbox" name="neatco_icon_custom_remove" value="1"> <?php esc_html_e( 'Remove my uploaded icon', 'neat-checkout' ); ?></label></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Sanitize standard field rules.
	 *
	 * @param mixed $value  Cleaned value.
	 * @param array $option Option config.
	 * @param mixed $raw    Raw value.
	 * @return array
	 */
	public static function sanitize_rules( $value, $option, $raw ) {
		return Field_Editor::sanitize_rules( $raw );
	}

	/**
	 * Sanitize custom fields (uses the raw value so notice HTML survives).
	 *
	 * @param mixed $value  Cleaned value.
	 * @param array $option Option config.
	 * @param mixed $raw    Raw value.
	 * @return array
	 */
	public static function sanitize_custom( $value, $option, $raw ) {
		return Field_Editor::sanitize_custom( $raw );
	}

	/**
	 * Sanitize the icon choice.
	 *
	 * @param mixed $value  Cleaned value.
	 * @param array $option Option config.
	 * @param mixed $raw    Raw value.
	 * @return string
	 */
	public static function sanitize_icon( $value, $option, $raw ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the settings nonce and capability before saving.
		if ( ! empty( $_POST['neatco_icon_custom_remove'] ) ) {
			delete_option( Cart_Icon::CUSTOM_OPTION );
			if ( 'custom' === $value ) {
				$value = 'bag';
			}
		}

		if ( ! empty( $_FILES['neatco_icon_upload']['name'] ) ) {
			$uploaded = self::handle_icon_upload();
			if ( $uploaded ) {
				$value = 'custom';
			}
		}
		// phpcs:enable

		return in_array( $value, Cart_Icon::names(), true ) ? $value : 'bag';
	}

	/**
	 * Store an uploaded icon. SVG markup is sanitized and kept in an option (WordPress
	 * does not allow SVG in the media library); PNG/WebP go through the media library.
	 */
	private static function handle_icon_upload(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked by WooCommerce; file validated below.
		$file = $_FILES['neatco_icon_upload'];
		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			\WC_Admin_Settings::add_error( __( 'The icon could not be uploaded. Please try again.', 'neat-checkout' ) );
			return false;
		}
		if ( (int) $file['size'] > 100 * KB_IN_BYTES ) {
			\WC_Admin_Settings::add_error( __( 'The icon is larger than 100 KB.', 'neat-checkout' ) );
			return false;
		}

		$ext = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );

		if ( 'svg' === $ext ) {
			$svg = Cart_Icon::sanitize_svg( (string) file_get_contents( $file['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local upload.
			if ( '' === $svg ) {
				\WC_Admin_Settings::add_error( __( 'That SVG could not be used. Please upload a simple SVG icon with a viewBox.', 'neat-checkout' ) );
				return false;
			}
			update_option(
				Cart_Icon::CUSTOM_OPTION,
				array(
					'type' => 'svg',
					'svg'  => $svg,
				)
			);
			return true;
		}

		if ( in_array( $ext, array( 'png', 'webp' ), true ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$id = media_handle_upload(
				'neatco_icon_upload',
				0,
				array(),
				array(
					'test_form' => false,
					'mimes'     => array(
						'png'  => 'image/png',
						'webp' => 'image/webp',
					),
				)
			);
			if ( is_wp_error( $id ) ) {
				\WC_Admin_Settings::add_error( $id->get_error_message() );
				return false;
			}
			update_option(
				Cart_Icon::CUSTOM_OPTION,
				array(
					'type' => 'image',
					'id'   => (int) $id,
				)
			);
			return true;
		}
		// phpcs:enable

		\WC_Admin_Settings::add_error( __( 'Please upload an SVG, PNG or WebP file.', 'neat-checkout' ) );
		return false;
	}

	/**
	 * Replace the checkout page content with the classic shortcode. WordPress keeps
	 * the previous content as a revision.
	 */
	public static function use_shortcode(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'neat-checkout' ) );
		}
		check_admin_referer( 'neatco_use_shortcode' );

		$page_id = wc_get_page_id( 'checkout' );
		if ( $page_id > 0 ) {
			wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
				)
			);
		}
		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=neat_checkout' ) );
		exit;
	}
}
