<?php
/**
 * Company meta boxes for Box Projects.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Company_Meta {

    public static function init(): void {
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_boxes' ] );
        add_action( 'save_post_' . Box_Projects_Post_Types::COMPANY_POST_TYPE, [ __CLASS__, 'save' ] );
    }

    public static function add_meta_boxes(): void {
        add_meta_box(
            'box_projects_company_access',
            __( 'Box Company Access', 'enigmic-box-projects' ),
            [ __CLASS__, 'render_access_box' ],
            Box_Projects_Post_Types::COMPANY_POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'box_projects_company_projects',
            __( 'Box Company Projects', 'enigmic-box-projects' ),
            [ __CLASS__, 'render_projects_box' ],
            Box_Projects_Post_Types::COMPANY_POST_TYPE,
            'normal',
            'default'
        );
    }

    public static function render_access_box( WP_Post $post ): void {
        wp_nonce_field( 'box_projects_save_company', 'box_projects_company_nonce' );

        $member_ids = self::get_company_user_ids( $post->ID );
        $admin_ids  = self::get_company_admin_ids( $post->ID );
        $members    = array_flip( $member_ids );
        $admins     = array_flip( $admin_ids );
        $users      = get_users( [ 'orderby' => 'display_name' ] );
        ?>
        <p><?php esc_html_e( 'Assign WordPress users to this company. Company users can view projects assigned to this company.', 'enigmic-box-projects' ); ?></p>
        <div style="max-height: 320px; overflow-y: auto; border: 1px solid #ccd0d4; padding: 10px; background: #fff;">
            <?php foreach ( $users as $user ) : ?>
                <p>
                    <label>
                        <input type="checkbox" name="box_pro_company_user_ids[]" value="<?php echo esc_attr( (string) $user->ID ); ?>" <?php checked( isset( $members[ $user->ID ] ) ); ?> />
                        <?php echo esc_html( $user->display_name ); ?> (<?php echo esc_html( $user->user_email ); ?>)
                    </label>
                    &nbsp;
                    <label style="font-size: 12px;">
                        <input type="checkbox" name="box_pro_company_admin_ids[]" value="<?php echo esc_attr( (string) $user->ID ); ?>" <?php checked( isset( $admins[ $user->ID ] ) ); ?> />
                        <?php esc_html_e( 'Company Admin', 'enigmic-box-projects' ); ?>
                    </label>
                </p>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public static function render_projects_box( WP_Post $post ): void {
        $assigned_ids = self::get_project_ids_for_company( $post->ID );
        $assigned_map = array_flip( $assigned_ids );
        $projects     = get_posts( [
            'post_type'      => Box_Projects_Post_Types::PROJECT_POST_TYPE,
            'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ] );
        ?>
        <p><?php esc_html_e( 'Assign projects to this company. This updates the same Box Project Company field on each project.', 'enigmic-box-projects' ); ?></p>
        <div style="max-height: 320px; overflow-y: auto; border: 1px solid #ccd0d4; padding: 10px; background: #fff;">
            <?php if ( empty( $projects ) ) : ?>
                <p><?php esc_html_e( 'No Box Projects found.', 'enigmic-box-projects' ); ?></p>
            <?php endif; ?>

            <?php foreach ( $projects as $project ) : ?>
                <?php
                $other_company_id = (int) get_post_meta( $project->ID, '_box_pro_company_id', true );
                $is_assigned      = isset( $assigned_map[ $project->ID ] );
                $other_company    = ( $other_company_id && $other_company_id !== $post->ID ) ? get_post( $other_company_id ) : null;
                ?>
                <p>
                    <label>
                        <input type="checkbox" name="box_pro_company_project_ids[]" value="<?php echo esc_attr( (string) $project->ID ); ?>" <?php checked( $is_assigned ); ?> />
                        <?php echo esc_html( $project->post_title ); ?>
                    </label>
                    <?php if ( $other_company && ! $is_assigned ) : ?>
                        <span class="description">(<?php echo esc_html( sprintf( __( 'currently: %s', 'enigmic-box-projects' ), $other_company->post_title ) ); ?>)</span>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public static function save( int $post_id ): void {
        if ( ! isset( $_POST['box_projects_company_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['box_projects_company_nonce'] ) ), 'box_projects_save_company' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $member_ids = array_map( 'absint', (array) ( $_POST['box_pro_company_user_ids'] ?? [] ) );
        $admin_ids  = array_map( 'absint', (array) ( $_POST['box_pro_company_admin_ids'] ?? [] ) );
        $project_ids = array_map( 'absint', (array) ( $_POST['box_pro_company_project_ids'] ?? [] ) );

        $member_ids = array_values( array_filter( array_unique( $member_ids ) ) );
        $admin_ids  = array_values( array_intersect( array_filter( array_unique( $admin_ids ) ), $member_ids ) );
        $project_ids = array_values( array_filter( array_unique( $project_ids ) ) );

        update_post_meta( $post_id, '_box_pro_company_user_ids', $member_ids );
        update_post_meta( $post_id, '_box_pro_company_admin_ids', $admin_ids );
        self::assign_projects_to_company( $post_id, $project_ids );
    }

    public static function get_company_user_ids( int $company_id ): array {
        return array_values( array_filter( array_map( 'intval', (array) get_post_meta( $company_id, '_box_pro_company_user_ids', true ) ) ) );
    }

    public static function get_company_admin_ids( int $company_id ): array {
        return array_values( array_filter( array_map( 'intval', (array) get_post_meta( $company_id, '_box_pro_company_admin_ids', true ) ) ) );
    }

    public static function get_project_ids_for_company( int $company_id ): array {
        if ( $company_id <= 0 ) {
            return [];
        }

        return get_posts( [
            'post_type'      => Box_Projects_Post_Types::PROJECT_POST_TYPE,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => '_box_pro_company_id',
            'meta_value'     => $company_id,
        ] ) ?: [];
    }

    private static function assign_projects_to_company( int $company_id, array $project_ids ): void {
        $current = self::get_project_ids_for_company( $company_id );

        foreach ( array_diff( $current, $project_ids ) as $project_id ) {
            update_post_meta( $project_id, '_box_pro_company_id', 0 );
        }

        foreach ( $project_ids as $project_id ) {
            $project = get_post( $project_id );
            if ( ! $project || $project->post_type !== Box_Projects_Post_Types::PROJECT_POST_TYPE ) {
                continue;
            }
            update_post_meta( $project_id, '_box_pro_company_id', $company_id );
        }
    }
}
