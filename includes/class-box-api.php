<?php
/**
 * Box API wrapper for Box Projects.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Box_Projects_Box_API {

    private const TOKEN_URL = 'https://api.box.com/oauth2/token';
    private const API_BASE = 'https://api.box.com/2.0';
    private const TOKEN_TRANSIENT = 'box_pro_access_token';

    public static function get_access_token(): string {
        $cached = get_transient( self::TOKEN_TRANSIENT );
        if ( $cached ) {
            return (string) $cached;
        }

        return self::request_access_token();
    }

    public static function get_folder_items( string $folder_id ): array {
        $url = self::API_BASE . '/folders/' . rawurlencode( $folder_id ) . '/items'
            . '?fields=id,name,type,size,modified_at'
            . '&limit=200';

        $body = self::request_json( 'GET', $url );
        $items = $body['entries'] ?? [];

        return array_map( [ __CLASS__, 'normalize_item' ], $items );
    }

    public static function get_folder_info( string $folder_id ): array {
        $url = self::API_BASE . '/folders/' . rawurlencode( $folder_id )
            . '?fields=id,name,path_collection';

        return self::request_json( 'GET', $url );
    }

    public static function get_file_info( string $file_id ): array {
        $url = self::API_BASE . '/files/' . rawurlencode( $file_id )
            . '?fields=id,name,path_collection,size,modified_at';

        return self::request_json( 'GET', $url );
    }

    public static function get_download_url( string $file_id ): string {
        $token = self::get_access_token();
        $url   = self::API_BASE . '/files/' . rawurlencode( $file_id ) . '/content';

        $response = wp_remote_get( $url, [
            'headers'     => [ 'Authorization' => 'Bearer ' . $token ],
            'timeout'     => 20,
            'redirection' => 0,
        ] );

        if ( is_wp_error( $response ) ) {
            throw new RuntimeException( 'Box download request failed: ' . $response->get_error_message() );
        }

        $location = wp_remote_retrieve_header( $response, 'location' );
        if ( ! $location ) {
            $code = wp_remote_retrieve_response_code( $response );
            throw new RuntimeException( 'Box did not return a download URL. HTTP ' . (int) $code );
        }

        return (string) $location;
    }

    public static function item_is_inside_root( array $item_info, string $root_folder_id ): bool {
        if ( empty( $item_info['id'] ) || ! $root_folder_id ) {
            return false;
        }

        if ( (string) $item_info['id'] === (string) $root_folder_id ) {
            return true;
        }

        $entries = $item_info['path_collection']['entries'] ?? [];
        foreach ( $entries as $entry ) {
            if ( isset( $entry['id'] ) && (string) $entry['id'] === (string) $root_folder_id ) {
                return true;
            }
        }

        return false;
    }

    public static function format_size( int $bytes ): string {
        if ( $bytes >= 1073741824 ) {
            return round( $bytes / 1073741824, 2 ) . ' GB';
        }
        if ( $bytes >= 1048576 ) {
            return round( $bytes / 1048576, 1 ) . ' MB';
        }
        if ( $bytes >= 1024 ) {
            return round( $bytes / 1024 ) . ' KB';
        }
        return $bytes . ' B';
    }

    private static function request_access_token(): string {
        $client_id     = get_option( 'box_pro_client_id', '' );
        $client_secret = get_option( 'box_pro_client_secret', '' );
        $enterprise_id = get_option( 'box_pro_enterprise_id', '' );

        if ( ! $client_id || ! $client_secret || ! $enterprise_id ) {
            throw new RuntimeException( 'Box API credentials are not configured.' );
        }

        $response = wp_remote_post( self::TOKEN_URL, [
            'body' => [
                'grant_type'       => 'client_credentials',
                'client_id'        => $client_id,
                'client_secret'    => $client_secret,
                'box_subject_type' => 'enterprise',
                'box_subject_id'   => $enterprise_id,
            ],
            'timeout' => 20,
        ] );

        if ( is_wp_error( $response ) ) {
            throw new RuntimeException( 'Box token request failed: ' . $response->get_error_message() );
        }

        $code     = wp_remote_retrieve_response_code( $response );
        $raw_body = wp_remote_retrieve_body( $response );
        $body     = json_decode( $raw_body, true );
        if ( empty( $body['access_token'] ) ) {
            $message = is_array( $body )
                ? ( $body['error_description'] ?? $body['error'] ?? 'Unknown Box authentication error.' )
                : 'Box returned an unreadable authentication response.';
            throw new RuntimeException( 'Box authentication failed (HTTP ' . (int) $code . '): ' . $message );
        }

        set_transient( self::TOKEN_TRANSIENT, $body['access_token'], 55 * MINUTE_IN_SECONDS );
        return (string) $body['access_token'];
    }

    private static function request_json( string $method, string $url ): array {
        $token = self::get_access_token();
        $args = [
            'method'  => $method,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 20,
        ];

        $response = wp_remote_request( $url, $args );
        if ( is_wp_error( $response ) ) {
            throw new RuntimeException( 'Box API request failed: ' . $response->get_error_message() );
        }

        $code       = wp_remote_retrieve_response_code( $response );
        $raw_body   = wp_remote_retrieve_body( $response );
        $body       = json_decode( $raw_body, true );
        $request_id = wp_remote_retrieve_header( $response, 'box-request-id' );

        if ( $code < 200 || $code >= 300 ) {
            $message = is_array( $body )
                ? ( $body['message'] ?? $body['error_description'] ?? $body['error'] ?? 'Unknown Box API error.' )
                : 'Box returned an unreadable API response.';

            $details = 'Box API error (HTTP ' . (int) $code . '): ' . $message;
            if ( $request_id ) {
                $details .= ' Box request ID: ' . $request_id;
            }

            throw new RuntimeException( $details );
        }

        return is_array( $body ) ? $body : [];
    }

    private static function normalize_item( array $item ): array {
        $size = (int) ( $item['size'] ?? 0 );

        return [
            'id'             => (string) ( $item['id'] ?? '' ),
            'name'           => (string) ( $item['name'] ?? '' ),
            'type'           => (string) ( $item['type'] ?? 'file' ),
            'size'           => $size,
            'size_human'     => ( $item['type'] ?? '' ) === 'file' ? self::format_size( $size ) : '',
            'modified_at'    => (string) ( $item['modified_at'] ?? '' ),
            'modified_human' => ! empty( $item['modified_at'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $item['modified_at'] ) ) : '',
        ];
    }
}
