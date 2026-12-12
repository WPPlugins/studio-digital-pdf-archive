<?php

declare(strict_types=1);

namespace StudioDigital\PDFArchiveFree\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Paths to the bundled, version-matched Mozilla PDF.js display layer and worker.
 *
 * No CDN fallback or runtime installer: these files ship with the Free plugin.
 * See assets/vendor/pdfjs-6.3.289/LICENSE and assets/vendor/pdfjs-6.3.289/THIRD-PARTY-NOTICES.txt.
 */
final class PdfJsPackage {
    public const VERSION = '6.3.289';

    private const PATH = 'assets/vendor/pdfjs-6.3.289/';

    /** @return array{pdf: string, worker: string, cmaps: string, fonts: string, iccs: string, wasm: string, source: string} */
    public static function urls(): array {
        $base = plugins_url( self::PATH, \StudioDigital\PDFArchiveFree\FILE );

        return array(
            'pdf'    => $base . 'build/pdf.mjs',
            'worker' => $base . 'build/pdf.worker.mjs',
            'cmaps'  => $base . 'web/cmaps/',
            'fonts'  => $base . 'web/standard_fonts/',
            'iccs'   => $base . 'web/iccs/',
            'wasm'   => $base . 'web/wasm/',
            'source' => 'bundled-local',
        );
    }
}
