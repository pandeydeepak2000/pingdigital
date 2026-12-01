<?php
/**
 * Twenty Twenty-Five functions and definitions for Ping Digital Marketing
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package WordPress
 * @subpackage Twenty_Twenty_Five
 * @since Twenty Twenty-Five 1.0
 */

/**
 * ============================================================================
 * SITE CONFIGURATION — edit these values
 * ============================================================================
 *
 * PDM_ADSENSE_CLIENT: your AdSense publisher ID, e.g. 'ca-pub-1234567890123456'
 * (AdSense > Account > Account information). Once set, the site automatically:
 *   - adds the AdSense verification meta tag + Auto ads script to every page,
 *   - serves https://pingdigitalmarketing.com/ads.txt with the correct line.
 * Leave it empty to show no ads. It can also be defined in wp-config.php.
 *
 * PDM_ADSENSE_INARTICLE_SLOT: optional. The numeric slot ID of an "In-article"
 * ad unit (AdSense > Ads > By ad unit). When set, one in-article ad is placed
 * after the 3rd paragraph of each post, in addition to Auto ads.
 */
if ( ! defined( 'PDM_ADSENSE_CLIENT' ) ) {
	define( 'PDM_ADSENSE_CLIENT', '' );
}
if ( ! defined( 'PDM_ADSENSE_INARTICLE_SLOT' ) ) {
	define( 'PDM_ADSENSE_INARTICLE_SLOT', '' );
}

define( 'PDM_SITE_NAME', 'Ping Digital Marketing' );
define( 'PDM_AUTHOR_NAME', 'Ping Editorial Team' );

/**
 * Validated AdSense client ID, or '' when not configured.
 */
function pdm_adsense_client() {
	$client = trim( (string) PDM_ADSENSE_CLIENT );
	return preg_match( '/^ca-pub-\d{10,20}$/', $client ) ? $client : '';
}

/**
 * Small optimized logo (WebP) used in header, footer, author box and schema.
 */
function pdm_logo_url() {
	return home_url( '/wp-content/uploads/ping-logo-192.webp' );
}

/**
 * Default 1200x630 social sharing image.
 */
function pdm_default_share_image() {
	return home_url( '/wp-content/uploads/ping-og-default.jpg' );
}

if ( ! function_exists( 'twentytwentyfive_post_format_setup' ) ) :
	function twentytwentyfive_post_format_setup() {
		add_theme_support( 'post-formats', array( 'aside', 'audio', 'chat', 'gallery', 'image', 'link', 'quote', 'status', 'video' ) );
	}
endif;
add_action( 'after_setup_theme', 'twentytwentyfive_post_format_setup' );

if ( ! function_exists( 'twentytwentyfive_editor_style' ) ) :
	function twentytwentyfive_editor_style() {
		add_editor_style( 'assets/css/editor-style.css' );
	}
endif;
add_action( 'after_setup_theme', 'twentytwentyfive_editor_style' );

