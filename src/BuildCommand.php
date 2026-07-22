<?php

namespace WpBuild;

use WP_CLI;

/**
 * Builds a distributable ZIP archive for a WordPress theme or plugin.
 *
 * ## OPTIONS
 *
 * <name>
 * : Theme or plugin directory name.
 *
 * [--type=<type>]
 * : Package type. The default detects the type from WordPress headers.
 * ---
 * default: auto
 * options:
 *   - auto
 *   - theme
 *   - plugin
 * ---
 *
 * [--source=<path>]
 * : Explicit source directory. Defaults to ./<name>, then wp-content.
 *
 * [--destination=<path>]
 * : Output directory. Defaults to the current working directory.
 *
 * [--version=<version>]
 * : Override the version found in style.css or the main plugin file.
 *
 * [--force]
 * : Replace the target ZIP if it already exists.
 *
 * ## EXAMPLES
 *
 *     wp build twentytwenty
 *     wp build my-plugin --type=plugin
 *     wp build my-theme --source=./packages/my-theme --destination=./dist
 *     wp build my-plugin --version=1.2.0 --force
 *
 * @when before_wp_load
 */
final class BuildCommand {
	/**
	 * Builds a distributable ZIP archive for a WordPress theme or plugin.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : Theme or plugin directory name.
	 *
	 * [--type=<type>]
	 * : Package type. The default detects the type from WordPress headers.
	 * ---
	 * default: auto
	 * options:
	 *   - auto
	 *   - theme
	 *   - plugin
	 * ---
	 *
	 * [--source=<path>]
	 * : Explicit source directory. Defaults to ./<name>, then wp-content.
	 *
	 * [--destination=<path>]
	 * : Output directory. Defaults to the current working directory.
	 *
	 * [--version=<version>]
	 * : Override the version found in style.css or the main plugin file.
	 *
	 * [--force]
	 * : Replace the target ZIP if it already exists.
	 *
	 * ## EXAMPLES
	 *
	 *     wp build twentytwenty
	 *     wp build my-plugin --type=plugin
	 *     wp build my-theme --source=./packages/my-theme --destination=./dist
	 *     wp build my-plugin --version=1.2.0 --force
	 *
	 * @param array<int,string>    $args Positional arguments.
	 * @param array<string,mixed> $assoc_args Named arguments.
	 * @when before_wp_load
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		$name = $args[0];
		$this->validate_name( $name );

		$type        = isset( $assoc_args['type'] ) ? (string) $assoc_args['type'] : 'auto';
		$source      = SourceResolver::resolve( $name, isset( $assoc_args['source'] ) ? (string) $assoc_args['source'] : null );
		try {
			$package = PackageDetector::detect( $source, $name, $type );
		} catch ( \Throwable $error ) {
			WP_CLI::error( $error->getMessage() );
		}
		$version     = isset( $assoc_args['version'] ) ? trim( (string) $assoc_args['version'] ) : $package['version'];
		$destination = isset( $assoc_args['destination'] ) ? (string) $assoc_args['destination'] : (string) getcwd();

		$this->validate_version( $version );
		$destination = $this->resolve_destination( $destination );
		$output      = $destination . DIRECTORY_SEPARATOR . $name . '-' . $version . '.zip';

		if ( file_exists( $output ) && ! isset( $assoc_args['force'] ) ) {
			WP_CLI::error( "Archive already exists: {$output}. Use --force to replace it." );
		}

		WP_CLI::log( sprintf( 'Detected %s: %s', $package['type'], $package['display_name'] ) );
		WP_CLI::log( 'Version: ' . $version );
		WP_CLI::log( 'Source: ' . $source );

		try {
			( new PackageBuilder() )->build( $source, $name, $output );
		} catch ( \Throwable $error ) {
			WP_CLI::error( $error->getMessage() );
		}

		WP_CLI::success( 'Created ' . $output );
	}

	private function validate_name( string $name ): void {
		if ( ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9._-]*$/', $name ) || '.' === $name || '..' === $name ) {
			WP_CLI::error( 'Name must be a safe directory name containing only letters, numbers, dots, underscores, and hyphens.' );
		}
	}

	private function validate_version( string $version ): void {
		if ( '' === $version ) {
			WP_CLI::error( 'No version was found. Add a Version header or pass --version=<version>.' );
		}

		if ( ! preg_match( '/^[0-9A-Za-z][0-9A-Za-z._+-]*$/', $version ) || strlen( $version ) > 100 ) {
			WP_CLI::error( 'Version contains characters that are unsafe in an archive filename.' );
		}
	}

	private function resolve_destination( string $path ): string {
		if ( ! is_dir( $path ) ) {
			if ( ! mkdir( $path, 0777, true ) && ! is_dir( $path ) ) {
				WP_CLI::error( 'Could not create destination directory: ' . $path );
			}
		}

		$resolved = realpath( $path );
		if ( false === $resolved || ! is_writable( $resolved ) ) {
			WP_CLI::error( 'Destination directory is not writable: ' . $path );
		}

		return $resolved;
	}
}
