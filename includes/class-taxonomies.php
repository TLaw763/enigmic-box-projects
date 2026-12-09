<?php
/**
 * Registers Box Projects taxonomies.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Taxonomies {

    public const MARKET_TAXONOMY = 'box_pro_market';

    public static function register(): void {
        register_taxonomy( self::MARKET_TAXONOMY, [ Box_Projects_Post_Types::PROJECT_POST_TYPE ], [
            'labels' => [
                'name'                       => __( 'Markets', 'enigmic-box-projects' ),
                'singular_name'              => __( 'Market', 'enigmic-box-projects' ),
                'search_items'               => __( 'Search Markets', 'enigmic-box-projects' ),
                'popular_items'              => __( 'Popular Markets', 'enigmic-box-projects' ),
                'all_items'                  => __( 'All Markets', 'enigmic-box-projects' ),
                'edit_item'                  => __( 'Edit Market', 'enigmic-box-projects' ),
                'update_item'                => __( 'Update Market', 'enigmic-box-projects' ),
                'add_new_item'               => __( 'Add New Market', 'enigmic-box-projects' ),
                'new_item_name'              => __( 'New Market Name', 'enigmic-box-projects' ),
                'separate_items_with_commas' => __( 'Separate markets with commas', 'enigmic-box-projects' ),
                'add_or_remove_items'        => __( 'Add or remove markets', 'enigmic-box-projects' ),
                'choose_from_most_used'      => __( 'Choose from the most used markets', 'enigmic-box-projects' ),
                'not_found'                  => __( 'No markets found.', 'enigmic-box-projects' ),
                'menu_name'                  => __( 'Markets', 'enigmic-box-projects' ),
            ],
            'hierarchical'      => false,
            'public'            => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud'     => true,
            'show_in_rest'      => true,
            'query_var'         => true,
            'rewrite'           => [ 'slug' => 'market' ],
        ] );
    }
}