if ( ! function_exists( 'twentytwentyfive_enqueue_styles' ) ) :
	function twentytwentyfive_enqueue_styles() {
		$suffix = SCRIPT_DEBUG ? '' : '.min';
		$src    = 'style' . $suffix . '.css';

		wp_enqueue_style(
			'twentytwentyfive-style',
			get_parent_theme_file_uri( $src ),
			array(),
			wp_get_theme()->get( 'Version' )
		);
		wp_style_add_data(
			'twentytwentyfive-style',
			'path',
			get_parent_theme_file_path( $src )
		);

		// Google Fonts: only the families and weights the design actually uses.
		wp_enqueue_style(
			'pdm-fonts',
			'https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		// Ping Digital Marketing styling. Versioned by file modification time so
		// browsers fetch the new file as soon as it changes (long cache otherwise).
		$css_path = get_parent_theme_file_path( 'assets/css/pdm-premium.css' );
		wp_enqueue_style(
			'pdm-premium-style',
			get_parent_theme_file_uri( 'assets/css/pdm-premium.css' ),
			array( 'twentytwentyfive-style' ),
			file_exists( $css_path ) ? (string) filemtime( $css_path ) : null
		);
	}
endif;
add_action( 'wp_enqueue_scripts', 'twentytwentyfive_enqueue_styles' );

if ( ! function_exists( 'twentytwentyfive_block_styles' ) ) :
	function twentytwentyfive_block_styles() {
		register_block_style(
			'core/list',
			array(
				'name'         => 'checkmark-list',
				'label'        => __( 'Checkmark', 'twentytwentyfive' ),
				'inline_style' => '
				ul.is-style-checkmark-list {
					list-style-type: "\2713";
				}

				ul.is-style-checkmark-list li {
					padding-inline-start: 1ch;
				}',
			)
		);
	}
endif;
add_action( 'init', 'twentytwentyfive_block_styles' );

/**
 * ============================================================================
 * SECURITY HARDENING
 * ============================================================================
 */
// 1. Disable XML-RPC completely.
add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

// 2. Hide WordPress version.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// 3. Prevent username enumeration (?author=1).
if ( ! is_admin() && isset( $_REQUEST['author'] ) ) {
	wp_redirect( home_url( '/' ), 301 );
	exit;
}

// 4. Author archives would expose the login name; send them to the About page instead.
function pdm_redirect_author_archives() {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/about-us/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'pdm_redirect_author_archives' );

// ...and keep the user list out of the XML sitemap.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

// 5. Strip the WordPress core version from asset URLs, but keep theme/file
// versions so browsers pick up CSS changes (assets are cached for a year).
function pdm_remove_ver_css_js( $src ) {
	$wp_version = get_bloginfo( 'version' );
	if ( $wp_version && false !== strpos( $src, 'ver=' . $wp_version ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}
add_filter( 'style_loader_src', 'pdm_remove_ver_css_js', 9999 );
add_filter( 'script_loader_src', 'pdm_remove_ver_css_js', 9999 );

/**
 * ============================================================================
 * PERFORMANCE
 * ============================================================================
 */
// Emoji polyfill script is unnecessary on modern browsers and costs mobile users a request.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

function pdm_inject_resource_hints() {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	if ( pdm_adsense_client() ) {
		echo '<link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>' . "\n";
	}
}
add_action( 'wp_head', 'pdm_inject_resource_hints', 0 );

/**
 * ============================================================================
 * GOOGLE ADSENSE + ADS.TXT
 * ============================================================================
 */
function pdm_adsense_head() {
	$client = pdm_adsense_client();
	if ( ! $client || is_404() || is_search() || is_preview() || is_customize_preview() ) {
		return;
	}
	echo '<meta name="google-adsense-account" content="' . esc_attr( $client ) . '">' . "\n";
	echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . esc_attr( $client ) . '" crossorigin="anonymous"></script>' . "\n";
}
add_action( 'wp_head', 'pdm_adsense_head', 1 );

/**
 * Serve /ads.txt dynamically from the configured publisher ID, so there is a
 * single place to configure AdSense. A physical ads.txt file in the web root,
 * if one is ever added, takes precedence (Apache serves it directly).
 */
function pdm_serve_ads_txt() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' );
	if ( '/ads.txt' !== $path ) {
		return;
	}
	$client = pdm_adsense_client();
	if ( ! $client ) {
		return; // Not configured yet: WordPress answers with a normal 404.
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	echo 'google.com, ' . substr( $client, 3 ) . ', DIRECT, f08c47fec0942fa0' . "\n";
	exit;
}
add_action( 'init', 'pdm_serve_ads_txt', 0 );

/**
 * Markup for one in-article ad unit (only when a slot ID is configured).
 */
function pdm_inarticle_ad_html() {
	$client = pdm_adsense_client();
	$slot   = preg_replace( '/\D/', '', (string) PDM_ADSENSE_INARTICLE_SLOT );
	if ( ! $client || ! $slot ) {
		return '';
	}
	return '<div class="pdm-ad-slot"><span class="pdm-ad-label">Advertisement</span>'
		. '<ins class="adsbygoogle" style="display:block;text-align:center" data-ad-layout="in-article" data-ad-format="fluid"'
		. ' data-ad-client="' . esc_attr( $client ) . '" data-ad-slot="' . esc_attr( $slot ) . '"></ins>'
		. '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script></div>';
}

/**
 * ============================================================================
 * SEO: META TAGS, CANONICALS, ROBOTS AND STRUCTURED DATA
 * ============================================================================
 */

// WordPress prints its own canonical on singular pages; we print one for every
// page type below, so drop core's to avoid duplicates.
remove_action( 'wp_head', 'rel_canonical' );

/**
 * Robots directives (merged into WordPress's own robots meta tag).
 */
function pdm_robots_directives( $robots ) {
	if ( is_404() || is_search() ) {
		return array(
			'noindex' => true,
			'follow'  => true,
		);
	}
	$robots['max-image-preview'] = 'large';
	$robots['max-snippet']       = '-1';
	$robots['max-video-preview'] = '-1';
	return $robots;
}
add_filter( 'wp_robots', 'pdm_robots_directives', 20 );

/**
 * Plain-text description for the current post (excerpt or trimmed content).
 */
function pdm_post_description( $post ) {
	$text = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' );
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
}

/**
 * Author name to show for a post. The account's display name is used unless it
 * is still the default login-style name.
 */
function pdm_author_display_name( $post = null ) {
	$post = get_post( $post );
	$name = $post ? get_the_author_meta( 'display_name', $post->post_author ) : '';
	return ( ! $name || 'admin' === strtolower( $name ) ) ? PDM_AUTHOR_NAME : $name;
}
add_filter(
	'the_author',
	function ( $name ) {
		return ( ! $name || 'admin' === strtolower( $name ) ) ? PDM_AUTHOR_NAME : $name;
	}
);

function pdm_print_meta( $attr, $key, $value ) {
	if ( '' === (string) $value ) {
		return;
	}
	printf( '<meta %s="%s" content="%s" />' . "\n", $attr, esc_attr( $key ), esc_attr( $value ) );
}

function pdm_print_schema( $schema ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}

function pdm_inject_seo_meta() {
	$site_name    = PDM_SITE_NAME;
	$default_desc = 'Practical, step-by-step digital marketing guides on SEO, AI search (GEO), social media, conversion optimization and email marketing for small businesses, bloggers and marketers.';
	$logo_url     = pdm_logo_url();
	$publisher    = array(
		'@type' => 'Organization',
		'name'  => $site_name,
		'url'   => home_url( '/' ),
		'logo'  => array(
			'@type'  => 'ImageObject',
			'url'    => $logo_url,
			'width'  => 192,
			'height' => 192,
		),
	);

	if ( is_404() ) {
		return; // noindex via wp_robots; no canonical or social tags for missing pages.
	}

	echo "\n<!-- Ping Digital Marketing SEO -->\n";

	if ( is_singular() ) {
		$post      = get_queried_object();
		$title     = wp_strip_all_tags( get_the_title( $post ) );
		$desc      = pdm_post_description( $post );
		$canonical = get_permalink( $post );
		$thumb_id  = get_post_thumbnail_id( $post );
		$image     = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'full' ) : false;
		$image_url = $image ? $image[0] : pdm_default_share_image();
		$is_post   = 'post' === $post->post_type;

		pdm_print_meta( 'name', 'description', $desc );
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
		pdm_print_meta( 'property', 'og:locale', 'en_US' );
		pdm_print_meta( 'property', 'og:type', $is_post ? 'article' : 'website' );
		pdm_print_meta( 'property', 'og:title', $title );
		pdm_print_meta( 'property', 'og:description', $desc );
		pdm_print_meta( 'property', 'og:url', $canonical );
		pdm_print_meta( 'property', 'og:site_name', $site_name );
		pdm_print_meta( 'property', 'og:image', $image_url );
		if ( $image ) {
			pdm_print_meta( 'property', 'og:image:width', $image[1] );
			pdm_print_meta( 'property', 'og:image:height', $image[2] );
		}
		pdm_print_meta( 'property', 'og:image:alt', $title );
		pdm_print_meta( 'name', 'twitter:card', 'summary_large_image' );
		pdm_print_meta( 'name', 'twitter:title', $title );
		pdm_print_meta( 'name', 'twitter:description', $desc );
		pdm_print_meta( 'name', 'twitter:image', $image_url );

		if ( ! $is_post ) {
			pdm_print_schema(
				array(
					'@context'  => 'https://schema.org',
					'@type'     => 'WebPage',
					'name'      => $title,
					'url'       => $canonical,
					'publisher' => $publisher,
				)
			);
			return;
		}

		$categories = get_the_category( $post->ID );
		$category   = ! empty( $categories ) ? $categories[0] : null;
		$published  = get_the_date( 'c', $post );
		$modified   = get_the_modified_date( 'c', $post );
		$author     = pdm_author_display_name( $post );

		pdm_print_meta( 'property', 'article:published_time', $published );
		pdm_print_meta( 'property', 'article:modified_time', $modified );
		if ( $category ) {
			pdm_print_meta( 'property', 'article:section', $category->name );
		}

		pdm_print_schema(
			array(
				'@context'         => 'https://schema.org',
				'@type'            => 'BlogPosting',
				'headline'         => $title,
				'description'      => $desc,
				'image'            => $image_url,
				'datePublished'    => $published,
				'dateModified'     => $modified,
				'inLanguage'       => 'en-US',
				'wordCount'        => str_word_count( wp_strip_all_tags( $post->post_content ) ),
				'mainEntityOfPage' => array(
					'@type' => 'WebPage',
					'@id'   => $canonical,
				),
				'author'           => array(
					'@type' => PDM_AUTHOR_NAME === $author ? 'Organization' : 'Person',
					'name'  => $author,
					'url'   => home_url( '/about-us/' ),
				),
				'publisher'        => $publisher,
			)
		);

		$crumbs = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => 'Home',
				'item'     => home_url( '/' ),
			),
		);
		if ( $category ) {
			$crumbs[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $category->name,
				'item'     => get_category_link( $category->term_id ),
			);
		}
		$crumbs[] = array(
			'@type'    => 'ListItem',
			'position' => count( $crumbs ) + 1,
			'name'     => $title,
			'item'     => $canonical,
		);
		pdm_print_schema(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $crumbs,
			)
		);
		return;
	}

	// Archives, home and search.
	$paged     = max( 1, (int) get_query_var( 'paged' ) );
	$canonical = is_search() ? '' : get_pagenum_link( $paged );
	$desc      = $default_desc;
	$og_title  = $site_name . ' – Practical Digital Marketing Guides';

	if ( is_category() || is_tag() || is_tax() ) {
		$term     = get_queried_object();
		$og_title = single_term_title( '', false ) . ' – ' . $site_name;
		$term_desc = trim( wp_strip_all_tags( term_description( $term ) ) );
		$desc     = $term_desc ? $term_desc : sprintf( 'Practical guides and checklists about %s from %s.', single_term_title( '', false ), $site_name );
	}

	pdm_print_meta( 'name', 'description', $desc );
	if ( $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
	}
	pdm_print_meta( 'property', 'og:locale', 'en_US' );
	pdm_print_meta( 'property', 'og:type', 'website' );
	pdm_print_meta( 'property', 'og:title', $og_title );
	pdm_print_meta( 'property', 'og:description', $desc );
	pdm_print_meta( 'property', 'og:url', $canonical ? $canonical : home_url( '/' ) );
	pdm_print_meta( 'property', 'og:site_name', $site_name );
	pdm_print_meta( 'property', 'og:image', pdm_default_share_image() );
	pdm_print_meta( 'name', 'twitter:card', 'summary_large_image' );
	pdm_print_meta( 'name', 'twitter:title', $og_title );
	pdm_print_meta( 'name', 'twitter:description', $desc );
	pdm_print_meta( 'name', 'twitter:image', pdm_default_share_image() );

	if ( is_front_page() || is_home() ) {
		pdm_print_schema(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'WebSite',
				'name'            => $site_name,
				'url'             => home_url( '/' ),
				'description'     => $default_desc,
				'publisher'       => $publisher,
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}' ),
					'query-input' => 'required name=search_term_string',
				),
			)
		);
		pdm_print_schema(
			array_merge(
				array( '@context' => 'https://schema.org' ),
				$publisher,
				array(
					'description' => $default_desc,
					'email'       => 'contact@pingdigitalmarketing.com',
				)
			)
		);
	}
}
add_action( 'wp_head', 'pdm_inject_seo_meta', 2 );

