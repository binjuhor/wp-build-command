<?php

if ( ! class_exists( 'WP_CLI' ) ) {
	return;
}

WP_CLI::add_command(
	'build',
	'WpBuild\\BuildCommand',
	array(
		'when'          => 'before_wp_load',
		'before_invoke' => static function () {
			if ( ! class_exists( 'ZipArchive' ) ) {
				WP_CLI::error( 'The PHP ZIP extension is required.' );
			}
		},
	)
);
