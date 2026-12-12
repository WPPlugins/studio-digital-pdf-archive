<?php
namespace StudioDigital\PDFArchiveFree\Content;
defined( 'ABSPATH' ) || exit;
final class CoverImage {
    public static function manual_cover_id( int $post_id ): int { return (int) get_post_thumbnail_id( $post_id ); }
    public static function image_html( int $post_id, string|array $size = 'medium_large', array $attr = array() ): string {
        if ( ! has_post_thumbnail( $post_id ) ) { return ''; }
        $html = get_the_post_thumbnail( $post_id, $size, $attr );
        return is_string( $html ) ? $html : '';
    }
    public static function image_url( int $post_id, string|array $size = 'full' ): string {
        if ( ! has_post_thumbnail( $post_id ) ) { return ''; }
        $url = get_the_post_thumbnail_url( $post_id, $size );
        return is_string( $url ) ? $url : '';
    }
}
