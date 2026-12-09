<?php
/**
 * Registers Box Projects post types.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Post_Types {

    public const PROJECT_POST_TYPE = 'box_project';
    public const COMPANY_POST_TYPE = 'box_company';

    public static function register(): void {
        self::register_projects();
        self::register_companies();
    }

    private static function register_projects(): void {
        register_post_type( self::PROJECT_POST_TYPE, [
            'labels' => [
                'name'               => __( 'Box Projects', 'enigmic-box-projects' ),
                'singular_name'      => __( 'Box Project', 'enigmic-box-projects' ),
                'menu_name'          => __( 'Box Projects', 'enigmic-box-projects' ),
                'name_admin_bar'     => __( 'Box Project', 'enigmic-box-projects' ),
                'add_new'            => __( 'Add New', 'enigmic-box-projects' ),
                'add_new_item'       => __( 'Add New Box Project', 'enigmic-box-projects' ),
                'edit_item'          => __( 'Edit Box Project', 'enigmic-box-projects' ),
                'new_item'           => __( 'New Box Project', 'enigmic-box-projects' ),
                'view_item'          => __( 'View Box Project', 'enigmic-box-projects' ),
                'all_items'          => __( 'All Box Projects', 'enigmic-box-projects' ),
                'search_items'       => __( 'Search Box Projects', 'enigmic-box-projects' ),
                'not_found'          => __( 'No Box Projects found.', 'enigmic-box-projects' ),
                'not_found_in_trash' => __( 'No Box Projects found in Trash.', 'enigmic-box-projects' ),
            ],
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'show_in_rest'       => true,
            'query_var'          => true,
            'rewrite'            => [ 'slug' => 'projects' ],
            'has_archive'        => true,
            'hierarchical'       => false,
            'supports'           => [ 'title', 'editor', 'thumbnail' ],
            'menu_icon'          => 'dashicons-cloud',
        ] );
    }

    private static function register_companies(): void {
        register_post_type( self::COMPANY_POST_TYPE, [
            'labels' => [
                'name'               => __( 'Companies', 'enigmic-box-projects' ),
                'singular_name'      => __( 'Company', 'enigmic-box-projects' ),
                'menu_name'          => __( 'Companies', 'enigmic-box-projects' ),
                'name_admin_bar'     => __( 'Company', 'enigmic-box-projects' ),
                'add_new'            => __( 'Add New', 'enigmic-box-projects' ),
                'add_new_item'       => __( 'Add New Company', 'enigmic-box-projects' ),
                'edit_item'          => __( 'Edit Company', 'enigmic-box-projects' ),
                'new_item'           => __( 'New Company', 'enigmic-box-projects' ),
                'all_items'          => __( 'All Companies', 'enigmic-box-projects' ),
                'search_items'       => __( 'Search Companies', 'enigmic-box-projects' ),
                'not_found'          => __( 'No Companies found.', 'enigmic-box-projects' ),
                'not_found_in_trash' => __( 'No Companies found in Trash.', 'enigmic-box-projects' ),
            ],
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'show_in_rest'       => false,
            'query_var'          => false,
            'supports'           => [ 'title' ],
            'capability_type'    => 'post',
        ] );
    }
}
