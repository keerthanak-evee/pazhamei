<?php
/**
 * ManageMenuController: REST routes of the Menus screens in /manage.
 *
 *   POST /wp-json/pz/v1/manage/menu    { op, ... }  (see Services\ManageMenus::OPS)
 *   POST /wp-json/pz/v1/manage/media   multipart: file, kind = image | pdf
 *
 * Every route needs a "wp_rest" nonce AND the capability pz_manage_menu. The
 * media route saves one photo or PDF in the Media Library (8 MB at most, type
 * checked on the server) and answers with its ID, so the form can send it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Services\ManageMenus;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu routes of the admin portal.
 */
final class ManageMenuController {

	/**
	 * Register on rest_api_init.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Route table.
	 */
	public static function routes(): void {
		register_rest_route(
			Guard::NAMESPACE,
			'/manage/menu',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'menu' ),
				'permission_callback' => Guard::needs( 'pz_manage_menu' ),
			)
		);
		register_rest_route(
			Guard::NAMESPACE,
			'/manage/media',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'media' ),
				'permission_callback' => Guard::needs( 'pz_manage_menu' ),
			)
		);
	}

	/**
	 * Run one menu action.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function menu( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$in = (array) $request->get_json_params();
				return array( 'message' => ManageMenus::run( (string) ( $in['op'] ?? '' ), $in, Guard::actor() ) );
			}
		);
	}

	/**
	 * Save an uploaded photo or PDF.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function media( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$kind = 'pdf' === (string) $request->get_param( 'kind' ) ? 'pdf' : 'image';
				$file = (array) ( $request->get_file_params()['file'] ?? array() );
				return ManageMenus::upload( $file, $kind );
			}
		);
	}
}
