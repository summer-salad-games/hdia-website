<footer class="site-footer">
	<div class="shell">
		<div class="footer-layout">
			<div class="footer-company">
				<a href="<?php echo esc_url( hdia_home() ); ?>" aria-label="<?php echo esc_attr( hdia_t( 'HDIA, accueil', 'HDIA, home' ) ); ?>">
					<?php require get_theme_file_path( 'assets/images/hdia-logo.svg' ); ?>
				</a>
				<p>STE HDIA de charpenterie et tuyauterie métallique</p>
			</div>
			<div class="footer-note">
				<p><?php echo esc_html( hdia_t( 'Identifiant unique', 'Company registration' ) . ' ' . hdia_copy( 'registration' ) ); ?></p>
			</div>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
