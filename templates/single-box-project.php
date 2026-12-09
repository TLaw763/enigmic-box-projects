<?php
/**
 * Single Box Project template.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$project_id = get_the_ID();
$can_access = is_user_logged_in() && Box_Projects_Access::user_can_access_project( get_current_user_id(), $project_id );
$data       = Box_Projects_Templates::get_project_view_data( $project_id );
?>

<main class="box-projects-page">
    <?php if ( ! is_user_logged_in() ) : ?>
        <div class="box-projects-notice">
            <?php
            printf(
                wp_kses_post( __( 'Please <a href="%s">log in</a> to view this Box Project.', 'enigmic-box-projects' ) ),
                esc_url( Box_Projects_Access::get_login_url_for_current_request() )
            );
            ?>
        </div>
    <?php elseif ( ! $can_access ) : ?>
        <div class="box-projects-notice">
            <?php esc_html_e( 'You do not have access to this Box Project.', 'enigmic-box-projects' ); ?>
        </div>
    <?php else : ?>
        <article class="box-project">
            <header class="box-project__hero<?php echo $data['hero_url'] ? '' : ' box-project__hero--default'; ?>" <?php echo $data['hero_url'] ? 'style="background-image:url(' . esc_url( $data['hero_url'] ) . ');"' : ''; ?>>
                <div class="box-project__hero-shade">
                    <div class="box-project__hero-inner">
                        <?php if ( $data['company_name'] ) : ?>
                            <p class="box-project__company"><?php echo esc_html( $data['company_name'] ); ?></p>
                        <?php endif; ?>
                        <h1 class="box-project__title"><?php echo esc_html( $data['box_project_name'] ); ?></h1>
                    </div>
                </div>
            </header>

            <?php echo Box_Projects_Templates::render_project_files_browser( $project_id ); ?>
        </article>
    <?php endif; ?>
</main>

<?php
get_footer();
