<?php

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree\Frontend;

use StudioDigital\PDFArchiveFree\Content\CoverImage;
use StudioDigital\PDFArchiveFree\Content\IssueCategory;
use StudioDigital\PDFArchiveFree\Content\IssueMeta;
use StudioDigital\PDFArchiveFree\Content\IssuePostType;
use StudioDigital\PDFArchiveFree\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Public PDF archive for the independent FREE edition.
 * Premium-only rendering, sorting, Saved Views, and month filters are absent.
 * Shared post types and metadata remain unchanged for non-destructive migration.
 */
final class ArchiveShortcode {
    private const SHORTCODE = 'studio_digital_pdfarchive';
    private const CACHE_KEY = 'studio_digital_pdfarchive_free_filter_options_v2';
    private const REST_NAMESPACE = 'studio-digital-pdf-archive/v1';
    private const REST_ROUTE = '/archive';

    private string $search_term = '';
    private bool $frontend_assets_enqueued = false;



    public function register_hooks(): void {
        add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action( 'save_post_' . IssuePostType::POST_TYPE, array( $this, 'invalidate_filter_cache' ) );
        add_action( 'trashed_post', array( $this, 'maybe_invalidate_filter_cache' ) );
        add_action( 'untrashed_post', array( $this, 'maybe_invalidate_filter_cache' ) );
        add_action( 'before_delete_post', array( $this, 'maybe_invalidate_filter_cache' ) );
        add_action( 'created_' . IssueCategory::TAXONOMY, array( $this, 'invalidate_filter_cache' ), 10, 0 );
        add_action( 'edited_' . IssueCategory::TAXONOMY, array( $this, 'invalidate_filter_cache' ), 10, 0 );
        add_action( 'delete_' . IssueCategory::TAXONOMY, array( $this, 'invalidate_filter_cache' ), 10, 0 );
        add_action( 'set_object_terms', array( $this, 'maybe_invalidate_category_assignment_cache' ), 10, 6 );
    }


    public function enqueue_frontend_assets(): void {
        if ( is_admin() && ! did_action( 'elementor/preview/enqueue_styles' ) && ! did_action( 'elementor/preview/enqueue_scripts' ) ) {
            return;
        }

        if ( is_singular() || is_post_type_archive( IssuePostType::POST_TYPE ) || did_action( 'elementor/preview/enqueue_styles' ) || did_action( 'elementor/preview/enqueue_scripts' ) ) {
            if ( $this->frontend_assets_enqueued ) {
                return;
            }
            $this->frontend_assets_enqueued = true;
            wp_enqueue_style(
                'studio-digital-pdfarchive-free-frontend',
                \STUDIO_DIGITAL_PDFARCHIVE_FREE_URL . 'assets/css/frontend.css',
                array(),
                \StudioDigital\PDFArchiveFree\VERSION
            );

            wp_enqueue_script(
                'studio-digital-pdfarchive-free-archive',
                \STUDIO_DIGITAL_PDFARCHIVE_FREE_URL . 'assets/js/archive.js',
                array(),
                \StudioDigital\PDFArchiveFree\VERSION,
                true
            );

            wp_localize_script(
                'studio-digital-pdfarchive-free-archive',
                'StudioDigitalPdfArchiveFree',
                array(
                    'restUrl' => esc_url_raw( rest_url( self::REST_NAMESPACE . self::REST_ROUTE ) ),
                )
            );
        }
    }


    public function register_rest_routes(): void {
        register_rest_route(
            self::REST_NAMESPACE,
            self::REST_ROUTE,
            array(
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => array( $this, 'render_rest_archive' ),
                'permission_callback' => '__return_true',
            )
        );
    }


    /** REST endpoint returns public, already-published document results only. */
    public function render_rest_archive( \WP_REST_Request $request ): \WP_REST_Response {
        $title_param = $request->get_param( 'title' );
        $title = null === $title_param
            ? __( 'PDF Archive', 'studio-digital-pdf-archive' )
            : sanitize_text_field( self::scalar_value( $title_param ) );
        $filters = $this->normalize_filters(
            array(
                'search'   => $request->get_param( 'pass_q' ),
                'year'     => $request->get_param( 'pass_year' ),
                'category' => $request->get_param( 'pass_category' ),
                'page'     => $request->get_param( 'pass_page' ),
            )
        );

        return new \WP_REST_Response(
            array(
                'html' => $this->render_archive(
                    array( 'title' => $title ),
                    $filters,
                    absint( $request->get_param( 'context_id' ) )
                ),
            ),
            200
        );
    }

