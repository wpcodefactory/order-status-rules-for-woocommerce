<?php
/**
 * Order Status Rules for WooCommerce - Settings
 *
 * @version 3.9.6
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status_Rules\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_Order_Status_Rules' ) ) :

	/**
	 * Alg_WC_Settings_Order_Status_Rules class.
	 *
	 * @version 3.9.6
	 * @since   1.0.0
	 */
	class Alg_WC_Settings_Order_Status_Rules extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 3.9.5
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_order_status_rules';
			$this->label = __( 'Order Status Rules', 'order-status-rules-for-woocommerce' );

			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-section.php';

			// "General" section.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-general.php';

			// "Rule" sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-rule.php';
			$total = alg_wc_order_status_rules()->core->rules_total();
			for ( $rule_id = 1; $rule_id <= $total; $rule_id++ ) {
				new Alg_WC_Order_Status_Rules_Settings_Rule( $rule_id );
			}

			// "Advanced" section.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-advanced.php';

			// "Tools" section.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-tools.php';

			// "My Account" section.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-my-account.php';

			// "Extra" section.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-order-status-rules-settings-extra.php';

			// More sections.
			do_action( 'alg_wc_order_status_rules_settings_sections' );

			// Scripts and styles.
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_order_status_rules_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_order_status_rules_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_order_status_rules_pro_card', array( $this, 'output_pro_card' ) );
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections.
		 *
		 * The sections are tabs in the header.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_sections() {}

		/**
		 * Output card start.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-osr-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/order-status-rules-for-woocommerce/';
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-osr-card is-pro">
				<div class="alg-wc-osr-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-osr-pro-badge"><?php esc_html_e( 'Pro', 'order-status-rules-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'order-status-rules-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Admin scripts and styles.
		 *
		 * @version 4.0.0
		 * @since   3.9.3
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function admin_scripts( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}

			// The time of the file is added, as caches must not serve an older one.
			wp_enqueue_script(
				'alg-wc-order-status-rules-admin',
				alg_wc_order_status_rules()->plugin_url() . '/assets/js/alg-wc-order-status-rules-admin.js',
				array( 'jquery' ),
				alg_wc_order_status_rules()->version . '.' . filemtime( dirname( __DIR__, 2 ) . '/assets/js/alg-wc-order-status-rules-admin.js' ),
				true
			);
			wp_enqueue_style(
				'alg-wc-order-status-rules-admin',
				alg_wc_order_status_rules()->plugin_url() . '/assets/css/alg-wc-order-status-rules-admin.css',
				array(),
				alg_wc_order_status_rules()->version . '.' . filemtime( dirname( __DIR__, 2 ) . '/assets/css/alg-wc-order-status-rules-admin.css' )
			);
		}

		/**
		 * Get URL of a section.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $section Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $section ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $section ) );
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version, links and sections.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			// The rules share one tab.
			$tabs    = array();
			$rules   = array();
			$is_rule = ( 0 === strpos( (string) $current_section, 'rule_' ) );
			foreach ( $this->get_sections() as $id => $label ) {
				if ( 0 !== strpos( (string) $id, 'rule_' ) ) {
					$tabs[ $id ] = $label;
					continue;
				}
				if ( ! $rules ) {
					$tabs[ $id ] = __( 'Rules', 'order-status-rules-for-woocommerce' );
				}
				$rules[ $id ] = $label;
			}
			$titles  = get_option( 'alg_wc_order_status_rules_title', array() );
			$enabled = get_option( 'alg_wc_order_status_rules_enabled', array() );
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-osr-header has-tabs wpfam-woocommerce-layout__header">
				<div class="alg-wc-osr-header__top">
					<img src="<?php echo esc_url( alg_wc_order_status_rules()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-osr-header__name">
						<h1><?php esc_html_e( 'WooCommerce Scheduled & Automatic Order Status Controller', 'order-status-rules-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'order-status-rules-for-woocommerce' ), alg_wc_order_status_rules()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-osr-header__links">
						<a href="https://wpfactory.com/docs/automatic-order-status-controller/" target="_blank"><?php esc_html_e( 'Documentation', 'order-status-rules-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'order-status-rules-for-woocommerce' ); ?></a>
					</div>
				</div>
				<nav class="alg-wc-osr-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'order-status-rules-for-woocommerce' ); ?>">
					<?php foreach ( $tabs as $id => $label ) : ?>
						<?php $is_current = ( isset( $rules[ $id ] ) ? $is_rule : (string) $id === (string) $current_section ); ?>
						<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( $is_current ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php if ( $is_rule ) : ?>
					<nav class="alg-wc-osr-header__subtabs" aria-label="<?php esc_attr_e( 'Rules', 'order-status-rules-for-woocommerce' ); ?>">
						<?php foreach ( $rules as $id => $label ) : ?>
							<?php
							$rule_id = (int) substr( $id, 5 );
							$is_on   = ( 'yes' === ( $enabled[ $rule_id ] ?? 'no' ) );
							/* Translators: %d: Rule ID. */
							$label = sprintf( __( 'Rule #%d', 'order-status-rules-for-woocommerce' ), $rule_id ) . ( ! empty( $titles[ $rule_id ] ) ? ': ' . $titles[ $rule_id ] : '' );
							if ( ! $is_on ) {
								/* Translators: %s: Rule title. */
								$label = sprintf( __( '%s (off)', 'order-status-rules-for-woocommerce' ), $label );
							}
							$is_current = ( (string) $id === (string) $current_section );
							?>
							<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>" title="<?php echo esc_attr( $label ); ?>" class="<?php echo ( $is_current ? 'current' : '' ) . ( $is_on ? '' : ' is-off' ); ?>"<?php echo ( $is_current ? ' aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output() {
			global $current_section;

			$settings = $this->get_settings();
			$pro_box  = apply_filters( 'alg_wc_order_status_rules_settings', $this->get_pro_box_html() );
			$fields   = array();
			foreach ( $settings as $field ) {
				if ( 'title' === $field['type'] ) {
					if ( '' !== $pro_box && $this->id . '_' . $current_section . '_settings_tools' === $field['id'] ) {
						$fields = array_merge( $fields, $this->get_pro_cards() );
					}
					$fields[] = array( 'type' => 'alg_wc_order_status_rules_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_order_status_rules_card_end' );
				}
			}

			echo '<div class="alg-wc-osr' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-osr-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Rules by a date: event, booking, delivery or expiry date', 'order-status-rules-for-woocommerce' ),
				__( 'Change a status without an email to the customer', 'order-status-rules-for-woocommerce' ),
				__( 'Your own order note for each rule', 'order-status-rules-for-woocommerce' ),
				__( 'Rule log with undo and CSV export', 'order-status-rules-for-woocommerce' ),
				__( 'Run rules on the orders you choose', 'order-status-rules-for-woocommerce' ),
				__( 'Status of paid orders for each payment method', 'order-status-rules-for-woocommerce' ),
			);
			return '<div class="alg-wc-osr-card alg-wc-osr-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'order-status-rules-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'order-status-rules-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Get cards that show what is in the Pro version. Their fields are disabled and never saved.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_pro_cards() {
			global $current_section;
			if ( 0 === strpos( (string) $current_section, 'rule_' ) ) {
				return array(
					array(
						'type'  => 'alg_wc_order_status_rules_pro_card',
						'title' => __( 'Dates, Emails and Notes', 'order-status-rules-for-woocommerce' ),
						'desc'  => '',
						'rows'  => array(
							__( 'Count from a date', 'order-status-rules-for-woocommerce' )     => __( 'For example, complete the order 1 day after the event date of the product.', 'order-status-rules-for-woocommerce' ),
							__( 'More than one status', 'order-status-rules-for-woocommerce' )  => __( 'Use the same rule for several "Status from".', 'order-status-rules-for-woocommerce' ),
							__( 'No customer email', 'order-status-rules-for-woocommerce' )     => __( 'Change the status, but do not send the WooCommerce email to the customer.', 'order-status-rules-for-woocommerce' ),
							__( 'Your own order note', 'order-status-rules-for-woocommerce' )   => __( 'Add a private note, or a note that the customer gets by email.', 'order-status-rules-for-woocommerce' ),
						),
					),
				);
			}
			if ( 'extra' === $current_section ) {
				return array(
					array(
						'type'  => 'alg_wc_order_status_rules_pro_card',
						'title' => __( 'Paid Order Status', 'order-status-rules-for-woocommerce' ),
						'desc'  => '',
						'rows'  => array(
							__( 'Other payment methods', 'order-status-rules-for-woocommerce' ) => __( 'Choose the status of paid orders for each payment method, for example cards or PayPal.', 'order-status-rules-for-woocommerce' ),
						),
					),
				);
			}
			return array();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.9.5
		 * @since   1.0.0
		 *
		 * @return array The settings array.
		 */
		public function get_settings() {
			global $current_section;

			// Settings.
			$settings = apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$settings = apply_filters( 'alg_wc_order_status_rules_section_settings', $settings, (string) $current_section );

			// Settings Tools: Start.
			$settings_tools = array();
			$settings_tools = array_merge(
				$settings_tools,
				array(
					array(
						'title' => __( 'Settings Tools', 'order-status-rules-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_settings_tools',
					),
				)
			);

			// Settings tools: Copy settings.
			$copy_rules = $this->get_copy_rules_options();
			if ( $copy_rules ) {
				$settings_tools = array_merge(
					$settings_tools,
					array(
						array(
							'title'    => __( 'Copy settings', 'order-status-rules-for-woocommerce' ),
							'desc'     => __( 'Select a rule to copy settings from and save changes.', 'order-status-rules-for-woocommerce' ),
							'desc_tip' => __( 'Please note that there is no undo for this action. Your current rule settings will be overwritten.', 'order-status-rules-for-woocommerce' ),
							'id'       => $this->id . '_' . $current_section . '_copy_settings',
							'default'  => '',
							'type'     => 'select',
							'options'  => $copy_rules,
							'class'    => 'chosen_select',
						),
					)
				);
			}

			// Settings Tools: Reset section settings.
			$settings_tools = array_merge(
				$settings_tools,
				array(
					array(
						'title'    => __( 'Reset section settings', 'order-status-rules-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'order-status-rules-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'order-status-rules-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
				)
			);

			// Settings Tools: End.
			$settings_tools = array_merge(
				$settings_tools,
				array(
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_settings_tools',
					),
				)
			);

			// Result.
			return array_merge( $settings, $settings_tools );
		}

		/**
		 * Get copy rules options.
		 *
		 * @version 3.9.5
		 * @since   3.5.4
		 *
		 * @return array|false The copy rules options array or false if not applicable.
		 */
		public function get_copy_rules_options() {
			global $current_section;

			if ( 'rule_' !== substr( $current_section, 0, 5 ) ) {
				return false;
			}

			$copy_rules = array( '' => __( 'Select a rule&hellip;', 'order-status-rules-for-woocommerce' ) );
			$total      = alg_wc_order_status_rules()->core->rules_total();
			for ( $rule_id = 1; $rule_id <= $total; $rule_id++ ) {
				$copy_rules[ 'rule_' . $rule_id ] = strtoupper(
					sprintf(
						/* Translators: %d: Rule ID. */
						__( 'Rule #%d', 'order-status-rules-for-woocommerce' ),
						$rule_id
					)
				);
			}
			unset( $copy_rules[ $current_section ] );

			return ( count( $copy_rules ) > 1 ? $copy_rules : false );
		}

		/**
		 * Maybe copy settings.
		 *
		 * @version 3.9.6
		 * @since   3.5.4
		 *
		 * @return void
		 */
		public function maybe_copy_settings() {
			global $current_section;

			$copy_settings_id = $this->id . '_' . $current_section . '_copy_settings';
			$rule_id_from     = get_option( $copy_settings_id, '' );
			if ( '' !== $rule_id_from ) {
				update_option( $copy_settings_id, '' );

				$rule_id_from = substr( $rule_id_from, 5 );
				$rule_id_to   = substr( $current_section, 5 );

				foreach ( $this->get_settings() as $option ) {
					if ( isset( $option['id'], $option['default'] ) ) {
						$id = explode( '[', $option['id'] );
						if ( count( $id ) > 1 ) {
							$value                = get_option( $id[0], array() );
							$value[ $rule_id_to ] = ( $value[ $rule_id_from ] ?? $option['default'] );
							update_option( $id[0], $value );
						}
					}
				}

				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message(
						__( 'Your settings have been copied.', 'order-status-rules-for-woocommerce' )
					);
				}
			}
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 3.5.4
		 * @since   1.0.0
		 *
		 * @return void
		 */
		public function maybe_reset_settings() {
			global $current_section;

			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				$improved_matching = get_option( 'alg_wc_order_status_rules_improved_matching', 'no' );
				foreach ( $this->get_settings() as $option ) {
					if ( isset( $option['id'] ) ) {
						$id = explode( '[', $option['id'] );
						if (
							count( $id ) > 1 &&
							'rule_' === substr( $current_section, 0, 5 )
						) {
							$rule_id = substr( $current_section, 5 );
							$value   = get_option( $id[0], array() );
							unset( $value[ $rule_id ] );
							update_option( $id[0], $value );
						} else {
							delete_option( $id[0] );
						}
					}
				}

				if ( 'advanced' === $current_section ) {
					// A reset must not change which orders the rules match, and must not leave the URL without a secret.
					update_option( 'alg_wc_order_status_rules_improved_matching', $improved_matching );
					alg_wc_order_status_rules()->maybe_set_url_secret();
				}

				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message(
						__( 'Your settings have been reset.', 'order-status-rules-for-woocommerce' )
					);
				} else {
					add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
				}
			}
		}

		/**
		 * Admin notice settings reset.
		 *
		 * @version 3.8.0
		 * @since   1.1.0
		 *
		 * @return void
		 */
		public function admin_notice_settings_reset() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'order-status-rules-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save settings.
		 *
		 * @version 3.5.4
		 * @since   1.0.0
		 *
		 * @return void
		 */
		public function save() {
			parent::save();
			$this->maybe_copy_settings();
			$this->maybe_reset_settings();
			do_action( 'alg_wc_order_status_rules_after_save_settings' );
		}
	}

endif;

return new Alg_WC_Settings_Order_Status_Rules();
