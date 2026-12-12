<?php
declare(strict_types=1);
namespace StudioDigital\PDFArchiveFree;
defined( 'ABSPATH' ) || exit;

final class Admin {
    public const PRO_URL = 'https://products.dpstudio.co.rs/en/pdf-archive-professional-document-archive/';
    public function register_hooks(): void {
        add_action( 'admin_menu', array( $this, 'register_menu' ) );
    }

    public function register_menu(): void {
        add_submenu_page(
            'edit.php?post_type=' . Content::POST_TYPE,
            __( 'Free vs PRO', 'studio-digital-pdf-archive' ),
            __( 'Upgrade to PRO', 'studio-digital-pdf-archive' ),
            'edit_posts',
            'sdpaf-upgrade',
            array( $this, 'render_upgrade_page' )
        );
    }

    public function render_upgrade_page(): void {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( esc_html__( 'You are not allowed to access this page.', 'studio-digital-pdf-archive' ) );
        }
        $features = array(
            array( __( 'Unlimited PDF documents', 'studio-digital-pdf-archive' ), true ),
            array( __( 'Category and year filters', 'studio-digital-pdf-archive' ), true ),
            array( __( 'Cards and embedded PDF reading', 'studio-digital-pdf-archive' ), true ),
            array( __( 'Manual cover images', 'studio-digital-pdf-archive' ), true ),
            array( __( 'Automatic PDF cover generation', 'studio-digital-pdf-archive' ), false ),
            array( __( 'Table View', 'studio-digital-pdf-archive' ), false ),
            array( __( 'Book View', 'studio-digital-pdf-archive' ), false ),
            array( __( 'Advanced search, filters and sorting', 'studio-digital-pdf-archive' ), false ),
            array( __( 'Saved Views', 'studio-digital-pdf-archive' ), false ),
            array( __( 'CSV / XLSX export', 'studio-digital-pdf-archive' ), false ),
            array( __( 'One-card mobile layout option', 'studio-digital-pdf-archive' ), false ),
            array( __( 'Advanced administration tools', 'studio-digital-pdf-archive' ), false ),
        );
        ?>
        <div class="wrap sdpaf-upgrade">
            <h1><?php esc_html_e( 'PDF Archive FREE vs PRO', 'studio-digital-pdf-archive' ); ?></h1>
            <p><?php esc_html_e( 'The free plugin remains fully functional without a license, time limit or document quota. PRO adds professional publishing and management tools.', 'studio-digital-pdf-archive' ); ?></p>
            <table class="widefat striped"><thead><tr>
                <th scope="col"><?php esc_html_e( 'Functionality', 'studio-digital-pdf-archive' ); ?></th>
                <th scope="col"><?php esc_html_e( 'FREE', 'studio-digital-pdf-archive' ); ?></th>
                <th scope="col"><?php esc_html_e( 'PRO', 'studio-digital-pdf-archive' ); ?></th>
            </tr></thead><tbody>
            <?php foreach ( $features as [$name, $is_free] ) : ?>
                <tr><th scope="row"><?php echo esc_html( $name ); ?></th>
                    <td><?php echo $is_free ? esc_html__( 'Included', 'studio-digital-pdf-archive' ) : '—'; ?></td>
                    <td><?php esc_html_e( 'Included', 'studio-digital-pdf-archive' ); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <p><a class="button button-primary button-hero" href="<?php echo esc_url( self::PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Explore PDF Archive PRO', 'studio-digital-pdf-archive' ); ?></a></p>
        </div>
        <?php
    }
}
