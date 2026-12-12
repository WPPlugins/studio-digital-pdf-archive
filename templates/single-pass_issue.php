<?php
use StudioDigital\PDFArchiveFree\Content\CoverImage;
use StudioDigital\PDFArchiveFree\Content\IssueCategory;
use StudioDigital\PDFArchiveFree\Content\IssueMeta;
use StudioDigital\PDFArchiveFree\Content\IssuePostType;
use StudioDigital\PDFArchiveFree\Frontend\SingleIssue;
use StudioDigital\PDFArchiveFree\Settings\Settings;
use StudioDigital\PDFArchiveFree\Support\PdfJsPackage;

\defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
    the_post();

    // The custom template must enforce the standard WordPress password gate.
    if ( post_password_required() ) {
        echo '<main class="pass-single" id="main"><div class="pass-single__inner">';
        echo '<h1 class="pass-single__title entry-title">' . esc_html( get_the_title() ) . '</h1>';
        echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted WordPress core form.
        echo '</div></main>';
        continue;
    }

    $sdpaf_post_id      = get_the_ID();
    $sdpaf_issue_number = (string) get_post_meta( $sdpaf_post_id, IssueMeta::META_NUMBER, true );
    $sdpaf_issue_date   = (string) get_post_meta( $sdpaf_post_id, IssueMeta::META_DATE, true );
    $sdpaf_pdf_id       = absint( get_post_meta( $sdpaf_post_id, IssueMeta::META_PDF_ID, true ) );
    $sdpaf_pdf_url      = $sdpaf_pdf_id ? wp_get_attachment_url( $sdpaf_pdf_id ) : '';
    $sdpaf_category_terms = wp_get_post_terms( $sdpaf_post_id, IssueCategory::TAXONOMY, array( 'orderby' => 'name', 'order' => 'ASC' ) );
    if ( is_wp_error( $sdpaf_category_terms ) ) {
        $sdpaf_category_terms = array();
    }
    $sdpaf_category_terms = IssueCategory::filter_frontend_terms( $sdpaf_category_terms );
    $sdpaf_archive_url  = Settings::archive_url();
    $sdpaf_pdfjs_urls   = PdfJsPackage::urls();
    $sdpaf_download_enabled = IssueMeta::download_enabled( $sdpaf_post_id );
    ?>
    <main class="pass-single" id="main" tabindex="-1">
        <div class="pass-single__inner">
            <article class="pass-single__hero">
                <div class="pass-single__cover-wrap">
                    <?php $sdpaf_cover_html = CoverImage::image_html( $sdpaf_post_id, 'large', array( 'class' => 'pass-single__cover', 'loading' => 'eager' ) ); ?>
                    <?php if ( '' !== $sdpaf_cover_html ) : ?>
                        <?php echo wp_kses_post( $sdpaf_cover_html ); ?>
                    <?php else : ?>
                        <div class="pass-single__cover-placeholder" aria-hidden="true">
                            <svg viewBox="0 0 64 80" focusable="false"><path d="M12 2h27l13 13v63H12V2Zm29 5v11h11M20 31h24M20 41h24M20 51h18M20 61h14"/></svg>
                            <span>PDF</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="pass-single__summary">
                    <h1 class="pass-single__title entry-title"><?php the_title(); ?></h1>

                    <div class="pass-single__meta">
                        <?php if ( '' !== $sdpaf_issue_date ) : ?>
                            <span>
                                <strong><?php esc_html_e( 'Published', 'studio-digital-pdf-archive' ); ?>:</strong>
                                <?php echo esc_html( SingleIssue::format_date( $sdpaf_issue_date ) ); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ( '' !== $sdpaf_issue_number ) : ?>
                            <span>
                                <strong><?php esc_html_e( 'Issue', 'studio-digital-pdf-archive' ); ?>:</strong>
                                <?php echo esc_html( $sdpaf_issue_number ); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
                        <div class="pass-single__description">
                            <?php the_content(); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $sdpaf_category_terms ) ) : ?>
                        <div class="pass-single__categories" aria-label="<?php echo esc_attr__( 'Categories', 'studio-digital-pdf-archive' ); ?>">
                            <?php foreach ( $sdpaf_category_terms as $sdpaf_category_term ) : ?>
                                <?php if ( $sdpaf_category_term instanceof \WP_Term ) : ?>
                                    <a href="<?php echo esc_url( add_query_arg( 'pass_category', $sdpaf_category_term->slug, $sdpaf_archive_url ) ); ?>"><?php echo esc_html( $sdpaf_category_term->name ); ?></a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="pass-single__actions">
                        <?php if ( $sdpaf_pdf_url && $sdpaf_download_enabled ) : ?>
                            <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $sdpaf_pdf_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open original PDF', 'studio-digital-pdf-archive' ); ?></a>
                            <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $sdpaf_pdf_url ); ?>" download><?php esc_html_e( 'Download PDF', 'studio-digital-pdf-archive' ); ?></a>
                        <?php endif; ?>
                        <?php if ( $sdpaf_archive_url ) : ?>
                            <a class="pass-button pass-button--secondary pass-button--back" href="<?php echo esc_url( $sdpaf_archive_url ); ?>">
                                <span aria-hidden="true">&larr;</span>
                                <?php esc_html_e( 'Back to archive', 'studio-digital-pdf-archive' ); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ( $sdpaf_pdf_url ) : ?>
                            <button
                                type="button"
                                class="pass-button pass-button--secondary pass-button--share"
                                data-pass-share
                                data-share-url="<?php echo esc_url( get_permalink( $sdpaf_post_id ) ); ?>"
                                data-share-title="<?php echo esc_attr( get_the_title( $sdpaf_post_id ) ); ?>"
                                data-share-default-label="<?php echo esc_attr__( 'Share', 'studio-digital-pdf-archive' ); ?>"
                                data-share-copied-label="<?php echo esc_attr__( 'Link copied', 'studio-digital-pdf-archive' ); ?>"
                                aria-label="<?php echo esc_attr__( 'Share this document', 'studio-digital-pdf-archive' ); ?>"
                            ><?php esc_html_e( 'Share', 'studio-digital-pdf-archive' ); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
            </article>

            <?php if ( $sdpaf_pdf_url ) : ?>
                <section class="pass-reader-section" id="pdf-reader" aria-label="<?php
                    /* translators: %s: Title of the PDF publication shown in this reader. */
                    echo esc_attr( sprintf( __( 'PDF reader for %s', 'studio-digital-pdf-archive' ), get_the_title() ) );
                ?>">
                    <div class="pass-reader-section__heading pass-reader-section__heading--help-only">
                        <p id="pass-reader-help"><?php esc_html_e( 'Use the arrows, page field or swipe on a touch screen to move through the document.', 'studio-digital-pdf-archive' ); ?></p>
                    </div>

                    <div
                        class="pass-pdf-viewer"
                        data-pass-pdf-viewer
                        data-pdf-url="<?php echo esc_url( $sdpaf_pdf_url ); ?>"
                        data-pdfjs-url="<?php echo esc_url( $sdpaf_pdfjs_urls['pdf'] ); ?>"
                        data-pdfjs-worker-url="<?php echo esc_url( $sdpaf_pdfjs_urls['worker'] ); ?>"
                        data-pdfjs-cmaps-url="<?php echo esc_url( $sdpaf_pdfjs_urls['cmaps'] ); ?>"
                        data-pdfjs-fonts-url="<?php echo esc_url( $sdpaf_pdfjs_urls['fonts'] ); ?>"
                        data-pdfjs-iccs-url="<?php echo esc_url( $sdpaf_pdfjs_urls['iccs'] ); ?>"
                        data-pdfjs-wasm-url="<?php echo esc_url( $sdpaf_pdfjs_urls['wasm'] ); ?>"
                        data-pdfjs-source="<?php echo esc_attr( $sdpaf_pdfjs_urls['source'] ); ?>"
                        data-label-fit="<?php echo esc_attr__( 'Fit', 'studio-digital-pdf-archive' ); ?>"
                        data-label-fullscreen="<?php echo esc_attr__( 'Full screen', 'studio-digital-pdf-archive' ); ?>"
                        data-label-exit-fullscreen="<?php echo esc_attr__( 'Exit full screen', 'studio-digital-pdf-archive' ); ?>"
                        data-label-page-status="<?php
                            /* translators: 1: Current page number, 2: Total page count. */
                            echo esc_attr__( 'Page %1$d of %2$d', 'studio-digital-pdf-archive' );
                        ?>"
                        tabindex="0"
                        aria-keyshortcuts="ArrowLeft ArrowRight"
                        aria-describedby="pass-reader-help"
                        aria-label="<?php
                            /* translators: %s: Title of the PDF publication shown in this reader. */
                            echo esc_attr( sprintf( __( 'PDF reader for %s', 'studio-digital-pdf-archive' ), get_the_title() ) );
                        ?>"
                    >
                        <div class="pass-pdf-viewer__toolbar" role="toolbar" aria-label="<?php echo esc_attr__( 'PDF controls', 'studio-digital-pdf-archive' ); ?>">
                            <div class="pass-pdf-viewer__group">
                                <button type="button" class="pass-reader-btn" data-pass-prev aria-label="<?php echo esc_attr__( 'Previous page', 'studio-digital-pdf-archive' ); ?>">
                                    <span aria-hidden="true">&larr;</span>
                                </button>
                                <label class="pass-pdf-viewer__page-label">
                                    <span class="screen-reader-text"><?php esc_html_e( 'Page', 'studio-digital-pdf-archive' ); ?></span>
                                    <input type="number" min="1" value="1" inputmode="numeric" data-pass-page-input aria-label="<?php echo esc_attr__( 'Page number', 'studio-digital-pdf-archive' ); ?>">
                                    <span aria-hidden="true">/</span>
                                    <span data-pass-page-count>—</span>
                                </label>
                                <button type="button" class="pass-reader-btn" data-pass-next aria-label="<?php echo esc_attr__( 'Next page', 'studio-digital-pdf-archive' ); ?>">
                                    <span aria-hidden="true">&rarr;</span>
                                </button>
                                <span class="pass-sr-only" data-pass-page-announcement aria-live="polite" aria-atomic="true"></span>
                            </div>

                            <div class="pass-pdf-viewer__group pass-pdf-viewer__group--zoom">
                                <button type="button" class="pass-reader-btn" data-pass-zoom-out aria-label="<?php echo esc_attr__( 'Zoom out', 'studio-digital-pdf-archive' ); ?>">−</button>
                                <span class="pass-pdf-viewer__zoom" data-pass-zoom-label>Fit</span>
                                <button type="button" class="pass-reader-btn" data-pass-zoom-in aria-label="<?php echo esc_attr__( 'Zoom in', 'studio-digital-pdf-archive' ); ?>">+</button>
                                <button type="button" class="pass-reader-btn pass-reader-btn--text" data-pass-fit aria-pressed="true"><?php esc_html_e( 'Fit width', 'studio-digital-pdf-archive' ); ?></button>
                                <button type="button" class="pass-reader-btn pass-reader-btn--text" data-pass-fit-height aria-pressed="false"><?php esc_html_e( 'Fit height', 'studio-digital-pdf-archive' ); ?></button>
                                <button type="button" class="pass-reader-btn pass-reader-btn--text" data-pass-fullscreen><?php esc_html_e( 'Full screen', 'studio-digital-pdf-archive' ); ?></button>
                            </div>
                        </div>

                        <div class="pass-pdf-viewer__stage" data-pass-stage>
                            <div class="pass-pdf-viewer__status" data-pass-status role="status" aria-live="polite" aria-atomic="true">
                                <span
                                    class="pass-pdf-viewer__progress"
                                    data-pass-progress
                                    role="progressbar"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="0"
                                    style="--pass-load-progress: 0"
                                >
                                    <span data-pass-progress-value>0%</span>
                                </span>
                                <span data-pass-status-text><?php esc_html_e( 'Loading PDF…', 'studio-digital-pdf-archive' ); ?></span>
                            </div>
                            <div class="pass-pdf-viewer__canvas-wrap" data-pass-canvas-wrap hidden>
                                <canvas data-pass-canvas></canvas>
                            </div>

                        </div>

                        <div class="pass-pdf-viewer__fallback" data-pass-fallback hidden role="alert">
                            <strong><?php esc_html_e( 'The embedded reader could not load this PDF.', 'studio-digital-pdf-archive' ); ?></strong>
                            <?php if ( $sdpaf_download_enabled ) : ?>
                                <span><?php esc_html_e( 'You can still open or download the original document.', 'studio-digital-pdf-archive' ); ?></span>
                                <div>
                                    <a class="pass-button pass-button--secondary" href="<?php echo esc_url( $sdpaf_pdf_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open PDF', 'studio-digital-pdf-archive' ); ?></a>
                                    <a class="pass-button pass-button--primary" href="<?php echo esc_url( $sdpaf_pdf_url ); ?>" download><?php esc_html_e( 'Download PDF', 'studio-digital-pdf-archive' ); ?></a>
                                </div>
                            <?php else : ?>
                                <span><?php esc_html_e( 'Direct access to the original PDF is disabled for this publication.', 'studio-digital-pdf-archive' ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php else : ?>
                <div class="pass-single__notice">
                    <?php esc_html_e( 'No PDF document is attached to this publication yet.', 'studio-digital-pdf-archive' ); ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <?php
endwhile;

get_footer();
