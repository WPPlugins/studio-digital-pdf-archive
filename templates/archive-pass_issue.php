<?php
\defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="pass-native-archive" id="main" tabindex="-1">
    <div class="pass-native-archive__inner">
        <?php echo do_shortcode( '[studio_digital_pdfarchive]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
</main>
<?php
get_footer();
