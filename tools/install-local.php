<?php

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$root = $argv[1] ?? '';
if ( ! is_file( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Usage: php tools/install-local.php /path/to/wordpress\n" );
	exit( 1 );
}
require $root . '/wp-load.php';

if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( '127.0.0.1', 'localhost', '::1' ), true ) ) {
	fwrite( STDERR, "This installer expects a local WordPress site.\n" );
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function hdia_installer_check( $result ) {
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}
	return $result;
}

function hdia_installer_media( string $name ): int {
	$existing = get_posts(
		array(
			'post_type' => 'attachment',
			'post_status' => 'inherit',
			'meta_key' => '_hdia_seed_asset',
			'meta_value' => $name,
			'numberposts' => 1,
			'fields' => 'ids',
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}

	$path = get_theme_file_path( 'assets/images/' . $name );
	$temporary = wp_tempnam( $name );
	if ( ! $temporary || ! copy( $path, $temporary ) ) {
		throw new RuntimeException( "Unable to stage image: $name" );
	}

	try {
		$id = hdia_installer_check( media_handle_sideload( array( 'name' => 'illustration-' . $name, 'tmp_name' => $temporary ), 0 ) );
		update_post_meta( $id, '_hdia_seed_asset', $name );
		return $id;
	} finally {
		if ( is_file( $temporary ) ) {
			unlink( $temporary );
		}
	}
}

function hdia_installer_project_blocks( string $content ): string {
	$paragraphs = array_map(
		static fn( string $paragraph ): string => "<!-- wp:paragraph -->\n<p>" . esc_html( $paragraph ) . "</p>\n<!-- /wp:paragraph -->",
		explode( "\n\n", $content )
	);
	return implode( "\n\n", $paragraphs );
}

function hdia_installer_case_meta( array $case ): array {
	return array(
		'_hdia_scope_fr' => $case['scope_fr'],
		'_hdia_scope_en' => $case['scope_en'],
		'_hdia_facts_fr' => $case['facts_fr'],
		'_hdia_facts_en' => $case['facts_en'],
	);
}

function hdia_installer_upgrade_case( int $id, array $project, array $case ): void {
	if ( get_post_meta( $id, '_hdia_seed_case_applied', true ) ) {
		return;
	}

	$current_image = get_post_thumbnail_id( $id );
	if ( $project['asset'] === get_post_meta( $current_image, '_hdia_seed_asset', true ) && '1' === hdia_project_value( $id, 'image_note' ) ) {
		$image = hdia_installer_media( $case['asset'] );
		if ( ! set_post_thumbnail( $id, $image ) ) {
			throw new RuntimeException( 'Unable to set the illustration for ' . $project['slug'] );
		}
	}

	if ( hdia_installer_project_blocks( $project['content_fr'] ) === get_post_field( 'post_content', $id, 'raw' ) ) {
		hdia_installer_check(
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => hdia_installer_project_blocks( $case['overview_fr'] ) ) ), true )
		);
	}
	if ( $project['content_en'] === hdia_project_value( $id, 'content_en' ) ) {
		update_post_meta( $id, '_hdia_content_en', wp_slash( $case['overview_en'] ) );
	}

	foreach ( hdia_installer_case_meta( $case ) as $key => $value ) {
		add_post_meta( $id, $key, wp_slash( $value ), true );
	}
	update_post_meta( $id, '_hdia_seed_case_applied', '1' );
	echo "Added case study for " . $project['slug'] . "\n";
}

try {
	$theme = wp_get_theme( 'hdia' );
	if ( ! $theme->exists() ) {
		throw new RuntimeException( 'Copy the theme and plugin into wp-content before running the installer.' );
	}
	$projects = require __DIR__ . '/projects.php';
	$cases = require __DIR__ . '/project-cases.php';
	foreach ( $projects as $project ) {
		$asset = $cases[ $project['slug'] ]['asset'] ?? $project['asset'];
		if ( ! is_readable( $theme->get_stylesheet_directory() . '/assets/images/' . $asset ) ) {
			throw new RuntimeException( 'Missing project asset ' . $asset );
		}
	}

	hdia_installer_check( activate_plugin( 'hdia-projects/hdia-projects.php' ) );
	if ( ! post_type_exists( 'hdia_project' ) ) {
		hdia_register_projects();
	}
	switch_theme( 'hdia' );
	add_image_size( 'hdia-card', 880, 560, true );

	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}

	if ( ! get_option( 'hdia_showcase_initialized' ) ) {
		$home = get_page_by_path( 'accueil', OBJECT, 'page' );
		$front_id = $home ? $home->ID : hdia_installer_check(
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Accueil', 'post_name' => 'accueil' ), true )
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front_id );
		update_option( 'blogname', 'STE HDIA de charpenterie et tuyauterie métallique' );
		update_option( 'blogdescription', 'Charpente métallique, tuyauterie industrielle et infrastructures électriques.' );
		update_option( 'hdia_showcase_initialized', 1 );
	}

	foreach ( array( 'expertises' => 'Expertises', 'entreprise' => 'Entreprise' ) as $slug => $title ) {
		$template = 'templates/' . $slug . '.php';
		$assigned = get_pages(
			array( 'meta_key' => '_wp_page_template', 'meta_value' => $template, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'number' => 1 )
		);
		if ( $assigned || get_page_by_path( $slug ) ) {
			continue;
		}
		hdia_installer_check(
			wp_insert_post(
				array(
					'post_type' => 'page',
					'post_status' => 'publish',
					'post_name' => $slug,
					'post_title' => $title,
					'page_template' => $template,
				),
				true
			)
		);
		echo "Installed page: $slug\n";
	}

	foreach ( $projects as $project ) {
		$case = $cases[ $project['slug'] ] ?? null;
		$existing = get_posts(
			array(
				'post_type' => 'hdia_project',
				'post_status' => array_values( get_post_stati() ),
				'meta_key' => '_hdia_seed_project',
				'meta_value' => $project['slug'],
				'numberposts' => 1,
				'fields' => 'ids',
			)
		);
		if ( $existing ) {
			if ( $case ) {
				hdia_installer_upgrade_case( (int) $existing[0], $project, $case );
			}
			continue;
		}
		$image = hdia_installer_media( $case['asset'] ?? $project['asset'] );
		$meta = array( '_hdia_seed_project' => $project['slug'], '_hdia_image_note' => '1', '_thumbnail_id' => $image );
		foreach ( array( 'location', 'year', 'category', 'title_en', 'excerpt_en', 'content_en' ) as $key ) {
			$meta[ '_hdia_' . $key ] = $project[ $key ];
		}
		if ( $case ) {
			$meta += hdia_installer_case_meta( $case );
			$meta['_hdia_content_en'] = $case['overview_en'];
			$meta['_hdia_seed_case_applied'] = '1';
		}
		hdia_installer_check(
			wp_insert_post(
				wp_slash(
					array(
						'post_type' => 'hdia_project',
						'post_status' => 'publish',
						'post_name' => $project['slug'],
						'post_title' => $project['title_fr'],
						'post_content' => hdia_installer_project_blocks( $case['overview_fr'] ?? $project['content_fr'] ),
						'post_excerpt' => $project['excerpt_fr'],
						'post_date' => $project['date'],
						'meta_input' => $meta,
						'comment_status' => 'closed',
					)
				),
				true
			)
		);
		echo "Installed " . $project['slug'] . "\n";
	}
	flush_rewrite_rules( false );
	echo 'HDIA is active at ' . home_url( '/' ) . "\n";
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . "\n" );
	exit( 1 );
}
