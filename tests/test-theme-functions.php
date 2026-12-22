<?php
/**
 * The plugin must not collide with a theme that defines the LiveCanvas functions.
 *
 * Runs without WordPress. A function can be declared only once per process, so
 * every theme shape runs in a PHP process of its own: this file calls itself
 * with the shape as argument. The child loads the plugin first and the theme
 * second, as WordPress does, and then fires after_setup_theme.
 *
 * Red against 1.0.13.
 *
 * @package JPKComIsLcFriendly
 */

declare(strict_types=1);

$shape = $argv[1] ?? '';

if ( $shape !== '' ) {

	define( 'WPINC', 'wp-includes' );

	$hooks = [];

	function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		global $hooks;
		$hooks[ $hook ][ $priority ][] = $callback;
	}

	function plugin_dir_path( string $file ): string {
		return dirname( $file ) . '/';
	}

	require dirname( __DIR__ ) . '/jpkcom-is-lc-friendly.php';

	// The theme's functions.php. eval() stands in for the include: a
	// declaration in this file would be hoisted and exist before the plugin.
	if ( $shape === 'unguarded' ) {
		eval( 'function lc_theme_is_livecanvas_friendly() {} function lc_theme_bootstrap_version() { return 4; }' );
	} elseif ( $shape === 'one' ) {
		eval( 'function lc_theme_bootstrap_version() { return 5; }' );
	} elseif ( $shape === 'on-hook' ) {
		add_action( 'after_setup_theme', static function (): void {
			eval( 'function lc_theme_is_livecanvas_friendly() {} function lc_theme_bootstrap_version() { return 4; }' );
		}, 20 );
	}

	$callbacks = $hooks['after_setup_theme'] ?? [];
	ksort( $callbacks );

	foreach ( $callbacks as $at_priority ) {
		foreach ( $at_priority as $callback ) {
			$callback();
		}
	}

	echo json_encode( [
		'marker'  => function_exists( 'lc_theme_is_livecanvas_friendly' ),
		'version' => function_exists( 'lc_theme_bootstrap_version' ) ? lc_theme_bootstrap_version() : null,
	] );

	exit( 0 );

}

$pass = 0;
$fail = 0;

$expected = [
	'none'      => [ 'a theme without the functions gets both', 5.3 ],
	'unguarded' => [ 'a theme that defines both keeps its own', 4 ],
	'one'       => [ 'a theme that defines one keeps it and gets the other', 5 ],
	'on-hook'   => [ 'a theme that defines them on after_setup_theme keeps its own', 4 ],
];

foreach ( $expected as $name => [ $label, $version ] ) {

	$output = [];
	$code   = 0;

	exec(
		escapeshellarg( PHP_BINARY ) . ' -d display_errors=1 ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( $name ) . ' 2>&1',
		$output,
		$code
	);

	$text   = implode( "\n", $output );
	$result = json_decode( $text, true );
	$ok     = $code === 0 && is_array( $result ) && $result['marker'] === true && $result['version'] == $version;

	if ( $ok ) {
		$pass++;
		echo "  PASS  {$label}\n";
	} else {
		$fail++;
		echo "  FAIL  {$label}\n        got:  exit {$code}, " . trim( $text ) . "\n";
	}

}

printf( "\n  %d passed, %d failed\n", $pass, $fail );

exit( $fail > 0 ? 1 : 0 );
