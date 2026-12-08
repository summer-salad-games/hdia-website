<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_image_size( 'hdia-card', 880, 560, true );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'hdia', hdia_asset( 'site.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/site.css' ) ) );
		wp_enqueue_script( 'hdia-appearance', hdia_asset( 'appearance.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/appearance.js' ) ) );
		wp_enqueue_script( 'hdia', hdia_asset( 'site.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/site.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

add_filter(
	'template_include',
	static function ( string $template ): string {
		return function_exists( 'hdia_language' ) ? $template : get_theme_file_path( 'setup-required.php' );
	}
);

function hdia_asset( string $name ): string {
	return get_theme_file_uri( 'assets/' . $name );
}

function hdia_local_url( string $url, ?string $language = null ): string {
	return 'en' === ( $language ?? hdia_language() ) ? add_query_arg( 'lang', 'en', $url ) : remove_query_arg( 'lang', $url );
}

function hdia_home( string $section = '' ): string {
	return hdia_local_url( home_url( '/' ) ) . ( $section ? '#' . $section : '' );
}

function hdia_archive_url(): string {
	return hdia_local_url( get_post_type_archive_link( 'hdia_project' ) );
}

function hdia_page_url( string $section, string $anchor = '' ): string {
	static $urls = array();
	if ( ! isset( $urls[ $section ] ) ) {
		$pages = get_pages(
			array(
				'meta_key' => '_wp_page_template',
				'meta_value' => 'templates/' . $section . '.php',
				'post_status' => 'publish',
				'number' => 1,
			)
		);
		$urls[ $section ] = $pages ? hdia_local_url( get_permalink( $pages[0] ) ) : '';
	}
	if ( ! $urls[ $section ] ) {
		return hdia_home( $anchor ?: $section );
	}
	return $urls[ $section ] . ( $anchor ? '#' . $anchor : '' );
}

function hdia_capabilities(): array {
	return array(
		'steel' => array( 'slug' => 'charpente', 'image' => 'steel-erection.jpg', 'alt' => hdia_t( 'Monteur sur une charpente en acier', 'Installer on a steel frame' ) ),
		'piping' => array( 'slug' => 'tuyauterie', 'image' => 'industrial-piping.jpg', 'alt' => hdia_t( 'Tuyauteries et vannes dans une installation industrielle', 'Pipework and valves inside an industrial facility' ) ),
		'energy' => array( 'slug' => 'infrastructures-electriques', 'image' => 'transmission-pylons.jpg', 'alt' => hdia_t( 'Pylônes à treillis et lignes aériennes de transport d’électricité', 'Lattice transmission towers and overhead power lines' ) ),
	);
}

function hdia_current_url(): string {
	if ( is_post_type_archive( 'hdia_project' ) ) {
		return get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false );
	}
	if ( is_singular() && ! is_front_page() ) {
		return get_permalink();
	}
	return home_url( '/' );
}

function hdia_client_title( int $id ): string {
	$title = hdia_project_value( $id, 'title_en' );
	return 'en' === hdia_language() && '' !== $title ? $title : get_the_title( $id );
}

function hdia_client_excerpt( int $id ): string {
	$excerpt = hdia_project_value( $id, 'excerpt_en' );
	if ( 'en' === hdia_language() ) {
		$english_content = hdia_project_value( $id, 'content_en' );
		if ( '' !== $excerpt || '' !== $english_content ) {
			return $excerpt ?: wp_trim_words( $english_content, 24 );
		}
	}
	return get_the_excerpt( $id );
}

function hdia_category_label( int $id ): string {
	$label = hdia_project_categories()[ hdia_project_value( $id, 'category' ) ] ?? array();
	return $label ? hdia_t( $label[0], $label[1] ) : '';
}

function hdia_case_lines( int $id, string $field ): array {
	$language = hdia_language();
	$text = hdia_project_value( $id, $field . '_' . $language );
	if ( 'en' === $language && '' === trim( $text ) ) {
		$language = 'fr';
		$text = hdia_project_value( $id, $field . '_fr' );
	}
	$lines = array_map( 'trim', explode( "\n", $text ) );
	return array( array_filter( $lines, static fn( string $line ): bool => '' !== $line ), $language );
}

function hdia_phone_uri(): string {
	return 'tel:' . preg_replace( '/[^+0-9]/', '', hdia_copy( 'phone' ) );
}

function hdia_description(): string {
	if ( is_page_template( 'templates/entreprise.php' ) ) {
		return hdia_copy( 'company_intro' );
	}
	if ( is_page_template( 'templates/expertises.php' ) ) {
		return hdia_copy( 'services_intro' );
	}
	if ( is_singular( 'hdia_project' ) ) {
		return hdia_client_excerpt( get_queried_object_id() );
	}
	return is_post_type_archive( 'hdia_project' ) ? hdia_copy( 'projects_intro' ) : hdia_copy( 'hero_intro' );
}

function hdia_is_showcase(): bool {
	return is_front_page() || is_post_type_archive( 'hdia_project' ) || is_singular( 'hdia_project' )
		|| is_page_template( array( 'templates/entreprise.php', 'templates/expertises.php' ) );
}

add_filter(
	'pre_get_document_title',
	static function ( string $title ): string {
		if ( ! function_exists( 'hdia_language' ) || ! hdia_is_showcase() ) {
			return $title;
		}
		if ( is_page_template( 'templates/entreprise.php' ) ) {
			return hdia_t( 'Entreprise de construction métallique | HDIA', 'Steelwork contractor | HDIA' );
		}
		if ( is_page_template( 'templates/expertises.php' ) ) {
			return hdia_t( 'Expertises en charpente et tuyauterie | HDIA', 'Steelwork and piping capabilities | HDIA' );
		}
		if ( is_singular( 'hdia_project' ) ) {
			return esc_html( hdia_client_title( get_queried_object_id() ) . ' | HDIA' );
		}
		if ( is_post_type_archive( 'hdia_project' ) ) {
			return esc_html( hdia_t( 'Nos projets', 'Our projects' ) . ' | HDIA' );
		}
		return hdia_t( 'HDIA | Charpente et tuyauterie métallique en Tunisie', 'HDIA | Structural steel and industrial piping in Tunisia' );
	}
);

add_action(
	'wp',
	static function (): void {
		if ( function_exists( 'hdia_language' ) && hdia_is_showcase() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}
);

add_action(
	'wp_head',
	static function (): void {
		if ( ! function_exists( 'hdia_language' ) || ! hdia_is_showcase() ) {
			return;
		}
		$url = hdia_current_url();
		?>
		<meta name="description" content="<?php echo esc_attr( wp_strip_all_tags( hdia_description() ) ); ?>">
		<link rel="canonical" href="<?php echo esc_url( hdia_local_url( $url ) ); ?>">
		<link rel="alternate" hreflang="fr" href="<?php echo esc_url( hdia_local_url( $url, 'fr' ) ); ?>">
		<link rel="alternate" hreflang="en" href="<?php echo esc_url( hdia_local_url( $url, 'en' ) ); ?>">
		<link rel="alternate" hreflang="x-default" href="<?php echo esc_url( hdia_local_url( $url, 'fr' ) ); ?>">
		<?php
	},
	2
);

function hdia_icon( string $name ): void {
	$icons = array( 'back', 'arrow', 'diagonal', 'pin', 'shield', 'phone', 'mail', 'menu', 'close', 'light', 'dark' );
	if ( in_array( $name, $icons, true ) ) {
		printf( '<span class="material-icon icon-%s" aria-hidden="true"></span>', esc_attr( $name ) );
	}
}
