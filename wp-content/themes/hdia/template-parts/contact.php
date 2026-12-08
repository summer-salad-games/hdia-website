<section id="contact" class="section contact">
	<div class="shell contact-layout">
		<div>
			<p class="eyebrow">Contact</p>
			<h2><?php echo esc_html( hdia_copy( 'contact_title' ) ); ?></h2>
			<p><?php echo esc_html( hdia_copy( 'contact_intro' ) ); ?></p>
			<a class="button button-primary" href="<?php echo esc_url( 'mailto:' . hdia_copy( 'email' ) ); ?>"><?php echo esc_html( hdia_t( 'Envoyer un e-mail', 'Send an email' ) ); ?> <?php hdia_icon( 'diagonal' ); ?></a>
		</div>
		<address class="contact-details">
			<a href="<?php echo esc_url( hdia_phone_uri() ); ?>"><?php hdia_icon( 'phone' ); ?> <?php echo esc_html( hdia_copy( 'phone' ) ); ?></a>
			<a href="<?php echo esc_url( 'mailto:' . hdia_copy( 'email' ) ); ?>"><?php hdia_icon( 'mail' ); ?> <?php echo esc_html( hdia_copy( 'email' ) ); ?></a>
			<span><?php hdia_icon( 'pin' ); ?> <?php echo esc_html( hdia_copy( 'address' ) ); ?></span>
		</address>
	</div>
</section>
