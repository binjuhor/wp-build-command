<?php

namespace WpBuild;

use RuntimeException;

final class PackageDetector {
	/** @return array{type:string,display_name:string,version:string} */
	public static function detect( string $source, string $slug, string $requested_type ): array {
		if ( ! in_array( $requested_type, array( 'auto', 'theme', 'plugin' ), true ) ) {
			throw new RuntimeException( "Invalid type '{$requested_type}'. Expected auto, theme, or plugin." );
		}

		$theme = self::theme_headers( $source );
		if ( 'theme' === $requested_type ) {
			return self::require_detected( $theme, 'No valid Theme Name header was found in style.css.' );
		}

		$plugin = self::plugin_headers( $source, $slug );
		if ( 'plugin' === $requested_type ) {
			return self::require_detected( $plugin, 'No valid Plugin Name header was found in a root PHP file.' );
		}

		if ( null !== $theme && null !== $plugin ) {
			throw new RuntimeException( 'The source looks like both a theme and a plugin. Pass --type=theme or --type=plugin.' );
		}

		if ( null !== $theme ) {
			return $theme;
		}

		if ( null !== $plugin ) {
			return $plugin;
		}

		throw new RuntimeException( 'Could not detect a WordPress theme or plugin. Check its headers or pass --type and --version.' );
	}

	/** @return array{type:string,display_name:string,version:string}|null */
	private static function theme_headers( string $source ): ?array {
		$file = $source . '/style.css';
		if ( ! is_file( $file ) ) {
			return null;
		}

		$headers = self::read_headers( $file, array( 'Theme Name', 'Version' ) );
		if ( '' === $headers['Theme Name'] ) {
			return null;
		}

		return array( 'type' => 'theme', 'display_name' => $headers['Theme Name'], 'version' => $headers['Version'] );
	}

	/** @return array{type:string,display_name:string,version:string}|null */
	private static function plugin_headers( string $source, string $slug ): ?array {
		$files     = glob( $source . '/*.php' ) ?: array();
		$preferred = $source . '/' . $slug . '.php';
		usort(
			$files,
			static function ( string $a, string $b ) use ( $preferred ): int {
				if ( $a === $preferred ) {
					return -1;
				}
				if ( $b === $preferred ) {
					return 1;
				}
				return strcmp( $a, $b );
			}
		);

		$matches = array();
		foreach ( $files as $file ) {
			$headers = self::read_headers( $file, array( 'Plugin Name', 'Version' ) );
			if ( '' !== $headers['Plugin Name'] ) {
				$matches[] = array( 'type' => 'plugin', 'display_name' => $headers['Plugin Name'], 'version' => $headers['Version'] );
			}
		}

		if ( count( $matches ) > 1 ) {
			throw new RuntimeException( 'Multiple root PHP files contain Plugin Name headers; keep the header only in the main plugin file.' );
		}

		return $matches[0] ?? null;
	}

	/** @param string[] $names @return array<string,string> */
	private static function read_headers( string $file, array $names ): array {
		$contents = file_get_contents( $file, false, null, 0, 8192 );
		if ( false === $contents ) {
			throw new RuntimeException( 'Could not read header file: ' . $file );
		}

		$result = array_fill_keys( $names, '' );
		foreach ( $names as $name ) {
			if ( preg_match( '/^[ \t\/*#@]*' . preg_quote( $name, '/' ) . ':[ \t]*(.+?)\s*$/mi', $contents, $match ) ) {
				$result[ $name ] = trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $match[1] ) );
			}
		}

		return $result;
	}

	/** @param array{type:string,display_name:string,version:string}|null $package @return array{type:string,display_name:string,version:string} */
	private static function require_detected( ?array $package, string $message ): array {
		if ( null === $package ) {
			throw new RuntimeException( $message );
		}
		return $package;
	}
}
