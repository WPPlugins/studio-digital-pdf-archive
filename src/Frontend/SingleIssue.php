<?php
namespace StudioDigital\PDFArchiveFree\Frontend;

use StudioDigital\PDFArchiveFree\Content\CoverImage;
use StudioDigital\PDFArchiveFree\Content\IssueCategory;
use StudioDigital\PDFArchiveFree\Content\IssueMeta;
use StudioDigital\PDFArchiveFree\Content\IssuePostType;
use StudioDigital\PDFArchiveFree\Settings\Settings;

\defined( 'ABSPATH' ) || exit;

final class SingleIssue {
    public function register_hooks(): void {
        add_filter( 'template_include', array( $this, 'use_plugin_template' ), 99 );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_head', array( $this, 'render_structured_data' ), 30 );
    }

    public function use_plugin_template( string $template ): string {
        if ( ! is_singular( IssuePostType::POST_TYPE ) ) {
            return $template;
        }

        $plugin_template = \StudioDigital\PDFArchiveFree\DIR . 'templates/single-pass_issue.php';
        return is_readable( $plugin_template ) ? $plugin_template : $template;
    }

    public function enqueue_assets(): void {
        if ( ! is_singular( IssuePostType::POST_TYPE ) ) {
            return;
        }

        wp_enqueue_style(
            'studio-digital-pdfarchive-free-frontend',
            \STUDIO_DIGITAL_PDFARCHIVE_FREE_URL . 'assets/css/frontend.css',
            array(),
            \StudioDigital\PDFArchiveFree\VERSION
        );

        wp_enqueue_script(
            'studio-digital-pdfarchive-free-single',
            \STUDIO_DIGITAL_PDFARCHIVE_FREE_URL . 'assets/js/single.js',
            array(),
            \StudioDigital\PDFArchiveFree\VERSION,
            true
        );

        $post_id = get_queried_object_id();
        if ( post_password_required( $post_id ) ) {
            return;
        }
        $pdf_id  = absint( get_post_meta( $post_id, IssueMeta::META_PDF_ID, true ) );

        if ( $pdf_id <= 0 || 'application/pdf' !== get_post_mime_type( $pdf_id ) ) {
            return;
        }

        wp_enqueue_script(
            'studio-digital-pdfarchive-free-viewer',
            \STUDIO_DIGITAL_PDFARCHIVE_FREE_URL . 'assets/js/viewer.js',
            array(),
            \StudioDigital\PDFArchiveFree\VERSION,
            true
        );
    }


    public function render_structured_data(): void {
        if ( ! is_singular( IssuePostType::POST_TYPE ) ) {
            return;
        }

        $post_id = get_queried_object_id();
        if ( $post_id <= 0 || post_password_required( $post_id ) ) {
            return;
        }

        $issue_number = trim( (string) get_post_meta( $post_id, IssueMeta::META_NUMBER, true ) );
        $issue_date   = trim( (string) get_post_meta( $post_id, IssueMeta::META_DATE, true ) );
        $keywords     = self::parse_keywords( (string) get_post_meta( $post_id, IssueMeta::META_KEYWORDS, true ) );
        $category_terms = wp_get_post_terms( $post_id, IssueCategory::TAXONOMY, array( 'orderby' => 'name', 'order' => 'ASC' ) );
        if ( is_wp_error( $category_terms ) ) {
            $category_terms = array();
        }
        $category_terms = IssueCategory::filter_frontend_terms( $category_terms );
        $category_names = array_map( static fn( \WP_Term $term ): string => $term->name, $category_terms );
        $pdf_id       = absint( get_post_meta( $post_id, IssueMeta::META_PDF_ID, true ) );
        $pdf_url      = $pdf_id > 0 && 'application/pdf' === get_post_mime_type( $pdf_id ) ? wp_get_attachment_url( $pdf_id ) : '';
        $permalink    = get_permalink( $post_id );

        if ( ! $permalink ) {
            return;
        }

        $schema = array(
            '@context' => 'https://schema.org',
            '@type'    => 'PublicationIssue',
            '@id'      => $permalink . '#publication',
            'name'     => get_the_title( $post_id ),
            'url'      => $permalink,
            'isPartOf' => array(
                '@type' => 'WebSite',
                'name'  => get_bloginfo( 'name' ),
                'url'   => home_url( '/' ),
            ),
        );

        if ( '' !== $issue_number ) {
            $schema['issueNumber'] = $issue_number;
        }

        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $issue_date ) ) {
            $schema['datePublished'] = $issue_date;
        }

        $schema_keywords = array_values( array_unique( array_merge( $keywords, array_map( 'strval', $category_names ) ) ) );
        if ( ! empty( $schema_keywords ) ) {
            $schema['keywords'] = $schema_keywords;
        }

        $description = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ), true ) );
        if ( '' !== $description ) {
            $schema['description'] = wp_trim_words( $description, 45, '…' );
        }

        $image = CoverImage::image_url( $post_id, 'full' );
        if ( $image ) {
            $schema['image'] = $image;
        }

        if ( $pdf_url ) {
            $schema['associatedMedia'] = array(
                '@type'          => 'MediaObject',
                'contentUrl'     => $pdf_url,
                'encodingFormat' => 'application/pdf',
            );
        }

        echo "\n<script type=\"application/ld+json\" class=\"pass-publication-schema\">";
        echo wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo "</script>\n";
    }

    public static function format_date( string $date ): string {
        $date_time = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
        if ( ! $date_time ) {
            return $date;
        }

        return wp_date( get_option( 'date_format' ), $date_time->getTimestamp(), wp_timezone() );
    }

    public static function parse_keywords( string $keywords ): array {
        $items = preg_split( '/[,;\n]+/', $keywords ) ?: array();
        $items = array_map( 'trim', $items );
        $items = array_filter( $items, static fn( string $item ): bool => '' !== $item );

        return array_values( array_unique( $items ) );
    }
}
