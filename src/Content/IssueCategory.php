<?php
namespace StudioDigital\PDFArchiveFree\Content;
use StudioDigital\PDFArchiveFree\Content;
defined( 'ABSPATH' ) || exit;
final class IssueCategory {
    public const TAXONOMY = Content::TAXONOMY;
    public static function filter_frontend_terms( array $terms ): array { return array_values( array_filter( $terms, static fn( $term ): bool => $term instanceof \WP_Term ) ); }
    public static function reserved_term_ids(): array { return array(); }
    public static function is_reserved_date_name( string $name ): bool { return false; }
}
