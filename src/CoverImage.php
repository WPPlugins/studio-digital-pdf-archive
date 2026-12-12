<?php
declare(strict_types=1);
namespace StudioDigital\PDFArchiveFree;
defined( 'ABSPATH' ) || exit;

/** Resolve only the existing WordPress featured image, without modifying PRO data. */
final class CoverImage {
    public static function manual_cover_id( int $post_id ): int {
        if ( $post_id <= 0 ) { return 0; }
        $id = absint( get_post_meta( $post_id, '_thumbnail_id', true ) );
        if ( $id <= 0 ) { return 0; }
        $attachment = get_post( $id );
        return $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type ? $id : 0;
    }
}
