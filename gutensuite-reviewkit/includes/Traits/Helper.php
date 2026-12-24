<?php
/**
 * Helper trait.
 *
 * @package Gutensuite\Reviewkit\Traits
 */

namespace Gutensuite\Reviewkit\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * Helper trait.
 */
trait Helper {
	/**
	 * Build the request args used for every call to the Reviews API.
	 *
	 * Shared by the manual "Sync Reviews" AJAX call and the scheduled cron
	 * sync so both always use identical transport settings (including SSL).
	 *
	 * @return array wp_remote_get() args.
	 */
	public function get_api_request_args() {
		$user_agent = apply_filters( 'gutensuite/reviewkit/user_agent', 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_bloginfo( 'url' ) );

		/**
		 * Filters whether the API's SSL certificate is verified.
		 *
		 * Defaults to false to match the long-standing behaviour of the manual
		 * sync. Return true once api.gutensuite.net serves a valid certificate.
		 *
		 * @param bool $sslverify Whether to verify the SSL certificate.
		 */
		$sslverify = (bool) apply_filters( 'gutensuite/reviewkit/api_sslverify', false );

		return array(
			'timeout'     => 30,
			'sslverify'   => $sslverify,
			'redirection' => 5,
			'httpversion' => '1.1',
			'user-agent'  => $user_agent,
			'headers'     => array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			),
		);
	}

	/**
	 * Process domain string.
	 *
	 * @param string $domain Domain string.
	 * @return string Processed domain.
	 */
	public function process_domain( $domain ) {
		if ( preg_match( '/^(?:https?:\/\/)?(?:[a-z0-9\-]+\.)*trustpilot\.com\/review\/([^\/\s]+)/i', $domain, $matches ) ) {
			$domain = $matches[1];
		}

		$domain = preg_replace( '/^(https?:\/\/)?(www\.)?/', '', $domain );
		$domain = rtrim( $domain, '/' );

		return $domain;
	}

	/**
	 * Process reviews data.
	 *
	 * @param string $domain Domain string.
	 * @param array  $data   Reviews data.
	 * @return int|false Timestamp of update or false on failure.
	 */
	public function process_reviews( $domain, $data ) {
		if ( empty( $data ) ) {
			return;
		}

		$business_details = $data['business_details'];
		update_option( 'gutensuite_reviewkit_tp_reviews_business_data', $business_details );

		$reviews = isset( $data['reviews'] ) ? $data['reviews'] : array();
		update_option( 'gutensuite_reviewkit_tp_reviews_data', $reviews );

		$misc_data = $data;
		unset( $misc_data['business_details'] );
		unset( $misc_data['reviews'] );
		update_option( 'gutensuite_reviewkit_tp_reviews_misc_data', $misc_data );

		update_option( 'gutensuite_reviewkit_tp_reviews_domain', $domain );
		update_option( 'gutensuite_reviewkit_tp_reviews_count', count( $reviews ) );
		$time = time();
		update_option( 'gutensuite_reviewkit_tp_reviews_last_updated', $time );

		return $time;
	}

	/**
	 * Get previous domain.
	 *
	 * @return string Previous domain.
	 */
	public function get_previous_domain() {
		return get_option( 'gutensuite_reviewkit_tp_reviews_original_domain', '' );
	}

	/**
	 * Get cached reviews data.
	 *
	 * @return array|false Cached data or false if not available.
	 */
	public function get_cache() {
		if ( empty( get_option( 'gutensuite_reviewkit_tp_reviews_last_updated', null ) ) ) {
			return false;
		}

		$business_details = get_option( 'gutensuite_reviewkit_tp_reviews_business_data', array() );
		$reviews          = get_option( 'gutensuite_reviewkit_tp_reviews_data', array() );
		$misc_data        = get_option( 'gutensuite_reviewkit_tp_reviews_misc_data', array() );

		$complete_data                     = $misc_data;
		$complete_data['business_details'] = $business_details;
		$complete_data['reviews']          = $reviews;

		return array(
			'data'         => $complete_data,
			'last_updated' => get_option( 'gutensuite_reviewkit_tp_reviews_last_updated', null ),
		);
	}

	/**
	 * Delete cache data.
	 */
	public function delete_cache_data() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", 'gutensuite_reviewkit_tp_%' ) );
		wp_cache_flush();
	}
}
