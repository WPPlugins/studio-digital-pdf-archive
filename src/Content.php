<?php

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Content {
    public const POST_TYPE = 'pass_issue';
    public const TAXONOMY = 'pass_category';
    public const NUMBER = '_pass_issue_number';
    public const DATE = '_pass_issue_date';
    public const KEYWORDS = '_pass_keywords';
    public const PDF = '_pass_pdf_attachment_id';
    public const YEAR = '_pass_issue_year';
    public const MONTH = '_pass_issue_month';
    public const DOWNLOAD = '_pass_download_enabled';

    public function register_hooks(): void {
        add_action( 'init', array( $this, 'register_meta' ), 20 );
    }

    public static function register_post_type(): void {
        register_post_type( self::POST_TYPE, array(
            'labels' => array(
                'name' => __( 'PDF Archive', 'studio-digital-pdf-archive' ),
                'singular_name' => __( 'PDF document', 'studio-digital-pdf-archive' ),
                'menu_name' => __( 'PDF Archive', 'studio-digital-pdf-archive' ),
                'name_admin_bar' => __( 'PDF document', 'studio-digital-pdf-archive' ),
                'add_new' => __( 'Add new', 'studio-digital-pdf-archive' ),
                'add_new_item' => __( 'Add new PDF document', 'studio-digital-pdf-archive' ),
                'new_item' => __( 'New PDF document', 'studio-digital-pdf-archive' ),
                'edit_item' => __( 'Edit PDF document', 'studio-digital-pdf-archive' ),
                'view_item' => __( 'View PDF document', 'studio-digital-pdf-archive' ),
                'all_items' => __( 'All PDF documents', 'studio-digital-pdf-archive' ),
                'search_items' => __( 'Search PDF documents', 'studio-digital-pdf-archive' ),
                'not_found' => __( 'No PDF documents found.', 'studio-digital-pdf-archive' ),
                'not_found_in_trash' => __( 'No PDF documents found in Trash.', 'studio-digital-pdf-archive' ),
                'featured_image' => __( 'Cover image', 'studio-digital-pdf-archive' ),
                'set_featured_image' => __( 'Set cover image', 'studio-digital-pdf-archive' ),
                'remove_featured_image' => __( 'Remove cover image', 'studio-digital-pdf-archive' ),
                'use_featured_image' => __( 'Use as cover image', 'studio-digital-pdf-archive' ),
            ),
            'public' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-media-document',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
            'has_archive' => 'pdf-arhiva',
            'rewrite' => array( 'slug' => 'pdf-arhiva', 'with_front' => false ),
            'publicly_queryable' => true,
            'exclude_from_search' => false,
            'menu_position' => 25,
            'map_meta_cap' => true,
        ) );
    }

    public static function register_taxonomy(): void {
        register_taxonomy( self::TAXONOMY, self::POST_TYPE, array(
            'labels' => array(
                'name' => __( 'Document Categories', 'studio-digital-pdf-archive' ),
                'singular_name' => __( 'Document Category', 'studio-digital-pdf-archive' ),
                'search_items' => __( 'Search document categories', 'studio-digital-pdf-archive' ),
                'all_items' => __( 'All document categories', 'studio-digital-pdf-archive' ),
                'parent_item' => __( 'Parent document category', 'studio-digital-pdf-archive' ),
                'parent_item_colon' => __( 'Parent document category:', 'studio-digital-pdf-archive' ),
                'edit_item' => __( 'Edit document category', 'studio-digital-pdf-archive' ),
                'update_item' => __( 'Update document category', 'studio-digital-pdf-archive' ),
                'add_new_item' => __( 'Add new document category', 'studio-digital-pdf-archive' ),
                'new_item_name' => __( 'New document category name', 'studio-digital-pdf-archive' ),
                'menu_name' => __( 'Document Categories', 'studio-digital-pdf-archive' ),
                'not_found' => __( 'No document categories found.', 'studio-digital-pdf-archive' ),
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'rewrite' => false,
            'query_var' => false,
            'show_admin_column' => false,
            'meta_box_cb' => false,
        ) );
    }

    public function register_meta(): void {
        foreach ( array( self::NUMBER, self::DATE, self::KEYWORDS, self::YEAR, self::MONTH ) as $key ) {
            register_post_meta( self::POST_TYPE, $key, array(
                'type' => 'string',
                'single' => true,
                'show_in_rest' => true,
                'sanitize_callback' => 'sanitize_text_field',
                'auth_callback' => array( self::class, 'can_edit_document_meta' ),
            ) );
        }
        register_post_meta( self::POST_TYPE, self::PDF, array(
            'type' => 'integer', 'single' => true, 'show_in_rest' => true,
            'sanitize_callback' => 'absint',
            'auth_callback' => array( self::class, 'can_edit_pdf_meta' ),
        ) );
        register_post_meta( self::POST_TYPE, self::DOWNLOAD, array(
            'type' => 'boolean', 'single' => true, 'show_in_rest' => true,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'auth_callback' => array( self::class, 'can_edit_document_meta' ),
        ) );
    }

    /**
     * Meta authorization must be scoped to the document, not just a global
     * edit_posts capability: authors cannot modify another author's PDF data.
     */
    public static function can_edit_document_meta( bool $allowed, string $meta_key, int $post_id ): bool {
        unset( $allowed, $meta_key );
        return $post_id > 0
            && self::POST_TYPE === get_post_type( $post_id )
            && current_user_can( 'edit_post', $post_id );
    }

    /** A PDF selection additionally requires the ability to upload files. */
    public static function can_edit_pdf_meta( bool $allowed, string $meta_key, int $post_id ): bool {
        return self::can_edit_document_meta( $allowed, $meta_key, $post_id )
            && current_user_can( 'upload_files' );
    }

    public static function pdf_url( int $post_id ): string {
        $attachment = absint( get_post_meta( $post_id, self::PDF, true ) );
        if ( $attachment <= 0 || 'attachment' !== get_post_type( $attachment ) || 'application/pdf' !== get_post_mime_type( $attachment ) ) {
            return '';
        }
        $url = wp_get_attachment_url( $attachment );
        return is_string( $url ) ? $url : '';
    }

    public static function download_allowed( int $post_id ): bool {
        if ( ! metadata_exists( 'post', $post_id, self::DOWNLOAD ) ) {
            return true;
        }
        return rest_sanitize_boolean( get_post_meta( $post_id, self::DOWNLOAD, true ) );
    }

    public static function validated_date( string $value ): string {
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ) {
            return '';
        }
        [$year, $month, $day] = array_map( 'intval', explode( '-', $value ) );
        return checkdate( $month, $day, $year ) ? $value : '';
    }

    public static function cover_html( int $post_id, string $size = 'medium_large' ): string {
        if ( has_post_thumbnail( $post_id ) ) {
            return (string) get_the_post_thumbnail( $post_id, $size, array( 'loading' => 'lazy', 'class' => 'sdpaf-cover-image' ) );
        }
        return '<span class="sdpaf-cover-placeholder" aria-hidden="true"><span>PDF</span></span>';
    }
}
