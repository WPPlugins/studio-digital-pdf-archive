<?php
/**
 * PDF Archive FREE does not delete PDF documents, media attachments, featured images,
 * taxonomies, legacy metadata, rewrite data, or PRO settings on uninstall.
 *
 * Preserve user-created content to support controlled Free <-> PRO transitions.
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
