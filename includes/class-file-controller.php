<?php
/**
 * Secure file browsing and download endpoints.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_File_Controller {

    private const NONCE_ACTION = 'box_projects_file_browser';
    private const VALIDATION_TTL = 15 * MINUTE_IN_SECONDS;

    public static function init(): void {
        add_action( 'wp_ajax_box_projects_get_folder', [ __CLASS__, 'get_folder' ] );
        add_action( 'wp_ajax_box_projects_download_file', [ __CLASS__, 'download_file' ] );
    }

    public static function nonce_action(): string {
        return self::NONCE_ACTION;
    }

    public static function get_folder(): void {
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => __( 'Security check failed.', 'enigmic-box-projects' ) ], 403 );
        }

        $project_id = absint( $_POST['project_id'] ?? 0 );
        $folder_id  = sanitize_text_field( wp_unslash( $_POST['folder_id'] ?? '' ) );

        $project_context = self::get_project_context( $project_id );
        if ( is_wp_error( $project_context ) ) {
            wp_send_json_error( [ 'message' => $project_context->get_error_message() ], (int) $project_context->get_error_code() ?: 400 );
        }

        $root_folder_id = $project_context['root_folder_id'];
        $requested_id   = $folder_id ?: $root_folder_id;

        try {
            if ( ! self::validate_box_item_access( 'folder', $requested_id, $root_folder_id, $project_id ) ) {
                wp_send_json_error( [ 'message' => __( 'Folder access denied.', 'enigmic-box-projects' ) ], 403 );
            }

            $items = Box_Projects_Box_API::get_folder_items( $requested_id );
            usort( $items, [ __CLASS__, 'sort_items' ] );

            wp_send_json_success( [
                'items'      => $items,
                'folder_id'  => $requested_id,
                'is_root'    => (string) $requested_id === (string) $root_folder_id,
            ] );
        } catch ( RuntimeException $e ) {
            self::log_ajax_error( 'get_folder', $e, [
                'project_id'     => $project_id,
                'requested_id'   => $requested_id,
                'root_folder_id' => $root_folder_id,
                'user_id'        => get_current_user_id(),
            ] );

            $payload = [ 'message' => $e->getMessage() ];
            if ( current_user_can( 'manage_options' ) ) {
                $payload['debug'] = [
                    'project_id'     => $project_id,
                    'requested_id'   => $requested_id,
                    'root_folder_id' => $root_folder_id,
                ];
            }

            wp_send_json_error( $payload, 500 );
        }
    }

    public static function download_file(): void {
        if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
            wp_die( esc_html__( 'Security check failed.', 'enigmic-box-projects' ), '', [ 'response' => 403 ] );
        }

        $project_id = absint( $_GET['project_id'] ?? 0 );
        $file_id    = sanitize_text_field( wp_unslash( $_GET['file_id'] ?? '' ) );
        $file_name  = sanitize_file_name( wp_unslash( $_GET['file_name'] ?? 'download' ) );

        if ( ! $file_id ) {
            wp_die( esc_html__( 'Invalid file request.', 'enigmic-box-projects' ), '', [ 'response' => 400 ] );
        }

        $project_context = self::get_project_context( $project_id );
        if ( is_wp_error( $project_context ) ) {
            wp_die( esc_html( $project_context->get_error_message() ), '', [ 'response' => (int) $project_context->get_error_code() ?: 400 ] );
        }

        try {
            if ( ! self::validate_box_item_access( 'file', $file_id, $project_context['root_folder_id'], $project_id ) ) {
                wp_die( esc_html__( 'File access denied.', 'enigmic-box-projects' ), '', [ 'response' => 403 ] );
            }

            $download_url = Box_Projects_Box_API::get_download_url( $file_id );
            self::stream_download( $download_url, $file_id, $file_name );
        } catch ( RuntimeException $e ) {
            self::log_ajax_error( 'download_file', $e, [
                'project_id' => $project_id,
                'file_id'    => $file_id,
                'user_id'    => get_current_user_id(),
            ] );

            wp_die( esc_html( $e->getMessage() ), '', [ 'response' => 500 ] );
        }
    }

    private static function get_project_context( int $project_id ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( '401', __( 'You must be logged in.', 'enigmic-box-projects' ), [ 'status' => 401 ] );
        }

        $project = get_post( $project_id );
        if ( ! $project || $project->post_type !== Box_Projects_Post_Types::PROJECT_POST_TYPE ) {
            return new WP_Error( '400', __( 'Invalid project.', 'enigmic-box-projects' ), [ 'status' => 400 ] );
        }

        if ( ! Box_Projects_Access::user_can_access_project( get_current_user_id(), $project_id ) ) {
            return new WP_Error( '403', __( 'You do not have access to this project.', 'enigmic-box-projects' ), [ 'status' => 403 ] );
        }

        $root_folder_id = get_post_meta( $project_id, '_box_pro_box_folder_id', true );
        if ( ! $root_folder_id ) {
            return new WP_Error( '400', __( 'This project does not have a Box Folder ID configured.', 'enigmic-box-projects' ), [ 'status' => 400 ] );
        }

        return [
            'project'        => $project,
            'root_folder_id' => (string) $root_folder_id,
        ];
    }

    private static function validate_box_item_access( string $type, string $item_id, string $root_folder_id, int $project_id ): bool {
        if ( ! $item_id || ! $root_folder_id ) {
            return false;
        }

        if ( $type === 'folder' && (string) $item_id === (string) $root_folder_id ) {
            self::mark_validated( $type, $item_id, $project_id );
            return true;
        }

        if ( self::is_validated( $type, $item_id, $project_id ) ) {
            return true;
        }

        $info = $type === 'file'
            ? Box_Projects_Box_API::get_file_info( $item_id )
            : Box_Projects_Box_API::get_folder_info( $item_id );

        $valid = Box_Projects_Box_API::item_is_inside_root( $info, $root_folder_id );
        if ( $valid ) {
            self::mark_validated( $type, $item_id, $project_id );
        }

        return $valid;
    }

    private static function stream_download( string $download_url, string $file_id, string $file_name ): void {
        $tmp = wp_tempnam( 'box-projects-' . $file_id );
        if ( ! $tmp ) {
            throw new RuntimeException( 'Could not create a temporary download file.' );
        }

        $response = wp_remote_get( $download_url, [
            'timeout'  => 60,
            'stream'   => true,
            'filename' => $tmp,
        ] );

        if ( is_wp_error( $response ) ) {
            @unlink( $tmp );
            throw new RuntimeException( 'Download failed: ' . $response->get_error_message() );
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            @unlink( $tmp );
            throw new RuntimeException( 'Download failed. HTTP ' . (int) $code );
        }

        $content_type   = wp_remote_retrieve_header( $response, 'content-type' ) ?: 'application/octet-stream';
        $content_length = wp_remote_retrieve_header( $response, 'content-length' );

        nocache_headers();
        header( 'Content-Type: ' . esc_attr( $content_type ) );
        header( 'Content-Disposition: attachment; filename="' . $file_name . '"' );
        if ( $content_length ) {
            header( 'Content-Length: ' . (int) $content_length );
        }

        readfile( $tmp );
        @unlink( $tmp );
        exit;
    }

    private static function validation_key( string $type, string $item_id, int $project_id ): string {
        return 'box_pro_valid_' . md5( get_current_user_id() . '|' . $project_id . '|' . $type . '|' . $item_id );
    }

    private static function is_validated( string $type, string $item_id, int $project_id ): bool {
        return (bool) get_transient( self::validation_key( $type, $item_id, $project_id ) );
    }

    private static function mark_validated( string $type, string $item_id, int $project_id ): void {
        set_transient( self::validation_key( $type, $item_id, $project_id ), 1, self::VALIDATION_TTL );
    }

    private static function sort_items( array $a, array $b ): int {
        if ( $a['type'] !== $b['type'] ) {
            return $a['type'] === 'folder' ? -1 : 1;
        }

        return strcasecmp( $a['name'], $b['name'] );
    }

    private static function log_ajax_error( string $action, RuntimeException $exception, array $context = [] ): void {
        error_log(
            sprintf(
                'Box Projects %s failed: %s Context: %s',
                $action,
                $exception->getMessage(),
                wp_json_encode( $context )
            )
        );
    }
}
