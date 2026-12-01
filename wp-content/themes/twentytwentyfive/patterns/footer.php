<?php
/**
 * Title: Footer
 * Slug: twentytwentyfive/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Ping Digital Marketing Modern Agency Footer
 */
$logo_url = pdm_logo_url();
$guide_count = (int) wp_count_posts( 'post' )->publish;
$home_url = home_url( '/' );
?>
<!-- wp:html -->
<footer class="pdm-footer">
	<div class="pdm-footer-inner">
		<div class="pdm-footer-grid">
			<div class="pdm-footer-col pdm-footer-about">
				<div class="pdm-brand">
					<a href="<?php echo esc_url( $home_url ); ?>" class="pdm-logo-link">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="Ping Digital Marketing" class="pdm-logo-img" width="48" height="48" loading="lazy" />
						<div class="pdm-brand-text">
							<span class="pdm-brand-title">PING <span class="pdm-gradient-text">DIGITAL</span></span>
							<span class="pdm-brand-sub">AI &amp; GROWTH LAB 2026</span>
						</div>
					</a>
				</div>
				<p class="pdm-footer-desc">
					Ping Digital Marketing publishes free, practical guides on SEO, AI search, social media, conversion optimization and email marketing &mdash; written for small businesses, bloggers and marketers.
				</p>
				<div class="pdm-trust-metrics">
					<div class="pdm-metric-item">
						<strong><?php echo esc_html( $guide_count ); ?> guides</strong>
						<span>Free &amp; in-depth</span>
					</div>
					<div class="pdm-metric-item">
						<strong>Updated</strong>
						<span>Reviewed for 2026</span>
					</div>
				</div>
			</div>

			<div class="pdm-footer-col">
				<h4 class="pdm-footer-heading">Growth Playbooks</h4>
				<ul class="pdm-footer-links">
					<li><a href="<?php echo esc_url( $home_url . 'digital-marketing-trends-2026-strategies-grow-business-online/' ); ?>">Marketing Trends 2026</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'how-to-get-google-adsense-approval-2026-checklist/' ); ?>">AdSense Approval Checklist</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'generative-engine-optimization-geo-ai-search-ranking-playbook-2026/' ); ?>">AI Search &amp; GEO Guide</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'omnichannel-social-media-marketing-2026-short-form-video-viral-distribution/' ); ?>">Short-Form Video &amp; Social Scale</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'conversion-rate-optimization-cro-blueprint-traffic-to-revenue/' ); ?>">Conversion Funnels &amp; CRO</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/ai-search-geo/' ); ?>">All SEO &amp; AI Search Guides</a></li>
				</ul>
			</div>

			<div class="pdm-footer-col">
				<h4 class="pdm-footer-heading">Company &amp; Trust</h4>
				<ul class="pdm-footer-links">
					<li><a href="<?php echo esc_url( $home_url . 'about-us/' ); ?>">About Us</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'contact-us/' ); ?>">Contact Us</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'privacy-policy/' ); ?>">Privacy Policy</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'terms-of-service/' ); ?>">Terms of Service</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'editorial-guidelines/' ); ?>">Editorial Guidelines</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'disclaimer/' ); ?>">Disclaimer</a></li>
				</ul>
			</div>

			<div class="pdm-footer-col pdm-footer-newsletter-col">
				<h4 class="pdm-footer-heading">Stay Updated</h4>
				<p class="pdm-newsletter-desc">
					New guides and updates are published regularly. Follow the RSS feed in your reader, or write to us with questions, topic ideas and corrections.
				</p>
				<div class="pdm-footer-actions">
					<a class="pdm-newsletter-btn" href="<?php echo esc_url( get_feed_link() ); ?>">&#128225; Follow via RSS</a>
					<a class="pdm-footer-ghost-btn" href="mailto:contact@pingdigitalmarketing.com">&#9993; contact@pingdigitalmarketing.com</a>
				</div>
			</div>
		</div>

		<div class="pdm-footer-bottom">
			<p>&copy; <?php echo date('Y'); ?> Ping Digital Marketing (pingdigitalmarketing.com). All rights reserved.</p>
			<div class="pdm-footer-bottom-links">
				<a href="<?php echo esc_url( $home_url . 'privacy-policy/' ); ?>">Privacy</a>
				<span>&bull;</span>
				<a href="<?php echo esc_url( $home_url . 'terms-of-service/' ); ?>">Terms</a>
				<span>&bull;</span>
				<a href="<?php echo esc_url( $home_url . 'wp-sitemap.xml' ); ?>">XML Sitemap</a>
			</div>
		</div>
	</div>
</footer>
<!-- /wp:html -->