    public function render( array|string $atts = array() ): string {
        $atts = shortcode_atts(
            array( 'title' => __( 'PDF Archive', 'studio-digital-pdf-archive' ) ),
            is_array( $atts ) ? $atts : array(),
            self::SHORTCODE
        );

        return $this->render_archive(
            $atts,
            $this->read_filters(),
            is_singular() ? get_queried_object_id() : 0
        );
    }

    private function render_archive( array $atts, array $filters, int $context_id = 0 ): string {
        $per_page = Settings::archive_per_page();
        $options = $this->get_filter_options();
        if ( '' !== $filters['category'] && ! isset( $options['category_slugs'][ $filters['category'] ] ) ) {
            $filters['category'] = '';
        }
        if ( '' !== $filters['year'] && ! in_array( $filters['year'], $options['years'], true ) ) {
            $filters['year'] = '';
        }

        $query = $this->query_issues( $filters, $per_page );
        $action = $this->get_form_action_url( $context_id );
        $classes = sprintf(
            'pass-archive pass-archive--layout-cards pass-archive--desktop-%d pass-archive--mobile-%d pass-archive--mobile-layout-%s',
            Settings::desktop_columns(),
            Settings::mobile_columns(),
            Settings::mobile_single_layout()
        );

        ob_start();
        ?>
        <section
            class="<?php echo esc_attr( $classes ); ?>"
            aria-label="<?php echo esc_attr__( 'PDF archive', 'studio-digital-pdf-archive' ); ?>"
            aria-busy="false"
            data-pass-title="<?php echo esc_attr( (string) $atts['title'] ); ?>"
            data-pass-per-page="<?php echo esc_attr( (string) $per_page ); ?>"
            data-pass-context-id="<?php echo esc_attr( (string) $context_id ); ?>"
        >
            <div class="pass-archive__header">
                <?php if ( '' !== trim( (string) $atts['title'] ) ) : ?>
                    <h2 class="pass-archive__title"><?php echo esc_html( (string) $atts['title'] ); ?></h2>
                <?php endif; ?>
                <p class="pass-archive__intro"><?php echo esc_html( $this->get_archive_search_intro( $options ) ); ?></p>
            </div>
            <?php echo $this->render_filter_form( $filters, $options, $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php echo $this->render_active_filters( $filters, $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <div class="pass-archive__summary" aria-live="polite" tabindex="-1">
                <?php
                printf(
                    /* translators: %s: Number of matching PDF publications. */
                    esc_html( _n( '%s publication found', '%s publications found', (int) $query->found_posts, 'studio-digital-pdf-archive' ) ),
                    esc_html( number_format_i18n( (int) $query->found_posts ) )
                );
                ?>
            </div>
            <?php if ( $query->have_posts() ) : ?>
                <div class="pass-archive__grid">
                    <?php
                    while ( $query->have_posts() ) :
                        $query->the_post();
                        echo $this->render_issue_card( get_post(), $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    endwhile;
                    ?>
                </div>
                <?php echo $this->render_pagination( $query, $filters, $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php else : ?>
                <?php echo $this->render_empty_state( $filters, $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
        </section>
        <?php
        wp_reset_postdata();

        return (string) ob_get_clean();
    }



    public function filter_search_sql( string $search, \WP_Query $query ): string {
        if ( '' === $this->search_term || IssuePostType::POST_TYPE !== $query->get( 'post_type' ) ) {
            return $search;
        }

        global $wpdb;

        $like = '%' . $wpdb->esc_like( $this->search_term ) . '%';
        // All search values are bound using wpdb placeholders.
        return $wpdb->prepare(
            " AND (
                {$wpdb->posts}.post_title LIKE %s
                OR {$wpdb->posts}.post_content LIKE %s
                OR EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} pass_search_meta
                    WHERE pass_search_meta.post_id = {$wpdb->posts}.ID
                    AND pass_search_meta.meta_key IN (%s, %s)
                    AND pass_search_meta.meta_value LIKE %s
                )
                OR EXISTS (
                    SELECT 1
                    FROM {$wpdb->term_relationships} pass_search_rel
                    INNER JOIN {$wpdb->term_taxonomy} pass_search_tax
                        ON pass_search_tax.term_taxonomy_id = pass_search_rel.term_taxonomy_id
                    INNER JOIN {$wpdb->terms} pass_search_term
                        ON pass_search_term.term_id = pass_search_tax.term_id
                    WHERE pass_search_rel.object_id = {$wpdb->posts}.ID
                    AND pass_search_tax.taxonomy = %s
                    AND ( pass_search_term.name LIKE %s OR pass_search_term.slug LIKE %s )
                )
            ) ",
            $like,
            $like,
            IssueMeta::META_NUMBER,
            IssueMeta::META_KEYWORDS,
            $like,
            IssueCategory::TAXONOMY,
            $like,
            $like
        );
    }


    public function invalidate_filter_cache(): void {
        delete_transient( self::CACHE_KEY );
    }


    public function maybe_invalidate_filter_cache( int $post_id ): void {
        if ( IssuePostType::POST_TYPE === get_post_type( $post_id ) ) {
            $this->invalidate_filter_cache();
        }
    }


    public function maybe_invalidate_category_assignment_cache( int $object_id, array $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids ): void {
        unset( $terms, $tt_ids, $append, $old_tt_ids );

        if ( IssueCategory::TAXONOMY === $taxonomy && IssuePostType::POST_TYPE === get_post_type( $object_id ) ) {
            $this->invalidate_filter_cache();
        }
    }


    /** Archive filters are public read-only GET requests; no nonce is appropriate. */
    private function read_filters(): array {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- No state change occurs.
        $values = array(
            'search' => isset( $_GET['pass_q'] ) ? wp_unslash( $_GET['pass_q'] ) : '',
            'year' => isset( $_GET['pass_year'] ) ? wp_unslash( $_GET['pass_year'] ) : '',
            'category' => isset( $_GET['pass_category'] ) ? wp_unslash( $_GET['pass_category'] ) : '',
            'page' => isset( $_GET['pass_page'] ) ? wp_unslash( $_GET['pass_page'] ) : 1,
        );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return $this->normalize_filters( $values );
    }

    private static function scalar_value( mixed $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }

    /** @return array{search:string,year:string,category:string,page:int} */
    private function normalize_filters( array $values ): array {
        $search = sanitize_text_field( self::scalar_value( $values['search'] ?? '' ) );
        $year = sanitize_text_field( self::scalar_value( $values['year'] ?? '' ) );
        $category = sanitize_title( self::scalar_value( $values['category'] ?? '' ) );
        $page = max( 1, absint( self::scalar_value( $values['page'] ?? 1 ) ) );

        if ( ! preg_match( '/^\d{4}$/D', $year ) ) {
            $year = '';
        }

        return compact( 'search', 'year', 'category', 'page' );
    }



    /** Search published PDFs using only the Free search, year, and category criteria. */
    private function query_issues( array $filters, int $per_page ): \WP_Query {
        $args = array(
            'post_type' => IssuePostType::POST_TYPE,
            'post_status' => 'publish',
            // Public REST and frontend archives never list password-protected posts.
            'has_password' => false,
            'posts_per_page' => $per_page,
            'paged' => $filters['page'],
            'ignore_sticky_posts' => true,
            'no_found_rows' => false,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        );

        // FREE has optional publication dates; no locked date-mode settings are shipped.
        if ( '' !== $filters['year'] ) {
            $args['meta_key'] = IssueMeta::META_DATE;
            $args['meta_query'] = array(
                array( 'key' => IssueMeta::META_YEAR, 'value' => $filters['year'], 'compare' => '=' ),
            );
            $args['orderby'] = array( 'meta_value' => 'DESC', 'date' => 'DESC' );
        } else {
            $args['meta_query'] = array(
                'relation' => 'OR',
                'pass_document_date' => array(
                    'key' => IssueMeta::META_DATE,
                    'compare' => 'EXISTS',
                    'type' => 'DATE',
                ),
                'pass_document_no_date' => array(
                    'key' => IssueMeta::META_DATE,
                    'compare' => 'NOT EXISTS',
                ),
            );
            $args['orderby'] = array( 'pass_document_date' => 'DESC', 'date' => 'DESC' );
        }

        if ( '' !== $filters['category'] ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => IssueCategory::TAXONOMY,
                    'field' => 'slug',
                    'terms' => array( $filters['category'] ),
                    'include_children' => true,
                ),
            );
        }

        $this->search_term = $filters['search'];
        if ( '' !== $this->search_term ) {
            add_filter( 'posts_search', array( $this, 'filter_search_sql' ), 10, 2 );
        }
        try {
            return new \WP_Query( $args );
        } finally {
            if ( '' !== $this->search_term ) {
                remove_filter( 'posts_search', array( $this, 'filter_search_sql' ), 10 );
            }
            $this->search_term = '';
        }
    }



