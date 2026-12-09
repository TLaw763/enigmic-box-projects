<?php
/**
 * Centralized project access checks.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Access {

    public static function user_can_access_project( int $user_id, int $project_id ): bool {
        if ( $user_id <= 0 || $project_id <= 0 ) {
            return false;
        }

        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }

        $project = get_post( $project_id );
        if ( ! $project || $project->post_type !== Box_Projects_Post_Types::PROJECT_POST_TYPE ) {
            return false;
        }

        if ( self::user_has_direct_project_access( $user_id, $project_id ) ) {
            return true;
        }

        $company_id = (int) get_post_meta( $project_id, '_box_pro_company_id', true );
        if ( ! $company_id ) {
            return false;
        }

        return self::user_belongs_to_company( $user_id, $company_id );
    }

    public static function user_has_direct_project_access( int $user_id, int $project_id ): bool {
        $direct_users = array_map( 'intval', (array) get_post_meta( $project_id, '_box_pro_direct_user_ids', true ) );
        return in_array( $user_id, $direct_users, true );
    }

    public static function user_belongs_to_company( int $user_id, int $company_id ): bool {
        $company_users = Box_Projects_Company_Meta::get_company_user_ids( $company_id );
        return in_array( $user_id, $company_users, true );
    }

    public static function user_is_company_admin( int $user_id, int $company_id ): bool {
        $company_admins = Box_Projects_Company_Meta::get_company_admin_ids( $company_id );
        return in_array( $user_id, $company_admins, true );
    }

    public static function get_login_url_for_current_request(): string {
        $redirect = is_singular() ? get_permalink() : home_url( add_query_arg( [] ) );
        return wp_login_url( $redirect );
    }
}
