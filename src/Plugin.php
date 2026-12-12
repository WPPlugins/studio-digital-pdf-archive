<?php

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Plugin {
    public function boot(): void {
        add_action( 'init', array( Content::class, 'register_post_type' ) );
        add_action( 'init', array( Content::class, 'register_taxonomy' ) );
        ( new Content() )->register_hooks();
        ( new EditorWorkspace() )->register_hooks();
        ( new Admin() )->register_hooks();
        ( new Frontend\ArchiveShortcode() )->register_hooks();
        ( new Frontend\SingleIssue() )->register_hooks();
        ( new Frontend\ArchiveFallback() )->register_hooks();
    }
}
