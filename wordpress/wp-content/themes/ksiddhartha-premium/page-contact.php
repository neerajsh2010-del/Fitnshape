<?php
/* Template Name: Contact */
get_header();
$s = fn($k) => esc_url(get_theme_mod($k));
?>
<div class="page-hero"><div class="wrap"><?php ksp_crumbs(); ?><span class="eyebrow">Invite as Advisor</span><h1>Get in touch</h1><p>Policy advisory, keynote talks, thought-leadership training or mentorship — tell us what you have in mind.</p></div></div>
<section class="s"><div class="wrap contact">
	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="card cform" id="contactForm">
		<input type="hidden" name="action" value="ksp_contact"><?php wp_nonce_field('ksp_contact', 'ksp_nonce'); ?>
		<input type="text" name="website" tabindex="-1" autocomplete="off" style="display:none" aria-hidden="true">
		<label>Your name<input name="name" autocomplete="name" required></label>
		<label>Email<input type="email" name="email" autocomplete="email" required></label>
		<label>How can he help?<textarea name="message" rows="6" required></textarea></label>
		<button class="btn dark" type="submit">Send enquiry</button>
		<?php if (isset($_GET['sent'])) echo '<p role="status" class="notice">' . ($_GET['sent'] === '1' ? 'Thank you — your message was sent.' : 'Sorry, something went wrong. Please try again.') . '</p>'; ?>
	</form>
	<aside>
		<div class="card" style="padding:28px"><h2 style="font-size:1.4rem">Speaks on</h2><ul class="roles" style="margin-bottom:0"><?php foreach (['International Affairs','Geopolitics','Education','Psychology','Societal trends','Urbanism','Palaeontology','Environment','Brand Management'] as $t) echo '<li>' . esc_html($t) . '</li>'; ?></ul></div>
		<div class="card" style="padding:28px;margin-top:20px"><h2 style="font-size:1.4rem">Follow</h2><div class="social" style="margin:0">
			<?php foreach (['ksp_twitter'=>'X','ksp_facebook'=>'Facebook','ksp_instagram'=>'Instagram','ksp_linkedin'=>'LinkedIn','ksp_youtube'=>'YouTube'] as $k => $l) { $u = $s($k); if ($u) echo '<a class="pill" href="' . $u . '" target="_blank" rel="noopener">' . esc_html($l) . '</a>'; } ?></div></div>
	</aside>
</div></section>
<?php get_footer();
