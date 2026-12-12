<?php
/**
 * Native links for the installed plugins list.
 *
 * @package StudioDigital\PDFArchiveFree
 */

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PluginDirectoryLinks {
    private const SLUG = 'studio-digital-pdf-archive';
    private const PRO_URL = 'https://products.dpstudio.co.rs/en/pdf-archive-professional-document-archive/';

    public static function register_hooks(): void {
        add_filter( 'plugin_row_meta', array( self::class, 'add_plugin_meta' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_modal_assets' ) );
    }

    /**
     * Add the WordPress.org details modal only if Core has not added it yet.
     *
     * @param string[] $meta        Existing plugin metadata links.
     * @param string   $plugin_file Plugin path relative to wp-content/plugins.
     * @return string[]
     */
    public static function add_plugin_meta( array $meta, string $plugin_file ): array {
        if ( plugin_basename( FILE ) !== $plugin_file ) {
            return $meta;
        }

        if ( current_user_can( 'install_plugins' ) && ! self::has_details_link( $meta ) ) {
            $url = add_query_arg(
                array(
                    'tab'       => 'plugin-information',
                    'plugin'    => self::SLUG,
                    'TB_iframe' => 'true',
                    'width'     => '600',
                    'height'    => '550',
                ),
                network_admin_url( 'plugin-install.php' )
            );

            $name = 'Studio Digital PDF Archive';
            $meta[] = sprintf(
                '<a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s" data-title="%3$s">%4$s</a>',
                esc_url( $url ),
                esc_attr( sprintf( /* translators: %s: plugin name. */ __( 'More information about %s', 'studio-digital-pdf-archive' ), $name ) ),
                esc_attr( $name ),
                esc_html__( 'View details', 'studio-digital-pdf-archive' )
            );
        }

        $meta[] = sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url( self::PRO_URL ),
            esc_html__( 'Explore PDF Archive PRO', 'studio-digital-pdf-archive' )
        );

        return $meta;
    }

    /** Ensure the standard WordPress details modal works on the Plugins page. */
    public static function enqueue_modal_assets( string $hook_suffix ): void {
        if ( 'plugins.php' === $hook_suffix && current_user_can( 'install_plugins' ) ) {
            add_thickbox();
        }
    }

    /**
     * @param string[] $meta Existing plugin metadata.
     */
    private static function has_details_link( array $meta ): bool {
        foreach ( $meta as $item ) {
            if ( str_contains( $item, 'open-plugin-details-modal' ) ) {
                return true;
            }
        }

        return false;
    }
}
