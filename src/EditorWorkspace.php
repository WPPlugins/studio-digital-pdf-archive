<?php
/**
 * Document editor adapted from the confirmed PDF Archive PRO v1.4.3 workspace.
 * Shared user-facing structures and class selectors deliberately preserved.
 * Free edition includes manual covers and no premium-only cover or file-renaming engine.
 */
declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class EditorWorkspace {
    public const META_NUMBER = Content::NUMBER;
    public const META_DATE = Content::DATE;
    public const META_KEYWORDS = Content::KEYWORDS;
    public const META_PDF_ID = Content::PDF;
    public const META_YEAR = Content::YEAR;
    public const META_MONTH = Content::MONTH;
    public const META_DOWNLOAD_ENABLED = Content::DOWNLOAD;

    public function register_hooks(): void {
        add_action( 'add_meta_boxes_' . Content::POST_TYPE, array( $this, 'add_meta_box' ) );
        add_action( 'save_post_' . Content::POST_TYPE, array( $this, 'save' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_studio_digital_pdfarchive_free_check_issue_duplicates', array( $this, 'ajax_check_duplicates' ) );
        add_action( 'wp_ajax_studio_digital_pdfarchive_free_add_issue_category', array( $this, 'ajax_add_category' ) );
    }

    public function add_meta_box(): void {
        add_meta_box(
            'pass-issue-data',
            __( 'Document workspace', 'studio-digital-pdf-archive' ),
            array( $this, 'render_meta_box' ),
            Content::POST_TYPE,
            'normal',
            'high'
        );
    }

    public function render_meta_box( \WP_Post $post ): void {
        wp_nonce_field( 'pass_save_issue_meta', 'pass_issue_meta_nonce' );

        $number   = (string) get_post_meta( $post->ID, self::META_NUMBER, true );
        $date     = (string) get_post_meta( $post->ID, self::META_DATE, true );
        $keywords = (string) get_post_meta( $post->ID, self::META_KEYWORDS, true );
        $pdf_id   = absint( get_post_meta( $post->ID, self::META_PDF_ID, true ) );
        $pdf_url  = $pdf_id ? wp_get_attachment_url( $pdf_id ) : '';
        $download_enabled = self::download_enabled( $post->ID );
        $pdf_path = $pdf_id ? get_attached_file( $pdf_id ) : '';
        $pdf_size = '';
        if ( is_string( $pdf_path ) && '' !== $pdf_path && is_file( $pdf_path ) && is_readable( $pdf_path ) ) {
            $size = filesize( $pdf_path );
            if ( false !== $size ) {
                $pdf_size = size_format( $size, 1 );
            }
        }

        // Free preserves the PRO manual-cover workspace, without auto-cover modes.
        $manual_cover_id = CoverImage::manual_cover_id( $post->ID );
        $cover_preview_url = $manual_cover_id ? wp_get_attachment_image_url( $manual_cover_id, 'medium' ) : '';
        $empty_cover_title = __( 'No manual cover image selected', 'studio-digital-pdf-archive' );
        $empty_cover_message = __( 'Select a WordPress featured image to display a custom cover.', 'studio-digital-pdf-archive' );

        $status_object = get_post_status_object( $post->post_status );
        $status_label  = $status_object && isset( $status_object->label )
            ? (string) $status_object->label
            : __( 'New document', 'studio-digital-pdf-archive' );

        $date_mode_label = __( 'Date optional', 'studio-digital-pdf-archive' );

        $category_terms = get_terms(
            array(
                'taxonomy'   => Content::TAXONOMY,
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );
        if ( is_wp_error( $category_terms ) ) {
            $category_terms = array();
        }
        $selected_category_ids = wp_get_object_terms(
            $post->ID,
            Content::TAXONOMY,
            array( 'fields' => 'ids' )
        );
        if ( is_wp_error( $selected_category_ids ) ) {
            $selected_category_ids = array();
        }
        $selected_category_ids = array_map( 'intval', $selected_category_ids );
        ?>
        <div class="pass-document-workspace">
            <header class="pass-document-workspace__header">
                <div>
                    <span class="pass-document-workspace__kicker"><?php esc_html_e( 'PDF Archive', 'studio-digital-pdf-archive' ); ?></span>
                    <h2><?php esc_html_e( 'Document workspace', 'studio-digital-pdf-archive' ); ?></h2>
                    <p><?php esc_html_e( 'Keep the archive metadata, categories and PDF file for this document in one place. The document title, description and cover image remain in the standard WordPress editor.', 'studio-digital-pdf-archive' ); ?></p>
                </div>
                <div class="pass-document-workspace__badges" aria-label="<?php echo esc_attr__( 'Document status', 'studio-digital-pdf-archive' ); ?>">
                    <span class="pass-document-badge"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php echo esc_html( $status_label ); ?></span>
                    <span class="pass-document-badge pass-document-badge--muted"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><?php echo esc_html( $date_mode_label ); ?></span>
                </div>
            </header>

            <div class="pass-duplicate-warning" data-pass-duplicate-warning hidden role="status" aria-live="polite">
                <span class="pass-duplicate-warning__icon dashicons dashicons-warning" aria-hidden="true"></span>
                <div class="pass-duplicate-warning__content">
                    <strong data-pass-duplicate-title><?php esc_html_e( 'Potential duplicate detected', 'studio-digital-pdf-archive' ); ?></strong>
                    <p data-pass-duplicate-summary><?php esc_html_e( 'Another PDF Archive document uses the same document number or PDF file. Review the matches before saving; saving is still allowed.', 'studio-digital-pdf-archive' ); ?></p>
                    <ul data-pass-duplicate-list></ul>
                </div>
            </div>

            <div class="pass-document-workspace__layout">
                <div class="pass-document-workspace__main">
                    <section class="pass-editor-panel">
                        <div class="pass-editor-panel__heading">
                            <span class="pass-editor-panel__icon dashicons dashicons-admin-generic" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'Document information', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'Add the archive reference fields used for sorting and date-based filtering.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>

                        <div class="pass-field-grid pass-field-grid--document">
                            <div class="pass-field">
                                <label for="pass_issue_number"><?php esc_html_e( 'Document number', 'studio-digital-pdf-archive' ); ?></label>
                                <input type="text" id="pass_issue_number" name="pass_issue_number" value="<?php echo esc_attr( $number ); ?>" autocomplete="off" placeholder="<?php echo esc_attr__( 'e.g. 04/2026', 'studio-digital-pdf-archive' ); ?>">
                                <p class="description"><?php esc_html_e( 'Optional internal or publication number shown with the document.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                            <div class="pass-field">
                                <label for="pass_issue_date">
                                    <?php esc_html_e( 'Document date', 'studio-digital-pdf-archive' ); ?>
                                </label>
                                <input
                                    type="date"
                                    id="pass_issue_date"
                                    name="pass_issue_date"
                                    value="<?php echo esc_attr( $date ); ?>"
                                >
                                <p class="description"><?php esc_html_e( 'Optional. Documents without a date remain searchable and can still use categories and keywords.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>
                    </section>

                    <section class="pass-editor-panel">
                        <div class="pass-editor-panel__heading pass-editor-panel__heading--with-action">
                            <span class="pass-editor-panel__icon dashicons dashicons-category" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'Document Categories', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'Assign one or more hierarchical categories. Categories are optional and remain separate from keywords.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                            <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . Content::TAXONOMY . '&post_type=' . Content::POST_TYPE ) ); ?>" class="button button-secondary pass-editor-panel__action"><?php esc_html_e( 'Manage categories', 'studio-digital-pdf-archive' ); ?></a>
                        </div>

                        <div class="pass-category-field pass-category-field--workspace">
                            <div id="pass-category-list" class="pass-category-list">
                                <?php if ( empty( $category_terms ) ) : ?>
                                    <p class="pass-category-empty" id="pass-category-empty"><?php esc_html_e( 'No categories have been created yet.', 'studio-digital-pdf-archive' ); ?></p>
                                <?php else : ?>
                                    <?php $this->render_category_checkboxes( $category_terms, $selected_category_ids ); ?>
                                <?php endif; ?>
                            </div>

                            <?php
                            $taxonomy_object = get_taxonomy( Content::TAXONOMY );
                            $can_manage_categories = $taxonomy_object && current_user_can( $taxonomy_object->cap->manage_terms );
                            ?>
                            <?php if ( $can_manage_categories ) : ?>
                                <button type="button" class="button-link pass-category-add-toggle" id="pass-category-add-toggle" aria-expanded="false"><?php esc_html_e( '+ Add new document category', 'studio-digital-pdf-archive' ); ?></button>
                                <div class="pass-category-add" id="pass-category-add" hidden>
                                    <label for="pass_new_category_name" class="screen-reader-text"><?php esc_html_e( 'New category name', 'studio-digital-pdf-archive' ); ?></label>
                                    <input type="text" id="pass_new_category_name" placeholder="<?php echo esc_attr__( 'Category name', 'studio-digital-pdf-archive' ); ?>">
                                    <label for="pass_new_category_parent" class="screen-reader-text"><?php esc_html_e( 'Parent category', 'studio-digital-pdf-archive' ); ?></label>
                                    <select id="pass_new_category_parent">
                                        <option value="0"><?php esc_html_e( 'No parent category', 'studio-digital-pdf-archive' ); ?></option>
                                        <?php foreach ( $category_terms as $category_term ) : ?>
                                            <option value="<?php echo esc_attr( (string) $category_term->term_id ); ?>"><?php echo esc_html( $category_term->name ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="button button-secondary" id="pass-category-add-button"><?php esc_html_e( 'Add category', 'studio-digital-pdf-archive' ); ?></button>
                                    <span class="spinner" id="pass-category-spinner" aria-hidden="true"></span>
                                    <p class="pass-category-add__message" id="pass-category-add-message" role="status" aria-live="polite"></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="pass-editor-panel">
                        <div class="pass-editor-panel__heading">
                            <span class="pass-editor-panel__icon dashicons dashicons-tag" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'Search keywords', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'Add alternative terms people may use when searching the archive.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>
                        <div class="pass-field pass-field--keywords">
                            <label for="pass_keywords" class="screen-reader-text"><?php esc_html_e( 'Keywords', 'studio-digital-pdf-archive' ); ?></label>
                            <textarea id="pass_keywords" name="pass_keywords" rows="3" placeholder="<?php echo esc_attr__( 'sport, culture, local news, economy', 'studio-digital-pdf-archive' ); ?>"><?php echo esc_textarea( $keywords ); ?></textarea>
                            <p class="description"><?php esc_html_e( 'Separate keywords with commas. They remain searchable even when keyword chips are hidden on the frontend.', 'studio-digital-pdf-archive' ); ?></p>
                        </div>
                    </section>
                </div>

                <aside class="pass-document-workspace__side">
                    <section class="pass-editor-panel">
                        <div class="pass-editor-panel__heading">
                            <span class="pass-editor-panel__icon dashicons dashicons-pdf" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'PDF document', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'Attach the PDF that opens in the archive reader.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>

                        <input type="hidden" id="pass_pdf_attachment_id" name="pass_pdf_attachment_id" value="<?php echo esc_attr( (string) $pdf_id ); ?>">
                        <div id="pass-pdf-selection" class="pass-pdf-selection <?php echo $pdf_id ? 'is-selected' : 'is-empty'; ?>">
                            <span class="pass-pdf-selection__icon dashicons dashicons-media-document" aria-hidden="true"></span>
                            <div class="pass-pdf-selection__copy">
                                <strong id="pass-pdf-name"><?php echo $pdf_url ? esc_html( wp_basename( $pdf_url ) ) : esc_html__( 'No PDF selected.', 'studio-digital-pdf-archive' ); ?></strong>
                                <span id="pass-pdf-meta"><?php
                                    /* translators: %s: Human-readable size of the selected PDF file. */
                                    echo $pdf_id ? esc_html( $pdf_size ? sprintf( __( 'PDF · %s', 'studio-digital-pdf-archive' ), $pdf_size ) : __( 'PDF document ready', 'studio-digital-pdf-archive' ) ) : esc_html__( 'Choose a PDF from the Media Library or upload a new one.', 'studio-digital-pdf-archive' );
                                ?></span>
                            </div>
                            <a id="pass-pdf-open" class="button-link pass-pdf-selection__open" href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener noreferrer" <?php echo $pdf_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Open PDF', 'studio-digital-pdf-archive' ); ?></a>
                        </div>

                        <div class="pass-pdf-actions">
                            <button type="button" class="button button-primary" id="pass-select-pdf"><?php echo $pdf_id ? esc_html__( 'Replace PDF', 'studio-digital-pdf-archive' ) : esc_html__( 'Select PDF', 'studio-digital-pdf-archive' ); ?></button>
                            <button type="button" class="button-link-delete" id="pass-remove-pdf" <?php echo $pdf_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'studio-digital-pdf-archive' ); ?></button>
                        </div>


                    </section>

                    <section
                        class="pass-editor-panel pass-cover-panel"
                        data-pass-cover-panel
                        data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>"
                        data-saved-pdf-id="<?php echo esc_attr( (string) $pdf_id ); ?>"
                        data-manual-cover-id="<?php echo esc_attr( (string) $manual_cover_id ); ?>"
                    >
                        <div class="pass-editor-panel__heading">
                            <span class="pass-editor-panel__icon dashicons dashicons-format-image" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'Manual cover image', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'The selected WordPress featured image is used as the document cover.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>

                        <div class="pass-cover-panel__preview <?php echo $cover_preview_url ? 'has-image' : 'is-empty'; ?>" data-pass-manual-cover-preview>
                            <img<?php echo $cover_preview_url ? ' src="' . esc_url( $cover_preview_url ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> alt="" <?php echo $cover_preview_url ? '' : 'hidden'; ?>>
                            <span class="dashicons dashicons-format-image" aria-hidden="true" <?php echo $cover_preview_url ? 'hidden' : ''; ?>></span>
                        </div>

                        <div class="pass-manual-cover-control" data-pass-manual-cover-control>
                            <div class="pass-manual-cover-control__header">
                                <strong><?php esc_html_e( 'Manual cover', 'studio-digital-pdf-archive' ); ?></strong>
                                <div class="pass-manual-cover-control__actions">
                                    <button type="button" class="button button-secondary" data-pass-select-manual-cover><?php echo esc_html( $manual_cover_id ? __( 'Change cover image', 'studio-digital-pdf-archive' ) : __( 'Set cover image', 'studio-digital-pdf-archive' ) ); ?></button>
                                    <button type="button" class="button pass-manual-cover-remove" data-pass-remove-manual-cover <?php echo $manual_cover_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove cover image', 'studio-digital-pdf-archive' ); ?></button>
                                </div>
                            </div>
                            <p class="pass-manual-cover-control__description"><?php esc_html_e( 'The selected WordPress featured image is used as the document cover.', 'studio-digital-pdf-archive' ); ?></p>
                        </div>

                        <div class="pass-cover-panel__status">
                            <strong data-pass-manual-cover-title><?php echo esc_html( $manual_cover_id ? __( 'Manual cover image active', 'studio-digital-pdf-archive' ) : $empty_cover_title ); ?></strong>
                            <p data-pass-manual-cover-message><?php echo esc_html( $manual_cover_id ? __( 'The selected WordPress featured image is used as the document cover.', 'studio-digital-pdf-archive' ) : $empty_cover_message ); ?></p>
                        </div>


                    </section>

                    <section class="pass-editor-panel">
                        <div class="pass-editor-panel__heading">
                            <span class="pass-editor-panel__icon dashicons dashicons-download" aria-hidden="true"></span>
                            <div>
                                <h3><?php esc_html_e( 'Download access', 'studio-digital-pdf-archive' ); ?></h3>
                                <p><?php esc_html_e( 'Control whether visitors can download the attached PDF.', 'studio-digital-pdf-archive' ); ?></p>
                            </div>
                        </div>

                        <label class="pass-admin-toggle pass-admin-toggle--workspace">
                            <input type="checkbox" name="pass_download_enabled" value="1" <?php checked( $download_enabled ); ?>>
                            <span>
                                <strong><?php esc_html_e( 'Allow PDF download', 'studio-digital-pdf-archive' ); ?></strong>
                                <small><?php esc_html_e( 'Enabled by default. Turn this off to hide direct PDF and download actions for this publication.', 'studio-digital-pdf-archive' ); ?></small>
                            </span>
                        </label>
                        <p class="pass-editor-panel__note"><?php esc_html_e( 'The embedded reader remains available. This hides direct PDF/open/download actions, but it is not DRM and cannot prevent technically skilled visitors from retrieving a PDF delivered to their browser.', 'studio-digital-pdf-archive' ); ?></p>
                    </section>
                </aside>
            </div>
        </div>
        <?php
    }


    public function save( int $post_id, \WP_Post $post ): void {
        if ( ! isset( $_POST['pass_issue_meta_nonce'] ) || ! is_string( $_POST['pass_issue_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pass_issue_meta_nonce'] ) ), 'pass_save_issue_meta' ) ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $number   = isset( $_POST['pass_issue_number'] ) ? sanitize_text_field( wp_unslash( $_POST['pass_issue_number'] ) ) : '';
        $date     = isset( $_POST['pass_issue_date'] ) ? sanitize_text_field( wp_unslash( $_POST['pass_issue_date'] ) ) : '';
        $keywords = isset( $_POST['pass_keywords'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pass_keywords'] ) ) : '';
        $pdf_id   = isset( $_POST['pass_pdf_attachment_id'] ) ? absint( $_POST['pass_pdf_attachment_id'] ) : 0;
        $download_enabled = isset( $_POST['pass_download_enabled'] );
        $category_ids = isset( $_POST['pass_issue_categories'] ) && is_array( $_POST['pass_issue_categories'] )
            ? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['pass_issue_categories'] ) ) ) )
            : array();

        update_post_meta( $post_id, self::META_NUMBER, $number );
        update_post_meta( $post_id, self::META_KEYWORDS, $keywords );

        // Document date remains editable in every archive mode. Disabled mode only
        // disables date-based archive behaviour on the frontend; it does not make the
        // underlying metadata inaccessible. This lets administrators prepare a future
        // switch back to Optional/Required without changing modes first.
        $normalized_date = self::normalize_date_value( $date );
        if ( '' !== $normalized_date ) {
            $timestamp = strtotime( $normalized_date . ' 12:00:00 UTC' );
            update_post_meta( $post_id, self::META_DATE, $normalized_date );
            update_post_meta( $post_id, self::META_YEAR, gmdate( 'Y', $timestamp ) );
            update_post_meta( $post_id, self::META_MONTH, gmdate( 'm', $timestamp ) );
        } else {
            // Clearing the visible field is an explicit document edit, so remove the
            // stored date indexes as well. Mode changes themselves never erase dates.
            delete_post_meta( $post_id, self::META_DATE );
            delete_post_meta( $post_id, self::META_YEAR );
            delete_post_meta( $post_id, self::META_MONTH );
        }

        // Mirror the REST meta auth policy. Users without upload_files may edit
        // document text, but cannot replace or unlink the document's PDF file.
        if ( current_user_can( 'upload_files' ) ) {
            if ( $pdf_id > 0 && 'attachment' === get_post_type( $pdf_id ) && 'application/pdf' === get_post_mime_type( $pdf_id ) ) {
                update_post_meta( $post_id, self::META_PDF_ID, $pdf_id );
            } else {
                delete_post_meta( $post_id, self::META_PDF_ID );
            }
        }


        // The block editor owns taxonomy assignments through the post REST endpoint.
        // Gutenberg's native category panel may create/select a term after this legacy
        // meta box was rendered. In that case the meta box POST does not contain the
        // new term, and blindly setting an empty list here would erase the REST choice.
        // Keep the legacy form submission only for the Classic Editor fallback.
        // Gutenberg submits PHP meta boxes through a separate meta-box-loader
        // request *after* the REST post save. WordPress deliberately returns
        // false from use_block_editor_for_post() inside that request, so treating
        // false as "Classic Editor" would clear REST-saved taxonomy assignments
        // using the stale category checkboxes in the legacy metabox.
        // See WordPress core use_block_editor_for_post() meta-box-loader guard.
        $is_block_editor = isset( $_GET['meta-box-loader'] )
            || ( function_exists( 'use_block_editor_for_post' ) && use_block_editor_for_post( $post ) );
        if ( ! $is_block_editor ) {
            $taxonomy_object = get_taxonomy( Content::TAXONOMY );
            if ( $taxonomy_object && current_user_can( $taxonomy_object->cap->assign_terms ) ) {
                $valid_category_ids = array();
                foreach ( $category_ids as $category_id ) {
                    $term = get_term( $category_id, Content::TAXONOMY );
                    if ( $term instanceof \WP_Term ) {
                        $valid_category_ids[] = $category_id;
                    }
                }
                wp_set_post_terms( $post_id, $valid_category_ids, Content::TAXONOMY, false );
            }
        }

        update_post_meta( $post_id, self::META_DOWNLOAD_ENABLED, $download_enabled ? '1' : '0' );
    }


    public function ajax_check_duplicates(): void {
        check_ajax_referer( 'studio_digital_pdfarchive_free_check_issue_duplicates', 'nonce' );

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        if ( $post_id > 0 ) {
            if ( Content::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
                wp_send_json_error( array( 'message' => __( 'You are not allowed to check this document.', 'studio-digital-pdf-archive' ) ), 403 );
            }
        } elseif ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to check PDF Archive documents.', 'studio-digital-pdf-archive' ) ), 403 );
        }

        $number = isset( $_POST['number'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['number'] ) ) ) : '';
        $pdf_id = isset( $_POST['pdf_id'] ) ? absint( $_POST['pdf_id'] ) : 0;

        if ( '' === $number && 0 === $pdf_id ) {
            wp_send_json_success( array( 'matches' => array(), 'total' => 0 ) );
        }

        $meta_query = array( 'relation' => 'OR' );
        if ( '' !== $number ) {
            $meta_query[] = array(
                'key'     => self::META_NUMBER,
                'value'   => $number,
                'compare' => '=',
            );
        }
        if ( $pdf_id > 0 ) {
            $meta_query[] = array(
                'key'     => self::META_PDF_ID,
                'value'   => $pdf_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            );
        }

        $query_args = array(
            'post_type'              => Content::POST_TYPE,
            'post_status'            => array( 'publish', 'future', 'draft', 'pending', 'private' ),
            'posts_per_page'         => 10,
            'orderby'                => 'modified',
            'order'                  => 'DESC',
            'fields'                 => 'ids',
            'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
        );
        if ( $post_id > 0 ) {
            $query_args['post__not_in'] = array( $post_id );
        }

        $duplicates = new \WP_Query( $query_args );
        $matches    = array();

        foreach ( $duplicates->posts as $duplicate_id ) {
            $duplicate_id     = absint( $duplicate_id );
            if ( ! current_user_can( 'edit_post', $duplicate_id ) ) {
                continue;
            }
            $duplicate_number = trim( (string) get_post_meta( $duplicate_id, self::META_NUMBER, true ) );
            $duplicate_pdf_id = absint( get_post_meta( $duplicate_id, self::META_PDF_ID, true ) );
            $same_number      = '' !== $number && $duplicate_number === $number;
            $same_pdf         = $pdf_id > 0 && $duplicate_pdf_id === $pdf_id;

            if ( ! $same_number && ! $same_pdf ) {
                continue;
            }

            $status_object = get_post_status_object( get_post_status( $duplicate_id ) );
            $matches[] = array(
                'id'         => $duplicate_id,
                'title'      => get_the_title( $duplicate_id ) ?: __( '(no title)', 'studio-digital-pdf-archive' ),
                'editUrl'    => get_edit_post_link( $duplicate_id, 'raw' ) ?: '',
                'status'     => $status_object && isset( $status_object->label ) ? (string) $status_object->label : '',
                'sameNumber' => $same_number,
                'samePdf'    => $same_pdf,
            );
        }

        wp_send_json_success(
            array(
                'matches' => $matches,
                'total'   => (int) $duplicates->found_posts,
            )
        );
    }


    public static function is_valid_date( string $date ): bool {
        return '' !== self::normalize_date_value( $date );
    }

    public static function normalize_date_value( string $date ): string {
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            return '';
        }

        [ $year, $month, $day ] = array_map( 'intval', explode( '-', $date ) );
        return checkdate( $month, $day, $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : '';
    }

    public static function download_enabled( int $post_id ): bool {
        // Publications created before this option existed have no metadata row at all,
        // so they retain the historical default of allowing downloads.
        if ( ! metadata_exists( 'post', $post_id, self::META_DOWNLOAD_ENABLED ) ) {
            return true;
        }

        // WordPress stores a boolean false registered meta value as an empty string in
        // postmeta. Do not treat that empty string as "missing"; the metadata row's
        // existence is what distinguishes an explicit OFF choice from the legacy default.
        $value = get_post_meta( $post_id, self::META_DOWNLOAD_ENABLED, true );

        return rest_sanitize_boolean( $value );
    }



    public function enqueue_admin_assets( string $hook ): void {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || Content::POST_TYPE !== $screen->post_type ) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style( 'pass-admin', plugins_url( 'assets/css/admin.css', FILE ), array(), VERSION );
        wp_enqueue_script( 'pass-admin', plugins_url( 'assets/js/editor.js', FILE ), array( 'wp-data' ), VERSION, true );
        wp_localize_script( 'pass-admin', 'PASSAdmin', array(
            'selectPdfTitle' => __( 'Select PDF document', 'studio-digital-pdf-archive' ),
            'usePdf' => __( 'Use this PDF', 'studio-digital-pdf-archive' ),
            'selectPdf' => __( 'Select PDF', 'studio-digital-pdf-archive' ),
            'replacePdf' => __( 'Replace PDF', 'studio-digital-pdf-archive' ),
            'pdfSelected' => __( 'PDF selected.', 'studio-digital-pdf-archive' ),
            'pdfReady' => __( 'PDF document ready', 'studio-digital-pdf-archive' ),
            /* translators: %s: Human-readable size of the selected PDF file. */
            'pdfMetaPrefix' => __( 'PDF · %s', 'studio-digital-pdf-archive' ),
            'pdfPickerHelp' => __( 'Choose a PDF from the Media Library or upload a new one.', 'studio-digital-pdf-archive' ),
            'noPdfSelected' => __( 'No PDF selected.', 'studio-digital-pdf-archive' ),
            'coverManualActive' => __( 'Manual cover image active', 'studio-digital-pdf-archive' ),
            'coverManualMessage' => __( 'The selected WordPress featured image is used as the document cover.', 'studio-digital-pdf-archive' ),
            'coverManualEmptyTitle' => __( 'No manual cover image selected', 'studio-digital-pdf-archive' ),
            'coverManualEmptyMessage' => __( 'Select a WordPress featured image to display a custom cover.', 'studio-digital-pdf-archive' ),
            'selectManualCoverTitle' => __( 'Cover image', 'studio-digital-pdf-archive' ),
            'useManualCover' => __( 'Use as cover image', 'studio-digital-pdf-archive' ),
            'setManualCover' => __( 'Set cover image', 'studio-digital-pdf-archive' ),
            'changeManualCover' => __( 'Change cover image', 'studio-digital-pdf-archive' ),
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'categoryNonce' => wp_create_nonce( 'studio_digital_pdfarchive_free_add_issue_category' ),
            'addingCategory' => __( 'Adding category…', 'studio-digital-pdf-archive' ),
            'categoryAdded' => __( 'Category added and selected.', 'studio-digital-pdf-archive' ),
            'categoryError' => __( 'The category could not be added.', 'studio-digital-pdf-archive' ),
            'duplicateCheckNonce' => wp_create_nonce( 'studio_digital_pdfarchive_free_check_issue_duplicates' ),
            'duplicateSameNumber' => __( 'same document number', 'studio-digital-pdf-archive' ),
            'duplicateSamePdf' => __( 'same PDF file', 'studio-digital-pdf-archive' ),
            'duplicateSameBoth' => __( 'same document number and PDF file', 'studio-digital-pdf-archive' ),
            /* translators: %d: Number of additional matching documents omitted from the list. */
            'duplicateMoreMatches' => __( '%d additional potential matches are not shown.', 'studio-digital-pdf-archive' ),
        ) );
    }

    public function ajax_add_category(): void {
        check_ajax_referer( 'studio_digital_pdfarchive_free_add_issue_category', 'nonce' );
        $taxonomy = get_taxonomy( Content::TAXONOMY );
        if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->manage_terms ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to add categories.', 'studio-digital-pdf-archive' ) ), 403 );
        }
        $name = isset( $_POST['name'] ) && is_string( $_POST['name'] )
            ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $parent = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
        if ( '' === trim( $name ) ) {
            wp_send_json_error( array( 'message' => __( 'Enter a category name.', 'studio-digital-pdf-archive' ) ), 400 );
        }
        if ( $parent > 0 ) {
            $parent_term = get_term( $parent, Content::TAXONOMY );
            if ( ! $parent_term instanceof \WP_Term ) {
                wp_send_json_error( array( 'message' => __( 'Invalid parent category.', 'studio-digital-pdf-archive' ) ), 400 );
            }
        }
        $result = wp_insert_term( $name, Content::TAXONOMY, array( 'parent' => $parent ) );
        if ( is_wp_error( $result ) ) {
            if ( 'term_exists' === $result->get_error_code() ) {
                $existing = get_term( absint( $result->get_error_data() ), Content::TAXONOMY );
                if ( $existing instanceof \WP_Term ) {
                    wp_send_json_success( self::term_payload( $existing ) );
                }
            }
            wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
        }
        $term = get_term( absint( $result['term_id'] ), Content::TAXONOMY );
        if ( ! $term instanceof \WP_Term ) {
            wp_send_json_error( array( 'message' => __( 'The category could not be loaded after creation.', 'studio-digital-pdf-archive' ) ), 500 );
        }
        wp_send_json_success( self::term_payload( $term ) );
    }

    private static function term_payload( \WP_Term $term ): array {
        return array( 'id' => (int) $term->term_id, 'name' => $term->name, 'slug' => $term->slug, 'parent' => (int) $term->parent );
    }

    private function render_category_checkboxes( array $terms, array $selected_ids ): void {
        $children = array();
        foreach ( $terms as $term ) {
            if ( ! $term instanceof \WP_Term ) {
                continue;
            }
            $children[ (int) $term->parent ][] = $term;
        }

        $render_option = static function ( \WP_Term $term, int $depth, array $selected_ids ): void {
            $term_id = (int) $term->term_id;
            ?>
            <label class="pass-category-option" style="--pass-category-depth: <?php echo esc_attr( (string) $depth ); ?>" data-term-id="<?php echo esc_attr( (string) $term_id ); ?>">
                <input type="checkbox" name="pass_issue_categories[]" value="<?php echo esc_attr( (string) $term_id ); ?>" <?php checked( in_array( $term_id, $selected_ids, true ) ); ?>>
                <span><?php echo esc_html( $term->name ); ?></span>
            </label>
            <?php
        };

        $render_descendants = function ( int $parent, int $depth ) use ( &$render_descendants, $children, $selected_ids, $render_option ): void {
            if ( empty( $children[ $parent ] ) ) {
                return;
            }

            foreach ( $children[ $parent ] as $term ) {
                $render_option( $term, $depth, $selected_ids );
                $render_descendants( (int) $term->term_id, $depth + 1 );
            }
        };

        if ( empty( $children[0] ) ) {
            return;
        }

        foreach ( $children[0] as $root_term ) {
            ?>
            <div class="pass-category-group" data-root-term-id="<?php echo esc_attr( (string) $root_term->term_id ); ?>">
                <?php
                $render_option( $root_term, 0, $selected_ids );
                $render_descendants( (int) $root_term->term_id, 1 );
                ?>
            </div>
            <?php
        }
    }

}
