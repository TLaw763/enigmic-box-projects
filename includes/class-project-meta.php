<?php
/**
 * Project meta boxes for Box Projects.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Project_Meta {

    public static function init(): void {
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_boxes' ] );
        add_action( 'save_post_' . Box_Projects_Post_Types::PROJECT_POST_TYPE, [ __CLASS__, 'save' ] );
    }

    public static function add_meta_boxes(): void {
        add_meta_box(
            'box_projects_project_details',
            __( 'Box Project Details', 'enigmic-box-projects' ),
            [ __CLASS__, 'render_details_box' ],
            Box_Projects_Post_Types::PROJECT_POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'box_projects_direct_users',
            __( 'Box Project Direct Users', 'enigmic-box-projects' ),
            [ __CLASS__, 'render_direct_users_box' ],
            Box_Projects_Post_Types::PROJECT_POST_TYPE,
            'side',
            'default'
        );
    }

    public static function render_details_box( WP_Post $post ): void {
        wp_nonce_field( 'box_projects_save_project', 'box_projects_project_nonce' );

        $box_project_name = get_post_meta( $post->ID, '_box_pro_project_name', true ) ?: $post->post_title;
        $company_id       = (int) get_post_meta( $post->ID, '_box_pro_company_id', true );
        $box_folder_id    = get_post_meta( $post->ID, '_box_pro_box_folder_id', true );
        $companies        = self::get_companies();
        ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="box_pro_project_name"><?php esc_html_e( 'Box Project Name', 'enigmic-box-projects' ); ?></label></th>
                <td>
                    <input type="text" id="box_pro_project_name" name="box_pro_project_name" value="<?php echo esc_attr( $box_project_name ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'This also updates the WordPress title for the project.', 'enigmic-box-projects' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="box_pro_company_id"><?php esc_html_e( 'Box Project Company', 'enigmic-box-projects' ); ?></label></th>
                <td>
                    <select id="box_pro_company_id" name="box_pro_company_id" class="regular-text">
                        <option value="0"><?php esc_html_e( 'No company assigned', 'enigmic-box-projects' ); ?></option>
                        <?php foreach ( $companies as $company ) : ?>
                            <option value="<?php echo esc_attr( (string) $company->ID ); ?>" <?php selected( $company_id, $company->ID ); ?>>
                                <?php echo esc_html( $company->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="box_pro_box_folder_id"><?php esc_html_e( 'Box Folder ID', 'enigmic-box-projects' ); ?></label></th>
                <td>
                    <input type="text" id="box_pro_box_folder_id" name="box_pro_box_folder_id" value="<?php echo esc_attr( $box_folder_id ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Only files and folders inside this Box folder will show on this project page.', 'enigmic-box-projects' ); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    public static function render_direct_users_box( WP_Post $post ): void {
        $assigned_users = array_map( 'intval', (array) get_post_meta( $post->ID, '_box_pro_direct_user_ids', true ) );
        $assigned_map   = array_flip( $assigned_users );
        $users          = get_users( [ 'orderby' => 'display_name' ] );
        ?>
        <p><?php esc_html_e( 'Users selected here can access this project even if they are not assigned to the project company.', 'enigmic-box-projects' ); ?></p>
        <div style="max-height: 240px; overflow-y: auto;">
            <?php foreach ( $users as $user ) : ?>
                <p>
                    <label>
                        <input type="checkbox" name="box_pro_direct_user_ids[]" value="<?php echo esc_attr( (string) $user->ID ); ?>" <?php checked( isset( $assigned_map[ $user->ID ] ) ); ?> />
                        <?php echo esc_html( $user->display_name ); ?>
                    </label>
                </p>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public static function save( int $post_id ): void {
        if ( ! isset( $_POST['box_projects_project_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['box_projects_project_nonce'] ) ), 'box_projects_save_project' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $project_name = sanitize_text_field( wp_unslash( $_POST['box_pro_project_name'] ?? '' ) );
        if ( $project_name ) {
            update_post_meta( $post_id, '_box_pro_project_name', $project_name );
            self::sync_post_title( $post_id, $project_name );
        }

        update_post_meta( $post_id, '_box_pro_company_id', absint( $_POST['box_pro_company_id'] ?? 0 ) );
        update_post_meta( $post_id, '_box_pro_box_folder_id', sanitize_text_field( wp_unslash( $_POST['box_pro_box_folder_id'] ?? '' ) ) );

        $direct_users = array_map( 'absint', (array) ( $_POST['box_pro_direct_user_ids'] ?? [] ) );
        update_post_meta( $post_id, '_box_pro_direct_user_ids', array_values( array_filter( array_unique( $direct_users ) ) ) );
    }

    public static function get_companies(): array {
        return get_posts( [
            'post_type'      => Box_Projects_Post_Types::COMPANY_POST_TYPE,
            'post_status'    => [ 'publish', 'draft', 'private' ],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ] );
    }

    private static function sync_post_title( int $post_id, string $project_name ): void {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_title === $project_name ) {
            return;
        }

        remove_action( 'save_post_' . Box_Projects_Post_Types::PROJECT_POST_TYPE, [ __CLASS__, 'save' ] );
        wp_update_post( [
            'ID'         => $post_id,
            'post_title' => $project_name,
        ] );
        add_action( 'save_post_' . Box_Projects_Post_Types::PROJECT_POST_TYPE, [ __CLASS__, 'save' ] );
    }
}
