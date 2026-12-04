<?php
namespace Gutensuite\Reviewkit\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Promotional admin notice for Reviewkit Pro.
 *
 * Shows on the Dashboard and Plugins screens only. Dismissible per user.
 */
class Notice {

	const DISMISS_META = 'gutensuite_reviewkit_pro_notice_dismissed';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'gutensuite_reviewkit_notices', array( $this, 'gutensuite_reviewkit_notices' ) );
		do_action( 'gutensuite_reviewkit_notices' );
		add_action( 'wp_ajax_gutensuite_reviewkit_dismiss_pro_notice', array( $this, 'ajax_dismiss' ) );
	}


	/**
	 * Add a custom action hook for the notice.
	 *
	 * @return void
	 */
	public function gutensuite_reviewkit_notices() {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Whether the notice should render on the current screen.
	 *
	 * @return bool
	 */
	private function should_render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( defined( 'GUTENSUITE_REVIEWKITPRO_VERSION' ) ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'toplevel_page_gutensuite/reviewkit' ), true ) ) {
			return false;
		}

		return ! get_user_meta( get_current_user_id(), self::DISMISS_META, true );
	}

	/**
	 * Promotion URL.
	 *
	 * @return string
	 */
	private function get_promo_url() {
		return apply_filters( 'gutensuite_reviewkit_pro_notice_url', 'https://reviewkit.gutensuite.net/pricing' );
	}

	/**
	 * Render the notice markup, inline CSS and dismiss script.
	 *
	 * @return void
	 */
	public function render_notice() {
		if ( ! $this->should_render() ) {
			return;
		}

		$promo_url = esc_url( $this->get_promo_url() );
		$nonce     = wp_create_nonce( 'gsk_dismiss_pro_notice' );
		$ajax_url  = esc_url( admin_url( 'admin-ajax.php' ) );
		?>
		<style id="gsk-pro-notice-css">
			.gsk-pro-notice {
				--gsk-notice-accent: #ffffff;
				--gsk-notice-accent-hover: #e8e8e8;
				--gsk-notice-surface: #0e0f12;
				--gsk-notice-surface-raised: #1a1c22;
				--gsk-notice-border: #2e3138;
				--gsk-notice-text: #f2f3f5;
				--gsk-notice-text-muted: rgba(255, 255, 255, 0.78);
				--gsk-notice-text-faint: rgba(255, 255, 255, 0.55);
				--gsk-notice-divider: rgba(255, 255, 255, 0.16);
				box-sizing: border-box;
				margin-block: 16px 8px;
				margin-inline: 2px 20px;
				display: flex;
				align-items: stretch;
				border: 1px solid var(--gsk-notice-border);
				border-radius: 10px;
				background: linear-gradient(100deg, var(--gsk-notice-surface) 0%, var(--gsk-notice-surface-raised) 100%);
				color: var(--gsk-notice-text);
				position: relative;
				overflow: hidden;
				animation: gsk-notice-in 320ms cubic-bezier(0.16, 1, 0.3, 1) both;
				transition: opacity 160ms ease-out, transform 160ms ease-out;
			}
			@keyframes gsk-notice-in {
				from {
					opacity: 0;
					transform: translateY(-6px) scale(0.985);
				}
				60% {
					opacity: 0.9;
					transform: translateY(1px) scale(1.004);
				}
				to {
					opacity: 1;
					transform: none;
				}
			}
			.gsk-pro-notice.is-dismissing {
				opacity: 0;
				transform: translateY(-4px);
			}
			.gsk-pro-notice__body {
				flex: 1;
				min-width: 0;
				display: flex;
				align-items: center;
				gap: 24px;
				padding: 18px 56px 18px 22px;
			}
			.gsk-pro-notice__intro {
				min-width: 0;
			}
			.gsk-pro-notice__chip {
				display: inline-block;
				margin: 0 0 8px;
				padding: 3px 8px;
				border: 1px solid rgba(255, 255, 255, 0.4);
				border-radius: 4px;
				background: rgba(255, 255, 255, 0.08);
				color: var(--gsk-notice-accent);
				font-size: 11px;
				font-weight: 600;
				line-height: 1.4;
				letter-spacing: 0.08em;
				text-transform: uppercase;
			}
			.gsk-pro-notice__title {
				margin: 0 0 4px;
				padding: 0;
				font-size: 17px;
				font-weight: 700;
				line-height: 1.3;
				color: #ffffff;
			}
			.gsk-pro-notice__text {
				margin: 0;
				font-size: 13px;
				line-height: 1.55;
				color: var(--gsk-notice-text-muted);
			}
			.gsk-pro-notice__price {
				flex: none;
				text-align: end;
			}
			.gsk-pro-notice__price-label {
				display: block;
				margin-block-end: 2px;
				font-size: 11px;
				font-weight: 600;
				line-height: 1.4;
				letter-spacing: 0.06em;
				text-transform: uppercase;
				color: var(--gsk-notice-text-faint);
			}
			.gsk-pro-notice__price-value {
				display: block;
				font-size: 30px;
				font-weight: 700;
				line-height: 1.05;
				color: var(--gsk-notice-accent);
				font-variant-numeric: tabular-nums;
			}
			.gsk-pro-notice__timer {
				flex: none;
				display: flex;
				flex-direction: column;
				justify-content: center;
				gap: 2px;
				padding: 18px 22px;
				border-inline-start: 1px dashed var(--gsk-notice-divider);
				text-align: center;
			}
			.gsk-pro-notice__timer-label {
				font-size: 11px;
				font-weight: 600;
				line-height: 1.4;
				letter-spacing: 0.08em;
				text-transform: uppercase;
				color: var(--gsk-notice-text-faint);
			}
			.gsk-pro-notice__timer-digits {
				font-size: 20px;
				font-weight: 600;
				line-height: 1.2;
				color: #ffffff;
				font-variant-numeric: tabular-nums;
			}
			.gsk-pro-notice__actions {
				flex: none;
				display: flex;
				align-items: center;
				padding: 18px 22px;
				border-inline-start: 1px dashed var(--gsk-notice-divider);
			}
			.gsk-pro-notice__cta {
				position: relative;
				overflow: hidden;
				display: inline-flex;
				align-items: center;
				justify-content: center;
				min-height: 36px;
				padding: 7px 14px;
				border-radius: 6px;
				background: var(--gsk-notice-accent);
				color: #17181a;
				font-size: 13px;
				font-weight: 600;
				line-height: 1.2;
				text-decoration: none;
				white-space: nowrap;
				transition: transform 150ms cubic-bezier(0.16, 1, 0.3, 1), background-color 150ms ease-out;
			}
			.gsk-pro-notice__cta::after {
				content: "";
				position: absolute;
				inset-block: 0;
				inset-inline-start: -60%;
				width: 40%;
				background: rgba(0, 0, 0, 0.08);
				transform: skewX(-20deg);
				opacity: 0;
			}
			.gsk-pro-notice__cta:hover,
			.gsk-pro-notice__cta:focus {
				background: var(--gsk-notice-accent-hover);
				color: #17181a;
				text-decoration: none;
				transform: translateY(-1px);
			}
			.gsk-pro-notice__cta:hover::after {
				opacity: 1;
				transform: skewX(-20deg) translateX(400%);
				transition: transform 600ms cubic-bezier(0.16, 1, 0.3, 1), opacity 120ms ease-out;
			}
			.gsk-pro-notice__dismiss {
				position: absolute;
				top: 8px;
				inset-inline-end: 8px;
				display: flex;
				align-items: center;
				justify-content: center;
				width: 32px;
				height: 32px;
				padding: 0;
				border: 0;
				border-radius: 6px;
				background: transparent;
				color: rgba(255, 255, 255, 0.6);
				cursor: pointer;
			}
			.gsk-pro-notice__dismiss:hover {
				background: rgba(255, 255, 255, 0.1);
				color: #ffffff;
			}
			.gsk-pro-notice__dismiss:focus,
			.gsk-pro-notice__cta:focus {
				box-shadow: none;
			}
			.gsk-pro-notice__dismiss:focus-visible,
			.gsk-pro-notice__cta:focus-visible {
				outline: 2px solid var(--gsk-notice-accent);
				outline-offset: 2px;
			}
			@media (max-width: 782px) {
				.gsk-pro-notice {
					flex-direction: column;
				}
				.gsk-pro-notice__body {
					flex-direction: column;
					align-items: flex-start;
					gap: 12px;
					padding: 16px 44px 16px 16px;
				}
				.gsk-pro-notice__price {
					text-align: start;
				}
				.gsk-pro-notice__timer,
				.gsk-pro-notice__actions {
					border-inline-start: 0;
					border-block-start: 1px dashed var(--gsk-notice-divider);
				}
				.gsk-pro-notice__timer {
					flex-direction: row;
					align-items: baseline;
					gap: 10px;
					padding: 12px 16px;
					text-align: start;
				}
				.gsk-pro-notice__actions {
					padding: 12px 16px 16px;
				}
			}
			@media (prefers-reduced-motion: reduce) {
				.gsk-pro-notice,
				.gsk-pro-notice__cta {
					animation: none;
					transition: none;
				}
				.gsk-pro-notice__cta::after {
					display: none;
				}
			}
		</style>

		<div id="gsk-pro-notice" class="gsk-pro-notice">
			<div class="gsk-pro-notice__body">
				<div class="gsk-pro-notice__intro">
					<span class="gsk-pro-notice__chip"><?php esc_html_e( 'Cyber Monday', 'gutensuite-reviewkit' ); ?></span>
					<p class="gsk-pro-notice__title">
						<?php esc_html_e( 'Reviewkit Pro is on sale', 'gutensuite-reviewkit' ); ?>
					</p>
					<p class="gsk-pro-notice__text">
						<?php esc_html_e( 'Build review widgets without code. Every plan is discounted through Dec 7.', 'gutensuite-reviewkit' ); ?>
					</p>
				</div>
				<div class="gsk-pro-notice__price">
					<span class="gsk-pro-notice__price-label"><?php esc_html_e( 'Plans start at', 'gutensuite-reviewkit' ); ?></span>
					<span class="gsk-pro-notice__price-value">$9.99</span>
				</div>
			</div>
			<div class="gsk-pro-notice__timer">
				<span class="gsk-pro-notice__timer-label"><?php esc_html_e( 'Ends Dec 7', 'gutensuite-reviewkit' ); ?></span>
				<span class="gsk-pro-notice__timer-digits" aria-hidden="true">7d --:--:--</span>
			</div>
			<div class="gsk-pro-notice__actions">
				<a class="gsk-pro-notice__cta" href="<?php echo esc_url( $promo_url ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Claim the deal', 'gutensuite-reviewkit' ); ?>
				</a>
			</div>
			<button type="button" class="gsk-pro-notice__dismiss" aria-label="<?php esc_attr_e( 'Dismiss this notice', 'gutensuite-reviewkit' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>

		<script>
			( function() {
				var notice = document.getElementById( 'gsk-pro-notice' );
				if ( ! notice ) {
					return;
				}

				var digits = notice.querySelector( '.gsk-pro-notice__timer-digits' );
				var label  = notice.querySelector( '.gsk-pro-notice__timer-label' );

				function pad( value ) {
					return ( value < 10 ? '0' : '' ) + value;
				}

				function tick() {
					var now  = new Date();
					var end  = new Date( now.getFullYear(), 11, 7, 23, 59, 59 );
					var left = Math.max( 0, Math.floor( ( end.getTime() - now.getTime() ) / 1000 ) );
					var days = Math.floor( left / 86400 );
					var rem  = left % 86400;
					var hours = Math.floor( rem / 3600 );
					var mins  = Math.floor( ( rem % 3600 ) / 60 );
					var secs  = rem % 60;

					digits.textContent = days + 'd ' + pad( hours ) + ':' + pad( mins ) + ':' + pad( secs );

					if ( 0 === left ) {
						window.clearInterval( countdown );
						if ( label ) {
							label.textContent = '<?php echo esc_js( __( 'Sale ended', 'gutensuite-reviewkit' ) ); ?>';
						}
					}
				}

				tick();
				var countdown = window.setInterval( tick, 1000 );

				var button = notice.querySelector( '.gsk-pro-notice__dismiss' );
				button.addEventListener( 'click', function() {
					notice.classList.add( 'is-dismissing' );
					window.setTimeout( function() {
						notice.remove();
					}, 180 );

					var body = new URLSearchParams();
					body.append( 'action', 'gutensuite_reviewkit_dismiss_pro_notice' );
					body.append( 'nonce', '<?php echo esc_js( $nonce ); ?>' );

					fetch( '<?php echo esc_js( $ajax_url ); ?>', {
						method: 'POST',
						credentials: 'same-origin',
						body: body
					} );
				} );
			} )();
		</script>
		<?php
	}

	/**
	 * AJAX handler: persist dismissal for the current user.
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( 'gsk_dismiss_pro_notice', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'gutensuite-reviewkit' ) ), 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		wp_send_json_success();
	}
}