/**
 * ============================================================================
 * ARTICLE ENHANCEMENTS: reading time, table of contents, in-article ad,
 * author box and related posts. These keep readers on the site longer and
 * help them find the next useful guide.
 * ============================================================================
 */
function pdm_reading_minutes( $post ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 220 ) );
}

function pdm_enhance_post_content( $content ) {
	if ( is_admin() || is_feed() || ! is_singular( 'post' ) || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post || (int) $post->ID !== (int) get_queried_object_id() ) {
		return $content;
	}

	// 1. Give each H2 an id and collect a table of contents.
	$toc  = array();
	$used = array();
	$content = preg_replace_callback(
		'#<h2([^>]*)>(.*?)</h2>#is',
		function ( $m ) use ( &$toc, &$used ) {
			$text = trim( wp_strip_all_tags( $m[2] ) );
			if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $m[1], $id_match ) ) {
				$id = $id_match[1];
				$attrs = $m[1];
			} else {
				$base = sanitize_title( $text );
				$base = $base ? $base : 'section';
				$id   = $base;
				$i    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $i++;
				}
				$attrs = $m[1] . ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$toc[]       = array( $id, $text );
			return '<h2' . $attrs . '>' . $m[2] . '</h2>';
		},
		$content
	);

	$intro = '<div class="pdm-post-intro"><span class="pdm-reading-time">&#9201; ' . esc_html( pdm_reading_minutes( $post ) ) . ' min read</span>'
		. '<span class="pdm-updated">Updated ' . esc_html( get_the_modified_date( 'F j, Y', $post ) ) . '</span></div>';

	$toc_html = '';
	if ( count( $toc ) >= 3 ) {
		$toc_html = '<details class="pdm-toc" open><summary>In this guide</summary><ol>';
		foreach ( $toc as $item ) {
			$toc_html .= '<li><a href="#' . esc_attr( $item[0] ) . '">' . esc_html( $item[1] ) . '</a></li>';
		}
		$toc_html .= '</ol></details>';
	}

	// 2. Optional in-article ad after the 3rd paragraph.
	$ad = pdm_inarticle_ad_html();
	if ( $ad && substr_count( $content, '</p>' ) > 4 ) {
		$pos = -1;
		for ( $i = 0; $i < 3; $i++ ) {
			$pos = strpos( $content, '</p>', $pos + 1 );
		}
		$pos    += strlen( '</p>' );
		$content = substr( $content, 0, $pos ) . $ad . substr( $content, $pos );
	}

	return $intro . $toc_html . $content . pdm_author_box_html( $post ) . pdm_related_posts_html( $post );
}
add_filter( 'the_content', 'pdm_enhance_post_content', 20 );

