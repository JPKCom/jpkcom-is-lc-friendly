<?php
/*
Plugin Name: JPKCom Theme is LiveCanvas friendly
Plugin URI: https://github.com/JPKCom/jpkcom-is-lc-friendly
Description: Enables lc_theme_is_livecanvas_friendly().
Version: 1.0.13
Author: Jean Pierre Kolb <jpk@jpkc.com>
Author URI: https://www.jpkc.com
Contributors: JPKCom
Tags: LiveCanvas, Bootstrap, Theme
Requires Plugins: livecanvas
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.13
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Update URI: https://github.com/JPKCom/jpkcom-is-lc-friendly
*/

declare(strict_types=1);

if ( ! defined( constant_name: 'WPINC' ) ) {
  die;
}


/**
 * Plugin Constants
 *
 * @since 1.0.4
 */
if ( ! defined( 'JPKCOM_IS_LC_FRIENDLY_VERSION' ) ) {
    define( 'JPKCOM_IS_LC_FRIENDLY_VERSION', '1.0.13' );
}


/**
 * Initialize Plugin Updater
 *
 * Loads and initializes the GitHub-based plugin updater with SHA256 checksum verification.
 *
 * @since 1.0.4
 *
 * @return void
 */
add_action( 'init', static function (): void {
    $updater_file = plugin_dir_path( __FILE__ ) . 'includes/class-plugin-updater.php';

    if ( file_exists( $updater_file ) ) {
        require_once $updater_file;

        if ( class_exists( 'JPKComIsLcFriendlyGitUpdate\\JPKComGitPluginUpdater' ) ) {
            new \JPKComIsLcFriendlyGitUpdate\JPKComGitPluginUpdater(
                plugin_file: __FILE__,
                current_version: JPKCOM_IS_LC_FRIENDLY_VERSION,
                manifest_url: 'https://jpkcom.github.io/jpkcom-is-lc-friendly/plugin_jpkcom-is-lc-friendly.json'
            );
        }
    }
}, 5 );

/**
 * Define the two functions LiveCanvas looks for, unless the theme has them.
 *
 * Plugins load before the theme. Defining the functions right away made a theme
 * that defines them itself, without a guard of its own, fail with "Cannot
 * redeclare function" on every request. After `after_setup_theme` the theme's
 * functions.php has run, and at the last priority also its own callbacks on
 * that hook, so the theme's definitions win. LiveCanvas asks for the functions
 * later: in admin notices, and when it prepares its editor.
 *
 * @since 1.1.0
 *
 * @return void
 */
function jpkcom_is_lc_friendly_define_functions(): void {

  if ( ! function_exists( function: 'lc_theme_is_livecanvas_friendly' ) ) {

    /**
     * Signal to LiveCanvas that the active theme is LiveCanvas-friendly.
     *
     * LiveCanvas detects the mere existence of this function; it intentionally
     * has no body.
     *
     * @since 1.0.0
     *
     * @return void
     */
    function lc_theme_is_livecanvas_friendly(): void {

      // That's all ;-)

    }

  }

  if ( ! function_exists( function: 'lc_theme_bootstrap_version' ) ) {

    /**
     * Tell LiveCanvas which Bootstrap version the theme targets.
     *
     * @since 1.0.0
     *
     * @return float Bootstrap version (e.g. 5.3 for the latest Bootstrap 5).
     */
    function lc_theme_bootstrap_version(): float {

      return 5.3;

    }

  }

}

add_action( 'after_setup_theme', 'jpkcom_is_lc_friendly_define_functions', PHP_INT_MAX );
