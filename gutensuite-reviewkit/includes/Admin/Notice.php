<?php
namespace Gutensuite\Reviewkit\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Feature announcement notice for Reviewkit Pro.
 *
 * Announces the Smart Notification Bar. Shows to all admin users on every
 * admin screen until dismissed.
 */
class Notice {

	const DISMISS_META = 'gutensuite_reviewkit_smart_nb_notice_dismissed';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'gutensuite_reviewkit_notices', array( $this, 'gutensuite_reviewkit_notices' ) );
		do_action( 'gutensuite_reviewkit_notices' );
		add_action( 'wp_ajax_gutensuite_reviewkit_dismiss_smart_nb_notice', array( $this, 'ajax_dismiss' ) );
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
	 * Whether the notice should render for the current user.
	 *
	 * @return bool
	 */
	private function should_render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		return ! get_user_meta( get_current_user_id(), self::DISMISS_META, true ) && ! defined( 'GUTENSUITE_REVIEWKITPRO_VERSION' );
	}

	/**
	 * Learn more URL.
	 *
	 * @return string
	 */
	private function get_promo_url() {
		return apply_filters( 'gutensuite_reviewkit_smart_nb_notice_url', 'https://reviewkit.gutensuite.net/showcase' );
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
		$nonce     = wp_create_nonce( 'gsk_dismiss_smart_nb_notice' );
		$ajax_url  = esc_url( admin_url( 'admin-ajax.php' ) );
		?>
		<style id="gsk-smart-nb-notice-css">
			.gsk-nb-notice {
				--gsk-nb-brand: #6c3ff2;
				--gsk-nb-brand-deep: #5a31d6;
				--gsk-nb-brand-ink: #4f2ec4;
				box-sizing: border-box;
				margin-block: 16px 8px;
				margin-inline: 2px 20px;
				display: flex;
				align-items: stretch;
				border: 1px solid var(--gsk-nb-brand-deep);
				border-radius: 10px;
				background: var(--gsk-nb-brand);
				color: #ffffff;
				position: relative;
				overflow: hidden;
				animation: gsk-nb-notice-in 320ms cubic-bezier(0.16, 1, 0.3, 1) both;
				transition: opacity 160ms ease-out, transform 160ms ease-out;
			}
			@keyframes gsk-nb-notice-in {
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
			.gsk-nb-notice.is-dismissing {
				opacity: 0;
				transform: translateY(-4px);
			}
			.gsk-nb-notice__body {
				flex: 1;
				min-width: 0;
				display: flex;
				align-items: center;
				gap: 24px;
				padding: 18px 56px 18px 22px;
			}
			.gsk-nb-notice__intro {
				flex: 1;
				min-width: 0;
			}
			.gsk-nb-notice__chip {
				display: inline-block;
				margin: 0 0 8px;
				padding: 3px 8px;
				border-radius: 4px;
				background: #ffffff;
				color: var(--gsk-nb-brand-ink);
				font-size: 11px;
				font-weight: 600;
				line-height: 1.4;
				letter-spacing: 0.08em;
				text-transform: uppercase;
			}
			.gsk-nb-notice__title {
				margin: 0 0 4px;
				padding: 0;
				font-size: 17px;
				font-weight: 700;
				line-height: 1.3;
				color: #ffffff;
			}
			.gsk-nb-notice__text {
				margin: 0;
				max-width: 62ch;
				font-size: 13px;
				line-height: 1.55;
				color: rgba(255, 255, 255, 0.92);
			}
			.gsk-nb-notice__preview {
				flex: none;
				width: 200px;
			}
			.gsk-nb-notice__page {
				position: relative;
				height: 112px;
				padding: 10px;
				border-radius: 6px;
				background: #ffffff;
				overflow: hidden;
			}
			.gsk-nb-notice__page-bar,
			.gsk-nb-notice__page-block {
				display: block;
				border-radius: 3px;
				background: #e9ecf4;
			}
			.gsk-nb-notice__page-bar {
				height: 8px;
				margin-bottom: 9px;
			}
			.gsk-nb-notice__page-block {
				height: 6px;
				margin-bottom: 6px;
			}
			.gsk-nb-notice__page-block--title {
				width: 55%;
				height: 10px;
				background: #dfe3ee;
			}
			.gsk-nb-notice__page-block--short {
				width: 72%;
			}
			.gsk-nb-notice__toast {
				position: absolute;
				inset-inline-start: 8px;
				bottom: 8px;
				display: flex;
				gap: 6px;
				width: 72%;
				padding: 8px;
				border-radius: 6px;
				background: #ffffff;
				box-shadow: 0 4px 12px rgba(20, 30, 70, 0.22);
			}
			.gsk-nb-notice__toast-avatar {
				flex: none;
				width: 18px;
				height: 18px;
				border-radius: 50%;
				background: #e3f6ee;
			}
			.gsk-nb-notice__toast-body {
				flex: 1;
				min-width: 0;
			}
			.gsk-nb-notice__toast-stars {
				display: flex;
				gap: 1px;
				margin-bottom: 4px;
			}
			.gsk-nb-notice__toast-stars i {
				width: 7px;
				height: 7px;
				background: #00b67a;
			}
			.gsk-nb-notice__toast-line {
				display: block;
				height: 4px;
				border-radius: 2px;
				background: rgba(61, 69, 96, 0.24);
			}
			.gsk-nb-notice__toast-line--short {
				width: 62%;
				margin-top: 3px;
			}
			.gsk-nb-notice__toast-progress {
				position: absolute;
				inset-inline-start: 0;
				bottom: 0;
				width: 58%;
				height: 2px;
				background: #00b67a;
			}
			.gsk-nb-notice__actions {
				flex: none;
				display: flex;
				align-items: center;
				padding: 18px 22px;
				border-inline-start: 1px solid rgba(255, 255, 255, 0.28);
			}
			.gsk-nb-notice__cta {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				min-height: 36px;
				padding: 7px 14px;
				border-radius: 6px;
				background: #ffffff;
				color: var(--gsk-nb-brand-ink);
				font-size: 13px;
				font-weight: 600;
				line-height: 1.2;
				text-decoration: none;
				white-space: nowrap;
				transition: transform 150ms cubic-bezier(0.16, 1, 0.3, 1), background-color 150ms ease-out;
			}
			.gsk-nb-notice__cta:hover,
			.gsk-nb-notice__cta:focus {
				background: #f3efff;
				color: var(--gsk-nb-brand-ink);
				text-decoration: none;
				transform: translateY(-1px);
			}
			.gsk-nb-notice__dismiss {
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
				color: rgba(255, 255, 255, 0.75);
				cursor: pointer;
			}
			.gsk-nb-notice__dismiss:hover {
				background: rgba(255, 255, 255, 0.16);
				color: #ffffff;
			}
			.gsk-nb-notice__dismiss:focus,
			.gsk-nb-notice__cta:focus {
				box-shadow: none;
			}
			.gsk-nb-notice__dismiss:focus-visible,
			.gsk-nb-notice__cta:focus-visible {
				outline: 2px solid #ffffff;
				outline-offset: 2px;
			}
			@media (max-width: 782px) {
				.gsk-nb-notice {
					flex-direction: column;
				}
				.gsk-nb-notice__body {
					flex-direction: column;
					align-items: flex-start;
					gap: 14px;
					padding: 16px 44px 16px 16px;
				}
				.gsk-nb-notice__preview {
					width: 100%;
					max-width: 280px;
				}
				.gsk-nb-notice__actions {
					border-inline-start: 0;
					border-block-start: 1px solid rgba(255, 255, 255, 0.28);
					padding: 12px 16px 16px;
				}
			}
			@media (prefers-reduced-motion: reduce) {
				.gsk-nb-notice,
				.gsk-nb-notice__cta {
					animation: none;
					transition: none;
				}
			}
		</style>

		<div id="gsk-smart-nb-notice" class="gsk-nb-notice">
			<div class="gsk-nb-notice__body">
				<div class="gsk-nb-notice__intro">
					<span class="gsk-nb-notice__chip"><?php esc_html_e( 'New in Reviewkit Pro v1.2.0', 'gutensuite-reviewkit' ); ?></span>
					<p class="gsk-nb-notice__title">
						<?php esc_html_e( 'Meet the Smart Notification Bar', 'gutensuite-reviewkit' ); ?>
					</p>
					<p class="gsk-nb-notice__text">
						<?php esc_html_e( 'Show your latest Trustpilot reviews in a floating notification bar that updates as new reviews arrive. Now available in Reviewkit Pro.', 'gutensuite-reviewkit' ); ?>
					</p>
				</div>
				<div class="gsk-nb-notice__preview" aria-hidden="true">
					<div class="gsk-nb-notice__page">
						<span class="gsk-nb-notice__page-bar"></span>
						<span class="gsk-nb-notice__page-block gsk-nb-notice__page-block--title"></span>
						<span class="gsk-nb-notice__page-block gsk-nb-notice__page-block--short"></span>
						<div class="gsk-nb-notice__toast">
							<span class="gsk-nb-notice__toast-avatar"></span>
							<span class="gsk-nb-notice__toast-body">
								<span class="gsk-nb-notice__toast-stars"><i></i><i></i><i></i><i></i><i></i></span>
								<span class="gsk-nb-notice__toast-line"></span>
								<span class="gsk-nb-notice__toast-line gsk-nb-notice__toast-line--short"></span>
							</span>
							<span class="gsk-nb-notice__toast-progress"></span>
						</div>
					</div>
				</div>
			</div>
			<div class="gsk-nb-notice__actions">
				<a class="gsk-nb-notice__cta" href="<?php echo esc_url( $promo_url ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Learn more', 'gutensuite-reviewkit' ); ?>
				</a>
			</div>
			<button type="button" class="gsk-nb-notice__dismiss" aria-label="<?php esc_attr_e( 'Dismiss this notice', 'gutensuite-reviewkit' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>

		<script>
			( function() {
				var notice = document.getElementById( 'gsk-smart-nb-notice' );
				if ( ! notice ) {
					return;
				}

				var button = notice.querySelector( '.gsk-nb-notice__dismiss' );
				button.addEventListener( 'click', function() {
					notice.classList.add( 'is-dismissing' );
					window.setTimeout( function() {
						notice.remove();
					}, 180 );

					var body = new URLSearchParams();
					body.append( 'action', 'gutensuite_reviewkit_dismiss_smart_nb_notice' );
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
		check_ajax_referer( 'gsk_dismiss_smart_nb_notice', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'gutensuite-reviewkit' ) ), 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		wp_send_json_success();
	}
}
