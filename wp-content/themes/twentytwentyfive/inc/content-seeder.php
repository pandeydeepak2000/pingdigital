<?php
/**
 * Ping Digital Marketing — one-time content setup.
 *
 * Content lives in version control as block-markup files:
 *   inc/content/pages/<slug>.html   → published Pages
 *   inc/content/posts/<slug>.html   → published Posts
 * Each file starts with: <!-- PDM-META {"title":…,"slug":…,"category":…,"excerpt":…} -->
 * Featured images: wp-content/uploads/pdm-featured/<slug>.webp (optional).
 *
 * The seeder runs once per PDM_CONTENT_VERSION (bump it to re-sync after
 * editing the files). A post or page that has been edited in wp-admin since
 * it was last seeded is never overwritten.
 *
 * @package Twenty_Twenty_Five
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PDM_CONTENT_VERSION', '2026-12-01.1' );

add_action( 'init', 'pdm_maybe_seed_content', 20 );

function pdm_maybe_seed_content() {
	if ( get_option( 'pdm_content_version' ) === PDM_CONTENT_VERSION ) {
		return;
	}
	if ( wp_installing() || get_transient( 'pdm_seeding_lock' ) ) {
		return;
	}
	set_transient( 'pdm_seeding_lock', 1, 5 * MINUTE_IN_SECONDS );

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	// The content files are trusted theme code; don't let kses strip block markup
	// (callout boxes, tables) when this runs during an anonymous front-end request.
	kses_remove_filters();

	pdm_seed_site_settings();
	$category_ids = pdm_seed_categories();
	pdm_seed_items( 'page', get_parent_theme_file_path( 'inc/content/pages' ), $category_ids );
	pdm_seed_items( 'post', get_parent_theme_file_path( 'inc/content/posts' ), $category_ids );

	$privacy = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
	if ( $privacy ) {
		update_option( 'wp_page_for_privacy_policy', $privacy->ID );
	}

	// Hide WordPress's placeholder "Sample Page" (thin content hurts AdSense review).
	$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $sample && 'publish' === $sample->post_status && str_word_count( wp_strip_all_tags( $sample->post_content ) ) < 40 ) {
		wp_update_post(
			array(
				'ID'          => $sample->ID,
				'post_status' => 'draft',
			)
		);
	}

	update_option( 'pdm_content_version', PDM_CONTENT_VERSION );
	delete_transient( 'pdm_seeding_lock' );
	flush_rewrite_rules( false );
}

function pdm_seed_site_settings() {
	$old_tagline = 'Next-Gen Performance Marketing & High-Velocity Customer Acquisition';
	$tagline     = html_entity_decode( (string) get_option( 'blogdescription' ), ENT_QUOTES );
	if ( '' === $tagline || $old_tagline === $tagline ) {
		update_option( 'blogdescription', 'Practical Digital Marketing Guides for Growing Businesses' );
	}

	// Show a real byline instead of the login name "admin".
	$users = get_users(
		array(
			'role'   => 'administrator',
			'fields' => array( 'ID', 'display_name' ),
		)
	);
	foreach ( $users as $user ) {
		if ( 'admin' === strtolower( $user->display_name ) ) {
			wp_update_user(
				array(
					'ID'           => $user->ID,
					'display_name' => PDM_AUTHOR_NAME,
					'nickname'     => PDM_AUTHOR_NAME,
				)
			);
		}
	}
}

function pdm_seed_categories() {
	$categories = array(
		'marketing-trends' => array( 'Marketing Trends', 'What is changing in digital marketing and how small businesses, bloggers and marketers can act on it — strategy, blogging and monetization guides.' ),
		'ai-search-geo'    => array( 'AI & GEO', 'SEO and AI search guides: keyword research, technical SEO and Core Web Vitals, local SEO, and getting cited in Google AI Overviews, ChatGPT and Perplexity.' ),
		'social-media'     => array( 'Social Media & Authority', 'Grow on Instagram, Reels, Shorts and TikTok, and build authority with digital PR and white-hat link building.' ),
		'cro-funnels'      => array( 'CRO & Funnels', 'Turn visitors into customers: conversion rate optimization, landing pages, analytics and email marketing.' ),
	);
	$ids = array();
	foreach ( $categories as $slug => $data ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$created = wp_insert_term(
				$data[0],
				'category',
				array(
					'slug'        => $slug,
					'description' => $data[1],
				)
			);
			if ( is_wp_error( $created ) ) {
				continue;
			}
			$ids[ $slug ] = (int) $created['term_id'];
			continue;
		}
		if ( '' === trim( $term->description ) ) {
			wp_update_term( $term->term_id, 'category', array( 'description' => $data[1] ) );
		}
		$ids[ $slug ] = (int) $term->term_id;
	}
	return $ids;
}

/**
 * Parse a content file into [ meta array, block markup ].
 */
function pdm_parse_content_file( $file ) {
	$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $raw ) {
		return null;
	}
	$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
	if ( ! preg_match( '/^\s*<!--\s*PDM-META\s*(\{.*?\})\s*-->/s', $raw, $m ) ) {
		return null;
	}
	$meta = json_decode( $m[1], true );
	if ( ! is_array( $meta ) || empty( $meta['slug'] ) || empty( $meta['title'] ) ) {
		return null;
	}
	$body = trim( substr( $raw, strlen( $m[0] ) ) );
	return array( $meta, $body );
}

