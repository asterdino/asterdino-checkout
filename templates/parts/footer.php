<?php
/**
 * Policy links under the form.
 *
 * @package AsterdinoCheckout
 */

defined( 'ABSPATH' ) || exit;

$asterdino_checkout_links   = array();
$asterdino_checkout_privacy = get_privacy_policy_url();
if ( $asterdino_checkout_privacy ) {
	$asterdino_checkout_links[] = array(
		'url'   => $asterdino_checkout_privacy,
		'label' => __( 'Privacy policy', 'asterdino-checkout' ),
	);
}
$asterdino_checkout_terms_id = wc_terms_and_conditions_page_id();
if ( $asterdino_checkout_terms_id ) {
	$asterdino_checkout_links[] = array(
		'url'   => get_permalink( $asterdino_checkout_terms_id ),
		'label' => __( 'Terms of service', 'asterdino-checkout' ),
	);
}

/**
 * Filter the footer links. Each item is an array with "url" and "label".
 *
 * @param array $asterdino_checkout_links Links.
 */
$asterdino_checkout_links = (array) apply_filters( 'asterdino_checkout_footer_links', $asterdino_checkout_links );

if ( ! $asterdino_checkout_links ) {
	return;
}
?>
<footer class="adc-footer">
	<ul>
		<?php foreach ( $asterdino_checkout_links as $asterdino_checkout_item ) : ?>
			<?php if ( ! empty( $asterdino_checkout_item['url'] ) && ! empty( $asterdino_checkout_item['label'] ) ) : ?>
				<li><a href="<?php echo esc_url( $asterdino_checkout_item['url'] ); ?>"><?php echo esc_html( $asterdino_checkout_item['label'] ); ?></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</footer>
