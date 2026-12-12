<?php
namespace StudioDigital\PDFArchiveFree\Content;
use StudioDigital\PDFArchiveFree\Content;
defined( 'ABSPATH' ) || exit;
final class IssueMeta {
    public const META_NUMBER = Content::NUMBER;
    public const META_DATE = Content::DATE;
    public const META_KEYWORDS = Content::KEYWORDS;
    public const META_PDF_ID = Content::PDF;
    public const META_YEAR = Content::YEAR;
    public const META_MONTH = Content::MONTH;
    public static function download_enabled( int $post_id ): bool { return Content::download_allowed( $post_id ); }
}