function pdm_seed_items( $post_type, $dir, $category_ids ) {
	$files = glob( trailingslashit( $dir ) . '*.html' );
	if ( ! $files ) {
		return;
	}
	sort( $files );
	$offset = 0;

	foreach ( $files as $file ) {
		$parsed = pdm_parse_content_file( $file );
		if ( ! $parsed ) {
			continue;
		}
		list( $meta, $body ) = $parsed;
		$slug     = sanitize_title( $meta['slug'] );
		$hash     = md5( $body . wp_json_encode( $meta ) );
		$existing = get_page_by_path( $slug, OBJECT, $post_type );

		$data = array(
			'post_type'    => $post_type,
			'post_status'  => 'publish',
			'post_title'   => wp_strip_all_tags( $meta['title'] ),
			'post_name'    => $slug,
			'post_content' => $body,
			'post_excerpt' => isset( $meta['excerpt'] ) ? wp_strip_all_tags( $meta['excerpt'] ) : '',
		);
		if ( 'page' === $post_type ) {
			$data['comment_status'] = 'closed';
			$data['ping_status']    = 'closed';
		}
		if ( 'post' === $post_type && ! empty( $meta['category'] ) && isset( $category_ids[ $meta['category'] ] ) ) {
			$data['post_category'] = array( $category_ids[ $meta['category'] ] );
		}

		if ( $existing ) {
			$seeded_at = get_post_meta( $existing->ID, '_pdm_seeded_modified', true );
			$old_hash  = get_post_meta( $existing->ID, '_pdm_source_hash', true );
			// Edited by a person in wp-admin after the last seed: leave it alone.
			if ( $seeded_at && $seeded_at !== $existing->post_modified_gmt ) {
				pdm_seed_featured_image( $existing->ID, $slug, $meta );
				continue;
			}
			if ( $old_hash === $hash && 'publish' === $existing->post_status ) {
				pdm_seed_featured_image( $existing->ID, $slug, $meta );
				continue;
			}
			$data['ID'] = $existing->ID;
			$post_id    = wp_update_post( wp_slash( $data ), true );
		} else {
			// New items: publish now, a few minutes apart so the order is stable.
			$time                  = time() - ( $offset * 7 * MINUTE_IN_SECONDS );
			$data['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', $time );
			$data['post_date']     = get_date_from_gmt( $data['post_date_gmt'] );
			$post_id               = wp_insert_post( wp_slash( $data ), true );
			++$offset;
		}

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			continue;
		}
		pdm_seed_featured_image( $post_id, $slug, $meta );
		update_post_meta( $post_id, '_pdm_source_hash', $hash );
		clean_post_cache( $post_id );
		update_post_meta( $post_id, '_pdm_seeded_modified', get_post_field( 'post_modified_gmt', $post_id ) );
	}
}

/**
 * Attach uploads/pdm-featured/<slug>.webp as the featured image when the post
 * has none, or still uses an older auto-assigned image.
 */
function pdm_seed_featured_image( $post_id, $slug, $meta ) {
	$relative = 'pdm-featured/' . $slug . '.webp';
	$uploads  = wp_get_upload_dir();
	$path     = trailingslashit( $uploads['basedir'] ) . $relative;
	if ( ! file_exists( $path ) ) {
		return;
	}

	$current_id = (int) get_post_thumbnail_id( $post_id );
	if ( $current_id ) {
		$current_file = get_post_meta( $current_id, '_wp_attached_file', true );
		// Already ours, or a featured image chosen manually in wp-admin: keep it.
		// (A missing/deleted attachment has no file and is simply replaced.)
		if ( $current_file && ( $current_file === $relative || ! in_array( $current_file, pdm_legacy_images(), true ) ) ) {
			return;
		}
	}

	$attachment_id = pdm_find_attachment_by_file( $relative );
	if ( ! $attachment_id ) {
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => wp_strip_all_tags( $meta['title'] ),
				'post_status'    => 'inherit',
			),
			$path,
			$post_id
		);
		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$metadata = wp_generate_attachment_metadata( $attachment_id, $path );
		if ( $metadata ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}
	}
	$alt = ! empty( $meta['image_label'] ) ? $meta['image_label'] . ' – ' . wp_strip_all_tags( $meta['title'] ) : wp_strip_all_tags( $meta['title'] );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
	set_post_thumbnail( $post_id, $attachment_id );
}

/**
 * Original (unoptimized, ~800 KB) images that the optimized WebP files replace.
 */
function pdm_legacy_images() {
	return array(
		'ping-digital-marketing-trends-2026.jpg',
		'generative-engine-optimization-geo-ai-search.jpg',
		'omnichannel-social-media-viral-video-marketing.jpg',
		'conversion-rate-optimization-funnels-growth.jpg',
	);
}

function pdm_find_attachment_by_file( $relative ) {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'meta_key'       => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $relative, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $ids ? (int) $ids[0] : 0;
}
