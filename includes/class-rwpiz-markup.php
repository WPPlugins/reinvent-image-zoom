<?php
/**
 * Adds the full-size file and its size to library images in post content, so the zoom shows sharp detail.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content markup.
 */
class Rwpiz_Markup {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'content' ), 99 );
	}

	/**
	 * Whether this request shows the public site.
	 *
	 * @return bool
	 */
	public static function is_front() {
		return ! is_admin() && ! wp_doing_ajax() && ! is_feed() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * Add data-rwpiz-full, -w and -h to every library image (class wp-image-<id>) in the content.
	 *
	 * The saved post isn't changed; only the page output is.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function content( $content ) {
		if ( ! self::is_front() || ! class_exists( 'WP_HTML_Tag_Processor' ) || ! is_string( $content ) || false === stripos( $content, '<img' ) ) {
			return $content;
		}
		$settings = Rwpiz_Settings::all();
		if ( ! $settings['images'] && ! $settings['galleries'] ) {
			return $content;
		}
		if ( ! preg_match_all( '/wp-image-(\d+)/', $content, $matches ) ) {
			return $content;
		}
		$ids = array_unique( array_map( 'intval', $matches[1] ) );
		update_meta_cache( 'post', $ids );
		_prime_post_caches( $ids, false, false );

		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( 'img' ) ) {
			$class = (string) $tags->get_attribute( 'class' );
			if ( ! preg_match( '/(?:^|\s)wp-image-(\d+)(?:\s|$)/', $class, $m ) || null !== $tags->get_attribute( 'data-rwpiz-full' ) ) {
				continue;
			}
			$full = self::full( (int) $m[1] );
			if ( ! $full ) {
				continue;
			}
			$tags->set_attribute( 'data-rwpiz-full', $full['url'] );
			$tags->set_attribute( 'data-rwpiz-w', (string) $full['width'] );
			$tags->set_attribute( 'data-rwpiz-h', (string) $full['height'] );
		}
		return $tags->get_updated_html();
	}

	/**
	 * The full-size file of an image attachment.
	 *
	 * @param int $id Attachment ID.
	 * @return array{url:string,width:int,height:int}|null
	 */
	public static function full( $id ) {
		if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $src || empty( $src[0] ) || (int) $src[1] < 1 || (int) $src[2] < 1 ) {
			return null;
		}
		return array(
			'url'    => (string) $src[0],
			'width'  => (int) $src[1],
			'height' => (int) $src[2],
		);
	}
}
