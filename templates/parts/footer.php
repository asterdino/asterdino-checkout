<?php
/**
 * Policy links under the form.
 *
 * @package NeatCheckout
 */

defined( 'ABSPATH' ) || exit;

$neatco_links   = array();
$neatco_privacy = get_privacy_policy_url();
if ( $neatco_privacy ) {
	$neatco_links[] = array(
		'url'   => $neatco_privacy,
		'label' => __( 'Privacy policy', 'neat-checkout' ),
	);
}
$neatco_terms_id = wc_terms_and_conditions_page_id();
if ( $neatco_terms_id ) {
	$neatco_links[] = array(
		'url'   => get_permalink( $neatco_terms_id ),
		'label' => __( 'Terms of service', 'neat-checkout' ),
	);
}

/**
 * Filter the footer links. Each item is an array with "url" and "label".
 *
 * @param array $neatco_links Links.
 */
$neatco_links = (array) apply_filters( 'neatco_footer_links', $neatco_links );

if ( ! $neatco_links ) {
	return;
}
?>
<footer class="neat-footer">
	<ul>
		<?php foreach ( $neatco_links as $neatco_item ) : ?>
			<?php if ( ! empty( $neatco_item['url'] ) && ! empty( $neatco_item['label'] ) ) : ?>
				<li><a href="<?php echo esc_url( $neatco_item['url'] ); ?>"><?php echo esc_html( $neatco_item['label'] ); ?></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</footer>
