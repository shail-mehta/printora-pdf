<?php
/**
 * Prepare post HTML for PDF output.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Content
 */
class PRINTORA_Content {

	/**
	 * Formats Dompdf can embed without conversion.
	 *
	 * @var string[]
	 */
	private static $native_mimes = array(
		'image/jpeg',
		'image/jpg',
		'image/png',
		'image/gif',
	);

	/**
	 * Build HTML document for a post.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	public static function build_html( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$title   = get_the_title( $post );
		$content = $post->post_content;
		// Core filter so PDF content matches front-end rendering (shortcodes, blocks, embeds).
		$content = apply_filters( 'the_content', $content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- intentional core hook.
		$content = self::normalize_media( $content );
		$content = self::replace_embeds( $content );

		$thumbnail = '';
		if ( 1 === (int) PRINTORA_Settings::get( 'include_featured', 1 ) && has_post_thumbnail( $post ) ) {
			$img_id    = get_post_thumbnail_id( $post );
			$thumbnail = self::render_image_html( $img_id, $title, 'printora-thumb' );
		}

		$template = PRINTORA_Settings::get( 'pdf_template', 'classic' );
		$template = in_array( $template, PRINTORA_Settings::allowed_pdf_templates(), true ) ? $template : 'classic';

		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$html  = '<!DOCTYPE html><html><head><meta charset="UTF-8" />';
		$html .= '<style>' . self::styles( $template ) . '</style></head>';
		$html .= '<body class="printora-template-' . esc_attr( $template ) . '">';
		$html .= '<div class="printora-sheet">';
		$html .= '<div class="printora-header">';
		$html .= '<p class="printora-site">' . esc_html( $site ) . '</p>';
		$html .= '<h1 class="printora-title">' . esc_html( $title ) . '</h1>';
		$html .= '</div>';
		$html .= $thumbnail;
		$html .= '<div class="printora-content">' . $content . '</div>';
		$html .= '</div></body></html>';

		/**
		 * Filter final PDF HTML.
		 *
		 * @param string  $html HTML.
		 * @param WP_Post $post Post.
		 */
		return apply_filters( 'printora_document_html', $html, $post );
	}

	/**
	 * PDF CSS for a template.
	 *
	 * @param string $template Template slug.
	 * @return string
	 */
	private static function styles( $template = 'classic' ) {
		$shared = '.printora-thumb{margin:0 0 16px;}
		.printora-thumb img,.printora-thumb svg,.printora-content img,.printora-content svg{max-width:100%;height:auto;}
		.printora-embed{padding:8px;border:1px solid #ddd;margin:12px 0;background:#f7f7f7;}
		a{color:#065d8b;text-decoration:underline;}
		figure{margin:12px 0;}
		table{border-collapse:collapse;width:100%;}
		td,th{border:1px solid #ccc;padding:6px;}';

		if ( 'clean' === $template ) {
			return 'body{font-family:DejaVu Sans,sans-serif;font-size:11pt;line-height:1.7;color:#333;margin:0;background:#f3f4f6;}
			.printora-sheet{background:#ffffff;margin:28px;padding:36px 40px;border:1px solid #e5e7eb;}
			.printora-header{margin:0 0 28px;padding:0 0 18px;border-bottom:3px solid #111111;}
			.printora-site{font-size:9pt;color:#6b7280;margin:0 0 12px;text-transform:uppercase;}
			.printora-title{font-size:26pt;margin:0;font-weight:bold;color:#111111;line-height:1.2;}
			.printora-content{color:#374151;}' . $shared;
		}

		if ( 'compact' === $template ) {
			$header_bg = sanitize_hex_color( PRINTORA_Settings::get( 'compact_header_bg', '#1f2937' ) );
			if ( ! $header_bg ) {
				$header_bg = '#1f2937';
			}
			return 'body{font-family:DejaVu Sans,sans-serif;font-size:9.5pt;line-height:1.3;color:#111;margin:10px;background:#ffffff;}
			.printora-sheet{padding:8px;}
			.printora-header{margin:0 0 10px;padding:8px 10px;background:' . $header_bg . ';color:#ffffff;}
			.printora-site{font-size:7.5pt;color:#d1d5db;margin:0 0 4px;}
			.printora-title{font-size:14pt;margin:0;color:#ffffff;font-weight:bold;}
			.printora-thumb{margin:0 0 8px;}
			.printora-content p{margin:0 0 6px;}
			.printora-content h2,.printora-content h3{font-size:11pt;margin:10px 0 4px;}' . $shared;
		}

		/* Classic */
		$border = sanitize_hex_color( PRINTORA_Settings::get( 'classic_border_color', '#b45309' ) );
		if ( ! $border ) {
			$border = '#b45309';
		}
		return 'body{font-family:DejaVu Serif,DejaVu Sans,serif;font-size:12pt;line-height:1.55;color:#1a1a1a;margin:24px;background:#ffffff;}
		.printora-sheet{padding:0 0 0 14px;border-left:6px solid ' . $border . ';}
		.printora-header{margin:0 0 16px;padding:4px 0 12px;}
		.printora-site{font-size:10pt;color:' . $border . ';margin:0 0 6px;font-style:italic;}
		.printora-title{font-size:22pt;margin:0;color:#111111;}
		.printora-content{color:#1a1a1a;}' . $shared;
	}

	/**
	 * Featured / attachment image HTML for PDF.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $alt           Alt text.
	 * @param string $wrap_class    Wrapper class.
	 * @return string
	 */
	public static function render_image_html( $attachment_id, $alt = '', $wrap_class = '' ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}

		$path = get_attached_file( $attachment_id );
		$mime = get_post_mime_type( $attachment_id );

		// Prefer raster data URI (including converted SVG).
		$src = self::attachment_to_data_uri( $attachment_id );
		if ( $src ) {
			$img = '<img src="' . esc_attr( $src ) . '" alt="' . esc_attr( $alt ) . '" />';
			return $wrap_class ? '<p class="' . esc_attr( $wrap_class ) . '">' . $img . '</p>' : $img;
		}

		// SVG fallback: inline markup Dompdf can draw.
		if ( $path && ( 'image/svg+xml' === $mime || preg_match( '/\.svg$/i', $path ) ) ) {
			$svg = self::get_safe_inline_svg( $path );
			if ( $svg ) {
				return $wrap_class ? '<div class="' . esc_attr( $wrap_class ) . '">' . $svg . '</div>' : $svg;
			}
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'full' );
		if ( $url ) {
			$img = '<img src="' . esc_attr( self::absolutize_url( $url ) ) . '" alt="' . esc_attr( $alt ) . '" />';
			return $wrap_class ? '<p class="' . esc_attr( $wrap_class ) . '">' . $img . '</p>' : $img;
		}

		return '';
	}

	/**
	 * Convert img tags to Dompdf-safe sources (all common formats + SVG).
	 *
	 * @param string $html Content HTML.
	 * @return string
	 */
	public static function normalize_media( $html ) {
		if ( '' === $html ) {
			return $html;
		}

		return preg_replace_callback(
			'/<img\b[^>]*>/i',
			static function ( $matches ) {
				$tag = $matches[0];
				if ( ! preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag, $src_match ) ) {
					return $tag;
				}

				$src = html_entity_decode( $src_match[1], ENT_QUOTES );
				$alt = '';
				if ( preg_match( '/\balt=["\']([^"\']*)["\']/i', $tag, $alt_match ) ) {
					$alt = html_entity_decode( $alt_match[1], ENT_QUOTES );
				}

				$attachment_id = self::attachment_id_from_url( $src );
				if ( $attachment_id ) {
					$rendered = self::render_image_html( $attachment_id, $alt );
					if ( $rendered ) {
						return $rendered;
					}
				}

				$data_uri = self::url_to_data_uri( $src );
				if ( $data_uri ) {
					return preg_replace(
						'/\bsrc=["\'][^"\']+["\']/i',
						'src="' . esc_attr( $data_uri ) . '"',
						$tag,
						1
					);
				}

				$path = self::url_to_filesystem_path( $src );
				if ( $path && preg_match( '/\.svg$/i', $path ) ) {
					$svg = self::get_safe_inline_svg( $path );
					if ( $svg ) {
						return $svg;
					}
				}

				return preg_replace(
					'/\bsrc=["\'][^"\']+["\']/i',
					'src="' . esc_attr( self::absolutize_url( $src ) ) . '"',
					$tag,
					1
				);
			},
			$html
		);
	}

	/**
	 * Replace iframes/embeds with a visible link block for PDF.
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function replace_embeds( $html ) {
		$html = preg_replace_callback(
			'/<iframe\b[^>]*>.*?<\/iframe>/is',
			static function ( $m ) {
				$src = '';
				if ( preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $m[0], $src_match ) ) {
					$src = esc_url( self::absolutize_url( html_entity_decode( $src_match[1], ENT_QUOTES ) ) );
				}
				if ( '' === $src ) {
					return '';
				}
				return '<p class="printora-embed">' . esc_html__( 'Embedded content:', 'printora-pdf' ) . ' <a href="' . $src . '">' . esc_html( $src ) . '</a></p>';
			},
			$html
		);

		$html = preg_replace_callback(
			'/<embed\b[^>]*>/i',
			static function ( $m ) {
				$src = '';
				if ( preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $m[0], $src_match ) ) {
					$src = esc_url( self::absolutize_url( html_entity_decode( $src_match[1], ENT_QUOTES ) ) );
				}
				if ( '' === $src ) {
					return '';
				}
				return '<p class="printora-embed">' . esc_html__( 'Embedded content:', 'printora-pdf' ) . ' <a href="' . $src . '">' . esc_html( $src ) . '</a></p>';
			},
			$html
		);

		return $html;
	}

	/**
	 * Attachment ID from image URL.
	 *
	 * @param string $url URL.
	 * @return int
	 */
	public static function attachment_id_from_url( $url ) {
		$url = self::absolutize_url( $url );
		$url = strtok( $url, '?' );

		if ( function_exists( 'attachment_url_to_postid' ) ) {
			$id = attachment_url_to_postid( $url );
			if ( $id ) {
				return (int) $id;
			}

			$clean = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $url );
			if ( $clean !== $url ) {
				$id = attachment_url_to_postid( $clean );
				if ( $id ) {
					return (int) $id;
				}
			}
		}

		return 0;
	}

	/**
	 * Build data URI from attachment file.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	public static function attachment_to_data_uri( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}

		$path = get_attached_file( $attachment_id );
		if ( ! $path || ! file_exists( $path ) ) {
			return '';
		}

		return self::file_to_data_uri( $path, get_post_mime_type( $attachment_id ) );
	}

	/**
	 * Map URL to local file and encode as data URI.
	 *
	 * @param string $url Image URL.
	 * @return string
	 */
	public static function url_to_data_uri( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}

		if ( 0 === strpos( $url, 'data:image/' ) ) {
			return $url;
		}

		$path = self::url_to_filesystem_path( $url );
		if ( $path ) {
			return self::file_to_data_uri( $path );
		}

		return '';
	}

	/**
	 * Resolve uploads URL to filesystem path.
	 *
	 * @param string $url Image URL.
	 * @return string
	 */
	public static function url_to_filesystem_path( $url ) {
		$uploads = wp_upload_dir();
		if ( empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
			return '';
		}

		$url         = self::absolutize_url( $url );
		$baseurl     = untrailingslashit( set_url_scheme( $uploads['baseurl'] ) );
		$url_no_qs   = strtok( $url, '?' );
		$url_no_qs   = set_url_scheme( $url_no_qs );
		$baseurl_alt = set_url_scheme( $baseurl, 'http' );
		$baseurl_ssl = set_url_scheme( $baseurl, 'https' );

		$candidates = array( $baseurl, $baseurl_alt, $baseurl_ssl );
		foreach ( $candidates as $base ) {
			$base = untrailingslashit( $base );
			if ( 0 === strpos( $url_no_qs, $base ) ) {
				$relative = substr( $url_no_qs, strlen( $base ) );
				$path     = wp_normalize_path( $uploads['basedir'] . $relative );
				if ( file_exists( $path ) ) {
					return $path;
				}
			}
		}

		return '';
	}

	/**
	 * Detect mime type for a file.
	 *
	 * @param string $path Path.
	 * @param string $hint Optional mime hint.
	 * @return string
	 */
	public static function detect_mime( $path, $hint = '' ) {
		if ( is_string( $hint ) && 0 === strpos( $hint, 'image/' ) ) {
			return $hint;
		}

		$mime = '';
		if ( function_exists( 'mime_content_type' ) ) {
			$detected = mime_content_type( $path );
			if ( is_string( $detected ) ) {
				$mime = $detected;
			}
		}
		if ( ! $mime && function_exists( 'wp_check_filetype' ) ) {
			$check = wp_check_filetype( $path );
			$mime  = ! empty( $check['type'] ) ? $check['type'] : '';
		}
		if ( ! $mime && preg_match( '/\.svg$/i', $path ) ) {
			$mime = 'image/svg+xml';
		}

		return $mime;
	}

	/**
	 * Encode image file as Dompdf-safe data URI.
	 * Native: JPEG/PNG/GIF. Others (WebP, AVIF, BMP, TIFF, SVG, …) converted to PNG when possible.
	 *
	 * @param string $path Absolute file path.
	 * @param string $mime_hint Optional mime.
	 * @return string
	 */
	public static function file_to_data_uri( $path, $mime_hint = '' ) {
		$path = wp_normalize_path( $path );
		if ( ! $path || ! is_readable( $path ) ) {
			return '';
		}

		$mime = self::detect_mime( $path, $mime_hint );

		// Convert anything Dompdf may reject (incl. SVG/WebP/AVIF/BMP/TIFF).
		$needs_convert = ! in_array( $mime, self::$native_mimes, true )
			|| preg_match( '/\.(svg|webp|avif|bmp|tiff?|ico|heic|heif)$/i', $path );

		if ( $needs_convert ) {
			$converted = self::convert_to_png_binary( $path, $mime );
			if ( $converted ) {
				return 'data:image/png;base64,' . base64_encode( $converted );
			}

			// SVG without rasterizer: use svg+xml data URI (Dompdf may still render).
			if ( 'image/svg+xml' === $mime || preg_match( '/\.svg$/i', $path ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$svg = file_get_contents( $path );
				if ( is_string( $svg ) && '' !== $svg ) {
					$svg = self::sanitize_svg_string( $svg );
					return 'data:image/svg+xml;base64,' . base64_encode( $svg );
				}
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$binary = file_get_contents( $path );
		if ( false === $binary || '' === $binary ) {
			return '';
		}

		if ( ! $mime || 0 !== strpos( $mime, 'image/' ) ) {
			$mime = 'image/jpeg';
		}

		return 'data:' . $mime . ';base64,' . base64_encode( $binary );
	}

	/**
	 * Convert image (any common format, including SVG) to PNG binary.
	 *
	 * @param string $path File path.
	 * @param string $mime Mime type.
	 * @return string Empty on failure.
	 */
	public static function convert_to_png_binary( $path, $mime = '' ) {
		$mime = $mime ? $mime : self::detect_mime( $path );

		// 1) Imagick — best for SVG and uncommon formats.
		$imagick_png = self::convert_with_imagick( $path );
		if ( $imagick_png ) {
			return $imagick_png;
		}

		// 2) WP_Image_Editor (GD/Imagick via WordPress).
		if ( function_exists( 'wp_get_image_editor' ) && 'image/svg+xml' !== $mime && ! preg_match( '/\.svg$/i', $path ) ) {
			$editor = wp_get_image_editor( $path );
			if ( ! is_wp_error( $editor ) ) {
				$tmp = wp_tempnam( 'printora-' );
				if ( $tmp ) {
					$result = $editor->save( $tmp, 'image/png' );
					if ( ! is_wp_error( $result ) && ! empty( $result['path'] ) && file_exists( $result['path'] ) ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
						$png = file_get_contents( $result['path'] );
						// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
						@unlink( $result['path'] );
						if ( $tmp !== $result['path'] && file_exists( $tmp ) ) {
							// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
							@unlink( $tmp );
						}
						if ( is_string( $png ) && '' !== $png ) {
							return $png;
						}
					}
					if ( file_exists( $tmp ) ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
						@unlink( $tmp );
					}
				}
			}
		}

		// 3) GD for raster formats GD can decode.
		if ( ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagepng' ) ) {
			return '';
		}
		if ( 'image/svg+xml' === $mime || preg_match( '/\.svg$/i', $path ) ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = file_get_contents( $path );
		if ( false === $data ) {
			return '';
		}

		$image = @imagecreatefromstring( $data ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $image ) {
			return '';
		}

		if ( function_exists( 'imagepalettetotruecolor' ) ) {
			imagepalettetotruecolor( $image );
		}
		imagealphablending( $image, true );
		imagesavealpha( $image, true );

		ob_start();
		imagepng( $image );
		$png = ob_get_clean();
		imagedestroy( $image );

		return is_string( $png ) ? $png : '';
	}

	/**
	 * Rasterize with Imagick (SVG + many formats).
	 *
	 * @param string $path File path.
	 * @return string
	 */
	public static function convert_with_imagick( $path ) {
		if ( ! class_exists( 'Imagick' ) ) {
			return '';
		}

		try {
			$imagick = new Imagick();
			$imagick->setResolution( 150, 150 );
			$imagick->readImage( $path );
			$imagick->setImageFormat( 'png' );
			$imagick->setImageBackgroundColor( new ImagickPixel( 'transparent' ) );
			if ( method_exists( $imagick, 'mergeImageLayers' ) ) {
				$imagick = $imagick->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
			}
			$blob = $imagick->getImageBlob();
			$imagick->clear();
			$imagick->destroy();
			return is_string( $blob ) ? $blob : '';
		} catch ( Exception $e ) {
			return '';
		}
	}

	/**
	 * Safe inline SVG for Dompdf.
	 *
	 * @param string $path SVG path.
	 * @return string
	 */
	public static function get_safe_inline_svg( $path ) {
		if ( ! is_readable( $path ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$svg = file_get_contents( $path );
		if ( ! is_string( $svg ) || '' === $svg ) {
			return '';
		}

		$svg = self::sanitize_svg_string( $svg );
		if ( ! preg_match( '/<svg\b/i', $svg ) ) {
			return '';
		}

		// Ensure width so Dompdf lays it out.
		if ( ! preg_match( '/\bwidth=/i', $svg ) ) {
			$svg = preg_replace( '/<svg\b/i', '<svg width="500"', $svg, 1 );
		}

		return $svg;
	}

	/**
	 * Strip scripts/events from SVG before embedding.
	 *
	 * @param string $svg SVG markup.
	 * @return string
	 */
	public static function sanitize_svg_string( $svg ) {
		$svg = preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $svg );
		$svg = preg_replace( '/\son[a-z]+\s*=\s*("|\').*?\1/i', '', $svg );
		$svg = preg_replace( '/xlink:href\s*=\s*("|\')\s*javascript:[^"\']*\1/i', '', $svg );
		return trim( $svg );
	}

	/**
	 * Absolute URL helper.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function absolutize_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		}
		if ( 0 === strpos( $url, '/' ) ) {
			$url = home_url( $url );
		}
		return $url;
	}
}
