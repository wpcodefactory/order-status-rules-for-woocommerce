<?php
/**
 * Order Status Rules for WooCommerce - Admin Rules Class
 *
 * Rules overview, "Add rule" button, and "Matching orders" preview.
 *
 * @version 4.0.0
 * @since   4.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status_Rules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Order_Status_Rules_Admin_Rules' ) ) :

	/**
	 * Alg_WC_Order_Status_Rules_Admin_Rules class.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	class Alg_WC_Order_Status_Rules_Admin_Rules {

		/**
		 * Number of the newest orders to check in the preview.
		 *
		 * @since 4.0.0
		 *
		 * @var int
		 */
		const PREVIEW_ORDERS = 500;

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function __construct() {
			add_action( 'woocommerce_admin_field_alg_wc_order_status_rules_overview', array( $this, 'output_overview' ) );
			add_action( 'woocommerce_admin_field_alg_wc_order_status_rules_preview', array( $this, 'output_preview' ) );
			add_action( 'admin_post_alg_wc_order_status_rules_add_rule', array( $this, 'add_rule' ) );
			add_action( 'wp_ajax_alg_wc_order_status_rules_preview', array( $this, 'ajax_preview' ) );
		}

		/**
		 * Get core.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return Alg_WC_Order_Status_Rules_Core
		 */
		public function get_core() {
			return alg_wc_order_status_rules()->core;
		}

		/**
		 * Get settings section URL.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $section Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $section ) {
			return admin_url( 'admin.php?page=wc-settings&tab=alg_wc_order_status_rules&section=' . $section );
		}

		/**
		 * Get waiting time text.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int $rule_id Rule ID.
		 *
		 * @return string
		 */
		public function get_wait_text( $rule_id ) {
			$options = $this->get_core()->options;
			$time    = (int) ( $options['time_triggers'][ $rule_id ] ?? 0 );
			$number  = number_format_i18n( $time );
			if ( 0 >= $time ) {
				$text = __( 'Right away', 'order-status-rules-for-woocommerce' );
			} else {
				switch ( $options['time_trigger_units'][ $rule_id ] ?? 'hour' ) {
					case 'second':
						/* Translators: %s: Number of seconds. */
						$text = sprintf( _n( 'After %s second', 'After %s seconds', $time, 'order-status-rules-for-woocommerce' ), $number );
						break;
					case 'minute':
						/* Translators: %s: Number of minutes. */
						$text = sprintf( _n( 'After %s minute', 'After %s minutes', $time, 'order-status-rules-for-woocommerce' ), $number );
						break;
					case 'day':
						/* Translators: %s: Number of days. */
						$text = sprintf( _n( 'After %s day', 'After %s days', $time, 'order-status-rules-for-woocommerce' ), $number );
						break;
					case 'week':
						/* Translators: %s: Number of weeks. */
						$text = sprintf( _n( 'After %s week', 'After %s weeks', $time, 'order-status-rules-for-woocommerce' ), $number );
						break;
					default:
						/* Translators: %s: Number of hours. */
						$text = sprintf( _n( 'After %s hour', 'After %s hours', $time, 'order-status-rules-for-woocommerce' ), $number );
				}
			}
			return apply_filters( 'alg_wc_order_status_rules_rule_wait_text', $text, $rule_id );
		}

		/**
		 * Get the reason why a rule can never run.
		 *
		 * @version 4.0.1
		 * @since   4.0.1
		 *
		 * @param int $rule_id Rule ID.
		 *
		 * @return string Empty string: no problem.
		 */
		public function get_rule_problem( $rule_id ) {
			return apply_filters( 'alg_wc_order_status_rules_rule_problem', '', $rule_id );
		}

		/**
		 * Get warnings about the background runs.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_warnings() {
			$warnings = array();
			$is_cron  = ( 'yes' === get_option( 'alg_wc_order_status_rules_use_wp_cron', 'yes' ) );
			$is_as    = ( 'yes' === get_option( 'alg_wc_order_status_rules_use_action_scheduler', 'no' ) );
			if ( 'yes' !== get_option( 'alg_wc_order_status_rules_plugin_enabled', 'yes' ) ) {
				$warnings[] = __( 'The plugin is off below, so no rule runs by itself.', 'order-status-rules-for-woocommerce' );
			} elseif ( ! $is_cron && ! $is_as && 'yes' !== get_option( 'alg_wc_order_status_rules_allow_url', 'no' ) ) {
				$warnings[] = __( 'Background runs are off, so rules with a waiting time do not run by themselves. Turn on "Use WP cron" or "Use Action Scheduler" in the "Advanced" section.', 'order-status-rules-for-woocommerce' );
			} elseif ( $is_cron && ! $is_as && defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
				$warnings[] = __( 'WP cron is turned off on your site (DISABLE_WP_CRON). Rules with a waiting time run only if your server calls wp-cron.php.', 'order-status-rules-for-woocommerce' );
			}
			return $warnings;
		}

		/**
		 * Get text about the last run.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public function get_last_run_text() {
			$last_run = get_option( 'alg_wc_order_status_rules_last_run', array() );
			if ( empty( $last_run['time'] ) ) {
				return __( 'No run yet.', 'order-status-rules-for-woocommerce' );
			}
			return sprintf(
				/* Translators: %1$s: Date and time, %2$s: E.g., "3 orders changed". */
				__( 'Last run: %1$s, %2$s.', 'order-status-rules-for-woocommerce' ),
				wp_date( $this->get_core()->get_date_time_format(), $last_run['time'] ),
				sprintf(
					/* Translators: %s: Number of orders. */
					_n( '%s order changed', '%s orders changed', $last_run['changed'], 'order-status-rules-for-woocommerce' ),
					number_format_i18n( $last_run['changed'] )
				)
			);
		}

		/**
		 * Output rules overview.
		 *
		 * @version 4.0.1
		 * @since   4.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_overview( $field ) {
			$core = $this->get_core();
			$core->init_options();
			$options = $core->options;
			$total   = (int) $core->rules_total();
			?>
			<tr><td colspan="2" class="alg-wc-osr-wide">
			<div class="alg-wc-osr-overview">
				<?php foreach ( $this->get_warnings() as $warning ) : ?>
					<p class="alg-wc-osr-warning"><?php echo esc_html( $warning ); ?></p>
				<?php endforeach; ?>
				<table class="alg-wc-osr-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Rule', 'order-status-rules-for-woocommerce' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status from', 'order-status-rules-for-woocommerce' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status to', 'order-status-rules-for-woocommerce' ); ?></th>
							<th scope="col"><?php esc_html_e( 'When', 'order-status-rules-for-woocommerce' ); ?></th>
							<th scope="col"><?php esc_html_e( 'State', 'order-status-rules-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php for ( $i = 1; $i <= $total; $i++ ) : ?>
							<?php
							$is_set = isset( $options['from'][ $i ], $options['to'][ $i ] );
							$is_on  = ( 'yes' === ( $options['enabled'][ $i ] ?? 'no' ) );
							?>
							<tr>
								<td data-title="<?php esc_attr_e( 'Rule', 'order-status-rules-for-woocommerce' ); ?>">
									<a href="<?php echo esc_url( $this->get_section_url( 'rule_' . $i ) ); ?>">
										<?php
										echo esc_html(
											/* Translators: %d: Rule ID. */
											sprintf( __( 'Rule #%d', 'order-status-rules-for-woocommerce' ), $i ) .
											( ! empty( $options['titles'][ $i ] ) ? ': ' . $options['titles'][ $i ] : '' )
										);
										?>
									</a>
								</td>
								<?php if ( $is_set ) : ?>
									<td data-title="<?php esc_attr_e( 'Status from', 'order-status-rules-for-woocommerce' ); ?>"><?php echo esc_html( implode( ', ', array_map( array( $core, 'get_status_name' ), $core->get_rule_from( $i ) ) ) ); ?></td>
									<td data-title="<?php esc_attr_e( 'Status to', 'order-status-rules-for-woocommerce' ); ?>">
										<?php echo esc_html( $core->get_status_name( $options['to'][ $i ] ) ); ?>
										<?php if ( ! $core->is_existing_status( $options['to'][ $i ] ) ) : ?>
											<strong class="alg-wc-osr-missing"><?php esc_html_e( 'This status no longer exists, so the rule does not run.', 'order-status-rules-for-woocommerce' ); ?></strong>
										<?php endif; ?>
									</td>
									<td data-title="<?php esc_attr_e( 'When', 'order-status-rules-for-woocommerce' ); ?>">
										<?php if ( '' !== $this->get_rule_problem( $i ) ) : ?>
											<strong class="alg-wc-osr-missing"><?php echo esc_html( $this->get_rule_problem( $i ) ); ?></strong>
										<?php else : ?>
											<?php echo esc_html( $this->get_wait_text( $i ) ); ?>
										<?php endif; ?>
									</td>
								<?php else : ?>
									<td colspan="3"><?php esc_html_e( 'Not set up yet', 'order-status-rules-for-woocommerce' ); ?></td>
								<?php endif; ?>
								<td data-title="<?php esc_attr_e( 'State', 'order-status-rules-for-woocommerce' ); ?>"><span class="alg-wc-osr-state<?php echo ( $is_on ? ' is-on' : '' ); ?>"><?php echo ( $is_on ? esc_html__( 'On', 'order-status-rules-for-woocommerce' ) : esc_html__( 'Off', 'order-status-rules-for-woocommerce' ) ); ?></span></td>
							</tr>
						<?php endfor; ?>
					</tbody>
				</table>
				<div class="alg-wc-osr-overview__foot">
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=alg_wc_order_status_rules_add_rule' ), 'alg_wc_order_status_rules_add_rule' ) ); ?>"><?php esc_html_e( 'Add rule', 'order-status-rules-for-woocommerce' ); ?></a>
					<p>
						<?php echo esc_html( $this->get_last_run_text() ); ?>
						<?php echo wp_kses_post( $field['next_run'] ?? '' ); ?>
					</p>
				</div>
			</div>
			</td></tr>
			<?php
		}

		/**
		 * Add a rule, and open it.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function add_rule() {
			check_admin_referer( 'alg_wc_order_status_rules_add_rule' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You are not allowed to change these settings.', 'order-status-rules-for-woocommerce' ), '', array( 'response' => 403 ) );
			}

			$rule_id = max( 1, (int) get_option( 'alg_wc_order_status_rules_total', 1 ) ) + 1;

			// The rule may be there from the time when the store had more rules.
			$enabled = get_option( 'alg_wc_order_status_rules_enabled', array() );
			if ( isset( $enabled[ $rule_id ] ) ) {
				$enabled[ $rule_id ] = 'no';
				update_option( 'alg_wc_order_status_rules_enabled', $enabled );
			}

			update_option( 'alg_wc_order_status_rules_total', $rule_id );
			wp_safe_redirect( $this->get_section_url( 'rule_' . $rule_id ) );
			exit;
		}

		/**
		 * Output "Matching orders" button.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_preview( $field ) {
			?>
			<tr>
				<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
				<td class="forminp">
					<button type="button" class="button alg-wc-osr-preview" data-rule="<?php echo esc_attr( $field['rule_id'] ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'alg_wc_order_status_rules_preview' ) ); ?>" data-loading="<?php esc_attr_e( 'Checking orders...', 'order-status-rules-for-woocommerce' ); ?>" data-error="<?php esc_attr_e( 'The orders could not be checked. Please reload the page and try again.', 'order-status-rules-for-woocommerce' ); ?>"><?php esc_html_e( 'Show matching orders', 'order-status-rules-for-woocommerce' ); ?></button>
					<p class="description"><?php esc_html_e( 'Shows which orders this rule would change with its saved settings. Nothing is changed.', 'order-status-rules-for-woocommerce' ); ?></p>
					<div class="alg-wc-osr-preview-result" aria-live="polite"></div>
				</td>
			</tr>
			<?php
		}

		/**
		 * AJAX: "Matching orders" preview.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function ajax_preview() {
			check_ajax_referer( 'alg_wc_order_status_rules_preview', 'nonce' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_send_json_error( null, 403 );
			}
			$rule_id = ( isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0 );
			wp_send_json_success( $this->get_preview_html( $rule_id ) );
		}

		/**
		 * Get orders that a rule matches.
		 *
		 * @version 4.0.1
		 * @since   4.0.0
		 *
		 * @param int $rule_id Rule ID.
		 *
		 * @return array|false Keys: `checked` (number of orders), `orders` (`order`, `left`, `other_rule`). False if the rule is not saved.
		 */
		public function get_matching_orders( $rule_id ) {
			$core = $this->get_core();
			$core->init_options();
			if ( ! isset( $core->options['from'][ $rule_id ], $core->options['to'][ $rule_id ] ) ) {
				return false;
			}

			$user_args = get_option( 'alg_wc_order_status_rules_wc_get_orders_args', array() );
			$order_ids = wc_get_orders(
				array(
					'limit'   => self::PREVIEW_ORDERS,
					'status'  => $core->get_rule_from( $rule_id ),
					'return'  => 'ids',
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => ( $user_args['type'] ?? array( 'shop_order' ) ),
				)
			);

			// The preview works before the rule is turned on.
			$enabled                                = $core->options['enabled'];
			$core->options['enabled'][ $rule_id ] = 'yes';

			$result = array(
				'checked' => count( $order_ids ),
				'orders'  => array(),
			);
			foreach ( $order_ids as $order_id ) {
				$order   = wc_get_order( $order_id );
				$history = $core->get_order_status_change_history( $order_id );
				if ( ! $order || empty( $history ) ) {
					continue;
				}
				$args         = $core->get_rule_args( $order, $history );
				$args['from'] = $core->get_rule_from_for_order( $rule_id, $args['order_status'] );
				if ( ! $core->do_apply_rule( $rule_id, $args ) ) {
					continue;
				}
				$left      = $core->get_rule_time_remaining( $rule_id, $args );
				$next_rule = $core->get_next_rule( $args );
				$result['orders'][] = array(
					'order'      => $order,
					'left'       => $left,
					'other_rule' => ( $next_rule && (int) $rule_id !== (int) $next_rule['rule_id'] ? $next_rule['rule_id'] : 0 ),
				);
			}
			$core->options['enabled'] = $enabled;

			usort(
				$result['orders'],
				function ( $a, $b ) {
					return ( $a['left'] <=> $b['left'] );
				}
			);
			return $result;
		}

		/**
		 * Get preview HTML.
		 *
		 * @version 4.0.1
		 * @since   4.0.0
		 *
		 * @param int $rule_id Rule ID.
		 *
		 * @return string
		 */
		public function get_preview_html( $rule_id ) {
			$result = $this->get_matching_orders( $rule_id );
			if ( false === $result ) {
				return '<p>' . esc_html__( 'Save the rule first.', 'order-status-rules-for-woocommerce' ) . '</p>';
			}
			$core = $this->get_core();
			$html = '';
			if ( ! $core->is_existing_status( $core->options['to'][ $rule_id ] ) ) {
				return '<p class="alg-wc-osr-warning">' . esc_html__( 'The "Status to" of this rule no longer exists, so the rule does not run. Please choose another status.', 'order-status-rules-for-woocommerce' ) . '</p>';
			}
			$problem = $this->get_rule_problem( $rule_id );
			if ( '' !== $problem ) {
				return '<p class="alg-wc-osr-warning">' . esc_html( $problem ) . '</p>';
			}

			$total = count( $result['orders'] );
			$now   = count(
				array_filter(
					$result['orders'],
					function ( $row ) {
						return ( $row['left'] <= 0 && ! $row['other_rule'] );
					}
				)
			);
			$html .= '<p><strong>' . esc_html(
				0 === $total ?
				__( 'No order matches this rule now.', 'order-status-rules-for-woocommerce' ) :
				sprintf(
					/* Translators: %s: Number of orders. */
					_n( '%s order matches this rule.', '%s orders match this rule.', $total, 'order-status-rules-for-woocommerce' ),
					number_format_i18n( $total )
				) . ' ' .
				sprintf(
					/* Translators: %s: Number of orders. */
					_n( '%s would change on the next run.', '%s would change on the next run.', $now, 'order-status-rules-for-woocommerce' ),
					number_format_i18n( $now )
				)
			) . '</strong></p>';

			if ( $result['orders'] ) {
				$html .= '<table class="alg-wc-osr-table"><thead><tr>' .
					'<th scope="col">' . esc_html__( 'Order', 'order-status-rules-for-woocommerce' ) . '</th>' .
					'<th scope="col">' . esc_html__( 'Status', 'order-status-rules-for-woocommerce' ) . '</th>' .
					'<th scope="col">' . esc_html__( 'When', 'order-status-rules-for-woocommerce' ) . '</th>' .
				'</tr></thead><tbody>';
				foreach ( array_slice( $result['orders'], 0, 10 ) as $row ) {
					$when = (
						$row['left'] <= 0 ?
						__( 'On the next run', 'order-status-rules-for-woocommerce' ) :
						sprintf(
							/* Translators: %s: Human-readable time difference. */
							__( 'In %s', 'order-status-rules-for-woocommerce' ),
							human_time_diff( 0, $row['left'] )
						)
					);
					if ( $row['other_rule'] ) {
						$when = sprintf(
							/* Translators: %d: Rule ID. */
							__( 'Rule #%d changes this order first', 'order-status-rules-for-woocommerce' ),
							$row['other_rule']
						);
					}
					$html .= '<tr>' .
						'<td data-title="' . esc_attr__( 'Order', 'order-status-rules-for-woocommerce' ) . '"><a href="' . esc_url( $row['order']->get_edit_order_url() ) . '" target="_blank">#' . esc_html( $row['order']->get_order_number() ) . '</a></td>' .
						'<td data-title="' . esc_attr__( 'Status', 'order-status-rules-for-woocommerce' ) . '">' . esc_html( $core->get_status_name( $row['order']->get_status() ) ) . '</td>' .
						'<td data-title="' . esc_attr__( 'When', 'order-status-rules-for-woocommerce' ) . '">' . esc_html( $when ) . '</td>' .
					'</tr>';
				}
				$html .= '</tbody></table>';
				if ( 10 < $total ) {
					$html .= '<p>' . esc_html(
						sprintf(
							/* Translators: %s: Number of orders. */
							_n( 'And %s more order.', 'And %s more orders.', $total - 10, 'order-status-rules-for-woocommerce' ),
							number_format_i18n( $total - 10 )
						)
					) . '</p>';
				}
			}
			if ( self::PREVIEW_ORDERS === $result['checked'] ) {
				$html .= '<p>' . esc_html(
					sprintf(
						/* Translators: %s: Number of orders. */
						__( 'Only the newest %s orders were checked.', 'order-status-rules-for-woocommerce' ),
						number_format_i18n( self::PREVIEW_ORDERS )
					)
				) . '</p>';
			}
			return $html;
		}
	}

endif;

return new Alg_WC_Order_Status_Rules_Admin_Rules();
