<?php
/**
 * Main plugin orchestrator.
 *
 * @package Autocomplete_Virtual_Orders
 * @since 1.0.0
 */

namespace Autocomplete_Virtual_Orders;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use WC_Order;
use WC_Product;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Plugin class.
 *
 * Registers the hooks in run() and boot(), and implements the auto-complete logic.
 *
 * @since 1.0.0
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @since 1.2.0
	 * @var ?Plugin
	 */
	private static ?Plugin $instance = null;

	/**
	 * Get single instance of the class.
	 *
	 * @since 1.2.0
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register the hooks that don't need WooCommerce, and boot the rest on plugins_loaded.
	 *
	 * @since 1.0.0
	 */
	public function run(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'boot' ) );
	}

	/**
	 * Register the order hook, or only an admin notice when WooCommerce isn't active.
	 *
	 * @since 1.3.0
	 */
	public function boot(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'render_woocommerce_missing_notice' ) );
		} else {
			// Last, so other callbacks see the order enter Processing before it is completed.
			add_action( HOOK_TRIGGER, array( $this, 'handle_status_change' ), PHP_INT_MAX, 4 );
		}
	}

	/**
	 * Tell administrators that WooCommerce is missing.
	 *
	 * @since 1.3.0
	 */
	public function render_woocommerce_missing_notice(): void {
		if ( current_user_can( 'activate_plugins' ) ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s is the plugin name */
						__( '%s needs WooCommerce. Install and activate WooCommerce to use it.', 'autocomplete-virtual-orders' ),
						PLUGIN_NAME
					)
				)
			);
		}
	}

	/**
	 * Declare HPOS and Checkout block compatibility.
	 *
	 * @since 1.0.0
	 */
	public function declare_woocommerce_compatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', ACVO_FILE, true );
			FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ACVO_FILE, true );
		}
	}

	/**
	 * Load plugin text domain for translations.
	 *
	 * Needed for the translations shipped in the plugin's own languages/ directory.
	 *
	 * @since 1.2.0
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'autocomplete-virtual-orders', false, dirname( ACVO_BASENAME ) . '/languages' );
	}

	/**
	 * Check an order that has just entered Processing.
	 *
	 * @since 1.3.0
	 *
	 * @param mixed $order_id    WooCommerce order ID.
	 * @param mixed $from_status Bare slug of the status the order left.
	 * @param mixed $to_status   Bare slug of the status the order entered.
	 * @param mixed $order       The order object passed by WooCommerce, or null.
	 */
	public function handle_status_change( mixed $order_id, mixed $from_status = null, mixed $to_status = null, mixed $order = null ): void {
		if ( SOURCE_STATUS === $to_status ) {
			$this->maybe_complete_virtual_order( $order_id, $order );
		}
	}

	/**
	 * Complete an order if it is in Processing and contains only virtual items.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order_id WooCommerce order ID.
	 * @param mixed $order    The order object passed by WooCommerce, or null.
	 */
	public function maybe_complete_virtual_order( mixed $order_id, mixed $order = null ): void {
		if ( $order instanceof WC_Order ) {
			// WooCommerce passed the order; no lookup needed.
		} elseif ( is_numeric( $order_id ) ) {
			$order = wc_get_order( (int) $order_id );
		} else {
			$order = null;
		}

		// Decide from a fresh copy: other callbacks may have changed the order through their own object.
		$stored_order = $order instanceof WC_Order ? $this->get_stored_order( $order ) : null;

		if ( null !== $stored_order && $this->is_in_processing( $order ) ) {
			$should_complete = $this->order_is_all_virtual( $stored_order );

			/**
			 * Filter whether an order should be auto-completed.
			 *
			 * Return false to leave the order in Processing, or true to force
			 * completion of an order that would not otherwise qualify.
			 *
			 * @since 1.0.0
			 *
			 * @param bool     $should_complete Whether the order should be completed.
			 * @param WC_Order $stored_order    The order being evaluated, freshly loaded.
			 */
			$should_complete = (bool) filter_var( apply_filters( 'acvo_should_autocomplete_order', $should_complete, $stored_order ), FILTER_VALIDATE_BOOLEAN );

			if ( $should_complete ) {
				$target_status = $this->get_target_status( $stored_order );

				// Checked again because a filter callback can change the order's status.
				if ( SOURCE_STATUS !== $target_status && $this->is_in_processing( $order ) ) {
					$this->complete_order( $order, $target_status );
				}
			}
		}
	}

	/**
	 * Move an order to its target status, and announce it once the change is stored.
	 *
	 * @since 1.3.0
	 *
	 * @param WC_Order $order         The order to move.
	 * @param string   $target_status Bare status slug, without the `wc-` prefix.
	 */
	private function complete_order( WC_Order $order, string $target_status ): void {
		$is_updated = $order->update_status(
			$target_status,
			sprintf(
				/* translators: Order note added when WooCommerce moves an order to its Completed status. %s is the plugin name, not translated. */
				__( '%s: order completed automatically (all items are virtual — nothing to ship).', 'autocomplete-virtual-orders' ),
				PLUGIN_NAME
			)
		);

		$stored_status = $this->get_stored_status( $order );

		// Before WooCommerce 11.2.2, update_status() returns true even when the save failed.
		if ( ! $is_updated || SOURCE_STATUS === $stored_status ) {
			log_error( sprintf( 'Could not move order #%d to "%s": WooCommerce failed to save the status change.', $order->get_id(), $target_status ) );
		} elseif ( $stored_status !== $target_status ) {
			log_error( sprintf( 'Order #%d was moved to "%s" but is stored as "%s": other code changed its status. acvo_order_autocompleted was not fired.', $order->get_id(), $target_status, $stored_status ) );
		} else {
			/**
			 * Fires after an order has been auto-completed by this plugin.
			 *
			 * Use this to trigger custom side effects — bespoke emails,
			 * external fulfilment notifications, logging, etc.
			 *
			 * @since 1.0.0
			 * @since 1.3.0 Fires only when the order is stored with the target status.
			 *
			 * @param WC_Order $order         The order that was completed.
			 * @param string   $target_status The status the order was moved to.
			 */
			do_action( 'acvo_order_autocompleted', $order, $target_status );
		}
	}

	/**
	 * Check that an order is in Processing, both in memory and as stored.
	 *
	 * @since 1.3.0
	 *
	 * @param WC_Order $order The order to check.
	 * @return bool
	 */
	private function is_in_processing( WC_Order $order ): bool {
		// 'edit' skips the woocommerce_order_get_status filter.
		return SOURCE_STATUS === $order->get_status( 'edit' ) && SOURCE_STATUS === $this->get_stored_status( $order );
	}

	/**
	 * Read an order's stored status, unfiltered.
	 *
	 * @since 1.3.0
	 *
	 * @param WC_Order $order The order to look up.
	 * @return string Bare status slug, or '' if the order no longer exists.
	 */
	private function get_stored_status( WC_Order $order ): string {
		$stored_order = $this->get_stored_order( $order );

		return null === $stored_order ? '' : $stored_order->get_status( 'edit' );
	}

	/**
	 * Load a fresh copy of an order, leaving the object in memory alone.
	 *
	 * @since 1.3.0
	 *
	 * @param WC_Order $order The order to look up.
	 * @return ?WC_Order The stored order, or null if it no longer exists.
	 */
	private function get_stored_order( WC_Order $order ): ?WC_Order {
		$stored_order = wc_get_order( $order->get_id() );

		return $stored_order instanceof WC_Order ? $stored_order : null;
	}

	/**
	 * Determine whether every item in an order is virtual.
	 *
	 * An order with no line items returns false: there is nothing to fulfil, so
	 * it should not be auto-completed.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order The order to inspect.
	 * @return bool True if the order has at least one item and all items are virtual.
	 */
	public function order_is_all_virtual( WC_Order $order ): bool {
		$items  = $order->get_items();
		$result = ! empty( $items );

		foreach ( $items as $item ) {
			$product = $item->get_product();

			if ( ! $product instanceof WC_Product || ! $product->is_virtual() ) {
				$result = false;
				break;
			}
		}

		/**
		 * Filter whether an order counts as entirely virtual.
		 *
		 * Lets sites redefine "shippable" — for example, treating a custom
		 * product type as physical even when WooCommerce reports it as virtual.
		 *
		 * @since 1.0.0
		 *
		 * @param bool     $result Whether every item in the order is virtual.
		 * @param WC_Order $order  The order being inspected.
		 */
		return (bool) filter_var( apply_filters( 'acvo_order_is_all_virtual', $result, $order ), FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Resolve the filtered target status, falling back to DEF_TARGET_STATUS if it is not registered.
	 *
	 * @since 1.1.0
	 *
	 * @param WC_Order $order The order being completed.
	 * @return string Bare status slug, without the `wc-` prefix.
	 */
	private function get_target_status( WC_Order $order ): string {
		/**
		 * Filter the status that qualifying orders are moved to.
		 *
		 * @since 1.0.0
		 *
		 * @param string   $status The target status slug (default 'completed').
		 * @param WC_Order $order  The order being evaluated.
		 */
		$filtered_status = apply_filters( 'acvo_target_status', DEF_TARGET_STATUS, $order );
		$target_status   = DEF_TARGET_STATUS;

		if ( ! is_string( $filtered_status ) ) {
			log_error( sprintf( 'acvo_target_status returned %s for order #%d; using "%s".', get_debug_type( $filtered_status ), $order->get_id(), DEF_TARGET_STATUS ) );
		} else {
			$bare_status = str_starts_with( $filtered_status, 'wc-' ) ? substr( $filtered_status, 3 ) : $filtered_status;

			// WC_Order::set_status() silently swaps an unregistered status for "pending".
			if ( array_key_exists( 'wc-' . $bare_status, wc_get_order_statuses() ) ) {
				$target_status = $bare_status;
			} else {
				log_error( sprintf( 'acvo_target_status returned unregistered status "%s" for order #%d; using "%s".', $filtered_status, $order->get_id(), DEF_TARGET_STATUS ) );
			}
		}

		return $target_status;
	}
}
