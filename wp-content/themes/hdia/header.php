<!doctype html>
<html lang="<?php echo esc_attr( hdia_language() ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light dark">
	<meta id="appearance-theme-color" name="theme-color" content="">
	<meta name="theme-color" content="#fcfcf8" media="(prefers-color-scheme: light)">
	<meta name="theme-color" content="#151d20" media="(prefers-color-scheme: dark)">
	<?php if ( ! has_site_icon() ) : ?>
		<link rel="icon" href="<?php echo esc_url( hdia_asset( 'images/favicon.svg' ) ); ?>" type="image/svg+xml">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php echo esc_html( hdia_t( 'Aller au contenu', 'Skip to content' ) ); ?></a>
<header class="site-header">
	<div class="utility-bar">
		<div class="shell utility-layout">
			<span><?php echo esc_html( hdia_t( 'Sousse, Tunisie', 'Sousse, Tunisia' ) ); ?></span>
			<div class="utility-actions">
				<a href="<?php echo esc_url( hdia_phone_uri() ); ?>"><?php hdia_icon( 'phone' ); ?> <?php echo esc_html( hdia_copy( 'phone' ) ); ?></a>
				<button type="button" id="appearance-control" class="appearance-control" role="switch" aria-checked="false"
					aria-label="<?php echo esc_attr( hdia_t( 'Mode sombre', 'Dark mode' ) ); ?>"
					title="<?php echo esc_attr( hdia_t( 'Mode clair ou sombre', 'Light or dark mode' ) ); ?>" hidden>
					<?php hdia_icon( 'light' ); ?>
					<?php hdia_icon( 'dark' ); ?>
				</button>
			</div>
		</div>
	</div>
	<div class="shell header-layout">
		<a class="brand" href="<?php echo esc_url( hdia_home() ); ?>" aria-label="<?php echo esc_attr( hdia_t( 'HDIA, accueil', 'HDIA, home' ) ); ?>">
			<?php require get_theme_file_path( 'assets/images/hdia-logo.svg' ); ?>
		</a>
		<button class="nav-toggle" type="button" aria-controls="mobile-menu" aria-expanded="false" aria-haspopup="dialog" hidden>
			<?php hdia_icon( 'menu' ); ?><span class="sr-only"><?php echo esc_html( hdia_t( 'Ouvrir le menu', 'Open menu' ) ); ?></span>
		</button>
		<nav id="primary-nav" class="main-nav" aria-label="<?php echo esc_attr( hdia_t( 'Navigation principale', 'Main navigation' ) ); ?>">
			<a href="<?php echo esc_url( hdia_page_url( 'entreprise' ) ); ?>" <?php if ( is_page_template( 'templates/entreprise.php' ) ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( hdia_t( 'Entreprise', 'Company' ) ); ?></a>
			<a href="<?php echo esc_url( hdia_page_url( 'expertises' ) ); ?>" <?php if ( is_page_template( 'templates/expertises.php' ) ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( hdia_t( 'Expertises', 'Expertise' ) ); ?></a>
			<a href="<?php echo esc_url( hdia_archive_url() ); ?>" <?php if ( is_post_type_archive( 'hdia_project' ) ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( hdia_t( 'Références', 'Projects' ) ); ?></a>
			<a class="mobile-contact" href="<?php echo esc_url( hdia_home( 'contact' ) ); ?>">Contact</a>
		</nav>
		<div class="header-actions">
			<nav class="languages" aria-label="<?php echo esc_attr( hdia_t( 'Langue', 'Language' ) ); ?>">
				<?php foreach ( array( 'fr' => 'Français', 'en' => 'English' ) as $code => $name ) : ?>
					<a href="<?php echo esc_url( hdia_local_url( hdia_current_url(), $code ) ); ?>" lang="<?php echo esc_attr( $code ); ?>" hreflang="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( $name ); ?>" <?php if ( hdia_language() === $code ) : ?>aria-current="true"<?php endif; ?>><?php echo esc_html( strtoupper( $code ) ); ?></a>
				<?php endforeach; ?>
			</nav>
			<a class="button button-outline header-contact" href="<?php echo esc_url( hdia_home( 'contact' ) ); ?>">Contact <?php hdia_icon( 'diagonal' ); ?></a>
		</div>
	</div>
	<dialog id="mobile-menu" class="mobile-menu" aria-labelledby="mobile-menu-title">
		<div class="mobile-menu-content">
			<div class="mobile-menu-header">
				<h2 id="mobile-menu-title">Menu</h2>
				<form method="dialog">
					<button class="mobile-menu-close" type="submit" autofocus>
						<?php hdia_icon( 'close' ); ?><span class="sr-only"><?php echo esc_html( hdia_t( 'Fermer le menu', 'Close menu' ) ); ?></span>
					</button>
				</form>
			</div>
		</div>
	</dialog>
</header>
