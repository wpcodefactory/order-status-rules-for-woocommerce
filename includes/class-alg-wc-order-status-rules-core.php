<?php
/**
 * Order Status Rules for WooCommerce - Core Class
 *
 * @version 3.9.6
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status_Rules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Order_Status_Rules_Core' ) ) :

	/**
	 * Alg_WC_Order_Status_Rules_Core class.
	 *
	 * @version 3.9.6
	 * @since   1.0.0
	 */
	class Alg_WC_Order_Status_Rules_Core {

		/**
		 * Conditions.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var Alg_WC_Order_Status_Rules_Conditions
		 */
		public $conditions;

		/**
		 * Crons.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var Alg_WC_Order_Status_Rules_Crons
		 */
		public $crons;

		/**
		 * Action scheduler.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var Alg_WC_Order_Status_Rules_Action_Scheduler
		 */
		public $action_scheduler;

		/**
		 * Options.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var array
		 */
		public $options;

		/**
		 * Do debug.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var bool
		 */
		public $do_debug;

		/**
		 * Do use last record.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var bool
		 */
		public $do_use_last_record;

		/**
		 * On no history.
		 *
		 * @version 3.5.0
		 * @since   3.5.0
		 *
		 * @var string
		 */
		public $on_no_history;

		/**
		 * What started the current run: 'status', 'cron', 'manual', 'url', or 'screen'.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @var string
		 */
		public $source = 'status';

		/**
		 * Constructor.
		 *
		 * @version 3.8.0
		 * @since   1.0.0
		 *
		 * @todo (dev) Remove `alg_wc_order_status_rules_plugin_enabled` (or move `process_rules_manual`, etc. inside the `alg_wc_order_status_rules_plugin_enabled`).
		 * @todo (dev) Remove rules with trigger set to zero from crons?
		 * @todo (dev) Pre-check for possible infinite loops in rules.
		 */
		public function __construct() {
			if ( 'yes' === get_option( 'alg_wc_order_status_rules_plugin_enabled', 'yes' ) ) {
				// Track order status change.
				$this->add_track_status_change_actions();

				// Hooks (e.g., immediately process rules on any order status change).
				$this->add_rules_processing_actions();

				// Process rules via URL.
				if ( 'yes' === get_option( 'alg_wc_order_status_rules_allow_url', 'no' ) ) {
					add_action( 'init', array( $this, 'process_rules_url' ), PHP_INT_MAX );
				}

				// Admin order edit page meta box, etc.
				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-admin.php';

				// My account > Orders.
				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-my-account.php';

				// Compatibility.
				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-compatibility.php';

				// Default order status.
				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-default-status.php';

				// Process payment order status.
				require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-process-payment.php';
			}

			// Conditions.
			$this->conditions = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-conditions.php';

			// Crons.
			$this->crons = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-crons.php';

			// Action scheduler.
			$this->action_scheduler = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-action-scheduler.php';

			// Process rules manually.
			add_action( 'alg_wc_order_status_rules_after_save_settings', array( $this, 'process_rules_manual' ) );
		}

		/**
		 * Add to log.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @param string $message Message to add to the log.
		 *
		 * @return void
		 */
		public function add_to_log( $message ) {
			if ( function_exists( 'wc_get_logger' ) && ( $log = wc_get_logger() ) ) { // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.FoundInControlStructure, Generic.CodeAnalysis.AssignmentInCondition.Found
				$log->log( 'info', $message, array( 'source' => 'order-status-rules' ) );
			}
		}

		/**
		 * Do debug.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @return bool Whether debug mode is enabled.
		 */
		public function do_debug() {
			if ( ! isset( $this->do_debug ) ) {
				$this->do_debug = ( 'yes' === get_option( 'alg_wc_order_status_rules_debug', 'no' ) );
			}
			return $this->do_debug;
		}

		/**
		 * Get statuses.
		 *
		 * @version 3.9.4
		 * @since   3.3.0
		 *
		 * @return array Array of statuses.
		 */
		public function get_statuses() {
			$statuses                 = array();
			$status_functions         = get_option( 'alg_wc_order_status_rules_status_functions', array( 'wc_get_order_statuses' ) );
			$allowed_status_functions = array_keys(
				apply_filters(
					'alg_wc_order_status_rules_status_functions',
					array(
						'wc_get_order_statuses'         => __( 'WooCommerce Order Statuses', 'order-status-rules-for-woocommerce' ),
						'wcs_get_subscription_statuses' => __( 'WooCommerce Subscription Statuses', 'order-status-rules-for-woocommerce' ),
					)
				)
			);
			foreach ( $status_functions as $status_function ) {
				if (
					in_array( $status_function, $allowed_status_functions, true ) &&
					function_exists( $status_function )
				) {
					$statuses = array_merge( $status_function(), $statuses );
				}
			}
			return $statuses;
		}

		/**
		 * Get status name.
		 *
		 * @version 3.5.0
		 * @since   3.3.0
		 *
		 * @param string $status Status slug.
		 *
		 * @return string Status name.
		 *
		 * @see `wc_get_order_status_name()`
		 * @see `wcs_get_subscription_status_name()`
		 */
		public function get_status_name( $status ) {
			$statuses = $this->get_statuses();
			$status   = 'wc-' === substr( $status, 0, 3 ) ? substr( $status, 3 ) : $status;
			$status   = $statuses[ 'wc-' . $status ] ?? $status;
			return $status;
		}

		/**
		 * Add track status change actions.
		 *
		 * @version 3.3.0
		 * @since   3.3.0
		 *
		 * @return void
		 */
		public function add_track_status_change_actions() {
			$hooks = get_option( 'alg_wc_order_status_rules_status_change_hooks', array( 'woocommerce_order_status_changed' ) );
			foreach ( $hooks as $hook ) {
				$priority = apply_filters( 'alg_wc_order_status_rules_status_change_hooks_priority', 1, $hook );
				add_action( $hook, array( $this, 'save_status_change' ), $priority, 4 );
			}
		}

		/**
		 * Add rules processing actions.
		 *
		 * @version 3.3.0
		 * @since   3.3.0
		 *
		 * @return void
		 */
		public function add_rules_processing_actions() {
			$hooks = get_option( 'alg_wc_order_status_rules_hooks', array( 'woocommerce_order_status_changed' ) );
			foreach ( $hooks as $hook ) {
				$priority = apply_filters( 'alg_wc_order_status_rules_hooks_priority', 10, $hook );
				add_action( $hook, array( $this, 'process_rules_for_order' ), $priority );
				if ( 'alg_wc_order_status_rules_shop_order_screen' === $hook ) {
					add_action( 'admin_head', array( $this, 'shop_order_screen' ) );
					add_action( 'current_screen', array( $this, 'hpos_order_screen' ) );
				}
				if ( 'alg_wc_order_status_rules_shop_subscription_screen' === $hook ) {
					add_action( 'admin_head', array( $this, 'shop_subscription_screen' ) );
					add_action( 'current_screen', array( $this, 'hpos_order_screen' ) );
				}
			}
		}

		/**
		 * Admin "Edit order" and "Edit subscription" pages with High-Performance Order Storage (HPOS).
		 *
		 * Runs before WooCommerce loads the order, so that the page shows the new status.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WP_Screen $screen Current screen.
		 *
		 * @return void
		 */
		public function hpos_order_screen( $screen ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if (
				! isset( $_GET['action'], $_GET['id'] ) ||
				'edit' !== $_GET['action'] ||
				! empty( $_POST ) || // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The order is being saved.
				! current_user_can( 'edit_shop_orders' ) || // phpcs:ignore WordPress.WP.Capabilities.Unknown
				! function_exists( 'wc_get_page_screen_id' )
			) {
				return;
			}
			$order_id = absint( $_GET['id'] );
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			foreach ( array( 'shop_order', 'shop_subscription' ) as $type ) {
				$screen_id = wc_get_page_screen_id( $type );
				if ( $screen_id && $type !== $screen_id && $screen_id === $screen->id ) {
					$this->source = 'screen';
					do_action( "alg_wc_order_status_rules_{$type}_screen", $order_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.InterpolatedHooknameNotSnakeCase
					$this->source = 'status';
				}
			}
		}

		/**
		 * Shop order screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @todo (dev) Maybe there is an easier way, e.g., use some existing action instead?
		 */
		public function shop_order_screen() {
			if (
				function_exists( 'get_current_screen' ) &&
				( $current_screen = get_current_screen() ) && // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.FoundInControlStructure, Generic.CodeAnalysis.AssignmentInCondition.Found
				'shop_order' === $current_screen->id
			) {
				do_action( 'alg_wc_order_status_rules_shop_order_screen', get_the_ID() );
			}
		}

		/**
		 * Shop subscription screen.
		 *
		 * @version 3.3.0
		 * @since   3.3.0
		 *
		 * @todo (dev) Maybe there is an easier way, e.g., use some existing action instead?
		 */
		public function shop_subscription_screen() {
			if (
				function_exists( 'get_current_screen' ) &&
				( $current_screen = get_current_screen() ) && // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.FoundInControlStructure, Generic.CodeAnalysis.AssignmentInCondition.Found
				'shop_subscription' === $current_screen->id
			) {
				do_action( 'alg_wc_order_status_rules_shop_subscription_screen', get_the_ID() );
			}
		}

		/**
		 * On no history.
		 *
		 * @version 1.8.0
		 * @since   1.4.0
		 */
		public function on_no_history() {
			if ( ! isset( $this->on_no_history ) ) {
				$this->on_no_history = get_option( 'alg_wc_order_status_rules_no_history', 'use_date_modified' );
			}
			return $this->on_no_history;
		}

		/**
		 * Process rules URL.
		 *
		 * @version 4.0.0
		 * @since   1.3.0
		 *
		 * @todo (dev) Optional "rule ID to process".
		 * @todo (dev) Optional "order ID to process" (https://wordpress.org/support/topic/orderid-trigger/).
		 */
		public function process_rules_url() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			$secret = (string) get_option( 'alg_wc_order_status_rules_url_secret', '' );
			if (
				! isset( $_GET['alg_wc_order_status_rules_process_rules'] ) ||
				! isset( $_GET['secret'] ) ||
				! is_string( $_GET['secret'] ) ||
				'' === $secret || // An empty secret must not open the URL to everyone.
				! hash_equals( $secret, sanitize_text_field( wp_unslash( $_GET['secret'] ) ) ) ||
				is_admin()
			) {
				return;
			}

			$this->source = 'url';
			$this->process_rules( false );

			// Only here, after the secret was checked.
			if ( isset( $_REQUEST['alg_wc_order_status_rules_process_rules_redirect'] ) ) {
				wp_redirect( sanitize_url( wp_unslash( $_REQUEST['alg_wc_order_status_rules_process_rules_redirect'] ) ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
				exit;
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			die();
		}

		/**
		 * Process rules manual.
		 *
		 * @version 4.0.0
		 * @since   1.2.0
		 */
		public function process_rules_manual() {
			if ( 'yes' === get_option( 'alg_wc_order_status_rules_run_now', 'no' ) ) {
				update_option( 'alg_wc_order_status_rules_run_now', 'no' );
				$this->source = 'manual';
				$changed      = $this->process_rules( false );
				$this->source = 'status';
				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message(
						__( '"Run all rules now" tool executed.', 'order-status-rules-for-woocommerce' ) . ' ' .
						sprintf(
							/* Translators: %d: Number of orders. */
							_n( '%d order changed.', '%d orders changed.', $changed, 'order-status-rules-for-woocommerce' ),
							$changed
						)
					);
				} else {
					add_action( 'admin_notices', array( $this, 'admin_notice_process_rules_manual' ) );
				}
			}
		}

		/**
		 * Admin notice process rules manual.
		 *
		 * @version 3.8.0
		 * @since   1.2.0
		 */
		public function admin_notice_process_rules_manual() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( '"Run all rules now" tool executed.', 'order-status-rules-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Get trigger time skip days.
		 *
		 * @version 3.9.6
		 * @since   2.4.0
		 *
		 * @param int         $last_record_time Last record time.
		 * @param int         $trigger_time     Trigger time.
		 * @param array|false $skip_days        Skip days.
		 * @param array|false $skip_dates       Skip dates.
		 *
		 * @return int Trigger time with skip days and dates considered.
		 */
		public function get_trigger_time_skip_days( $last_record_time, $trigger_time, $skip_days = false, $skip_dates = false ) {
			$skip_days  = ( is_array( $skip_days ) && count( $skip_days ) < 7 ? $skip_days : false ); // Not saved in old rules.
			$skip_dates = array_map( 'trim', explode( ',', (string) $skip_dates ) );

			if ( ! empty( $skip_days ) || ! empty( $skip_dates ) ) {
				$total = $last_record_time;
				$valid = 0;

				while ( $valid <= $trigger_time ) {
					$step = ( strtotime( 'tomorrow', $total ) - $total );
					if (
						(
							empty( $skip_days ) ||
							! in_array( date( 'N', $total ), array_map( 'strval', $skip_days ), true ) // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
						) &&
						(
							empty( $skip_dates ) ||
							! in_array( date( 'm-d', $total ), array_map( 'strval', $skip_dates ), true ) // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
						)
					) {
						$valid += $step;
					}
					$total += $step;
				}

				$trigger_time = ( $total - $last_record_time - ( $valid - $trigger_time ) );
			}

			return $trigger_time;
		}

		/**
		 * Get time remaining.
		 *
		 * @version 3.5.0
		 * @since   1.0.1
		 *
		 * @param int         $last_record_time Last record time.
		 * @param int         $trigger_time     Trigger time.
		 * @param array|false $skip_days        Skip days.
		 * @param array|false $skip_dates       Skip dates.
		 * @param int|false   $current_time     Current time.
		 *
		 * @return int Time remaining.
		 *
		 * @todo (dev) Rename `get_time_remaining()` to `get_seconds_remaining()`, `$last_record_time` to `$start`, `$trigger_time` to `$offset`, `get_trigger_time_skip_days()` to `get_offset_skip_days()`?
		 */
		public function get_time_remaining( $last_record_time, $trigger_time, $skip_days = false, $skip_dates = false, $current_time = false ) {
			$current_time = ( $current_time ? $current_time : current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			$offset       = $this->get_trigger_time_skip_days( $last_record_time, $trigger_time, $skip_days, $skip_dates );
			return ( $last_record_time + $offset - $current_time );
		}

		/**
		 * Get order status change history.
		 *
		 * @version 3.9.6
		 * @since   1.4.0
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return array|false Order status change history or false if order not found.
		 *
		 * @todo (dev) Use `getTimestamp()`, not `getOffsetTimestamp()`.
		 */
		public function get_order_status_change_history( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return false;
			}

			$data = $this->get_order_status_change_history_meta( $order );

			if ( empty( $data ) && 'do_nothing' !== $this->on_no_history() ) {
				$date = (
					'use_date_created' === $this->on_no_history() || $this->is_improved_unpaid( $order ) ?
					$order->get_date_created() :
					$order->get_date_modified()
				);
				if ( $date ) {
					$data = array(
						array(
							'time' => $date->getOffsetTimestamp(),
							'from' => 'N/A',
							'to'   => $order->get_status(),
						),
					);
				}
			}

			return $data;
		}

		/**
		 * Is it an unpaid order that must be counted from the time it was placed?
		 *
		 * An order that is still pending has never changed its status, so any edit would start its time again.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WC_Order $order Order object.
		 *
		 * @return bool
		 */
		public function is_improved_unpaid( $order ) {
			return ( $this->is_improved_matching() && 'pending' === $order->get_status() );
		}

		/**
		 * Is the "Improved matching" option on?
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public function is_improved_matching() {
			return ( 'yes' === get_option( 'alg_wc_order_status_rules_improved_matching', 'no' ) );
		}

		/**
		 * Init options.
		 *
		 * @version 3.9.6
		 * @since   1.6.0
		 *
		 * @todo (dev) Call this only once, e.g., in constructor, or on `init` action.
		 * @todo (dev) `$this->options`: Rename?
		 * @todo (dev) `$this->options['from']`: Redo?
		 * @todo (dev) Code refactoring?
		 */
		public function init_options() {
			if ( ! isset( $this->options ) ) {
				// Rules options: General.
				$this->options = array(
					'enabled'            => get_option( 'alg_wc_order_status_rules_enabled', array() ),
					'from'               => get_option( 'alg_wc_order_status_rules_from', array() ),
					'to'                 => get_option( 'alg_wc_order_status_rules_to', array() ),
					'time_triggers'      => get_option( 'alg_wc_order_status_rules_time_trigger', array() ),
					'time_trigger_units' => get_option( 'alg_wc_order_status_rules_time_trigger_unit', array() ),
					'skip_days'          => get_option( 'alg_wc_order_status_rules_skip_days', array() ),
					'skip_dates'         => get_option( 'alg_wc_order_status_rules_skip_dates', array() ),
					'titles'             => get_option( 'alg_wc_order_status_rules_title', array() ),
				);

				// Rules options: Conditions.
				$disabled_conditions = get_option( 'alg_wc_order_status_rules_disabled_conditions', array() );
				foreach ( $this->conditions->get() as $condition_id => $condition_title ) {
					$is_enabled = ( ! in_array( $condition_id, $disabled_conditions, true ) );
					switch ( $condition_id ) {
						case 'meta':
							$keys = array( 'meta_key', 'meta_value', 'meta_value_is_multiple', 'meta_compare' );
							break;
						case 'coupons':
							$keys = array( 'coupons', 'specific_coupons' );
							break;
						case 'products':
						case 'product_cats':
						case 'product_tags':
						case 'product_stock_status':
							$keys = array( $condition_id, "{$condition_id}_require_all" ); // Mislabeled; should be e.g., `"{$condition_id}_action"`.
							break;
						case 'min_amount':
						case 'max_amount':
							$keys = array( $condition_id, "{$condition_id}_type" );
							break;
						case 'shipping_instances':
							$keys = array( $condition_id, 'pickup_location_name' );
							break;
						default:
							$keys = array( $condition_id );
					}
					foreach ( $keys as $key ) {
						$this->options[ $key ] = ( $is_enabled ? get_option( 'alg_wc_order_status_rules_' . $key, array() ) : array() );
					}
				}

				// Rules options: Sort & slice.
				foreach ( $this->options as &$option ) {
					ksort( $option );
					$option = array_filter(
						$option,
						array( $this, 'filter_rule' ),
						ARRAY_FILTER_USE_BOTH
					);
				}

				// General options.
				$this->do_use_last_record = ( 'use_last_record' === get_option( 'alg_wc_order_status_rules_non_matching', 'do_nothing' ) );
			}
		}

		/**
		 * Filter rule.
		 *
		 * @version 3.9.5
		 * @since   3.9.0
		 *
		 * @param mixed $value The value.
		 * @param int   $key   The key.
		 *
		 * @return bool
		 */
		public function filter_rule( $value, $key ) {
			return ( $key <= $this->rules_total() );
		}

		/**
		 * Rules total.
		 *
		 * @version 3.9.5
		 * @since   1.2.0
		 */
		public function rules_total() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if (
				isset( $_REQUEST['page'], $_REQUEST['tab'], $_REQUEST['alg_wc_order_status_rules_total'] ) &&
				'wc-settings' === $_REQUEST['page'] &&
				'alg_wc_order_status_rules' === $_REQUEST['tab'] &&
				! empty( $_REQUEST['alg_wc_order_status_rules_total'] ) &&
				empty( $_REQUEST['section'] )
			) {
				// Fixes the issue when "Total rules" option has just been changed.
				return (
					! empty( $_REQUEST['alg_wc_order_status_rules__reset'] ) ?
					1 :
					intval( $_REQUEST['alg_wc_order_status_rules_total'] )
				);
			}
			return get_option( 'alg_wc_order_status_rules_total', 1 );
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Do apply rule.
		 *
		 * @version 3.9.6
		 * @since   1.6.0
		 *
		 * @param int   $rule_id The rule ID.
		 * @param array $args    The arguments.
		 *
		 * @return bool
		 *
		 * @todo (dev) Safe-check: `status_from != status_to`.
		 */
		public function do_apply_rule( $rule_id, $args ) {
			$this->init_options();
			$result = (
				( isset( $this->options['enabled'][ $rule_id ] ) && 'yes' === $this->options['enabled'][ $rule_id ] ) &&
				( isset( $this->options['time_triggers'][ $rule_id ] ) ) &&
				( isset( $this->options['to'][ $rule_id ] ) ) &&
				( 'wc-' . $args['order_status'] === $args['from'] && 'wc-' . $args['last_record']['to'] === $args['from'] ) &&
				$this->conditions->check( $this->options, $rule_id, $args )
			);
			return apply_filters( 'alg_wc_order_status_rules_do_apply_rule', $result, $args['order'], $rule_id, $args );
		}

		/**
		 * Process rules.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 *
		 * @param bool $do_die Whether to die after processing rules.
		 *
		 * @return int Number of changed orders.
		 *
		 * @see https://github.com/woocommerce/woocommerce/wiki/wc_get_orders-and-WC_Order_Query
		 *
		 * @todo (dev) Code refactoring: `args`, `step`, `skip`?
		 * @todo (dev) Optimization: Stop on `( $last_record['to'] !== $args['order_status'] && ! $this->do_use_last_record )`.
		 * @todo (dev) Optimization: Meta query: `_alg_wc_order_status_change_history` not empty (only if `'do_nothing' === $this->on_no_history()`)?
		 * @todo (dev) Log: Add more info.
		 * @todo (desc) Use `alg_wc_order_status_rules_process_rules_time_run`.
		 */
		public function process_rules( $do_die = true ) {
			update_option( 'alg_wc_order_status_rules_process_rules_time_run', time() );

			if ( $this->do_debug() ) {
				$this->add_to_log(
					__( 'Process rules: Started', 'order-status-rules-for-woocommerce' ) .
					( ! $do_die ? ' (' . __( 'manual', 'order-status-rules-for-woocommerce' ) . ')' : '' )
				);
			}

			$this->init_options();

			$counter  = 0;
			$statuses = $this->get_statuses_to_process();
			if ( ! empty( $statuses ) ) {
				$max_orders = get_option( 'alg_wc_order_status_rules_wc_get_orders_max_orders', -1 );
				$user_args  = get_option( 'alg_wc_order_status_rules_wc_get_orders_args', array() );
				$orders     = wc_get_orders(
					apply_filters(
						'alg_wc_order_status_rules_wc_get_orders_args',
						array(
							'limit'   => -1,
							'status'  => $statuses,
							'return'  => 'ids',
							'orderby' => ( $user_args['orderby'] ?? 'date' ),
							'order'   => ( $user_args['order'] ?? 'DESC' ),
							'type'    => ( $user_args['type'] ?? array( 'shop_order' ) ),
						),
						$this
					)
				);
				$orders     = apply_filters( 'alg_wc_order_status_rules_wc_get_orders', $orders, $this );
				foreach ( $orders as $order_id ) {
					if ( -1 !== (int) $max_orders && $counter >= $max_orders ) {
						if ( $this->do_debug() ) {
							$this->add_to_log( __( 'Process rules: Maximum number of updated orders reached', 'order-status-rules-for-woocommerce' ) );
						}
						break;
					}
					try {
						if ( $this->process_rules_for_order( $order_id ) ) {
							++$counter;
						}
					} catch ( \Throwable $e ) {
						// One broken order must not stop the others.
						$this->add_to_log(
							sprintf(
								/* Translators: %1$s: Order ID, %2$s: Error message. */
								__( 'Process rules: Order #%1$s: Error: %2$s', 'order-status-rules-for-woocommerce' ),
								$order_id,
								$e->getMessage()
							)
						);
					}
				}
			}

			update_option(
				'alg_wc_order_status_rules_last_run',
				array(
					'time'    => time(),
					'changed' => $counter,
				),
				false
			);

			if ( $this->do_debug() ) {
				$this->add_to_log( __( 'Process rules: Finished', 'order-status-rules-for-woocommerce' ) );
			}

			if ( $do_die ) {
				die();
			}

			return $counter;
		}

		/**
		 * Get statuses to process: "Status from" of the enabled rules.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_statuses_to_process() {
			$statuses = array();
			foreach ( $this->options['from'] as $rule_id => $from ) {
				if ( 'yes' === ( $this->options['enabled'][ $rule_id ] ?? 'no' ) ) {
					$statuses = array_merge( $statuses, $this->get_rule_from( $rule_id ) );
				}
			}
			return array_values( array_unique( $statuses ) );
		}

		/**
		 * Get "Status from" of a rule.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int $rule_id Rule ID.
		 *
		 * @return array
		 */
		public function get_rule_from( $rule_id ) {
			return apply_filters( 'alg_wc_order_status_rules_rule_from', array( $this->options['from'][ $rule_id ] ), $rule_id );
		}

		/**
		 * Get "Status from" to compare an order with.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int    $rule_id      Rule ID.
		 * @param string $order_status Order status, no prefix.
		 *
		 * @return string
		 */
		public function get_rule_from_for_order( $rule_id, $order_status ) {
			return (
				in_array( 'wc-' . $order_status, $this->get_rule_from( $rule_id ), true ) ?
				'wc-' . $order_status :
				$this->options['from'][ $rule_id ]
			);
		}

		/**
		 * Get seconds left until a rule changes an order.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int   $rule_id      Rule ID.
		 * @param array $args         Arguments: `order`, `order_status`, `last_record`, `from`.
		 * @param int   $current_time Current time.
		 *
		 * @return int
		 */
		public function get_rule_time_remaining( $rule_id, $args, $current_time = 0 ) {
			$current_time = ( $current_time ? $current_time : current_time( 'timestamp' ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			$unit         = ( $this->options['time_trigger_units'][ $rule_id ] ?? 'hour' );
			return apply_filters(
				'alg_wc_order_status_rules_rule_time_remaining',
				$this->get_time_remaining(
					$args['last_record']['time'],
					(int) $this->options['time_triggers'][ $rule_id ] * $this->get_trigger_unit_step( $unit ),
					( $this->options['skip_days'][ $rule_id ] ?? false ),
					( $this->options['skip_dates'][ $rule_id ] ?? false ),
					$current_time
				),
				$rule_id,
				$args,
				$current_time,
				$this
			);
		}

		/**
		 * Get the rule that changes an order next.
		 *
		 * The rule with the shortest time left. If more rules are due (or have the same time left), then the first of them, as in `process_rules_for_order()`.
		 *
		 * @version 4.0.1
		 * @since   4.0.1
		 *
		 * @param array $args         Arguments, see `get_rule_args()`.
		 * @param int   $current_time Current time.
		 *
		 * @return array|false Keys: `rule_id`, `left` (seconds). False if no rule matches.
		 */
		public function get_next_rule( $args, $current_time = 0 ) {
			$next = false;
			foreach ( array_keys( $this->options['from'] ) as $rule_id ) {
				$args['from'] = $this->get_rule_from_for_order( $rule_id, $args['order_status'] );
				if ( ! $this->do_apply_rule( $rule_id, $args ) || ! $this->is_existing_status( $this->options['to'][ $rule_id ] ) ) {
					continue;
				}
				$left = $this->get_rule_time_remaining( $rule_id, $args, $current_time );
				if ( false === $next || max( 0, $left ) < max( 0, $next['left'] ) ) {
					$next = array(
						'rule_id' => $rule_id,
						'left'    => $left,
					);
				}
			}
			return $next;
		}

		/**
		 * Get arguments to check the rules for an order.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WC_Order $order          Order object.
		 * @param array    $status_history Status change history.
		 *
		 * @return array
		 */
		public function get_rule_args( $order, $status_history ) {
			$last_record = end( $status_history );
			$status      = $order->get_status();
			if ( $last_record['to'] !== $status && $this->do_use_last_record ) {
				$last_record['to'] = $status;
			}
			return array(
				'order_status' => $status,
				'order'        => $order,
				'last_record'  => $last_record,
			);
		}

		/**
		 * Does the status exist? WooCommerce moves an order to "Pending payment" when its new status does not exist.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $status Status, with the prefix.
		 *
		 * @return bool
		 */
		public function is_existing_status( $status ) {
			return (
				array_key_exists( $status, wc_get_order_statuses() ) ||
				( function_exists( 'wcs_get_subscription_statuses' ) && array_key_exists( $status, wcs_get_subscription_statuses() ) )
			);
		}

		/**
		 * Process rules for order.
		 *
		 * @version 4.0.0
		 * @since   2.2.0
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return bool
		 *
		 * @todo (dev) Check if it's a valid order at the beginning (i.e., `( $order = wc_get_order( $order_id ) )`).
		 */
		public function process_rules_for_order( $order_id ) {
			$this->init_options();

			if ( $this->do_debug() ) {
				$this->add_to_log(
					sprintf(
						/* Translators: %s: Order ID. */
						__( 'Process rules: Order #%s', 'order-status-rules-for-woocommerce' ),
						$order_id
					)
				);
			}

			$status_history = $this->get_order_status_change_history( $order_id );

			if ( ! empty( $status_history ) ) {
				$order = wc_get_order( $order_id );
				if ( ! $order || ! is_callable( array( $order, 'update_status' ) ) ) {
					if ( $this->do_debug() ) {
						$this->add_to_log(
							sprintf(
								/* Translators: %s: Order ID. */
								__( 'Process rules: Skipping order #%s', 'order-status-rules-for-woocommerce' ),
								$order_id
							)
						);
					}
					return false;
				}

				$args = $this->get_rule_args( $order, $status_history );

				// Rules loop (stops after first applied rule).
				foreach ( $this->options['from'] as $rule_id => $from ) {
					$from         = $this->get_rule_from_for_order( $rule_id, $args['order_status'] );
					$args['from'] = $from;

					// Apply the rule.
					if (
						$this->do_apply_rule( $rule_id, $args ) &&
						$this->get_rule_time_remaining( $rule_id, $args ) <= 0
					) {
						// "Status to" was deleted.
						if ( ! $this->is_existing_status( $this->options['to'][ $rule_id ] ) ) {
							if ( $this->do_debug() ) {
								$this->add_to_log(
									sprintf(
										/* Translators: %1$s: Order ID, %2$s: Order status, %3$s: Rule ID. */
										__( 'Process rules: Order #%1$s: Status %2$s of rule #%3$s does not exist', 'order-status-rules-for-woocommerce' ),
										$order_id,
										$this->options['to'][ $rule_id ],
										$rule_id
									)
								);
							}
							continue;
						}

						// Custom actions.
						do_action( 'alg_wc_order_status_rules_before_rule_applied', $order, $rule_id, $args, $this );

						// Prepare note.
						$rule = (
							sprintf(
								/* Translators: %s: Rule ID. */
								__( 'Rule #%s', 'order-status-rules-for-woocommerce' ),
								$rule_id
							) .
							(
								! empty( $this->options['titles'][ $rule_id ] ) ?
								': ' . $this->options['titles'][ $rule_id ] :
								''
							)
						);
						$note = sprintf(
							/* Translators: %s: Rule title. */
							__( 'Status updated by "Order Status Rules for WooCommerce" plugin (%s).', 'order-status-rules-for-woocommerce' ),
							$rule
						);

						// Update status.
						$this->update_status( $order, substr( $this->options['to'][ $rule_id ], 3 ), $note );

						// Custom actions.
						do_action( 'alg_wc_order_status_rules_after_rule_applied', $order, $rule_id, $args, $this );

						// Debug.
						if ( $this->do_debug() ) {
							$this->add_to_log(
								sprintf(
									/* Translators: %1$s: Order ID, %2$s: Order status, %3$s: Order status, %4$s: Rule title. */
									__( 'Process rules: Order #%1$s: from %2$s to %3$s (%4$s)', 'order-status-rules-for-woocommerce' ),
									$order_id,
									$from,
									$this->options['to'][ $rule_id ],
									$rule
								)
							);
						}

						// Exit.
						return true;
					}
				}
			} elseif ( $this->do_debug() ) {
				$this->add_to_log(
					sprintf(
						/* Translators: %s: Order ID. */
						__( 'Process rules: Order #%s: No order status change history found', 'order-status-rules-for-woocommerce' ),
						$order_id
					)
				);
			}

			return false;
		}

		/**
		 * Update status.
		 *
		 * @version 3.9.4
		 * @since   3.3.0
		 *
		 * @param WC_Order $order      Order object.
		 * @param string   $new_status New order status.
		 * @param string   $note       Order note.
		 *
		 * @return void
		 *
		 * @todo (dev) `remove_action`: Check with `has_action()`?
		 */
		public function update_status( $order, $new_status, $note = '' ) {
			$had_action = array();
			foreach ( array( 'woocommerce_order_status_changed', 'woocommerce_subscription_status_changed' ) as $_hook ) {
				$priority             = apply_filters( 'alg_wc_order_status_rules_hooks_priority', 10, $_hook );
				$had_action[ $_hook ] = (
					remove_action( $_hook, array( $this, 'process_rules_for_order' ), $priority ) ?
					$priority :
					false
				);
			}

			$order->update_status( $new_status, $note );

			foreach ( $had_action as $_hook => $_priority ) {
				if ( false !== $_priority ) {
					add_action( $_hook, array( $this, 'process_rules_for_order' ), $_priority );
				}
			}
		}

		/**
		 * Get trigger unit step.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @param string $unit Trigger unit.
		 *
		 * @return int Trigger unit step.
		 */
		public function get_trigger_unit_step( $unit ) {
			switch ( $unit ) {
				case 'second':
					return 1;
				case 'minute':
					return MINUTE_IN_SECONDS;
				case 'hour':
					return HOUR_IN_SECONDS;
				case 'day':
					return DAY_IN_SECONDS;
				case 'week':
					return WEEK_IN_SECONDS;
				default: // 'hour'
					return HOUR_IN_SECONDS;
			}
		}

		/**
		 * Save status change.
		 *
		 * @version 3.2.0
		 * @since   1.0.0
		 *
		 * @param int            $order_id Order ID.
		 * @param string         $from     Previous order status.
		 * @param string         $to       New order status.
		 * @param WC_Order|false $order    Order object, if available.
		 *
		 * @return false|void
		 *
		 * @todo (dev) When `$from` doesn't exist `woocommerce_order_status_changed` is not called; check `do_action( 'woocommerce_order_status_' . $status_transition['to'], $this->get_id(), $this );`.
		 * @todo (dev) Save `time()`, not `current_time()`.
		 * @todo (dev) Run this on more actions, e.g., `woocommerce_checkout_order_processed`?
		 * @todo (dev) Mark status change as "changed by plugin" (vs "changed manually/otherwise").
		 */
		public function save_status_change( $order_id, $from, $to, $order = false ) {
			$order = ( is_a( $order, 'WC_Order' ) ? $order : wc_get_order( $order_id ) );
			if ( ! $order ) {
				return false;
			}

			$status_history = $this->get_order_status_change_history_meta( $order );

			if ( empty( $status_history ) ) {
				$status_history = array();
			}

			$status_history[] = array(
				'time' => current_time( 'timestamp' ), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
				'from' => $from,
				'to'   => $to,
			);

			$this->update_order_status_change_history_meta( $order, $status_history );
		}

		/**
		 * Get date time format.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 */
		public function get_date_time_format() {
			return get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		}

		/**
		 * Get order status change history meta.
		 *
		 * @version 3.2.0
		 * @since   3.2.0
		 *
		 * @param WC_Order|int $order Order object or order ID.
		 *
		 * @return array|false Status change history or false if order not found.
		 */
		public function get_order_status_change_history_meta( $order ) {
			if ( is_numeric( $order ) ) {
				$order = wc_get_order( $order );
			}

			if ( ! $order ) {
				return false;
			}

			return $order->get_meta( '_alg_wc_order_status_change_history' );
		}

		/**
		 * Update order status change history meta.
		 *
		 * @version 3.2.0
		 * @since   3.2.0
		 *
		 * @param WC_Order|int $order   Order object or order ID.
		 * @param array        $data    Status change history data.
		 * @param bool         $do_save Whether to save the meta immediately.
		 *
		 * @return false|void False if order not found, otherwise void.
		 */
		public function update_order_status_change_history_meta( $order, $data, $do_save = true ) {
			if ( is_numeric( $order ) ) {
				$order = wc_get_order( $order );
			}

			if ( ! $order ) {
				return false;
			}

			$order->update_meta_data( '_alg_wc_order_status_change_history', $data );

			if ( $do_save ) {
				$order->save_meta_data();
			}
		}
	}

endif;

return new Alg_WC_Order_Status_Rules_Core();
