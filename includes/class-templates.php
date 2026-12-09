<?php
/**
 * Native templates and frontend assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Templates {

    private static $browser_assets_enqueued = false;

    public static function init(): void {
        add_filter( 'template_include', [ __CLASS__, 'template_include' ] );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
        add_shortcode( 'box_project_files', [ __CLASS__, 'render_files_shortcode' ] );
    }

    public static function template_include( string $template ): string {
        if ( is_singular( Box_Projects_Post_Types::PROJECT_POST_TYPE ) ) {
            $plugin_template = BOX_PROJECTS_PATH . 'templates/single-box-project.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }

        return $template;
    }

    public static function enqueue_assets(): void {
        if ( ! is_singular( Box_Projects_Post_Types::PROJECT_POST_TYPE ) ) {
            return;
        }

        self::enqueue_browser_assets();
    }

    public static function render_files_shortcode( $atts = [] ): string {
        $atts = shortcode_atts( [
            'project_id' => 0,
        ], is_array( $atts ) ? $atts : [], 'box_project_files' );

        $project_id = absint( $atts['project_id'] );
        if ( ! $project_id ) {
            $project_id = get_the_ID();
        }
        if ( ! $project_id ) {
            $project_id = get_queried_object_id();
        }

        if ( ! $project_id ) {
            return '';
        }

        return self::render_project_files_browser( $project_id );
    }

    public static function render_project_files_browser( int $project_id ): string {
        self::enqueue_browser_assets();

        if ( ! is_user_logged_in() ) {
            return sprintf(
                '<div class="box-projects-notice">%s</div>',
                sprintf(
                    wp_kses_post( __( 'Please <a href="%s">log in</a> to view this Box Project.', 'enigmic-box-projects' ) ),
                    esc_url( Box_Projects_Access::get_login_url_for_current_request() )
                )
            );
        }

        if ( ! Box_Projects_Access::user_can_access_project( get_current_user_id(), $project_id ) ) {
            return sprintf(
                '<div class="box-projects-notice">%s</div>',
                esc_html__( 'You do not have access to this Box Project.', 'enigmic-box-projects' )
            );
        }

        $data = self::get_project_view_data( $project_id );
        if ( ! $data['box_folder_id'] ) {
            return sprintf(
                '<div class="box-projects-notice">%s</div>',
                esc_html__( 'This Box Project does not have a Box Folder ID configured yet.', 'enigmic-box-projects' )
            );
        }

        ob_start();
        ?>
        <section class="box-project-browser" data-project-id="<?php echo esc_attr( (string) $project_id ); ?>" data-project-name="<?php echo esc_attr( $data['box_project_name'] ); ?>">
            <div class="box-project-browser__toolbar">
                <h2><?php esc_html_e( 'Project Files', 'enigmic-box-projects' ); ?></h2>
                <nav class="box-project-browser__breadcrumbs" aria-label="<?php esc_attr_e( 'Folder navigation', 'enigmic-box-projects' ); ?>"></nav>
            </div>
            <div class="box-project-browser__status">
                <?php esc_html_e( 'Loading project files...', 'enigmic-box-projects' ); ?>
            </div>
            <div class="box-project-browser__items"></div>
        </section>
        <?php

        return (string) ob_get_clean();
    }

    private static function enqueue_browser_assets(): void {
        if ( self::$browser_assets_enqueued ) {
            return;
        }

        self::$browser_assets_enqueued = true;

        wp_enqueue_style(
            'box-projects-portal',
            BOX_PROJECTS_URL . 'assets/css/portal.css',
            [],
            BOX_PROJECTS_VERSION
        );

        wp_enqueue_script(
            'box-projects-browser',
            BOX_PROJECTS_URL . 'assets/js/project-browser.js',
            [ 'jquery' ],
            BOX_PROJECTS_VERSION,
            true
        );

        wp_localize_script( 'box-projects-browser', 'boxProjectsBrowser', [
            'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
            'nonce'           => wp_create_nonce( Box_Projects_File_Controller::nonce_action() ),
            'getFolderAction' => 'box_projects_get_folder',
            'downloadAction'  => 'box_projects_download_file',
        ] );
    }

    public static function get_project_view_data( int $project_id ): array {
        $company_id = (int) get_post_meta( $project_id, '_box_pro_company_id', true );
        $company    = $company_id ? get_post( $company_id ) : null;

        return [
            'box_project_name' => get_post_meta( $project_id, '_box_pro_project_name', true ) ?: get_the_title( $project_id ),
            'box_folder_id'    => get_post_meta( $project_id, '_box_pro_box_folder_id', true ),
            'company_name'     => $company ? $company->post_title : '',
            'hero_url'         => get_the_post_thumbnail_url( $project_id, 'full' ) ?: '',
        ];
    }
}
