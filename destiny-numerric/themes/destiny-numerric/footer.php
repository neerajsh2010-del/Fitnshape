</main>
<footer class="site-footer">
	<div class="cols">
		<div>
			<h2 style="font-size:1.4rem"><?php echo esc_html( DN_Settings::get( 'brand' ) ); ?></h2>
			<p><?php echo esc_html( DN_Settings::get( 'tagline' ) ); ?></p>
			<p>WhatsApp: <a href="<?php echo esc_url( 'https://wa.me/' . DN_Settings::get( 'whatsapp' ) ); ?>"><?php echo esc_html( DN_Settings::get( 'phone_display' ) ); ?></a><br>
			Email: <a href="mailto:<?php echo esc_attr( antispambot( DN_Settings::get( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( DN_Settings::get( 'email' ) ) ); ?></a></p>
		</div>
		<nav aria-label="Footer"><h3>Quick links</h3><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'fallback_cb' => false, 'depth' => 1 ) ); ?></nav>
		<div><h3>Numerology news</h3><p>Occasional articles on Chaldean numerology.</p><?php echo do_shortcode( '[dn_newsletter]' ); // phpcs:ignore ?></div>
	</div>
	<div class="legal">
		<p>Numerology is a traditional belief system and is not scientifically proven. Content is for education and self-reflection and is not professional medical, legal, financial or psychological advice.</p>
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( DN_Settings::get( 'brand' ) ); ?>. All rights reserved.</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
