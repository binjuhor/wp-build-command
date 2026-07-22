<?php

namespace WpBuild;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class PackageBuilder {
	/** @var string[] */
	private $excluded_directories = array(
		'.git', '.github', '.idea', '.vscode', '.claude', '.opencode', '.tmb',
		'.codex', '.agents', '.gemini', '.kiro', '.cursor', '.qodo',
		'.gitlab-ci-local', '.phpunit.cache', 'node_modules', 'tests', 'docs', 'plans',
	);

	/** @var string[] */
	private $excluded_files = array(
		'.DS_Store', '.gitkeep', '.gitignore', '.stylelintrc.json',
		'.lock', '.phpunit.result.cache', '.repomixignore', '.gitlab-ci-local', '.qodo',
		'CLAUDE.md', 'AGENTS.md', 'GEMINI.md', 'opencode.json',
	);

	public function build( string $source, string $name, string $output ): void {
		$temp_root = rtrim( sys_get_temp_dir(), DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR . 'wp-build-' . bin2hex( random_bytes( 8 ) );
		$stage     = $temp_root . DIRECTORY_SEPARATOR . $name;
		$temp_zip  = $temp_root . DIRECTORY_SEPARATOR . $name . '.zip';

		if ( ! mkdir( $stage, 0777, true ) ) {
			throw new RuntimeException( 'Could not create a temporary build directory.' );
		}

		try {
			$this->copy_source( $source, $stage, $output );
			$this->create_zip( $stage, $name, $temp_zip );

			if ( file_exists( $output ) && ! unlink( $output ) ) {
				throw new RuntimeException( 'Could not replace existing archive: ' . $output );
			}

			if ( ! rename( $temp_zip, $output ) ) {
				throw new RuntimeException( 'Could not move the completed archive to: ' . $output );
			}
		} finally {
			$this->remove_tree( $temp_root );
		}
	}

	private function copy_source( string $source, string $stage, string $output ): void {
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::SELF_FIRST
		);

		foreach ( $iterator as $item ) {
			$path     = $item->getPathname();
			$relative = ltrim( substr( $path, strlen( $source ) ), DIRECTORY_SEPARATOR );

			if ( $this->is_excluded( $relative ) || $item->isLink() || realpath( $path ) === realpath( $output ) ) {
				continue;
			}

			$target = $stage . DIRECTORY_SEPARATOR . $relative;
			if ( $item->isDir() ) {
				if ( ! is_dir( $target ) && ! mkdir( $target, 0777, true ) ) {
					throw new RuntimeException( 'Could not create staging directory: ' . $relative );
				}
			} elseif ( $item->isFile() ) {
				$parent = dirname( $target );
				if ( ! is_dir( $parent ) && ! mkdir( $parent, 0777, true ) ) {
					throw new RuntimeException( 'Could not create staging directory: ' . $relative );
				}
				if ( ! copy( $path, $target ) ) {
					throw new RuntimeException( 'Could not stage file: ' . $relative );
				}
			}
		}
	}

	private function is_excluded( string $relative ): bool {
		if ( 'global.json' === str_replace( '\\', '/', $relative ) ) {
			return true;
		}

		$parts = preg_split( '~[\\\\/]~', $relative ) ?: array();
		foreach ( $parts as $part ) {
			if ( in_array( $part, $this->excluded_directories, true ) ) {
				return true;
			}
		}

		$filename = basename( $relative );
		if ( in_array( $filename, $this->excluded_files, true ) ) {
			return true;
		}

		return 1 === preg_match( '/\.(?:scss|map|lock|log|bak)$/i', $filename );
	}

	private function create_zip( string $stage, string $name, string $temp_zip ): void {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $temp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			throw new RuntimeException( 'Could not create the ZIP archive.' );
		}

		$zip->addEmptyDir( $name );
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $stage, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::SELF_FIRST
		);

		foreach ( $iterator as $item ) {
			$relative = ltrim( substr( $item->getPathname(), strlen( $stage ) ), DIRECTORY_SEPARATOR );
			$zip_path = $name . '/' . str_replace( DIRECTORY_SEPARATOR, '/', $relative );
			if ( $item->isDir() ) {
				$zip->addEmptyDir( $zip_path );
			} elseif ( ! $zip->addFile( $item->getPathname(), $zip_path ) ) {
				$zip->close();
				throw new RuntimeException( 'Could not add file to ZIP: ' . $relative );
			}
		}

		if ( ! $zip->close() ) {
			throw new RuntimeException( 'Could not finalize the ZIP archive.' );
		}
	}

	private function remove_tree( string $path ): void {
		if ( ! is_dir( $path ) ) {
			return;
		}

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $iterator as $item ) {
			$item->isDir() && ! $item->isLink() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
		}
		rmdir( $path );
	}
}
