<?php

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree\Settings;

use StudioDigital\PDFArchiveFree\Content;

defined( 'ABSPATH' ) || exit;

/** FREE edition defaults; PRO-only features are not shipped. */
final class Settings {
    public static function archive_per_page(): int { return 12; }
    public static function desktop_columns(): int { return 3; }
    public static function mobile_columns(): int { return 2; }
    public static function mobile_single_layout(): string { return 'vertical'; }

    public static function archive_url(): string {
        $url = get_post_type_archive_link( Content::POST_TYPE );
        return is_string( $url ) && '' !== $url ? $url : home_url( '/' );
    }
}
