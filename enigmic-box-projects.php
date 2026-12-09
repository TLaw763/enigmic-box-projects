<?php
/**
 * Plugin Name: Enigmic Box Projects
 * Description: WordPress-native Box-backed project portal with company access control.
 * Version: 1.1.2
 * Author: Enigmic
 * Text Domain: enigmic-box-projects
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BOX_PROJECTS_VERSION', '1.1.2' );
define( 'BOX_PROJECTS_PATH', plugin_dir_path( __FILE__ ) );
define( 'BOX_PROJECTS_URL', plugin_dir_url( __FILE__ ) );
define( 'BOX_PROJECTS_TEXT_DOMAIN', 'enigmic-box-projects' );

require_once BOX_PROJECTS_PATH . 'includes/class-post-types.php';
require_once BOX_PROJECTS_PATH . 'includes/class-taxonomies.php';
require_once BOX_PROJECTS_PATH . 'includes/class-access.php';
require_once BOX_PROJECTS_PATH . 'includes/class-box-api.php';
require_once BOX_PROJECTS_PATH . 'includes/class-file-controller.php';
require_once BOX_PROJECTS_PATH . 'includes/class-project-meta.php';
require_once BOX_PROJECTS_PATH . 'includes/class-company-meta.php';
require_once BOX_PROJECTS_PATH . 'includes/class-templates.php';
require_once BOX_PROJECTS_PATH . 'includes/class-admin.php';

register_activation_hook( __FILE__, 'box_projects_activate' );
function box_projects_activate(): void {
    Box_Projects_Post_Types::register();
    Box_Projects_Taxonomies::register();
    flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'box_projects_deactivate' );
function box_projects_deactivate(): void {
    flush_rewrite_rules();
}

add_action( 'init', [ 'Box_Projects_Post_Types', 'register' ], 0 );
add_action( 'init', [ 'Box_Projects_Taxonomies', 'register' ], 0 );
add_action( 'init', [ 'Box_Projects_File_Controller', 'init' ] );
add_action( 'init', [ 'Box_Projects_Project_Meta', 'init' ] );
add_action( 'init', [ 'Box_Projects_Company_Meta', 'init' ] );
add_action( 'init', [ 'Box_Projects_Templates', 'init' ] );
add_action( 'init', [ 'Box_Projects_Admin', 'init' ] );
