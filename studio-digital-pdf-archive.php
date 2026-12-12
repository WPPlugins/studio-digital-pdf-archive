<?php
/**
 * Plugin Name: Studio Digital PDF Archive
 * Description: Organize, search, filter and display PDF documents in a responsive archive. Includes a built-in PDF reader and manual cover images.
 * Version: 0.1.1
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Author: Studio Digital – Smart Solutions
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: studio-digital-pdf-archive
 * Domain Path: /languages
 */

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const VERSION = '0.1.1';
const FILE = __FILE__;
const DIR = __DIR__ . '/';
\define( 'STUDIO_DIGITAL_PDFARCHIVE_FREE_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
    static function ( string $class ): void {
        $prefix = __NAMESPACE__ . '\\';
        if ( ! str_starts_with( $class, $prefix ) ) {
            return;
        }
        $relative = substr( $class, strlen( $prefix ) );
        if ( ! preg_match( '/^[A-Za-z0-9_\\\\]+$/D', $relative ) ) {
            return;
        }
        $path = DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
        if ( is_readable( $path ) ) {
            require_once $path;
        }
    }
);

// Add standard WordPress.org details and the optional PRO link in Plugins metadata.
PluginDirectoryLinks::register_hooks();

register_activation_hook( FILE, static function (): void {
    if ( defined( 'PASS_FILE' ) ) {
        wp_die(
            esc_html__( 'Deactivate PDF Archive PRO before activating PDF Archive FREE. Your documents will remain intact.', 'studio-digital-pdf-archive' ),
            esc_html__( 'Conflicting plugins', 'studio-digital-pdf-archive' ),
            array( 'back_link' => true )
        );
    }
    Content::register_post_type();
    Content::register_taxonomy();
    flush_rewrite_rules();
} );

register_deactivation_hook( FILE, static function (): void {
    flush_rewrite_rules();
} );

add_action( 'plugins_loaded', static function (): void {
    if ( defined( 'PASS_FILE' ) ) {
        add_action( 'admin_notices', static function (): void {
            if ( ! current_user_can( 'activate_plugins' ) ) {
                return;
            }
            echo '<div class="notice notice-warning"><p>' . esc_html__( 'PDF Archive FREE is in standby because PDF Archive PRO is active. Deactivate PRO before using FREE. Your documents are preserved.', 'studio-digital-pdf-archive' ) . '</p></div>';
        } );
        return;
    }
    ( new Plugin() )->boot();
}, 30 );