    private function get_archive_search_intro( array $options ): string {
        if ( ! empty( $options['show_category_filter'] ) && ! empty( $options['show_year_filter'] ) ) {
            return __( 'Search documents by title, document number, keywords, category or year.', 'studio-digital-pdf-archive' );
        }
        if ( ! empty( $options['show_category_filter'] ) ) {
            return __( 'Search documents by title, document number, keywords or category.', 'studio-digital-pdf-archive' );
        }
        if ( ! empty( $options['show_year_filter'] ) ) {
            return __( 'Search documents by title, document number, keywords or year.', 'studio-digital-pdf-archive' );
        }
        return __( 'Search documents by title, document number or keywords.', 'studio-digital-pdf-archive' );
    }

    private function get_filter_options(): array {
        $options = $this->get_global_filter_options();
        $options['show_year_filter'] = ! empty( $options['years'] );
        $options['show_category_filter'] = ! empty( $options['categories'] );
        return $options;
    }



    private function get_global_filter_options(): array {
        $cached = get_transient( self::CACHE_KEY );
        if ( is_array( $cached ) && isset( $cached['years'], $cached['categories'], $cached['category_slugs'], $cached['date_filters_enabled'] ) ) {
            return $cached;
        }

        $issue_ids = get_posts(
            array(
                'post_type'              => IssuePostType::POST_TYPE,
                'post_status'            => 'publish',
                'has_password'           => false,
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'orderby'                => 'none',
                'no_found_rows'          => true,
                'update_post_meta_cache' => true,
                'update_post_term_cache' => true,
            )
        );

        $options = $this->build_filter_options_from_issue_ids( array_map( 'intval', $issue_ids ) );
        set_transient( self::CACHE_KEY, $options, 12 * HOUR_IN_SECONDS );
        return $options;
    }