function pdm_author_box_html( $post ) {
	$name = pdm_author_display_name( $post );
	return '<aside class="pdm-author-box">'
		. '<img class="pdm-author-avatar" src="' . esc_url( pdm_logo_url() ) . '" width="72" height="72" alt="" loading="lazy" decoding="async" />'
		. '<div class="pdm-author-info"><h4>Written by ' . esc_html( $name ) . '</h4>'
		. '<p>We write practical, tested guides on SEO, AI search, social media and conversion optimization for small businesses and marketers. '
		. '<a href="' . esc_url( home_url( '/editorial-guidelines/' ) ) . '">How we research and update our guides</a> · '
		. '<a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Suggest a correction</a></p></div></aside>';
}

function pdm_related_posts_html( $post ) {
	$cat_ids = wp_get_post_categories( $post->ID );
	$related = get_posts(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $post->ID ),
			'category__in'        => $cat_ids,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( count( $related ) < 3 ) {
		$exclude = array_merge( array( $post->ID ), wp_list_pluck( $related, 'ID' ) );
		$related = array_merge(
			$related,
			get_posts(
				array(
					'post_type'      => 'post',
					'posts_per_page' => 3 - count( $related ),
					'post__not_in'   => $exclude,
					'no_found_rows'  => true,
				)
			)
		);
	}
	if ( empty( $related ) ) {
		return '';
	}
	$html = '<section class="pdm-related" aria-labelledby="pdm-related-title"><h2 id="pdm-related-title" class="pdm-related-title">Keep reading</h2><div class="pdm-related-grid">';
	foreach ( $related as $item ) {
		$thumb = get_the_post_thumbnail( $item, 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
		$html .= '<a class="pdm-related-card" href="' . esc_url( get_permalink( $item ) ) . '">'
			. ( $thumb ? '<span class="pdm-related-thumb">' . $thumb . '</span>' : '' )
			. '<span class="pdm-related-body"><span class="pdm-related-name">' . esc_html( get_the_title( $item ) ) . '</span>'
			. '<span class="pdm-related-meta">' . esc_html( pdm_reading_minutes( $item ) ) . ' min read</span></span></a>';
	}
	return $html . '</div></section>';
}

/**
 * One-time content setup (pages, guides, featured images). See inc/content-seeder.php.
 */
require_once get_parent_theme_file_path( 'inc/content-seeder.php' );
