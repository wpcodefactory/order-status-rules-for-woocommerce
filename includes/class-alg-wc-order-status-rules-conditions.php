<?php
/**
 * Order Status Rules for WooCommerce - Conditions Class
 *
 * @version 3.9.6
 * @since   2.8.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status_Rules
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Order_Status_Rules_Conditions' ) ) :

	/**
	 * Alg_WC_Order_Status_Rules_Conditions class.
	 *
	 * @version 3.9.6
	 * @since   2.8.0
	 */
	class Alg_WC_Order_Status_Rules_Conditions {

		/**
		 * Get.
		 *
		 * @version 2.9.0
		 * @since   2.6.0
		 *
		 * @todo (feature) "Order type", e.g., "Any", "Order", "Subscription".
		 */
		public function get() {
			return array(
				'min_amount'           => __( 'Minimum amount', 'order-status-rules-for-woocommerce' ),
				'max_amount'           => __( 'Maximum amount', 'order-status-rules-for-woocommerce' ),
				'min_qty'              => __( 'Minimum quantity', 'order-status-rules-for-woocommerce' ),
				'max_qty'              => __( 'Maximum quantity', 'order-status-rules-for-woocommerce' ),
				'gateways'             => __( 'Payment gateways', 'order-status-rules-for-woocommerce' ),
				'shipping_instances'   => __( 'Shipping methods', 'order-status-rules-for-woocommerce' ),
				'billing_countries'    => __( 'Billing country', 'order-status-rules-for-woocommerce' ),
				'shipping_countries'   => __( 'Shipping country', 'order-status-rules-for-woocommerce' ),
				'products'             => __( 'Products', 'order-status-rules-for-woocommerce' ),
				'product_cats'         => __( 'Product categories', 'order-status-rules-for-woocommerce' ),
				'product_tags'         => __( 'Product tags', 'order-status-rules-for-woocommerce' ),
				'product_stock_status' => __( 'Product stock status', 'order-status-rules-for-woocommerce' ),
				'coupons'              => __( 'Coupons', 'order-status-rules-for-woocommerce' ),
				'billing_emails'       => __( 'Billing emails', 'order-status-rules-for-woocommerce' ),
				'user_roles'           => __( 'User roles', 'order-status-rules-for-woocommerce' ),
				'users'                => __( 'Users', 'order-status-rules-for-woocommerce' ),
				'paying_customer'      => __( 'Paying customer', 'order-status-rules-for-woocommerce' ),
				'meta'                 => __( 'Meta', 'order-status-rules-for-woocommerce' ),
				'date_created_before'  => __( 'Date created before', 'order-status-rules-for-woocommerce' ),
				'date_created_after'   => __( 'Date created after', 'order-status-rules-for-woocommerce' ),
			);
		}

		/**
		 * Check min max amounts.
		 *
		 * @version 3.5.0
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 *
		 * @todo (dev) Calculate only if needed, i.e., if the condition(s) is enabled, etc.
		 */
		public function check_min_max_amounts( $options, $rule_id, $order ) {
			// Get order amount, e.g., subtotal.
			foreach ( array( 'min_amount', 'max_amount' ) as $condition_id ) {
				$amount_type = ( $options[ "{$condition_id}_type" ][ $rule_id ] ?? 'subtotal' );
				switch ( $amount_type ) {
					case 'total':
						$amount[ $condition_id ] = apply_filters(
							'alg_wc_order_status_rules_order_amount',
							(float) $order->get_total(),
							$options,
							$rule_id,
							$order,
							$condition_id
						);
						break;
					default: // 'subtotal':
						$amount[ $condition_id ] = apply_filters(
							'alg_wc_order_status_rules_order_amount',
							$order->get_subtotal(),
							$options,
							$rule_id,
							$order,
							$condition_id
						);
				}
			}

			// Get order quantity.
			$quantity = apply_filters( 'alg_wc_order_status_rules_order_quantity', $order->get_item_count(), $options, $rule_id, $order );

			// Check order amount and quantity.
			return (
				// Amount.
				(
					! isset( $options['min_amount'][ $rule_id ] ) ||
					'' === $options['min_amount'][ $rule_id ] ||
					$amount['min_amount'] >= $options['min_amount'][ $rule_id ]
				) &&
				(
					! isset( $options['max_amount'][ $rule_id ] ) ||
					'' === $options['max_amount'][ $rule_id ] ||
					$amount['max_amount'] <= $options['max_amount'][ $rule_id ]
				) &&

				// Quantity.
				(
					! isset( $options['min_qty'][ $rule_id ] ) ||
					'' === $options['min_qty'][ $rule_id ] ||
					$quantity >= $options['min_qty'][ $rule_id ]
				) &&
				(
					! isset( $options['max_qty'][ $rule_id ] ) ||
					'' === $options['max_qty'][ $rule_id ] ||
					$quantity <= $options['max_qty'][ $rule_id ]
				)
			);
		}

		/**
		 * Check gateways.
		 *
		 * @version 3.9.6
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_gateways( $options, $rule_id, $order ) {
			return (
				empty( $options['gateways'][ $rule_id ] ) ||
				in_array(
					( is_callable( array( $order, 'get_payment_method' ) ) ? $order->get_payment_method() : '' ),
					$options['gateways'][ $rule_id ],
					true
				)
			);
		}

		/**
		 * Get shipping method instance or method ID.
		 *
		 * @version 3.9.0
		 * @since   2.1.0
		 *
		 * @param object $shipping_method Shipping method object.
		 *
		 * @return string
		 */
		public function get_shipping_method_instance_or_method_id( $shipping_method ) {
			$instance_id = $shipping_method->get_instance_id();
			return (
				$instance_id ?
				$instance_id :
				$shipping_method->get_method_id()
			);
		}

		/**
		 * Check shipping methods.
		 *
		 * @version 3.9.6
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_shipping_methods( $options, $rule_id, $order ) {
			if ( ! empty( $options['shipping_instances'][ $rule_id ] ) ) {
				$shipping_methods   = (
					is_callable( array( $order, 'get_shipping_methods' ) ) ?
					$order->get_shipping_methods() :
					array()
				);
				$shipping_instances = (
					! empty( $shipping_methods ) ?
					array_map( array( $this, 'get_shipping_method_instance_or_method_id' ), $shipping_methods ) :
					array()
				);
				if ( ! $this->is_array_intersect( $shipping_instances, $options['shipping_instances'][ $rule_id ] ) ) {
					return false;
				}
				// Local pickup location name.
				$pickup_location_name = ( $options['pickup_location_name'][ $rule_id ] ?? '' );
				if (
					'' !== $pickup_location_name &&
					in_array( 'pickup_location', $shipping_instances, true ) &&
					in_array( 'pickup_location', $options['shipping_instances'][ $rule_id ], true )
				) {
					foreach ( $shipping_methods as $shipping_method ) {
						if ( 'pickup_location' === $shipping_method->get_method_id() ) {
							return ( $pickup_location_name === $shipping_method->get_meta( 'pickup_location' ) );
						}
					}
				}
			}
			return true;
		}

		/**
		 * Check data.
		 *
		 * @version 3.9.6
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 *
		 * @todo (feature) States?
		 */
		public function check_data( $options, $rule_id, $order ) {
			return (
				(
					empty( $options['billing_countries'][ $rule_id ] ) ||
					in_array(
						( is_callable( array( $order, 'get_billing_country' ) ) ? $order->get_billing_country() : '' ),
						$options['billing_countries'][ $rule_id ],
						true
					)
				) &&
				(
					empty( $options['shipping_countries'][ $rule_id ] ) ||
					in_array(
						( is_callable( array( $order, 'get_shipping_country' ) ) ? $order->get_shipping_country() : '' ),
						$options['shipping_countries'][ $rule_id ],
						true
					)
				) &&
				(
					empty( $options['billing_emails'][ $rule_id ] ) ||
					$this->check_billing_email(
						( is_callable( array( $order, 'get_billing_email' ) ) ? $order->get_billing_email() : '' ),
						array_map( 'trim', explode( ',', $options['billing_emails'][ $rule_id ] ) )
					)
				)
			);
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
			return alg_wc_order_status_rules()->core->is_improved_matching();
		}

		/**
		 * Check billing email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $email  Billing email of the order.
		 * @param array  $values Emails of the rule. With "Improved matching": `*@example.com` for all emails of a domain.
		 *
		 * @return bool
		 */
		public function check_billing_email( $email, $values ) {
			if ( in_array( $email, $values, true ) ) {
				return true;
			}
			if ( '' === $email || ! $this->is_improved_matching() ) {
				return false;
			}
			$email = strtolower( $email );
			foreach ( $values as $value ) {
				$value = strtolower( $value );
				if ( $email === $value ) {
					return true;
				}
				if ( 0 === strpos( $value, '*@' ) && substr( $email, -( strlen( $value ) - 1 ) ) === substr( $value, 1 ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Check order products.
		 *
		 * @version 3.9.6
		 * @since   1.6.0
		 *
		 * @param WC_Order $order        Order object.
		 * @param array    $values       Values.
		 * @param string   $type         Type.
		 * @param bool     $do_check_all Whether to check all.
		 * @param bool     $do_exclude   Whether to exclude.
		 *
		 * @return bool
		 */
		public function check_order_products( $order, $values, $type, $do_check_all, $do_exclude ) {
			$is_empty_order = true;

			// Go through order's products.
			foreach ( $order->get_items() as $item ) {
				$is_empty_order = false;

				// Type.
				switch ( $type ) {
					case 'product_stock_status':
						$product = wc_get_product(
							(
								! empty( $item['variation_id'] ) ?
								$item['variation_id'] :
								$item['product_id']
							)
						);
						$res     = (
							$product &&
							in_array( $product->get_stock_status(), $values, true )
						);
						break;
					case 'product_cats':
						$res = ( has_term( $values, 'product_cat', $item['product_id'] ) );
						break;
					case 'product_tags':
						$res = ( has_term( $values, 'product_tag', $item['product_id'] ) );
						break;
					default: // 'products'
						$res = (
							in_array( intval( $item['product_id'] ), array_map( 'intval', $values ), true ) ||
							in_array( intval( $item['variation_id'] ), array_map( 'intval', $values ), true )
						);
						break;
				}

				if ( $res ) {
					// Match.
					if ( ! $do_check_all ) {
						return (
							$do_exclude ?
							false : // Exclude (match, do NOT check all).
							true    // Require (match, do NOT check all).
						);
					}
				} else { // phpcs:ignore Universal.ControlStructures.DisallowLonelyIf.Found
					// Non-match.
					if ( $do_check_all ) {
						return (
							$do_exclude ?
							true : // Exclude (non-match, do check all).
							false  // Require (non-match, do check all).
						);
					}
				}
			}

			// Final result.
			return (
				$is_empty_order ?
				(
					$do_exclude ?
					true : // Exclude (an empty order).
					false  // Require (an empty order).
				) :
				(
					$do_exclude ?
					(
						$do_check_all ?
						false : // Exclude (do check all).
						true    // Exclude (do NOT check all).
					) :
					(
						$do_check_all ?
						true : // Require (do check all).
						false  // Require (do NOT check all).
					)
				)
			);
		}

		/**
		 * Check products.
		 *
		 * @version 3.9.6
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_products( $options, $rule_id, $order ) {
			foreach ( array( 'products', 'product_cats', 'product_tags', 'product_stock_status' ) as $type ) {
				if ( ! empty( $options[ $type ][ $rule_id ] ) ) {
					$action       = ( $options[ $type . '_require_all' ][ $rule_id ] ?? 'no' ); // Mislabeled; should be e.g., `$type . '_action'`.
					$do_check_all = ( in_array( $action, array( 'yes', 'exclude_all' ), true ) );
					$do_exclude   = ( in_array( $action, array( 'exclude', 'exclude_all' ), true ) );
					if ( ! $this->check_order_products( $order, $options[ $type ][ $rule_id ], $type, $do_check_all, $do_exclude ) ) {
						return false;
					}
				}
			}
			return true;
		}

		/**
		 * Check order coupons.
		 *
		 * @version 2.8.1
		 * @since   2.8.0
		 *
		 * @param WC_Order $order            Order object.
		 * @param string   $coupons          Coupons option ('any', 'none', 'specific').
		 * @param string   $specific_coupons Specific coupons (comma-separated).
		 *
		 * @return bool
		 */
		public function check_order_coupons( $order, $coupons, $specific_coupons ) {
			$order_coupons = $order->get_coupon_codes();
			switch ( $coupons ) {
				case 'any':
					return ( ! empty( $order_coupons ) );
				case 'none':
					return ( empty( $order_coupons ) );
				case 'specific':
					$specific_coupons = array_map( 'trim', explode( ',', $specific_coupons ) );
					if ( $this->is_improved_matching() ) {
						$order_coupons    = array_map( 'wc_strtolower', $order_coupons );
						$specific_coupons = array_map( 'wc_strtolower', $specific_coupons );
					}
					return $this->is_array_intersect( $order_coupons, $specific_coupons );
			}
			return true;
		}

		/**
		 * Check coupons.
		 *
		 * @version 3.5.0
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_coupons( $options, $rule_id, $order ) {
			return (
				empty( $options['coupons'][ $rule_id ] ) ||
				$this->check_order_coupons(
					$order,
					$options['coupons'][ $rule_id ],
					( $options['specific_coupons'][ $rule_id ] ?? '' )
				)
			);
		}

		/**
		 * Handle guest user role.
		 *
		 * @version 1.9.0
		 * @since   1.9.0
		 *
		 * @param string $value Value.
		 *
		 * @return string
		 */
		public function handle_guest_user_role( $value ) {
			return ( '' === $value ? 'guest' : $value );
		}

		/**
		 * Check user.
		 *
		 * @version 3.9.6
		 * @since   1.9.0
		 *
		 * @param WP_User|null $user   User object.
		 * @param array        $values Values.
		 * @param string       $type   Type of check ('user_id', 'user_roles', 'paying_customer').
		 *
		 * @return bool
		 *
		 * @todo (dev) `paying_customer`: Check if has any previous orders (vs `get_is_paying_customer()`)?
		 */
		public function check_user( $user, $values, $type ) {
			switch ( $type ) {
				case 'user_id':
					$user_id = ( $user && 0 !== (int) $user->ID ? $user->ID : 'guest' );
					return in_array( intval( $user_id ), array_map( 'intval', $values ), true );

				case 'user_roles':
					$user_roles = (
						$user && ! empty( $user->roles ) ?
						array_map( array( $this, 'handle_guest_user_role' ), $user->roles ) :
						array( 'guest' )
					);
					return $this->is_array_intersect( $user_roles, $values );

				case 'paying_customer':
					$customer           = ( $user ? new WC_Customer( $user->ID ) : false );
					$is_paying_customer = ( $customer ? $customer->get_is_paying_customer() : false );
					return (
						( 'yes' === $values && $is_paying_customer ) ||
						( 'no' === $values && ! $is_paying_customer )
					);
			}
		}

		/**
		 * Check users.
		 *
		 * @version 2.8.0
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_users( $options, $rule_id, $order ) {
			$user = $order->get_user();
			return (
				( empty( $options['user_roles'][ $rule_id ] ) || $this->check_user( $user, $options['user_roles'][ $rule_id ], 'user_roles' ) ) &&
				( empty( $options['users'][ $rule_id ] ) || $this->check_user( $user, $options['users'][ $rule_id ], 'user_id' ) ) &&
				( empty( $options['paying_customer'][ $rule_id ] ) || $this->check_user( $user, $options['paying_customer'][ $rule_id ], 'paying_customer' ) )
			);
		}

		/**
		 * Check order meta.
		 *
		 * @version 3.9.6
		 * @since   2.4.0
		 *
		 * @param WC_Order $order                  Order object.
		 * @param string   $meta_key               Meta key.
		 * @param string   $meta_value             Meta value.
		 * @param string   $meta_value_is_multiple Whether the meta value is multiple ('yes' or 'no').
		 * @param string   $meta_compare           Comparison type ('equals' or 'not_equals').
		 *
		 * @return bool
		 *
		 * @todo (dev) `alg_wc_order_status_rules_allow_multiple_order_meta`: Make it always `yes`, i.e., remove the option?
		 */
		public function check_order_meta( $order, $meta_key, $meta_value, $meta_value_is_multiple, $meta_compare ) {
			// Get order meta value.
			$_meta_value = (string) $order->get_meta( $meta_key );

			// Compare.
			$res = (
				'yes' === $meta_value_is_multiple ?
				(
					in_array( $_meta_value, explode( ',', $meta_value ), true ) ||
					( $this->is_improved_matching() && in_array( trim( $_meta_value ), array_map( 'trim', explode( ',', $meta_value ) ), true ) )
				) :
				$_meta_value === $meta_value
			);

			// Result.
			switch ( $meta_compare ) {
				case 'not_equals':
					return ! $res;

				default: // 'equals'
					return $res;
			}
		}

		/**
		 * Check meta.
		 *
		 * @version 3.5.3
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 */
		public function check_meta( $options, $rule_id, $order ) {
			return (
				empty( $options['meta_key'][ $rule_id ] ) ||
				$this->check_order_meta(
					$order,
					$options['meta_key'][ $rule_id ],
					( $options['meta_value'][ $rule_id ] ?? '' ),
					( $options['meta_value_is_multiple'][ $rule_id ] ?? 'no' ),
					( $options['meta_compare'][ $rule_id ] ?? 'equals' )
				)
			);
		}

		/**
		 * Check dates.
		 *
		 * @version 2.9.3
		 * @since   2.8.0
		 *
		 * @param array    $options Options array.
		 * @param int      $rule_id Rule ID.
		 * @param WC_Order $order   Order object.
		 *
		 * @return bool
		 *
		 * @todo (feature) `relative_date_selector`.
		 * @todo (feature) `time`.
		 */
		public function check_dates( $options, $rule_id, $order ) {
			$date_created = $order->get_date_created();
			$date_created = ( $date_created ? $date_created->getTimestamp() : 0 );
			$date_created = apply_filters( 'alg_wc_order_status_rules_check_dates_order_date', $date_created, $options, $rule_id, $order );
			return (
				(
					empty( $options['date_created_before'][ $rule_id ] ) ||
					$date_created < strtotime( $options['date_created_before'][ $rule_id ] )
				) &&
				(
					empty( $options['date_created_after'][ $rule_id ] ) ||
					$date_created > strtotime( $options['date_created_after'][ $rule_id ] )
				)
			);
		}

		/**
		 * Is array intersect.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $array1 First array.
		 * @param array $array2 Second array.
		 *
		 * @return bool
		 */
		public function is_array_intersect( $array1, $array2 ) {
			$intersect = array_intersect( $array1, $array2 );
			return ( ! empty( $intersect ) );
		}

		/**
		 * Check.
		 *
		 * @version 2.9.0
		 * @since   2.8.0
		 *
		 * @param array $options Options array.
		 * @param int   $rule_id Rule ID.
		 * @param array $args    Arguments array.
		 *
		 * @return bool
		 *
		 * @todo (feature) `order_function`?
		 */
		public function check( $options, $rule_id, $args ) {
			foreach ( array( 'min_max_amounts', 'gateways', 'shipping_methods', 'data', 'products', 'coupons', 'users', 'meta', 'dates' ) as $group ) {
				$func = 'check_' . $group;
				if ( ! $this->{$func}( $options, $rule_id, $args['order'] ) ) {
					return false;
				}
			}
			return true;
		}
	}

endif;

return new Alg_WC_Order_Status_Rules_Conditions();
