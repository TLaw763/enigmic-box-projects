<?php
/**
 * Admin menu and settings for Box Projects.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Admin {

    public static function init(): void {
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
        add_filter( 'plugin_action_links_' . plugin_basename( BOX_PROJECTS_PATH . 'box-projects.php' ), [ __CLASS__, 'settings_link' ] );
    }

    public static function add_menu(): void {
        add_menu_page(
            __( 'Box Projects', 'enigmic-box-projects' ),
            __( 'Box Projects', 'enigmic-box-projects' ),
            'manage_options',
            'enigmic-box-projects',
            [ __CLASS__, 'render_settings_page' ],
            'dashicons-cloud',
            30
        );

        add_submenu_page(
            'enigmic-box-projects',
            __( 'Box Projects', 'enigmic-box-projects' ),
            __( 'Projects', 'enigmic-box-projects' ),
            'edit_posts',
            'edit.php?post_type=' . Box_Projects_Post_Types::PROJECT_POST_TYPE
        );

        add_submenu_page(
            'enigmic-box-projects',
            __( 'Companies', 'enigmic-box-projects' ),
            __( 'Companies', 'enigmic-box-projects' ),
            'manage_options',
            'edit.php?post_type=' . Box_Projects_Post_Types::COMPANY_POST_TYPE
        );

        add_submenu_page(
            'enigmic-box-projects',
            __( 'Markets', 'enigmic-box-projects' ),
            __( 'Markets', 'enigmic-box-projects' ),
            'manage_options',
            'edit-tags.php?taxonomy=' . Box_Projects_Taxonomies::MARKET_TAXONOMY . '&post_type=' . Box_Projects_Post_Types::PROJECT_POST_TYPE
        );

        add_submenu_page(
            'enigmic-box-projects',
            __( 'Settings', 'enigmic-box-projects' ),
            __( 'Settings', 'enigmic-box-projects' ),
            'manage_options',
            'enigmic-box-projects',
            [ __CLASS__, 'render_settings_page' ]
        );
    }

    public static function register_settings(): void {
        register_setting( 'box_projects_settings', 'box_pro_client_id', [
            'sanitize_callback' => 'sanitize_text_field',
        ] );
        register_setting( 'box_projects_settings', 'box_pro_client_secret', [
            'sanitize_callback' => 'sanitize_text_field',
        ] );
        register_setting( 'box_projects_settings', 'box_pro_enterprise_id', [
            'sanitize_callback' => 'sanitize_text_field',
        ] );
    }

    public static function settings_link( array $links ): array {
        $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=box-projects' ) ) . '">' . esc_html__( 'Settings', 'enigmic-box-projects' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    public static function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'enigmic-box-projects' ) );
        }

        $diagnostics = self::get_diagnostics();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Box Projects Settings', 'enigmic-box-projects' ); ?></h1>

            <?php if ( isset( $_GET['test'] ) ) : ?>
                <?php self::render_connection_test(); ?>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php settings_fields( 'box_projects_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="box_pro_client_id"><?php esc_html_e( 'Box Client ID', 'enigmic-box-projects' ); ?></label></th>
                        <td>
                            <input type="text" id="box_pro_client_id" name="box_pro_client_id" value="<?php echo esc_attr( get_option( 'box_pro_client_id', '' ) ); ?>" class="regular-text" autocomplete="off" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="box_pro_client_secret"><?php esc_html_e( 'Box Client Secret', 'enigmic-box-projects' ); ?></label></th>
                        <td>
                            <input type="password" id="box_pro_client_secret" name="box_pro_client_secret" value="<?php echo esc_attr( get_option( 'box_pro_client_secret', '' ) ); ?>" class="regular-text" autocomplete="off" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="box_pro_enterprise_id"><?php esc_html_e( 'Box Enterprise ID', 'enigmic-box-projects' ); ?></label></th>
                        <td>
                            <input type="text" id="box_pro_enterprise_id" name="box_pro_enterprise_id" value="<?php echo esc_attr( get_option( 'box_pro_enterprise_id', '' ) ); ?>" class="regular-text" />
                        </td>
                    </tr>
                </table>
                <?php submit_button( __( 'Save Settings', 'enigmic-box-projects' ) ); ?>
            </form>

            <p>
                <a class="button" href="<?php echo esc_url( add_query_arg( 'test', '1', admin_url( 'admin.php?page=box-projects' ) ) ); ?>">
                    <?php esc_html_e( 'Test Box Connection', 'enigmic-box-projects' ); ?>
                </a>
            </p>

            <h2><?php esc_html_e( 'Diagnostics', 'enigmic-box-projects' ); ?></h2>
            <table class="widefat striped" style="max-width: 720px;">
                <tbody>
                    <tr>
                        <td><?php esc_html_e( 'Credentials configured', 'enigmic-box-projects' ); ?></td>
                        <td><?php echo $diagnostics['credentials'] ? esc_html__( 'Yes', 'enigmic-box-projects' ) : esc_html__( 'No', 'enigmic-box-projects' ); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e( 'Projects missing Box Folder ID', 'enigmic-box-projects' ); ?></td>
                        <td><?php echo esc_html( (string) $diagnostics['missing_folder_id'] ); ?></td>
                    </tr>
                    <tr>
                        <td><?php esc_html_e( 'Projects without company', 'enigmic-box-projects' ); ?></td>
                        <td><?php echo esc_html( (string) $diagnostics['missing_company'] ); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    private static function render_connection_test(): void {
        try {
            Box_Projects_Box_API::get_access_token();
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Box connection successful.', 'enigmic-box-projects' ) . '</p></div>';
        } catch ( RuntimeException $e ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
        }
    }

    private static function get_diagnostics(): array {
        $credentials = (bool) get_option( 'box_pro_client_id' )
            && (bool) get_option( 'box_pro_client_secret' )
            && (bool) get_option( 'box_pro_enterprise_id' );

        $projects = get_posts( [
            'post_type'      => Box_Projects_Post_Types::PROJECT_POST_TYPE,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ] );

        $missing_folder_id = 0;
        $missing_company   = 0;
        foreach ( $projects as $project_id ) {
            if ( ! get_post_meta( $project_id, '_box_pro_box_folder_id', true ) ) {
                $missing_folder_id++;
            }
            if ( ! (int) get_post_meta( $project_id, '_box_pro_company_id', true ) ) {
                $missing_company++;
            }
        }

        return [
            'credentials'        => $credentials,
            'missing_folder_id'  => $missing_folder_id,
            'missing_company'    => $missing_company,
        ];
    }
}
