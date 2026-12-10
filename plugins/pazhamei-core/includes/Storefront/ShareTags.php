<?php
/**
 * ShareTags: what a link preview shows when someone shares a Pazhamei page.
 *
 * Title: "Pazhamei — Tamil lunch delivery in Chennai" on Home, "<page> — Pazhamei"
 * elsewhere; the "Share description" setting; the "Share image" setting
 * (default: the Home hero photo). Open Graph and Twitter card tags.
 *
 * On WordPress.com, Jetpack prints Open Graph tags itself, so there we only
 * change its tags (filter jetpack_open_graph_tags) and print nothing, which
 * keeps every tag once. Where Jetpack isn't printing them (the local site),
 * this class prints them. The meta description follows the same idea with
 * Jetpack's SEO tools.
 *
 * The noindex tag is not touched (the site is Private until go-live).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

use Pazhamei\Domain\SiteInfo;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Link-preview tags.
 */
final class ShareTags {

	/** Media Library key of the default share image (the Home hero photo). */
	public const DEFAULT_IMAGE_KEY = 'hero-lunch';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'jetpack_open_graph_tags', array( self::class, 'jetpack_tags' ), 20 );
		add_filter( 'jetpack_open_graph_image_default', array( self::class, 'image_url' ) );
		add_filter( 'jetpack_seo_meta_tags', array( self::class, 'jetpack_seo' ), 20 );
		add_action( 'wp_head', array( self::class, 'print_tags' ), 5 );
	}

	/**
	 * Does Jetpack print Open Graph tags on this site?
	 */
	public static function jetpack_prints_og(): bool {
		return function_exists( 'jetpack_og_tags' ) && (bool) apply_filters( 'jetpack_enable_open_graph', false );
	}

	/**
	 * Is Jetpack's SEO module printing the meta description?
	 */
	public static function jetpack_prints_description(): bool {
		return class_exists( '\Jetpack_SEO_Utils' ) && method_exists( '\Jetpack_SEO_Utils', 'is_enabled_jetpack_seo' ) && \Jetpack_SEO_Utils::is_enabled_jetpack_seo();
	}

	/**
	 * Our values for the current page.
	 *
	 * @return array{title: string, description: string, image: string, url: string}
	 */
	public static function values(): array {
		if ( is_front_page() ) {
			$title = SiteInfo::SHARE_TITLE;
			$url   = home_url( '/' );
		} else {
			$title = wp_strip_all_tags( (string) wp_get_document_title() );
			$url   = is_singular() ? (string) get_permalink() : home_url( add_query_arg( array() ) );
		}
		return array(
			'title'       => $title,
			'description' => Settings::site( 'share_description' ),
			'image'       => self::image_url(),
			'url'         => $url,
		);
	}

	/**
	 * The share image's address: the setting, else the Home hero photo, else ''.
	 */
	public static function image_url(): string {
		$id = (int) Settings::get( 'share_image_id' );
		if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
			$id = MediaImporter::find( self::DEFAULT_IMAGE_KEY );
		}
		$url = $id > 0 ? wp_get_attachment_image_url( $id, 'full' ) : false;
		return $url ? (string) $url : '';
	}

	/**
	 * Jetpack's tags with our title, description and image.
	 *
	 * @param array<string, mixed> $tags Jetpack's tags.
	 * @return array<string, mixed>
	 */
	public static function jetpack_tags( $tags ) {
		if ( ! is_array( $tags ) ) {
			return $tags;
		}
		$v = self::values();
		$tags['og:title']            = $v['title'];
		$tags['og:description']      = $v['description'];
		$tags['og:site_name']        = 'Pazhamei';
		$tags['twitter:title']       = $v['title'];
		$tags['twitter:description'] = $v['description'];
		if ( '' !== $v['image'] ) {
			$tags['og:image']      = $v['image'];
			$tags['twitter:image'] = $v['image'];
			$tags['twitter:card']  = 'summary_large_image';
			unset( $tags['og:image:width'], $tags['og:image:height'], $tags['og:image:alt'] );
		}
		return $tags;
	}

	/**
	 * Jetpack SEO's meta tags with our description.
	 *
	 * @param array<string, string> $tags Jetpack SEO's tags.
	 * @return array<string, string>
	 */
	public static function jetpack_seo( $tags ) {
		if ( is_array( $tags ) ) {
			$tags['description'] = self::values()['description'];
		}
		return $tags;
	}

	/**
	 * Print the tags when Jetpack doesn't.
	 */
	public static function print_tags(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}
		$v = self::values();
		if ( ! self::jetpack_prints_description() ) {
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $v['description'] ) );
		}
		if ( self::jetpack_prints_og() ) {
			return; // Jetpack prints them, with our values (jetpack_tags).
		}
		$tags = array(
			'og:type'             => 'website',
			'og:site_name'        => 'Pazhamei',
			'og:title'            => $v['title'],
			'og:description'      => $v['description'],
			'og:url'              => $v['url'],
			'og:locale'           => 'en_IN',
			'twitter:card'        => '' !== $v['image'] ? 'summary_large_image' : 'summary',
			'twitter:title'       => $v['title'],
			'twitter:description' => $v['description'],
		);
		if ( '' !== $v['image'] ) {
			$tags['og:image']      = $v['image'];
			$tags['twitter:image'] = $v['image'];
		}
		foreach ( $tags as $property => $content ) {
			$attr = 0 === strpos( $property, 'twitter:' ) ? 'name' : 'property';
			printf( "<meta %s=\"%s\" content=\"%s\" />\n", $attr, esc_attr( $property ), esc_attr( $content ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr is a fixed word.
		}
	}
}
