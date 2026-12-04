<?php
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gtp_get_business_data' ) ) {
	function gtp_get_business_data() {

		global $gtp_business_data;
		$default_data = array(
			'business_name'     => 'Your Business',
			'trust_score'       => 4.8,
			'review_count'      => 347,
			'website_url'       => '#',
			'trustpilot_url'    => '#',
			'business_category' => 'Technology',
			'is_verified'       => true,
			'is_claimed'        => true,
			'last_updated'      => '',
			// API response keys for compatibility
			'identifyingName'   => 'example.com',
			'trustScore'        => 4.8,
			'numberOfReviews'   => 347,
			'websiteUrl'        => '#',
			'displayName'       => 'Your Business',
		);
		if ( empty( $gtp_business_data ) ) {
			$gtp_business_data = get_option( 'gutensuite_reviewkit_tp_reviews_business_data', array() );
		}
		$data = $gtp_business_data;

		// Ensure all required keys exist
		$data = wp_parse_args( $data, $default_data );

		$data['trust_score'] = max( 1.0, min( 5.0, floatval( $data['trust_score'] ) ) );

		// Ensure review_count is positive integer
		$data['review_count'] = max( 0, intval( $data['review_count'] ) );

		// Build trustpilot_url only if identifyingName exists
		if ( isset( $data['identifyingName'] ) && ! empty( $data['identifyingName'] ) ) {
			$data['trustpilot_url'] = 'https://www.trustpilot.com/review/' . $data['identifyingName'];
		} else {
			$data['trustpilot_url'] = '#';
		}

		return $data;
	}
}
if ( ! function_exists( 'gtp_get_rounded_trust_score' ) ) {
	function gtp_get_rounded_trust_score( $score = null ) {
		if ( $score === null ) {
			$data  = gtp_get_business_data();
			$score = $data['trust_score'];
		}

		// Round to nearest 0.5 (Trustpilot standard)
		return round( $score * 2 ) / 2;
	}
}

if ( ! function_exists( 'gtp_get_star_image_filename' ) ) {
	function gtp_get_star_image_filename( $score = null ) {
		$rounded_score = gtp_get_rounded_trust_score( $score );

		$filename = number_format( $rounded_score, 1 );

		return "stars-{$filename}.svg";
	}
}
if ( ! function_exists( 'gtp_get_star_image_url' ) ) {
	function gtp_get_star_image_url( $score = null ) {
		$filename = gtp_get_star_image_filename( $score );
		return plugin_dir_url( __DIR__ ) . "assets/images/{$filename}";
	}
}


if ( ! function_exists( 'gtp_get_single_star_image_url' ) ) {
	function gtp_get_single_star_image_url() {
		return plugin_dir_url( __DIR__ ) . 'assets/images/single-star.svg';
	}
}

if ( ! function_exists( 'gtp_get_rating_text' ) ) {
	function gtp_get_rating_text( $score = null ) {
		if ( $score === null ) {
			$data  = gtp_get_business_data();
			$score = $data['trustScore'] ?? $data['trust_score'] ?? 4.8;
		}
		if ( $score >= 4.5 ) {
			return esc_html__( 'Excellent', 'gutensuite-reviewkit' );
		} elseif ( $score >= 4.0 ) {
			return esc_html__( 'Great', 'gutensuite-reviewkit' );
		} elseif ( $score >= 3.0 ) {
			return esc_html__( 'Good', 'gutensuite-reviewkit' );
		} elseif ( $score >= 2.0 ) {
			return esc_html__( 'Average', 'gutensuite-reviewkit' );
		} else {
			return esc_html__( 'Poor', 'gutensuite-reviewkit' );
		}
	}
}

if ( ! function_exists( 'gtp_times_ago' ) ) {
	function gtp_times_ago( $timestamp ) {
		$time_difference = time() - $timestamp;

		if ( $time_difference < 1 ) {
			return 'less than 1 second ago';
		}

		$conditions = array(
			12 * 30 * 24 * 60 * 60 => 'year',
			30 * 24 * 60 * 60      => 'month',
			24 * 60 * 60           => 'day',
			60 * 60                => 'hour',
			60                     => 'minute',
			1                      => 'second',
		);

		foreach ( $conditions as $secs => $str ) {
			$d = $time_difference / $secs;

			if ( $d >= 1 ) {
				$t = round( $d );
				return 'about ' . $t . ' ' . $str . ( $t > 1 ? 's' : '' ) . ' ago';
			}
		}
	}
}

if( !function_exists( 'gtp_get_sorted_reviews' ) ) {
	function gtp_get_sorted_reviews( $reviews, $sort ) {
		if ( ! empty( $sort ) && ! empty( $reviews ) ) {
			switch ( $sort ) {
				case 'date_newest':
					usort( $reviews, function( $a, $b ) {
						$date_a = strtotime( $a['dates']['experiencedDate'] );
						$date_b = strtotime( $b['dates']['experiencedDate'] );
						return $date_b - $date_a;
					});
					break;
		
				case 'date_oldest':
					usort( $reviews, function( $a, $b ) {
						$date_a = strtotime( $a['dates']['experiencedDate'] );
						$date_b = strtotime( $b['dates']['experiencedDate'] );
						return $date_a - $date_b;
					});
					break;
		
				case 'review_high_low':
					usort( $reviews, function( $a, $b ) {
						return (int) $b['rating'] - (int) $a['rating'];
					});
					break;
		
				case 'review_low_high':
					usort( $reviews, function( $a, $b ) {
						return (int) $a['rating'] - (int) $b['rating'];
					});
					break;
			}
		}
		return $reviews;
	}
}

if( ! function_exists( 'gtp_get_truncated_review_text' ) ) {
	function gtp_get_truncated_review_text( $text, $length = 120 ) {
		if( strlen( $text ) > (int) $length ) {
			return substr( $text, 0, $length ) . '...';
		}
		return $text;
	}
}

if ( ! function_exists( 'gtp_get_review_url' ) ) {
	/**
	 * Get the Trustpilot URL of a single review.
	 *
	 * Trustpilot API returns urls like https://www.trustpilot.com/reviews//{id}.
	 * Collapse duplicate slashes (keeping the protocol) and validate the result.
	 *
	 * @param object|array $review Review data.
	 * @return string Escaped-ready URL or empty string.
	 */
	function gtp_get_review_url( $review ) {
		$review = (array) $review;
		$url    = isset( $review['reviewUrl'] ) ? trim( (string) $review['reviewUrl'] ) : '';

		if ( '' === $url ) {
			return '';
		}

		$url = preg_replace( '#(?<!:)/{2,}#', '/', $url );

		return wp_http_validate_url( $url ) ? $url : '';
	}
}
