<?php
/**
 * Policy links under the form.
 *
 * @package NeatCheckout
 */

defined( 'ABSPATH' ) || exit;

$links   = array();
$privacy = get_privacy_policy_url();
if ( $privacy ) {
	$links[] = array(
		'url'   => $privacy,
		'label' => __( 'Privacy policy', 'neat-checkout' ),
	);
}
$terms_id = wc_terms_and_conditions_page_id();
if ( $terms_id ) {
	$links[] = array(
		'url'   => get_permalink( $terms_id ),
		'label' => __( 'Terms of service', 'neat-checkout' ),
	);
}

/**
 * Filter the footer links. Each item is an array with "url" and "label".
 *
 * @param array $links Links.
 */
$links = (array) apply_filters( 'neatco_footer_links', $links );

if ( ! $links ) {
	return;
}
?>
<footer class="neat-footer">
	<ul>
		<?php foreach ( $links as $item ) : ?>
			<?php if ( ! empty( $item['url'] ) && ! empty( $item['label'] ) ) : ?>
				<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</footer>
