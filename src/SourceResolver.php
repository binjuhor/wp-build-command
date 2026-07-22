<?php

namespace WpBuild;

use WP_CLI;

final class SourceResolver {
	public static function resolve( string $name, ?string $explicit_source ): string {
		if ( null !== $explicit_source ) {
			return self::require_directory( $explicit_source );
		}

		$cwd        = (string) getcwd();
		$candidates = array( $cwd . DIRECTORY_SEPARATOR . $name );
		$runner     = WP_CLI::get_runner();
		$wp_path    = isset( $runner->config['path'] ) ? (string) $runner->config['path'] : $cwd;

		if ( ! self::is_absolute( $wp_path ) ) {
			$wp_path = $cwd . DIRECTORY_SEPARATOR . $wp_path;
		}

		$candidates[] = $wp_path . '/wp-content/themes/' . $name;
		$candidates[] = $wp_path . '/wp-content/plugins/' . $name;

		foreach ( array_unique( $candidates ) as $candidate ) {
			if ( is_dir( $candidate ) ) {
				return (string) realpath( $candidate );
			}
		}

		WP_CLI::error(
			"Could not find '{$name}'. Looked in ./{$name} and wp-content/themes or wp-content/plugins. Use --source=<path> to specify it."
		);
	}

	private static function require_directory( string $path ): string {
		$resolved = realpath( $path );
		if ( false === $resolved || ! is_dir( $resolved ) || ! is_readable( $resolved ) ) {
			WP_CLI::error( 'Source directory does not exist or is not readable: ' . $path );
		}

		return $resolved;
	}

	private static function is_absolute( string $path ): bool {
		return 1 === preg_match( '~^(?:[A-Za-z]:[\\\\/]|/)~', $path );
	}
}