    /** @return array<int,int> */


    private function build_filter_options_from_issue_ids( array $issue_ids ): array {
        $issue_ids = array_values( array_unique( array_filter( array_map( 'absint', $issue_ids ) ) ) );
        $years = array();
        foreach ( $issue_ids as $issue_id ) {
            $year = (string) get_post_meta( $issue_id, IssueMeta::META_YEAR, true );
            if ( preg_match( '/^\d{4}$/', $year ) ) {
                $years[ $year ] = $year;
            }
        }
        rsort( $years, SORT_STRING );

        $categories = array();
        $category_slugs = array();
        if ( ! empty( $issue_ids ) ) {
            $assigned_terms = wp_get_object_terms(
                $issue_ids,
                IssueCategory::TAXONOMY,
                array( 'orderby' => 'name', 'order' => 'ASC' )
            );
            if ( is_wp_error( $assigned_terms ) ) {
                $assigned_terms = array();
            }
            $assigned_terms = IssueCategory::filter_frontend_terms( $assigned_terms );

            $term_ids = array();
            foreach ( $assigned_terms as $term ) {
                if ( ! $term instanceof \WP_Term ) {
                    continue;
                }
                $term_ids[ (int) $term->term_id ] = (int) $term->term_id;
                foreach ( get_ancestors( $term->term_id, IssueCategory::TAXONOMY, 'taxonomy' ) as $ancestor_id ) {
                    $term_ids[ (int) $ancestor_id ] = (int) $ancestor_id;
                }
            }

            if ( ! empty( $term_ids ) ) {
                $category_terms = get_terms(
                    array(
                        'taxonomy'   => IssueCategory::TAXONOMY,
                        'hide_empty' => false,
                        'include'    => array_values( $term_ids ),
                        'orderby'    => 'name',
                        'order'      => 'ASC',
                    )
                );
                if ( is_wp_error( $category_terms ) ) {
                    $category_terms = array();
                }
                $category_terms = IssueCategory::filter_frontend_terms( $category_terms );
                foreach ( $category_terms as $term ) {
                    if ( ! $term instanceof \WP_Term ) {
                        continue;
                    }
                    $categories[] = $term;
                    $category_slugs[ $term->slug ] = $term->name;
                }
            }
        }

        return array(
            'years'                => array_values( $years ),
            'categories'           => $categories,
            'category_slugs'       => $category_slugs,
            'date_filters_enabled' => ! empty( $years ),
        );
    }


