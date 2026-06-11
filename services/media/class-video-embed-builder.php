<?php
/**
 * Builds responsive embed HTML for Vimeo and Google Drive videos.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\Media;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts share URLs into lesson-ready embed markup.
 */
final class Video_Embed_Builder {

	/**
	 * @param string $url      Original share URL.
	 * @param string $provider vimeo|drive.
	 */
	public function build_embed_html( string $url, string $provider ): string {
		$embed_url = $this->resolve_embed_url( $url, $provider );

		if ( '' === $embed_url ) {
			return sprintf(
				'<p><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
				esc_url( $url ),
				esc_html( $url )
			);
		}

		return sprintf(
			'<div class="tas-video-embed"><iframe src="%s" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy" title="%s"></iframe></div>',
			esc_url( $embed_url ),
			esc_attr__( 'Video de la lección', 'tucursillo-academic-system' )
		);
	}

	private function resolve_embed_url( string $url, string $provider ): string {
		if ( Video_Link_Validator::PROVIDER_VIMEO === $provider ) {
			return $this->vimeo_embed_url( $url );
		}

		if ( Video_Link_Validator::PROVIDER_DRIVE === $provider ) {
			return $this->drive_embed_url( $url );
		}

		return '';
	}

	private function vimeo_embed_url( string $url ): string {
		if ( preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/', $url, $matches ) ) {
			return 'https://player.vimeo.com/video/' . $matches[1];
		}

		return '';
	}

	private function drive_embed_url( string $url ): string {
		if ( preg_match( '/\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $matches ) ) {
			return 'https://drive.google.com/file/d/' . $matches[1] . '/preview';
		}

		if ( preg_match( '/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches ) ) {
			return 'https://drive.google.com/file/d/' . $matches[1] . '/preview';
		}

		return '';
	}
}
