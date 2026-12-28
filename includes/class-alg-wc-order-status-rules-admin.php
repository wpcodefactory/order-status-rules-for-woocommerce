<?php
/**
 * Order Status Rules for WooCommerce - Admin Class
 *
 * @version 3.8.0
 * @since   1.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status_Rules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Order_Status_Rules_Admin' ) ) :

	/**
	 * Alg_WC_Order_Status_Rules_Admin class.
	 *
	 * @version 3.8.0
	 * @since   1.4.0
	 */
	class Alg_WC_Order_Status_Rules_Admin {

		/**
		 * Core.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var Alg_WC_Order_Status_Rules_Core
		 */
		public $core;

		/**
		 * Constructor.
		 *
		 * @version 2.7.2
		 * @since   1.4.0
		 */
		public function __construct() {
			// Meta box.
			add_action(
				'add_meta_boxes',
				array( $this, 'add_status_change_meta_box' )
			);

			// "Guest" in `wc-customer-search`.
			add_filter(
				'woocommerce_json_search_found_customers',
				array( $this, 'wc_customer_search_guest' ),
				PHP_INT_MAX
			);
		}

		/**
		 * Get core.
		 *
		 * @version 1.6.0
		 * @since   1.6.0
		 */
		public function get_core() {
			if ( ! isset( $this->core ) ) {
				$this->core = alg_wc_order_status_rules()->core;
			}
			return $this->core;
		}

		/**
		 * WC customer search guest.
		 *
		 * @version 3.8.0
		 * @since   2.7.2
		 *
		 * @param array $found_customers Found customers.
		 *
		 * @return array Modified found customers.
		 *
		 * @todo (dev) Replace `guest` key with `0` key?
		 */
		public function wc_customer_search_guest( $found_customers ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if (
				isset( $_GET['term'], $_GET['exclude'] ) &&
				'alg_wc_order_status_rules' === wc_clean( wp_unslash( $_GET['exclude'] ) ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			) {
				$term  = (string) wc_clean( wp_unslash( $_GET['term'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$guest = esc_html__( 'Guest', 'order-status-rules-for-woocommerce' );
				if ( false !== stripos( $guest, $term ) ) {
					$found_customers['guest'] = $guest;
				}
			}
			return $found_customers;
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Add status change meta box.
		 *
		 * @version 3.3.0
		 * @since   1.0.0
		 */
		public function add_status_change_meta_box() {
			$screen = get_option( 'alg_wc_order_status_rules_meta_box_screen', array( 'shop_order' ) );
			if ( ! empty( $screen ) ) {
				// High-Performance Order Storage (HPOS) has its own order pages.
				if ( function_exists( 'wc_get_page_screen_id' ) ) {
					$screen = array_values( array_unique( array_merge( $screen, array_filter( array_map( 'wc_get_page_screen_id', $screen ) ) ) ) );
				}
				add_meta_box(
					'alg-wc-order-status-change-history',
					__( 'Order Status History', 'order-status-rules-for-woocommerce' ),
					array( $this, 'create_status_change_meta_box' ),
					$screen,
					'normal',
					'default'
				);
			}
		}

		/**
		 * Create status change meta box.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 *
		 * @param WP_Post|WC_Order $post_or_order Post, or order with HPOS.
		 *
		 * @todo (dev) Use `$this->get_core()->get_status_name()`.
		 * @todo (desc) `( ! $is_status_match )`: Better desc.
		 */
		public function create_status_change_meta_box( $post_or_order = null ) {
			$order_id       = ( is_a( $post_or_order, 'WC_Abstract_Order' ) ? $post_or_order->get_id() : ( $post_or_order->ID ?? get_the_ID() ) );
			$status_history = $this->get_core()->get_order_status_change_history( $order_id );

			if ( empty( $status_history ) ) {
				echo '<p><em>' . esc_html__( 'No data.', 'order-status-rules-for-woocommerce' ) . '</em></p>';
			} else {
				// Status history.
				$date_format    = $this->get_core()->get_date_time_format();
				$status_history = array_reverse( $status_history, true );
				$last_record    = current( $status_history );
				$status         = $this->get_core()->get_statuses();
				echo '<table class="widefat stripped">' .
					'<tr>' .
						'<th>' . esc_html__( 'Nr.', 'order-status-rules-for-woocommerce' ) . '</th>' .
						'<th>' . esc_html__( 'Time', 'order-status-rules-for-woocommerce' ) . '</th>' .
						'<th>' . esc_html__( 'From', 'order-status-rules-for-woocommerce' ) . '</th>' .
						'<th>' . esc_html__( 'To', 'order-status-rules-for-woocommerce' ) . '</th>' .
					'</tr>';
				foreach ( $status_history as $index => $record ) {
					$i    = ( $index + 1 );
					$time = date_i18n( $date_format, $record['time'] );
					$from = '<code>' . ( $status[ 'wc-' . $record['from'] ] ?? $record['from'] ) . '</code>';
					$to   = '<code>' . ( $status[ 'wc-' . $record['to'] ] ?? $record['to'] ) . '</code>';
					echo wp_kses_post( "<tr><td>{$i}</td><td>{$time}</td><td>{$from}</td><td>{$to}</td></tr>" );
				}
				echo '</table>';

				// Scheduled status update.
				$this->get_core()->init_options();
				$order           = wc_get_order( $order_id );
				$is_status_match = ( $last_record['to'] === $order->get_status() );
				$args            = $this->get_core()->get_rule_args( $order, array_reverse( $status_history, true ) );
				$is_rule_applied = false;
				foreach ( $this->get_core()->options['from'] as $i => $from ) {
					$from         = $this->get_core()->get_rule_from_for_order( $i, $args['order_status'] );
					$args['from'] = $from;
					if ( $this->get_core()->do_apply_rule( $i, $args ) && $this->get_core()->is_existing_status( $this->get_core()->options['to'][ $i ] ) ) {
						$current_time   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
						$time_remaining = $this->get_core()->get_rule_time_remaining( $i, $args, $current_time );
						$to             = $this->get_core()->options['to'][ $i ];
						$rule           = (
							sprintf(
								/* Translators: %s: Rule ID. */
								__( 'Rule #%s', 'order-status-rules-for-woocommerce' ),
								$i
							) .
							(
								! empty( $this->get_core()->options['titles'][ $i ] ) ?
								': ' . $this->get_core()->options['titles'][ $i ] :
								''
							)
						);
						echo '<p><em>' .
							sprintf(
								/* Translators: %1$s: Status name, %2$s: Status name, %3$s: Rule name, %4$s: Date and time, %5$s: Time difference text. */
								wp_kses_post( __( 'Status scheduled to be updated from %1$s to %2$s (%3$s) on %4$s (i.e., %5$s).', 'order-status-rules-for-woocommerce' ) ),
								'<code>' . esc_html( $status[ $from ] ?? $from ) . '</code>',
								'<code>' . esc_html( $status[ $to ] ?? $to ) . '</code>',
								esc_html( $rule ),
								esc_html( date_i18n( $date_format, $current_time + $time_remaining ) ),
								(
									$time_remaining > 0 ?
									sprintf(
										/* Translators: %s: Time difference. */
										esc_html__( 'in %s', 'order-status-rules-for-woocommerce' ),
										esc_html( human_time_diff( $current_time - $time_remaining, $current_time ) )
									) :
									esc_html__( 'now', 'order-status-rules-for-woocommerce' )
								)
							) . ' ' .
							sprintf(
								/* Translators: %s: Date and time. */
								esc_html__( 'Current time is %s.', 'order-status-rules-for-woocommerce' ),
								esc_html( date_i18n( $date_format, $current_time ) )
							) .
						'</em></p>';
						$is_rule_applied = true;
						break;
					}
				}
				if ( ! $is_rule_applied ) {
					echo '<p><em>' .
						esc_html__( 'No order status rules are scheduled to be applied for the current order.', 'order-status-rules-for-woocommerce' ) .
					'</em></p>';
				}

				// Check matching order status.
				if ( ! $is_status_match ) {
					echo '<p>';
					if ( $this->get_core()->do_use_last_record ) {
						echo '<span class="dashicons dashicons-info"></span> ' .
							esc_html__( 'Although the current order status does not match the last record in the order history, it will be used anyway.', 'order-status-rules-for-woocommerce' );
					} else {
						echo '<span class="dashicons dashicons-warning" style="color:red;"></span> ' .
							esc_html__( 'The current order status does not match the last record in the order history! Order status rules will not be applied!', 'order-status-rules-for-woocommerce' );
					}
					echo ' ' . sprintf(
						/* Translators: %1$s: Option name, %2$s: Section link. */
						wp_kses_post( __( 'To change this behaviour, please check the "%1$s" option in the %2$s section.', 'order-status-rules-for-woocommerce' ) ),
						esc_html__( 'Non-matching order status', 'order-status-rules-for-woocommerce' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=alg_wc_order_status_rules&section=advanced' ) ) . '" target="_blank">' .
							esc_html__( 'Advanced', 'order-status-rules-for-woocommerce' ) .
						'</a>'
					);
					echo '</p>';
				}
			}
		}
	}

endif;

return new Alg_WC_Order_Status_Rules_Admin();