    /**
     * GET forms replace the query component of their action URL. Preserve the
     * archive page context on installations using plain WordPress permalinks
     * (e.g. ?page_id=776), even if JavaScript/REST is unavailable.
     *
     * Only scalar, non-filter query variables from the trusted permalink URL
     * are emitted; user-entered filter fields are rendered separately.
     */
    private function render_action_query_fields( string $action ): string {
        $query_string = wp_parse_url( $action, PHP_URL_QUERY );
        if ( ! is_string( $query_string ) || '' === $query_string ) {
            return '';
        }

        $action_args = array();
        wp_parse_str( $query_string, $action_args );
        $filter_keys = array( 'pass_q', 'pass_year', 'pass_category', 'pass_page' );
        $fields = '';

        foreach ( $action_args as $key => $value ) {
            if ( ! is_string( $key ) || ! is_scalar( $value ) || in_array( $key, $filter_keys, true ) ) {
                continue;
            }

            $fields .= sprintf(
                '<input type="hidden" name="%s" value="%s">',
                esc_attr( $key ),
                esc_attr( (string) $value )
            );
        }

        return $fields;
    }


    private function render_filter_form( array $filters, array $options, string $action ): string {
        $show_category_filter = ! empty( $options['show_category_filter'] );
        $show_year_filter     = ! empty( $options['show_year_filter'] );
        $show_date_filters    = $show_year_filter;
        $filter_field_count    = (int) $show_category_filter + (int) $show_year_filter;

        ob_start();
        ?>
        <form class="pass-archive-search" method="get" action="<?php echo esc_url( $action ); ?>">
            <?php echo $this->render_action_query_fields( $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper. ?>
            <div class="pass-archive-search__main">
                <label class="screen-reader-text" for="pass-archive-query"><?php esc_html_e( 'Search PDF archive', 'studio-digital-pdf-archive' ); ?></label>
                <span class="pass-archive-search__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false"><path d="m21 20-5.2-5.2a7 7 0 1 0-1 1L20 21l1-1ZM5 10.5a5.5 5.5 0 1 1 11 0 5.5 5.5 0 0 1-11 0Z"/></svg>
                </span>
                <input type="search" id="pass-archive-query" name="pass_q" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php echo esc_attr( $show_category_filter ? __( 'Search by title, document number, keyword or category…', 'studio-digital-pdf-archive' ) : __( 'Search by title, document number or keyword…', 'studio-digital-pdf-archive' ) ); ?>">
            </div>

            <div class="pass-archive-search__filters pass-archive-search__filters--fields-<?php echo esc_attr( (string) $filter_field_count ); ?><?php echo $show_category_filter ? ' pass-archive-search__filters--has-category' : ''; ?><?php echo $show_date_filters ? ' pass-archive-search__filters--has-date' : ' pass-archive-search__filters--no-date'; ?>">
                <?php if ( $show_category_filter ) : ?>
                    <div class="pass-archive-search__field">
                        <label for="pass-archive-category"><?php esc_html_e( 'Category', 'studio-digital-pdf-archive' ); ?></label>
                        <select id="pass-archive-category" name="pass_category">
                            <option value=""><?php esc_html_e( 'All categories', 'studio-digital-pdf-archive' ); ?></option>
                            <?php foreach ( $this->flatten_category_terms( $options['categories'] ) as $category_row ) : ?>
                                <?php $category_term = $category_row['term']; ?>
                                <option value="<?php echo esc_attr( $category_term->slug ); ?>" <?php selected( $filters['category'], $category_term->slug ); ?>><?php echo esc_html( str_repeat( '— ', (int) $category_row['depth'] ) . $category_term->name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ( $show_year_filter ) : ?>
                    <div class="pass-archive-search__field">
                        <label for="pass-archive-year"><?php esc_html_e( 'Year', 'studio-digital-pdf-archive' ); ?></label>
                        <select id="pass-archive-year" name="pass_year">
                            <option value=""><?php esc_html_e( 'All years', 'studio-digital-pdf-archive' ); ?></option>
                            <?php foreach ( $options['years'] as $year ) : ?>
                                <option value="<?php echo esc_attr( $year ); ?>" <?php selected( $filters['year'], $year ); ?>><?php echo esc_html( $year ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>


                <button class="pass-button pass-button--primary" type="submit"><?php esc_html_e( 'Search', 'studio-digital-pdf-archive' ); ?></button>

                <?php if ( '' !== $filters['search'] || '' !== $filters['year'] || '' !== $filters['category'] ) : ?>
                    <a class="pass-button pass-button--ghost" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear', 'studio-digital-pdf-archive' ); ?></a>
                <?php endif; ?>
            </div>
        </form>
        <?php

        return (string) ob_get_clean();
    }


    private function render_issue_card( ?\WP_Post $post, string $filter_action = '' ): string {
        if ( ! $post || '' !== $post->post_password ) {
            return '';
        }

        $issue_number = (string) get_post_meta( $post->ID, IssueMeta::META_NUMBER, true );
        $issue_date   = (string) get_post_meta( $post->ID, IssueMeta::META_DATE, true );
        $pdf_id       = absint( get_post_meta( $post->ID, IssueMeta::META_PDF_ID, true ) );
        $pdf_url      = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
        $cover_class  = 'pass-issue-card__cover-image';
        if ( CoverImage::manual_cover_id( $post->ID ) > 0 ) {
            $cover_class .= ' pass-issue-card__cover-image--manual';
        }
        $cover        = CoverImage::image_html( $post->ID, 'medium_large', array( 'class' => $cover_class, 'loading' => 'lazy' ) );
        $download_enabled = IssueMeta::download_enabled( $post->ID );
        $category_terms = wp_get_post_terms(
            $post->ID,
            IssueCategory::TAXONOMY,
            array( 'orderby' => 'name', 'order' => 'ASC' )
        );
        if ( is_wp_error( $category_terms ) ) {
            $category_terms = array();
        }
        $category_terms = IssueCategory::filter_frontend_terms( $category_terms );
        $archive_url = '' !== $filter_action ? $filter_action : Settings::archive_url();
        $single_url  = get_permalink( $post->ID );

        ob_start();
        ?>
        <article class="pass-issue-card">

                <a class="pass-issue-card__cover" href="<?php echo esc_url( $single_url ); ?>" aria-label="<?php
                    /* translators: %s: Title of the PDF document. */
                    echo esc_attr( sprintf( __( 'Open %s', 'studio-digital-pdf-archive' ), get_the_title( $post ) ) );
                ?>">
                    <?php if ( $cover ) : ?>
                        <?php echo wp_kses_post( $cover ); ?>
                    <?php else : ?>
                        <span class="pass-issue-card__cover-placeholder" aria-hidden="true">
                            <svg viewBox="0 0 64 80" focusable="false"><path d="M12 2h27l13 13v63H12V2Zm29 5v11h11M20 31h24M20 41h24M20 51h18M20 61h14"/></svg>
                            <span>PDF</span>
                        </span>
                    <?php endif; ?>
                </a>

            <div class="pass-issue-card__body">
                <div class="pass-issue-card__meta">
                    <?php if ( '' !== $issue_date ) : ?>
                        <span><?php echo esc_html( $this->format_date( $issue_date ) ); ?></span>
                    <?php endif; ?>
                    <?php if ( '' !== $issue_number ) : ?>
                        <span><?php
                            /* translators: %s: Issue or publication number. */
                            echo esc_html( sprintf( __( 'Issue %s', 'studio-digital-pdf-archive' ), $issue_number ) );
                        ?></span>
                    <?php endif; ?>
                </div>

                <h3 class="pass-issue-card__title"><a href="<?php echo esc_url( $single_url ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>

                <?php if ( has_excerpt( $post ) || '' !== trim( wp_strip_all_tags( $post->post_content ) ) ) : ?>
                    <p class="pass-issue-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $post ), 24, '…' ) ); ?></p>
                <?php endif; ?>

                <?php if ( ! empty( $category_terms ) ) : ?>
                    <div class="pass-issue-card__categories" aria-label="<?php echo esc_attr__( 'Categories', 'studio-digital-pdf-archive' ); ?>">
                        <?php foreach ( array_slice( $category_terms, 0, 3 ) as $category_term ) : ?>
                            <?php if ( $category_term instanceof \WP_Term ) : ?>
                                <a href="<?php echo esc_url( add_query_arg( 'pass_category', $category_term->slug, $archive_url ) ); ?>"><?php echo esc_html( $category_term->name ); ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>


                <div class="pass-issue-card__actions">
                    <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $single_url ); ?>" rel="bookmark"><?php esc_html_e( 'Details', 'studio-digital-pdf-archive' ); ?></a>
                    <?php if ( $pdf_url && $download_enabled ) : ?>
                        <a class="pass-issue-card__download" href="<?php echo esc_url( $pdf_url ); ?>" download><?php esc_html_e( 'Download', 'studio-digital-pdf-archive' ); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php

        return (string) ob_get_clean();
    }


    private function render_pagination( \WP_Query $query, array $filters, string $action ): string {
        if ( $query->max_num_pages <= 1 ) {
            return '';
        }

        $base_url = $action;
        $args     = array_filter(
            array(
                'pass_q'     => $filters['search'],
                'pass_year'  => $filters['year'],
                'pass_category' => $filters['category'],
            ),
            static fn( string $value ): bool => '' !== $value
        );

        if ( ! empty( $args ) ) {
            $base_url = add_query_arg( $args, $base_url );
        }

        $placeholder = 999999999;
        $base        = str_replace(
            (string) $placeholder,
            '%#%',
            esc_url_raw( add_query_arg( 'pass_page', $placeholder, $base_url ) )
        );

        $links = paginate_links(
            array(
                'base'      => $base,
                'format'    => '',
                'current'   => max( 1, (int) $filters['page'] ),
                'total'     => (int) $query->max_num_pages,
                'type'      => 'list',
                'mid_size'  => 1,
                'end_size'  => 1,
                'prev_text' => '&larr; ' . esc_html__( 'Previous', 'studio-digital-pdf-archive' ),
                'next_text' => esc_html__( 'Next', 'studio-digital-pdf-archive' ) . ' &rarr;',
            )
        );

        if ( ! $links ) {
            return '';
        }

        return '<nav class="pass-pagination" aria-label="' . esc_attr__( 'Archive pagination', 'studio-digital-pdf-archive' ) . '">' . $links . '</nav>';
    }


    private function render_active_filters( array $filters, string $action ): string {
        if ( '' === $filters['search'] && '' === $filters['year'] && '' === $filters['category'] ) {
            return '';
        }

        $items = array();

        if ( '' !== $filters['search'] ) {
            $items[] = array(
                /* translators: %s: Active search term. */
                'label' => sprintf( __( 'Search: “%s”', 'studio-digital-pdf-archive' ), $filters['search'] ),
                'url'   => $this->build_filter_url( $action, $filters, array( 'search' ) ),
            );
        }

        if ( '' !== $filters['year'] ) {
            $items[] = array(
                /* translators: %s: Selected publication year. */
                'label' => sprintf( __( 'Year: %s', 'studio-digital-pdf-archive' ), $filters['year'] ),
                'url'   => $this->build_filter_url( $action, $filters, array( 'year' ) ),
            );
        }


        if ( '' !== $filters['category'] ) {
            $term = get_term_by( 'slug', $filters['category'], IssueCategory::TAXONOMY );
            $category_name = $term instanceof \WP_Term ? $term->name : $filters['category'];
            $items[] = array(
                /* translators: %s: Selected PDF category name. */
                'label' => sprintf( __( 'Category: %s', 'studio-digital-pdf-archive' ), $category_name ),
                'url'   => $this->build_filter_url( $action, $filters, array( 'category' ) ),
            );
        }

        ob_start();
        ?>
        <div class="pass-active-filters" aria-label="<?php echo esc_attr__( 'Active filters', 'studio-digital-pdf-archive' ); ?>">
            <span class="pass-active-filters__label"><?php esc_html_e( 'Active filters:', 'studio-digital-pdf-archive' ); ?></span>
            <div class="pass-active-filters__items">
                <?php foreach ( $items as $item ) : ?>
                    <a class="pass-filter-chip" href="<?php echo esc_url( $item['url'] ); ?>">
                        <span><?php echo esc_html( $item['label'] ); ?></span>
                        <span class="pass-filter-chip__remove" aria-hidden="true">×</span>
                        <span class="screen-reader-text"><?php esc_html_e( 'Remove filter', 'studio-digital-pdf-archive' ); ?></span>
                    </a>
                <?php endforeach; ?>
                <a class="pass-active-filters__clear" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear all', 'studio-digital-pdf-archive' ); ?></a>
            </div>
        </div>
        <?php

        return (string) ob_get_clean();
    }


    private function render_empty_state( array $filters, string $action ): string {
        $has_search  = '' !== $filters['search'];
        $has_year    = '' !== $filters['year'];
        $has_category = '' !== $filters['category'];
        $has_filters  = $has_search || $has_year || $has_category;

        ob_start();
        ?>
        <div class="pass-empty-state">
            <span class="pass-empty-state__icon" aria-hidden="true">
                <svg viewBox="0 0 64 64" focusable="false"><path d="M14 4h27l11 11v45H14V4Zm28 3v11h11M22 29h22M22 39h18M22 49h13"/></svg>
            </span>
            <h3><?php esc_html_e( 'No publications match your search', 'studio-digital-pdf-archive' ); ?></h3>
            <?php if ( $has_search && ( $has_year || $has_category ) ) : ?>
                <p><?php esc_html_e( 'Your keyword and filters are being applied together. Try removing one filter while keeping the keyword.', 'studio-digital-pdf-archive' ); ?></p>
                <div class="pass-empty-state__actions">
                    <?php if ( $has_year ) : ?>
                        <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $this->build_filter_url( $action, $filters, array( 'year' ) ) ); ?>">
                            <?php esc_html_e( 'Search all years', 'studio-digital-pdf-archive' ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $has_category ) : ?>
                        <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $this->build_filter_url( $action, $filters, array( 'category' ) ) ); ?>">
                            <?php esc_html_e( 'Search all categories', 'studio-digital-pdf-archive' ); ?>
                        </a>
                    <?php endif; ?>
                    <a class="pass-button pass-button--ghost" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear all filters', 'studio-digital-pdf-archive' ); ?></a>
                </div>
            <?php else : ?>
                <p><?php esc_html_e( 'Try another keyword or remove one of the filters.', 'studio-digital-pdf-archive' ); ?></p>
                <?php if ( $has_filters ) : ?>
                    <div class="pass-empty-state__actions">
                        <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear all filters', 'studio-digital-pdf-archive' ); ?></a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }


    private function build_filter_url( string $action, array $filters, array $remove ): string {
        $values = array(
            'search' => $filters['search'],
            'year' => $filters['year'],
            'category' => $filters['category'],
        );
        foreach ( $remove as $key ) {
            if ( array_key_exists( $key, $values ) ) {
                $values[ $key ] = '';
            }
        }
        $args = array_filter(
            array(
                'pass_q' => $values['search'],
                'pass_year' => $values['year'],
                'pass_category' => $values['category'],
            ),
            static fn( string $value ): bool => '' !== $value
        );
        return empty( $args ) ? $action : add_query_arg( $args, $action );
    }



    private function get_form_action_url( int $context_id = 0 ): string {
        if ( $context_id > 0 && 'publish' === get_post_status( $context_id ) ) {
            $url = get_permalink( $context_id );
            if ( $url ) {
                return $url;
            }
        }

        if ( is_singular() ) {
            $url = get_permalink( get_queried_object_id() );
            if ( $url ) {
                return $url;
            }
        }

        return Settings::archive_url();
    }


    private function flatten_category_terms( array $terms ): array {
        $children  = array();
        $valid_ids = array();
        foreach ( $terms as $term ) {
            if ( $term instanceof \WP_Term ) {
                $valid_ids[ (int) $term->term_id ] = true;
            }
        }

        foreach ( $terms as $term ) {
            if ( ! $term instanceof \WP_Term ) {
                continue;
            }

            $parent = (int) $term->parent;
            if ( $parent > 0 && ! isset( $valid_ids[ $parent ] ) ) {
                // A hidden/conflicting parent must not make an otherwise valid child disappear.
                $parent = 0;
            }
            $children[ $parent ][] = $term;
        }

        $rows = array();
        $walk = function ( int $parent, int $depth ) use ( &$walk, &$rows, $children ): void {
            if ( empty( $children[ $parent ] ) ) {
                return;
            }

            foreach ( $children[ $parent ] as $term ) {
                $rows[] = array(
                    'term'  => $term,
                    'depth' => $depth,
                );
                $walk( (int) $term->term_id, $depth + 1 );
            }
        };

        $walk( 0, 0 );
        return $rows;
    }


    private function format_date( string $date ): string {
        $date_time = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
        if ( ! $date_time ) {
            return $date;
        }

        return wp_date( get_option( 'date_format' ), $date_time->getTimestamp(), wp_timezone() );
    }
}
