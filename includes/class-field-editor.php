<?php
/**
 * Checkout field rules and custom fields.
 *
 * @package AsterdinoCheckout
 */

namespace AsterdinoCheckout;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the "Fields" settings: show/hide/require/relabel standard fields and add
 * simple custom fields and notices. Uses only the standard WooCommerce field filters.
 */
final class Field_Editor {

	/**
	 * Standard fields that can be changed. Location fields stay fixed because
	 * shipping and taxes depend on them.
	 */
	public const CORE = array( 'first_name', 'last_name', 'company', 'address_2', 'phone' );

	public const MODES    = array( 'default', 'optional', 'required', 'hidden' );
	public const TYPES    = array( 'text', 'textarea', 'select', 'checkbox', 'notice' );
	public const SECTIONS = array( 'contact', 'delivery', 'additional', 'payment' );

	/**
	 * Meta key holding the saved answers on the order.
	 */
	public const META = '_asterdino_checkout_fields';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_filter( 'woocommerce_default_address_fields', array( __CLASS__, 'address_fields' ), 1000 );
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'checkout_fields' ), 1000 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_display' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'customer_display' ) );
		add_filter( 'woocommerce_email_order_meta_fields', array( __CLASS__, 'email_fields' ), 10, 3 );
	}

	/**
	 * Human labels for the standard fields.
	 *
	 * @return array<string, string>
	 */
	public static function core_labels(): array {
		return array(
			'first_name' => __( 'First name', 'asterdino-checkout' ),
			'last_name'  => __( 'Last name', 'asterdino-checkout' ),
			'company'    => __( 'Company', 'asterdino-checkout' ),
			'address_2'  => __( 'Apartment, suite, etc.', 'asterdino-checkout' ),
			'phone'      => __( 'Phone', 'asterdino-checkout' ),
		);
	}

	/**
	 * Saved rules for the standard fields.
	 *
	 * @return array<string, array{mode: string, label: string}>
	 */
	public static function rules(): array {
		$rules = Options::get( 'field_rules' );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Saved custom fields.
	 *
	 * @return array<int, array>
	 */
	public static function custom(): array {
		$fields = Options::get( 'custom_fields' );
		return is_array( $fields ) ? array_values( array_filter( $fields, 'is_array' ) ) : array();
	}

	/**
	 * Checkout key of a custom field.
	 *
	 * @param array $field Custom field.
	 */
	public static function key( array $field ): string {
		return 'asterdino_checkout_cf_' . $field['id'];
	}

	/**
	 * Apply a rule to one field definition. Returns null when the field is hidden.
	 *
	 * @param array $field Field.
	 * @param array $rule  Rule.
	 */
	private static function apply_rule( array $field, array $rule ): ?array {
		$mode = $rule['mode'] ?? 'default';
		if ( 'hidden' === $mode ) {
			return null;
		}
		if ( 'optional' === $mode ) {
			$field['required'] = false;
		} elseif ( 'required' === $mode ) {
			$field['required'] = true;
		}
		$label = sanitize_text_field( (string) ( $rule['label'] ?? '' ) );
		if ( '' !== $label ) {
			$field['label'] = $label;
			if ( isset( $field['placeholder'] ) ) {
				$field['placeholder'] = $label;
			}
		}
		return $field;
	}

	/**
	 * Address fields (shared by billing and shipping, and by WooCommerce's address
	 * locale script, so required marks stay consistent in the browser).
	 *
	 * @param array $fields Default address fields.
	 * @return array
	 */
	public static function address_fields( $fields ) {
		foreach ( self::rules() as $name => $rule ) {
			// Newer WooCommerce includes "phone" here too; older versions only add it in checkout_fields().
			if ( ! isset( $fields[ $name ] ) || ! in_array( $name, self::CORE, true ) ) {
				continue;
			}
			$changed = self::apply_rule( $fields[ $name ], (array) $rule );
			if ( null === $changed ) {
				unset( $fields[ $name ] );
			} else {
				$fields[ $name ] = $changed;
			}
		}
		return $fields;
	}

	/**
	 * Phone rule and custom input fields.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public static function checkout_fields( $fields ) {
		$rules = self::rules();
		if ( isset( $rules['phone'] ) ) {
			foreach ( array( 'billing', 'shipping' ) as $group ) {
				$key = $group . '_phone';
				if ( isset( $fields[ $group ][ $key ] ) ) {
					$changed = self::apply_rule( $fields[ $group ][ $key ], (array) $rules['phone'] );
					if ( null === $changed ) {
						unset( $fields[ $group ][ $key ] );
					} else {
						$fields[ $group ][ $key ] = $changed;
					}
				}
			}
		}

		// Custom inputs live in the "order" group so WooCommerce validates and posts them.
		foreach ( self::custom() as $index => $custom ) {
			if ( 'notice' === $custom['type'] ) {
				continue;
			}
			$field = array(
				'type'     => $custom['type'],
				'label'    => sanitize_text_field( (string) $custom['label'] ),
				'required' => ! empty( $custom['required'] ),
				'priority' => 500 + $index,
				'class'    => array( 'form-row-wide', 'adc-custom-field' ),
			);
			if ( 'select' === $custom['type'] ) {
				$options          = array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', (array) ( $custom['options'] ?? array() ) ) ), 'strlen' ) );
				$field['options'] = array( '' => __( 'Select an option…', 'asterdino-checkout' ) ) + array_combine( $options, $options );
			}
			$fields['order'][ self::key( $custom ) ] = $field;
		}
		return $fields;
	}

	/**
	 * Whether a checkout section has custom items.
	 *
	 * @param string $section Section.
	 */
	public static function has_section( string $section ): bool {
		foreach ( self::custom() as $custom ) {
			if ( ( $custom['section'] ?? '' ) === $section ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Output the custom fields and notices of one section of the Asterdino checkout.
	 *
	 * @param string $section contact, delivery, additional or payment.
	 */
	public static function render_section( string $section ): void {
		if ( ! self::has_section( $section ) ) {
			return;
		}
		$order_fields = WC()->checkout()->get_checkout_fields( 'order' );

		echo '<div class="adc-fields adc-custom-fields">';
		foreach ( self::custom() as $custom ) {
			if ( ( $custom['section'] ?? '' ) !== $section ) {
				continue;
			}
			if ( 'notice' === $custom['type'] ) {
				echo '<div class="adc-notice">';
				if ( '' !== $custom['label'] ) {
					echo '<strong class="adc-notice-title">' . esc_html( $custom['label'] ) . '</strong>';
				}
				echo wp_kses_post( wpautop( (string) ( $custom['content'] ?? '' ) ) ) . '</div>';
				continue;
			}
			$key = self::key( $custom );
			if ( isset( $order_fields[ $key ] ) ) {
				Fields::render( array( $key => $order_fields[ $key ] ) );
			}
		}
		echo '</div>';
	}

	/**
	 * Save answers on the order.
	 *
	 * @param \WC_Order $order Order.
	 * @param array     $data  Posted checkout data.
	 */
	public static function save( $order, $data ): void {
		$rows = array();
		foreach ( self::custom() as $custom ) {
			if ( 'notice' === $custom['type'] ) {
				continue;
			}
			$value = $data[ self::key( $custom ) ] ?? '';
			if ( 'checkbox' === $custom['type'] ) {
				$value = $value ? __( 'Yes', 'asterdino-checkout' ) : '';
			}
			$value = is_scalar( $value ) ? trim( (string) $value ) : '';
			if ( '' !== $value ) {
				$rows[] = array(
					'label' => $custom['label'],
					'value' => $value,
				);
			}
		}
		if ( $rows ) {
			$order->update_meta_data( self::META, $rows );
		}
	}

	/**
	 * Saved answers of an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array{label: string, value: string}>
	 */
	private static function answers( $order ): array {
		$rows = $order instanceof \WC_Order ? $order->get_meta( self::META ) : array();
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Admin order screen.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function admin_display( $order ): void {
		$rows = self::answers( $order );
		if ( ! $rows ) {
			return;
		}
		echo '<div class="form-field form-field-wide adc-order-fields"><h3>' . esc_html__( 'Checkout fields', 'asterdino-checkout' ) . '</h3>';
		foreach ( $rows as $row ) {
			echo '<p><strong>' . esc_html( (string) ( $row['label'] ?? '' ) ) . ':</strong><br>' . nl2br( esc_html( (string) ( $row['value'] ?? '' ) ) ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Thank-you page and My Account order view.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function customer_display( $order ): void {
		$rows = self::answers( $order );
		if ( ! $rows ) {
			return;
		}
		echo '<section class="woocommerce-adc-fields"><h2 class="woocommerce-column__title">' . esc_html__( 'Additional information', 'asterdino-checkout' ) . '</h2><table class="woocommerce-table shop_table"><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><th>' . esc_html( (string) ( $row['label'] ?? '' ) ) . '</th><td>' . nl2br( esc_html( (string) ( $row['value'] ?? '' ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Emails.
	 *
	 * @param array     $fields        Fields.
	 * @param bool      $sent_to_admin Admin email.
	 * @param \WC_Order $order         Order.
	 * @return array
	 */
	public static function email_fields( $fields, $sent_to_admin = false, $order = null ) {
		foreach ( self::answers( $order ) as $index => $row ) {
			$fields[ 'asterdino_checkout_' . $index ] = array(
				'label' => sanitize_text_field( (string) ( $row['label'] ?? '' ) ),
				'value' => sanitize_textarea_field( (string) ( $row['value'] ?? '' ) ),
			);
		}
		return $fields;
	}

	/**
	 * Sanitize the standard field rules from the settings form.
	 *
	 * @param mixed $raw Raw posted value.
	 * @return array
	 */
	public static function sanitize_rules( $raw ): array {
		$clean = array();
		if ( ! is_array( $raw ) ) {
			return $clean;
		}
		foreach ( self::CORE as $name ) {
			$row  = isset( $raw[ $name ] ) && is_array( $raw[ $name ] ) ? $raw[ $name ] : array();
			$mode = isset( $row['mode'] ) && in_array( $row['mode'], self::MODES, true ) ? $row['mode'] : 'default';
			$lab  = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
			if ( 'default' !== $mode || '' !== $lab ) {
				$clean[ $name ] = array(
					'mode'  => $mode,
					'label' => $lab,
				);
			}
		}
		return $clean;
	}

	/**
	 * Sanitize the custom fields repeater from the settings form.
	 *
	 * @param mixed $raw Raw posted value.
	 * @return array
	 */
	public static function sanitize_custom( $raw ): array {
		$rows  = is_array( $raw ) && isset( $raw['rows'] ) && is_array( $raw['rows'] ) ? $raw['rows'] : array();
		$clean = array();
		$used  = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$type    = isset( $row['type'] ) && in_array( $row['type'], self::TYPES, true ) ? $row['type'] : 'text';
			$label   = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
			$text    = (string) ( $row['text'] ?? '' );
			$section = isset( $row['section'] ) && in_array( $row['section'], self::SECTIONS, true ) ? $row['section'] : 'additional';

			if ( '' === $label && ( 'notice' !== $type || '' === trim( wp_strip_all_tags( $text ) ) ) ) {
				continue;
			}

			// Keep existing ids so answers on old orders stay linked; make new ones from the label.
			$id = str_replace( '-', '_', sanitize_key( (string) ( $row['id'] ?? '' ) ) );
			if ( '' === $id ) {
				$id = substr( str_replace( '-', '_', sanitize_title( '' !== $label ? $label : $type ) ), 0, 40 );
				$id = '' !== $id ? $id : 'field';
			}
			$base   = $id;
			$suffix = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '_' . $suffix++;
			}
			$used[ $id ] = true;

			$item = array(
				'id'       => $id,
				'type'     => $type,
				'label'    => $label,
				'section'  => $section,
				'required' => 'notice' !== $type && ! empty( $row['required'] ),
				'options'  => array(),
				'content'  => '',
			);
			if ( 'select' === $type ) {
				$options         = preg_split( '/\r\n|\r|\n/', wp_strip_all_tags( $text ) );
				$item['options'] = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', (array) $options ), 'strlen' ) ) );
				if ( ! $item['options'] ) {
					continue;
				}
			} elseif ( 'notice' === $type ) {
				$item['content'] = wp_kses_post( $text );
			}
			$clean[] = $item;
		}
		return $clean;
	}
}
