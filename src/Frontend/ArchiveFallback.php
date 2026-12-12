<?php
namespace StudioDigital\PDFArchiveFree\Frontend;

use StudioDigital\PDFArchiveFree\Content\IssuePostType;

\defined( 'ABSPATH' ) || exit;

final class ArchiveFallback {
    public function register_hooks(): void {
        add_filter( 'template_include', array( $this, 'use_plugin_archive_template' ), 98 );
    }

    public function use_plugin_archive_template( string $template ): string {
        if ( ! is_post_type_archive( IssuePostType::POST_TYPE ) ) {
            return $template;
        }

        // FREE does not have PRO archive-page settings. Always use the same
        // bundled archive template for the native CPT archive permalink.
        // The prefixed shortcode is canonical; the legacy alias preserves existing pages.
        $plugin_template = \StudioDigital\PDFArchiveFree\DIR . 'templates/archive-pass_issue.php';
        return is_readable( $plugin_template ) ? $plugin_template : $template;
    }
}
