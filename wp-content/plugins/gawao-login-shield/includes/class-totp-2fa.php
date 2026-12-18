<?php
/**
 * Gawao Login Shield & 2FA — Pure-PHP RFC 6238 TOTP Two-Factor Auth + Backup Codes + ISO 18004 Inline SVG QR
 *
 * Features:
 * - Zero external libraries and zero 3rd-party QR image APIs (100% local ISO/IEC 18004 SVG QR generator).
 * - Pure-PHP Base32 secret generation + RFC 6238 HMAC-SHA1 6-digit TOTP verification (±1 30s tolerance).
 * - Replay-attack protection recording the last accepted 30-second time-slice in usermeta.
 * - 10 single-use 8-character Backup Recovery Codes stored hashed via `wp_hash_password()`.
 * - Two-step login challenge screen on `wp-login.php` using ephemeral server-side transient tokens (0 guest cookies!).
 * - Clean coexistence guard when Gawao Theme per-user 2FA is already enabled on an account.
 *
 * @package Gawao_Login_Shield
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Self-contained Pure-PHP ISO/IEC 18004 QR Code Matrix & Inline SVG Generator (Byte Mode, Versions 1–10, Level L).
 */
final class Gawao_Login_Shield_QR_SVG {

	/**
	 * Version capacity table for Error Correction Level L:
	 * `[ total_data_bytes, ec_codewords_per_block, num_blocks_group1, data_cw_group1, num_blocks_group2, data_cw_group2 ]`
	 *
	 * @var array<int,int[]>
	 */
	private static $version_table = array(
		1  => array( 19, 7, 1, 19, 0, 0 ),
		2  => array( 34, 10, 1, 34, 0, 0 ),
		3  => array( 55, 15, 1, 55, 0, 0 ),
		4  => array( 80, 20, 1, 80, 0, 0 ),
		5  => array( 108, 26, 1, 108, 0, 0 ),
		6  => array( 136, 18, 2, 68, 0, 0 ),
		7  => array( 156, 20, 2, 78, 0, 0 ),
		8  => array( 194, 24, 2, 97, 0, 0 ),
		9  => array( 232, 30, 2, 116, 0, 0 ),
		10 => array( 274, 18, 2, 68, 2, 69 ),
	);

	/**
	 * Alignment pattern center coordinates for Versions 1–10.
	 *
	 * @var array<int,int[]>
	 */
	private static $alignment_coords = array(
		1  => array(),
		2  => array( 6, 18 ),
		3  => array( 6, 22 ),
		4  => array( 6, 26 ),
		5  => array( 6, 30 ),
		6  => array( 6, 34 ),
		7  => array( 6, 22, 38 ),
		8  => array( 6, 24, 42 ),
		9  => array( 6, 26, 46 ),
		10 => array( 6, 28, 50 ),
	);

	/**
	 * GF(256) exp table (`0x11D` primitive polynomial).
	 *
	 * @var int[]|null
	 */
	private static $gf_exp = null;

	/**
	 * GF(256) log table.
	 *
	 * @var int[]|null
	 */
	private static $gf_log = null;

	/**
	 * Render an inline `<svg>` QR code for `$text` (up to 271 bytes, ideal for `otpauth://totp/...` URIs).
	 *
	 * @param string $text     Payload string (`otpauth://...`).
	 * @param int    $pixel_px Display width/height in pixels.
	 * @return string SVG markup (or empty string if payload exceeds Version 10 capacity).
	 */
	public static function render_svg( $text, $pixel_px = 184 ) {
		$matrix = self::encode_matrix( (string) $text );
		if ( empty( $matrix ) ) {
			return '';
		}

		$size       = count( $matrix );
		$quiet      = 3;
		$total_size = $size + ( $quiet * 2 );
		$path_parts = array();

		for ( $r = 0; $r < $size; $r++ ) {
			$y = $r + $quiet;
			$c = 0;
			while ( $c < $size ) {
				if ( 1 === $matrix[ $r ][ $c ] ) {
					$run = 1;
					while ( ( $c + $run ) < $size && 1 === $matrix[ $r ][ $c + $run ] ) {
						$run++;
					}
					$x            = $c + $quiet;
					$path_parts[] = 'M' . $x . ',' . $y . 'h' . $run . 'v1h-' . $run . 'z';
					$c           += $run;
				} else {
					$c++;
				}
			}
		}

		$d        = implode( '', $path_parts );
		$pixel_px = max( 96, min( 512, (int) $pixel_px ) );

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges" role="img" aria-label="Authenticator 2FA QR Code"><rect width="%1$d" height="%1$d" fill="#ffffff" rx="2"/><path d="%3$s" fill="#0f172a"/></svg>',
			$total_size,
			$pixel_px,
			$d
		);
	}

	/**
	 * Encode a byte string into a 2D QR module matrix (`0` = light, `1` = dark).
	 *
	 * @param string $data Raw byte payload.
	 * @return array<int,array<int,int>>
	 */
	public static function encode_matrix( $data ) {
		$len = strlen( $data );
		if ( 0 === $len || $len > 271 ) {
			return array();
		}

		// 1. Select minimum QR version (1..10) that fits Byte mode (`4` mode bits + `8/16` len bits + `8*len`).
		$version = 0;
		foreach ( self::$version_table as $ver => $spec ) {
			$count_bits = ( $ver <= 9 ) ? 8 : 16;
			$max_bytes  = intdiv( ( $spec[0] * 8 ) - 4 - $count_bits, 8 );
			if ( $len <= $max_bytes ) {
				$version = $ver;
				break;
			}
		}
		if ( 0 === $version ) {
			return array();
		}

		$spec       = self::$version_table[ $version ];
		$total_dcw  = $spec[0];
		$count_bits = ( $version <= 9 ) ? 8 : 16;

		// 2. Build bit stream: Mode 0100 (Byte) + length + payload + terminator + byte alignment + 0xEC/0x11 padding.
		$bits  = '0100';
		$bits .= str_pad( decbin( $len ), $count_bits, '0', STR_PAD_LEFT );
		for ( $i = 0; $i < $len; $i++ ) {
			$bits .= str_pad( decbin( ord( $data[ $i ] ) ), 8, '0', STR_PAD_LEFT );
		}

		$max_bits = $total_dcw * 8;
		$term     = min( 4, $max_bits - strlen( $bits ) );
		if ( $term > 0 ) {
			$bits .= str_repeat( '0', $term );
		}
		if ( 0 !== ( strlen( $bits ) % 8 ) ) {
			$bits .= str_repeat( '0', 8 - ( strlen( $bits ) % 8 ) );
		}

		$codewords = array();
		$bit_len   = strlen( $bits );
		for ( $i = 0; $i < $bit_len; $i += 8 ) {
			$codewords[] = bindec( substr( $bits, $i, 8 ) );
		}

		$pad_bytes = array( 0xEC, 0x11 );
		$pad_idx   = 0;
		while ( count( $codewords ) < $total_dcw ) {
			$codewords[] = $pad_bytes[ $pad_idx % 2 ];
			$pad_idx++;
		}

		// 3. Split into blocks, compute Reed-Solomon EC codewords, and interleave.
		$ec_len      = $spec[1];
		$data_blocks = array();
		$ec_blocks   = array();
		$offset      = 0;

		for ( $b = 0; $b < $spec[2]; $b++ ) {
			$blk           = array_slice( $codewords, $offset, $spec[3] );
			$offset       += $spec[3];
			$data_blocks[] = $blk;
			$ec_blocks[]   = self::rs_encode( $blk, $ec_len );
		}
		for ( $b = 0; $b < $spec[4]; $b++ ) {
			$blk           = array_slice( $codewords, $offset, $spec[5] );
			$offset       += $spec[5];
			$data_blocks[] = $blk;
			$ec_blocks[]   = self::rs_encode( $blk, $ec_len );
		}

		$final_cw = array();
		$max_dlen = max( $spec[3], $spec[5] );
		for ( $col = 0; $col < $max_dlen; $col++ ) {
			foreach ( $data_blocks as $blk ) {
				if ( isset( $blk[ $col ] ) ) {
					$final_cw[] = $blk[ $col ];
				}
			}
		}
		for ( $col = 0; $col < $ec_len; $col++ ) {
			foreach ( $ec_blocks as $eblk ) {
				$final_cw[] = $eblk[ $col ];
			}
		}

		$stream_bits = array();
		foreach ( $final_cw as $cw ) {
			for ( $bit = 7; $bit >= 0; $bit-- ) {
				$stream_bits[] = ( $cw >> $bit ) & 1;
			}
		}

		// 4. Construct base matrix & function-pattern reservation mask.
		$size     = 17 + ( 4 * $version );
		$matrix   = array_fill( 0, $size, array_fill( 0, $size, 0 ) );
		$reserved = array_fill( 0, $size, array_fill( 0, $size, false ) );

		self::place_finder( $matrix, $reserved, 0, 0, $size );
		self::place_finder( $matrix, $reserved, 0, $size - 7, $size );
		self::place_finder( $matrix, $reserved, $size - 7, 0, $size );

		// Alignment patterns.
		$ap = self::$alignment_coords[ $version ];
		foreach ( $ap as $ar ) {
			foreach ( $ap as $ac ) {
				if ( ( $ar <= 8 && $ac <= 8 ) || ( $ar <= 8 && $ac >= $size - 9 ) || ( $ar >= $size - 9 && $ac <= 8 ) ) {
					continue;
				}
				self::place_alignment( $matrix, $reserved, $ar, $ac );
			}
		}

		// Timing patterns.
		for ( $i = 8; $i < $size - 8; $i++ ) {
			$val = ( 0 === ( $i % 2 ) ) ? 1 : 0;
			if ( ! $reserved[6][ $i ] ) {
				$matrix[6][ $i ]   = $val;
				$reserved[6][ $i ] = true;
			}
			if ( ! $reserved[ $i ][6] ) {
				$matrix[ $i ][6]   = $val;
				$reserved[ $i ][6] = true;
			}
		}

		// Dark module & Format Information reservations.
		$matrix[ $size - 8 ][8]   = 1;
		$reserved[ $size - 8 ][8] = true;

		for ( $i = 0; $i < 9; $i++ ) {
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$reserved[8][ $size - 1 - $i ] = true;
			$reserved[ $size - 1 - $i ][8] = true;
		}

		// Version Information (Versions 7–10).
		if ( $version >= 7 ) {
			$vinfo = self::compute_version_bits( $version );
			for ( $i = 0; $i < 18; $i++ ) {
				$bit                      = ( $vinfo >> $i ) & 1;
				$a                        = intdiv( $i, 3 );
				$m                        = $i % 3;
				$matrix[ $size - 11 + $m ][ $a ]   = $bit;
				$reserved[ $size - 11 + $m ][ $a ] = true;
				$matrix[ $a ][ $size - 11 + $m ]   = $bit;
				$reserved[ $a ][ $size - 11 + $m ] = true;
			}
		}

		// 5. Place data bits in upward/downward 2-column zig-zag.
		$bit_idx   = 0;
		$bit_total = count( $stream_bits );
		$upward    = true;

		for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5; // Skip vertical timing column.
			}
			for ( $step = 0; $step < $size; $step++ ) {
				$r = $upward ? ( $size - 1 - $step ) : $step;
				for ( $dx = 0; $dx < 2; $dx++ ) {
					$c = $right - $dx;
					if ( ! $reserved[ $r ][ $c ] ) {
						$matrix[ $r ][ $c ] = ( $bit_idx < $bit_total ) ? $stream_bits[ $bit_idx ] : 0;
						$bit_idx++;
					}
				}
			}
			$upward = ! $upward;
		}

		// 6. Evaluate all 8 ISO masks and pick the lowest penalty matrix.
		$best_matrix  = null;
		$best_penalty = PHP_INT_MAX;

		for ( $mask_id = 0; $mask_id < 8; $mask_id++ ) {
			$candidate = $matrix;
			for ( $r = 0; $r < $size; $r++ ) {
				for ( $c = 0; $c < $size; $c++ ) {
					if ( ! $reserved[ $r ][ $c ] && self::mask_bit( $mask_id, $r, $c ) ) {
						$candidate[ $r ][ $c ] ^= 1;
					}
				}
			}
			self::write_format_bits( $candidate, $size, $mask_id );
			$penalty = self::score_penalty( $candidate, $size );
			if ( $penalty < $best_penalty ) {
				$best_penalty = $penalty;
				$best_matrix  = $candidate;
			}
		}

		return $best_matrix;
	}

	/**
	 * Initialize GF(256) log/antilog lookup tables (`0x11D`).
	 *
	 * @return void
	 */
	private static function init_gf() {
		if ( null !== self::$gf_exp ) {
			return;
		}
		self::$gf_exp = array_fill( 0, 512, 0 );
		self::$gf_log = array_fill( 0, 256, 0 );
		$x            = 1;
		for ( $i = 0; $i < 255; $i++ ) {
			self::$gf_exp[ $i ]       = $x;
			self::$gf_exp[ $i + 255 ] = $x;
			self::$gf_log[ $x ]       = $i;
			$x                      <<= 1;
			if ( $x & 0x100 ) {
				$x ^= 0x11D;
			}
		}
	}

	/**
	 * Multiply two elements in GF(256).
	 *
	 * @param int $a First byte.
	 * @param int $b Second byte.
	 * @return int
	 */
	private static function gf_mul( $a, $b ) {
		if ( 0 === $a || 0 === $b ) {
			return 0;
		}
		return self::$gf_exp[ self::$gf_log[ $a ] + self::$gf_log[ $b ] ];
	}

	/**
	 * Compute Reed-Solomon error correction codewords for a data block.
	 *
	 * @param int[] $data   Data codewords.
	 * @param int   $ec_len Number of EC codewords.
	 * @return int[]
	 */
	private static function rs_encode( array $data, $ec_len ) {
		self::init_gf();

		// Build generator polynomial `(x - alpha^0)(x - alpha^1)...(x - alpha^{ec_len-1})`.
		$gen = array( 1 );
		for ( $i = 0; $i < $ec_len; $i++ ) {
			$next = array_fill( 0, count( $gen ) + 1, 0 );
			$root = self::$gf_exp[ $i ];
			foreach ( $gen as $idx => $coef ) {
				$next[ $idx ]     ^= $coef;
				$next[ $idx + 1 ] ^= self::gf_mul( $coef, $root );
			}
			$gen = $next;
		}

		$rem = array_fill( 0, $ec_len, 0 );
		foreach ( $data as $byte ) {
			$factor = $byte ^ array_shift( $rem );
			$rem[]  = 0;
			for ( $j = 0; $j < $ec_len; $j++ ) {
				$rem[ $j ] ^= self::gf_mul( $gen[ $j + 1 ], $factor );
			}
		}
		return $rem;
	}

	/**
	 * Place a 7x7 finder pattern + 1-module white separator.
	 *
	 * @param array<int,array<int,int>>  $matrix   QR matrix.
	 * @param array<int,array<int,bool>> $reserved Reserved mask.
	 * @param int                        $row      Top row.
	 * @param int                        $col      Left col.
	 * @param int                        $size     Matrix size.
	 * @return void
	 */
	private static function place_finder( array &$matrix, array &$reserved, $row, $col, $size ) {
		for ( $dr = -1; $dr <= 7; $dr++ ) {
			$r = $row + $dr;
			if ( $r < 0 || $r >= $size ) {
				continue;
			}
			for ( $dc = -1; $dc <= 7; $dc++ ) {
				$c = $col + $dc;
				if ( $c < 0 || $c >= $size ) {
					continue;
				}
				$is_border = ( -1 === $dr || 7 === $dr || -1 === $dc || 7 === $dc );
				if ( $is_border ) {
					$val = 0;
				} elseif ( 0 === $dr || 6 === $dr || 0 === $dc || 6 === $dc || ( $dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4 ) ) {
					$val = 1;
				} else {
					$val = 0;
				}
				$matrix[ $r ][ $c ]   = $val;
				$reserved[ $r ][ $c ] = true;
			}
		}
	}

	/**
	 * Place a 5x5 alignment pattern centered at `($cr, $cc)`.
	 *
	 * @param array<int,array<int,int>>  $matrix   QR matrix.
	 * @param array<int,array<int,bool>> $reserved Reserved mask.
	 * @param int                        $cr       Center row.
	 * @param int                        $cc       Center col.
	 * @return void
	 */
	private static function place_alignment( array &$matrix, array &$reserved, $cr, $cc ) {
		for ( $dr = -2; $dr <= 2; $dr++ ) {
			for ( $dc = -2; $dc <= 2; $dc++ ) {
				$dist                         = max( abs( $dr ), abs( $dc ) );
				$matrix[ $cr + $dr ][ $cc + $dc ]   = ( 1 === $dist ) ? 0 : 1;
				$reserved[ $cr + $dr ][ $cc + $dc ] = true;
			}
		}
	}

	/**
	 * Evaluate ISO mask predicate `0..7`.
	 *
	 * @param int $mask_id Mask ID `0..7`.
	 * @param int $r       Row index.
	 * @param int $c       Column index.
	 * @return bool
	 */
	private static function mask_bit( $mask_id, $r, $c ) {
		switch ( $mask_id ) {
			case 0:
				return 0 === ( ( $r + $c ) % 2 );
			case 1:
				return 0 === ( $r % 2 );
			case 2:
				return 0 === ( $c % 3 );
			case 3:
				return 0 === ( ( $r + $c ) % 3 );
			case 4:
				return 0 === ( ( intdiv( $r, 2 ) + intdiv( $c, 3 ) ) % 2 );
			case 5:
				return 0 === ( ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) );
			case 6:
				return 0 === ( ( ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 );
			default:
				return 0 === ( ( ( ( $r + $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 );
		}
	}

	/**
	 * Compute and place 15-bit Format Information for Level L (`01`) and `$mask_id`.
	 *
	 * @param array<int,array<int,int>> $matrix  QR matrix.
	 * @param int                       $size    Matrix size.
	 * @param int                       $mask_id Mask ID `0..7`.
	 * @return void
	 */
	private static function write_format_bits( array &$matrix, $size, $mask_id ) {
		$data = ( 0b01 << 3 ) | ( $mask_id & 0x07 );
		$rem  = $data << 10;
		for ( $i = 14; $i >= 10; $i-- ) {
			if ( ( $rem >> $i ) & 1 ) {
				$rem ^= ( 0x537 << ( $i - 10 ) );
			}
		}
		$bits = ( ( $data << 10 ) | $rem ) ^ 0x5412;

		// Top-left copy.
		$tl_coords = array(
			array( 8, 0 ),
			array( 8, 1 ),
			array( 8, 2 ),
			array( 8, 3 ),
			array( 8, 4 ),
			array( 8, 5 ),
			array( 8, 7 ),
			array( 8, 8 ),
			array( 7, 8 ),
			array( 5, 8 ),
			array( 4, 8 ),
			array( 3, 8 ),
			array( 2, 8 ),
			array( 1, 8 ),
			array( 0, 8 ),
		);
		foreach ( $tl_coords as $idx => $rc ) {
			$bit                      = ( $bits >> ( 14 - $idx ) ) & 1;
			$matrix[ $rc[0] ][ $rc[1] ] = $bit;
		}

		// Bottom-left + top-right copy.
		for ( $i = 0; $i < 7; $i++ ) {
			$matrix[ $size - 1 - $i ][8] = ( $bits >> ( 14 - $i ) ) & 1;
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$matrix[8][ $size - 8 + $i ] = ( $bits >> ( 7 - $i ) ) & 1;
		}
	}

	/**
	 * Compute 18-bit BCH Version Information for Versions 7–10 (`0x1F25`).
	 *
	 * @param int $version QR Version (7..10).
	 * @return int
	 */
	private static function compute_version_bits( $version ) {
		$rem = $version << 12;
		for ( $i = 17; $i >= 12; $i-- ) {
			if ( ( $rem >> $i ) & 1 ) {
				$rem ^= ( 0x1F25 << ( $i - 12 ) );
			}
		}
		return ( $version << 12 ) | $rem;
	}

	/**
	 * Compute simplified ISO mask penalty (run-length + 2x2 blocks) to pick a high-contrast scannable mask.
	 *
	 * @param array<int,array<int,int>> $matrix QR matrix.
	 * @param int                       $size   Matrix size.
	 * @return int
	 */
	private static function score_penalty( array $matrix, $size ) {
		$score = 0;

		// Horizontal & vertical runs >= 5.
		for ( $i = 0; $i < $size; $i++ ) {
			$run_h = 1;
			$run_v = 1;
			for ( $j = 1; $j < $size; $j++ ) {
				if ( $matrix[ $i ][ $j ] === $matrix[ $i ][ $j - 1 ] ) {
					$run_h++;
					if ( 5 === $run_h ) {
						$score += 3;
					} elseif ( $run_h > 5 ) {
						$score++;
					}
				} else {
					$run_h = 1;
				}

				if ( $matrix[ $j ][ $i ] === $matrix[ $j - 1 ][ $i ] ) {
					$run_v++;
					if ( 5 === $run_v ) {
						$score += 3;
					} elseif ( $run_v > 5 ) {
						$score++;
					}
				} else {
					$run_v = 1;
				}
			}
		}

		// 2x2 solid blocks.
		for ( $r = 0; $r < $size - 1; $r++ ) {
			for ( $c = 0; $c < $size - 1; $c++ ) {
				$v = $matrix[ $r ][ $c ];
				if ( $v === $matrix[ $r ][ $c + 1 ] && $v === $matrix[ $r + 1 ][ $c ] && $v === $matrix[ $r + 1 ][ $c + 1 ] ) {
					$score += 3;
				}
			}
		}

		return $score;
	}
}

/**
 * RFC 6238 TOTP Two-Factor Authentication & Two-Step Login Challenge Controller.
 */
class Gawao_Login_Shield_TOTP {

	const BASE32_ALPHABET    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	const BACKUP_ALPHABET    = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
	const BACKUP_CODES_COUNT = 10;

	const META_ENABLED        = '_gls_totp_enabled';
	const META_SECRET         = '_gls_totp_secret';
	const META_PENDING_SECRET = '_gls_totp_pending_secret';
	const META_BACKUP_CODES   = '_gls_totp_backup_codes';
	const META_LAST_SLICE     = '_gls_totp_last_slice';
	const META_ENABLED_AT     = '_gls_totp_enabled_at';

	/**
	 * Boot 2FA login challenge, profile setup card, role enforcement notice, and AJAX handlers.
	 *
	 * @return void
	 */
	public static function init() {
		// Two-step login challenge hooks (only active on browser login flows).
		add_filter( 'authenticate', array( __CLASS__, 'intercept_authenticated_login' ), 50, 3 );
		add_action( 'login_form_gls_2fa', array( __CLASS__, 'handle_2fa_challenge_action' ) );

		if ( is_admin() ) {
			add_action( 'show_user_profile', array( __CLASS__, 'render_profile_2fa_section' ), 8 );
			add_action( 'edit_user_profile', array( __CLASS__, 'render_profile_2fa_section' ), 8 );
			add_action( 'admin_notices', array( __CLASS__, 'maybe_render_role_enforcement_notice' ) );

			add_action( 'wp_ajax_gls_2fa_enable', array( __CLASS__, 'ajax_enable_2fa' ) );
			add_action( 'wp_ajax_gls_2fa_disable', array( __CLASS__, 'ajax_disable_2fa' ) );
			add_action( 'wp_ajax_gls_2fa_regen_backups', array( __CLASS__, 'ajax_regenerate_backups' ) );
		}
	}

	/**
	 * Check whether 2FA module is globally enabled (and not bypassed via wp-config.php).
	 *
	 * @return bool
	 */
	public static function is_globally_enabled() {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			return false;
		}
		$settings = Gawao_Login_Shield::get_settings();
		return ( '1' === (string) $settings['twofa_enabled'] );
	}

	/**
	 * Coexistence check: return true if active Gawao Theme already has per-user 2FA enabled on `$user_id`
	 * (and Gawao Login Shield 2FA is not enabled on `$user_id`), avoiding double 2FA hooks cleanly.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return bool
	 */
	public static function user_has_active_theme_2fa( $user_id ) {
		if ( function_exists( 'gawao_sec_2fa_is_globally_enabled' ) && function_exists( 'gawao_sec_user_has_2fa' ) ) {
			if ( gawao_sec_2fa_is_globally_enabled() && gawao_sec_user_has_2fa( (int) $user_id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check whether `$user_id` has Gawao Login Shield TOTP 2FA enabled.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return bool
	 */
	public static function user_has_2fa( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return false;
		}
		$enabled = ( '1' === (string) get_user_meta( $user_id, self::META_ENABLED, true ) );
		$secret  = trim( (string) get_user_meta( $user_id, self::META_SECRET, true ) );
		return ( $enabled && '' !== $secret );
	}

	/**
	 * Count how many Administrator accounts currently have 2FA enabled (including theme 2FA coexistence).
	 *
	 * @return array{enabled: int, total: int}
	 */
	public static function get_admin_2fa_coverage() {
		$admin_ids = get_users(
			array(
				'role'   => 'administrator',
				'fields' => 'ID',
				'number' => 200,
			)
		);

		$total   = is_array( $admin_ids ) ? count( $admin_ids ) : 0;
		$enabled = 0;

		if ( is_array( $admin_ids ) ) {
			foreach ( $admin_ids as $uid ) {
				$uid = (int) $uid;
				if ( self::user_has_2fa( $uid ) || self::user_has_active_theme_2fa( $uid ) ) {
					$enabled++;
				}
			}
		}

		return array(
			'enabled' => $enabled,
			'total'   => $total,
		);
	}

	/**
	 * Generate a cryptographically random Base32 TOTP secret (default 20 chars = 100 bits of entropy).
	 *
	 * @param int $length Base32 character count (16..32).
	 * @return string
	 */
	public static function generate_secret( $length = 20 ) {
		$length = max( 16, min( 32, (int) $length ) );
		$secret = '';
		$max    = strlen( self::BASE32_ALPHABET ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$secret .= self::BASE32_ALPHABET[ random_int( 0, $max ) ];
		}
		return $secret;
	}

	/**
	 * Decode an RFC 4648 Base32 secret string into raw binary key bytes.
	 *
	 * @param string $base32 Base32 string.
	 * @return string
	 */
	public static function base32_decode( $base32 ) {
		$clean = strtoupper( (string) preg_replace( '/[^A-Z2-7]/i', '', (string) $base32 ) );
		$bits  = '';
		$len   = strlen( $clean );

		for ( $i = 0; $i < $len; $i++ ) {
			$val = strpos( self::BASE32_ALPHABET, $clean[ $i ] );
			if ( false === $val ) {
				continue;
			}
			$bits .= str_pad( decbin( $val ), 5, '0', STR_PAD_LEFT );
		}

		$binary  = '';
		$bit_len = strlen( $bits );
		for ( $i = 0; $i + 8 <= $bit_len; $i += 8 ) {
			$binary .= chr( bindec( substr( $bits, $i, 8 ) ) );
		}
		return $binary;
	}

	/**
	 * Compute the 6-digit RFC 6238 HMAC-SHA1 TOTP code for a given 30-second time slice.
	 *
	 * @param string   $secret     Base32 secret key.
	 * @param int|null $time_slice Optional 30-second counter (`floor(time() / 30)`).
	 * @return string 6-digit zero-padded numeric string.
	 */
	public static function get_code( $secret, $time_slice = null ) {
		if ( null === $time_slice ) {
			$time_slice = (int) floor( time() / 30 );
		}

		$key = self::base32_decode( $secret );
		if ( '' === $key ) {
			return '';
		}

		// Pack 64-bit big-endian counter safely across all 64-bit PHP platforms.
		$high    = (int) floor( $time_slice / 4294967296 );
		$low     = (int) ( $time_slice % 4294967296 );
		$counter = pack( 'NN', $high, $low );

		$hash   = hash_hmac( 'sha1', $counter, $key, true );
		$offset = ord( $hash[19] ) & 0x0F;
		$slice  = substr( $hash, $offset, 4 );
		$unpack = unpack( 'N', $slice );
		$code   = ( $unpack[1] & 0x7FFFFFFF ) % 1000000;

		return str_pad( (string) $code, 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Verify a user-submitted 6-digit TOTP code with ±1 window tolerance and replay-attack protection.
	 *
	 * @param string   $secret          Base32 secret key.
	 * @param string   $code            Entered 6-digit code.
	 * @param int      $last_used_slice Last accepted time slice (0 to skip replay check during initial setup).
	 * @param int|null $matched_slice   By-ref matched 30s time slice.
	 * @param string   $fail_reason     By-ref failure reason ('invalid' or 'replay').
	 * @param int      $window          Step drift tolerance (default `1` = ±30 seconds).
	 * @return bool
	 */
	public static function verify_code( $secret, $code, $last_used_slice = 0, &$matched_slice = null, &$fail_reason = '', $window = 1 ) {
		$matched_slice = null;
		$fail_reason   = 'invalid';

		$clean_code = (string) preg_replace( '/\s+/', '', (string) $code );
		if ( ! preg_match( '/^\d{6}$/', $clean_code ) ) {
			return false;
		}

		$current_slice = (int) floor( time() / 30 );
		$window        = max( 0, min( 2, (int) $window ) );

		for ( $drift = -$window; $drift <= $window; $drift++ ) {
			$candidate_slice = $current_slice + $drift;
			$expected        = self::get_code( $secret, $candidate_slice );
			if ( '' !== $expected && hash_equals( $expected, $clean_code ) ) {
				if ( $last_used_slice > 0 && $candidate_slice <= (int) $last_used_slice ) {
					$fail_reason = 'replay';
					return false;
				}
				$matched_slice = $candidate_slice;
				$fail_reason   = '';
				return true;
			}
		}

		return false;
	}

	/**
	 * Generate 10 single-use 8-character Backup Recovery Codes, store their `wp_hash_password()` hashes
	 * in usermeta, and return the formatted plaintext codes (`XXXX-XXXX`) once for user download/copy.
	 *
	 * @param int $user_id WordPress User ID.
	 * @return string[] Plaintext formatted backup codes (`XXXX-XXXX`).
	 */
	public static function generate_and_store_backup_codes( $user_id ) {
		$user_id   = absint( $user_id );
		$plaintext = array();
		$hashes    = array();
		$max       = strlen( self::BACKUP_ALPHABET ) - 1;

		for ( $c = 0; $c < self::BACKUP_CODES_COUNT; $c++ ) {
			$raw = '';
			for ( $i = 0; $i < 8; $i++ ) {
				$raw .= self::BACKUP_ALPHABET[ random_int( 0, $max ) ];
			}
			$plaintext[] = substr( $raw, 0, 4 ) . '-' . substr( $raw, 4, 4 );
			$hashes[]    = wp_hash_password( $raw );
		}

		update_user_meta( $user_id, self::META_BACKUP_CODES, $hashes );
		return $plaintext;
	}

	/**
	 * Verify and consume a single-use 8-character backup recovery code for `$user_id`.
	 *
	 * @param int    $user_id WordPress User ID.
	 * @param string $entered Submitted code (`XXXX-XXXX` or `XXXXXXXX`).
	 * @return bool
	 */
	public static function verify_and_consume_backup_code( $user_id, $entered ) {
		$norm = strtoupper( (string) preg_replace( '/[\s-]+/', '', (string) $entered ) );
		if ( 8 !== strlen( $norm ) || ! preg_match( '/^[A-Z0-9]{8}$/', $norm ) ) {
			return false;
		}

		$hashes = get_user_meta( $user_id, self::META_BACKUP_CODES, true );
		if ( ! is_array( $hashes ) || empty( $hashes ) ) {
			return false;
		}

		foreach ( $hashes as $idx => $hash ) {
			if ( is_string( $hash ) && '' !== $hash && wp_check_password( $norm, $hash ) ) {
				unset( $hashes[ $idx ] );
				update_user_meta( $user_id, self::META_BACKUP_CODES, array_values( $hashes ) );
				return true;
			}
		}

		return false;
	}

	/**
	 * Build standard `otpauth://totp/...` provisioning URI for Authenticator apps.
	 *
	 * @param WP_User $user   WordPress User object.
	 * @param string  $secret Base32 secret.
	 * @return string
	 */
	public static function build_otpauth_uri( WP_User $user, $secret ) {
		$site_name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		if ( '' === $site_name ) {
			$site_name = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		}
		// Strip colons from issuer label per Google Authenticator Key Uri Format spec.
		$issuer_clean = str_replace( ':', '', $site_name );
		if ( '' === $issuer_clean ) {
			$issuer_clean = 'WordPress';
		}

		$account = $user->user_email ? $user->user_email : $user->user_login;
		$label   = rawurlencode( $issuer_clean ) . ':' . rawurlencode( $account );

		return sprintf(
			'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
			$label,
			rawurlencode( $secret ),
			rawurlencode( $issuer_clean )
		);
	}

	/**
	 * Step 1 -> Step 2 Login Interceptor (`authenticate` priority 50):
	 * Once username, password, and Turnstile succeed for a 2FA-enabled user, halts auth cookie issuance,
	 * stores a 5-minute SHA-256 ephemeral server transient (zero guest cookies!), and renders the 2FA challenge screen.
	 *
	 * @param WP_User|WP_Error|null $user     Authenticated user or error.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public static function intercept_authenticated_login( $user, $username, $password ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return $user;
		}
		if ( ! self::is_globally_enabled() || Gawao_Login_Shield::is_non_browser_auth() ) {
			return $user;
		}

		// Coexistence guard: if user uses Gawao Theme 2FA (and not Login Shield 2FA), let theme handle it cleanly.
		if ( ! self::user_has_2fa( $user->ID ) ) {
			return $user;
		}

		// If Gawao Theme 2FA is also simultaneously toggled on for the same user, skip duplicate challenge if already verified.
		if ( self::user_has_active_theme_2fa( $user->ID ) && ! empty( $_POST['gawao_2fa_code'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $user;
		}

		$remember = ! empty( $_POST['rememberme'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$interim  = ! empty( $_REQUEST['interim-login'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : admin_url(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$ip    = Gawao_Login_Shield_Brute_Force::get_client_ip();
		$ua    = Gawao_Login_Shield_Brute_Force::get_user_agent();
		$token = bin2hex( random_bytes( 32 ) );
		$tkey  = 'gls_2fa_chal_' . hash( 'sha256', $token );

		set_transient(
			$tkey,
			array(
				'user_id'       => (int) $user->ID,
				'remember'      => $remember ? 1 : 0,
				'redirect_to'   => $redirect,
				'interim_login' => $interim ? 1 : 0,
				'ip_hash'       => hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ),
				'ua_hash'       => hash_hmac( 'sha256', $ua, wp_salt( 'auth' ) ),
				'created_at'    => time(),
			),
			5 * MINUTE_IN_SECONDS
		);

		self::render_2fa_challenge_screen( $token, $redirect, $interim );
		exit;
	}

	/**
	 * Handle Step 2 submission on `wp-login.php?action=gls_2fa`.
	 *
	 * @return void
	 */
	public static function handle_2fa_challenge_action() {
		if ( Gawao_Login_Shield::is_bypassed() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$ip        = Gawao_Login_Shield_Brute_Force::get_client_ip();
		$remaining = Gawao_Login_Shield_Brute_Force::get_lockout_remaining( $ip );
		if ( $remaining > 0 ) {
			$mins = max( 1, (int) ceil( $remaining / 60 ) );
			$msg  = sprintf( Gawao_Login_Shield_I18n::t( 'err_ip_locked' ), esc_html( $ip ), $mins );
			self::redirect_to_login_with_error( $msg );
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$token = isset( $_POST['gls_2fa_token'] ) ? sanitize_text_field( wp_unslash( $_POST['gls_2fa_token'] ) ) : '';
		$nonce = isset( $_POST['gls_2fa_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['gls_2fa_nonce'] ) ) : '';

		if ( ! preg_match( '/^[a-f0-9]{64}$/', $token ) || ! wp_verify_nonce( $nonce, 'gls_2fa_verify_' . $token ) ) {
			self::redirect_to_login_with_error( Gawao_Login_Shield_I18n::t( 'twofa_err_expired' ) );
		}

		$tkey    = 'gls_2fa_chal_' . hash( 'sha256', $token );
		$session = get_transient( $tkey );

		if ( ! is_array( $session ) || empty( $session['user_id'] ) ) {
			self::redirect_to_login_with_error( Gawao_Login_Shield_I18n::t( 'twofa_err_expired' ) );
		}

		// Verify client IP & User-Agent binding to prevent challenge token hijacking.
		$expected_ip_hash = hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
		$expected_ua_hash = hash_hmac( 'sha256', Gawao_Login_Shield_Brute_Force::get_user_agent(), wp_salt( 'auth' ) );

		if ( ! hash_equals( (string) $session['ip_hash'], $expected_ip_hash ) || ! hash_equals( (string) $session['ua_hash'], $expected_ua_hash ) ) {
			delete_transient( $tkey );
			self::redirect_to_login_with_error( Gawao_Login_Shield_I18n::t( 'twofa_err_expired' ) );
		}

		$user = get_user_by( 'id', (int) $session['user_id'] );
		if ( ! ( $user instanceof WP_User ) ) {
			delete_transient( $tkey );
			self::redirect_to_login_with_error( Gawao_Login_Shield_I18n::t( 'twofa_err_expired' ) );
		}

		$entered     = isset( $_POST['gls_2fa_code'] ) ? sanitize_text_field( wp_unslash( $_POST['gls_2fa_code'] ) ) : '';
		$secret      = trim( (string) get_user_meta( $user->ID, self::META_SECRET, true ) );
		$last_slice  = (int) get_user_meta( $user->ID, self::META_LAST_SLICE, true );
		$matched     = null;
		$fail_reason = '';
		$verified    = false;

		if ( '' !== $secret && self::verify_code( $secret, $entered, $last_slice, $matched, $fail_reason, 1 ) ) {
			update_user_meta( $user->ID, self::META_LAST_SLICE, (int) $matched );
			$verified = true;
		} elseif ( self::verify_and_consume_backup_code( $user->ID, $entered ) ) {
			$verified = true;
		}

		if ( ! $verified ) {
			$just_locked = Gawao_Login_Shield_Brute_Force::record_failed_attempt( $user->user_login, 'invalid_2fa' );
			if ( $just_locked ) {
				delete_transient( $tkey );
				$rem  = max( 60, Gawao_Login_Shield_Brute_Force::get_lockout_remaining( $ip ) );
				$mins = max( 1, (int) ceil( $rem / 60 ) );
				self::redirect_to_login_with_error( sprintf( Gawao_Login_Shield_I18n::t( 'err_ip_locked' ), esc_html( $ip ), $mins ) );
			}

			$err_msg = ( 'replay' === $fail_reason )
				? Gawao_Login_Shield_I18n::t( 'twofa_err_replay' )
				: Gawao_Login_Shield_I18n::t( 'twofa_err_invalid' );

			self::render_2fa_challenge_screen(
				$token,
				(string) $session['redirect_to'],
				! empty( $session['interim_login'] ),
				$err_msg
			);
			exit;
		}

		// Consume ephemeral challenge token immediately so it can never be reused.
		delete_transient( $tkey );

		$remember    = ! empty( $session['remember'] );
		$redirect_to = ! empty( $session['redirect_to'] ) ? (string) $session['redirect_to'] : admin_url();
		$is_interim  = ! empty( $session['interim_login'] );

		wp_set_auth_cookie( $user->ID, $remember );
		wp_set_current_user( $user->ID );
		do_action( 'wp_login', $user->user_login, $user );

		if ( $is_interim ) {
			global $interim_login;
			$interim_login = 'success';
			if ( function_exists( 'login_header' ) ) {
				login_header( '', '<p class="message">' . esc_html__( 'You have logged in successfully.', 'gawao-login-shield' ) . '</p>' );
				?>
				</div>
				<?php
				do_action( 'login_footer' );
				?>
				</body></html>
				<?php
				exit;
			}
		}

		$filtered_redirect = apply_filters( 'login_redirect', $redirect_to, $redirect_to, $user );
		if ( empty( $filtered_redirect ) || 'wp-admin/' === $filtered_redirect || admin_url() === $filtered_redirect ) {
			if ( ! user_can( $user, 'read' ) ) {
				$filtered_redirect = home_url();
			} elseif ( ! user_can( $user, 'edit_posts' ) ) {
				$filtered_redirect = get_dashboard_url( $user->ID );
			} else {
				$filtered_redirect = admin_url();
			}
		}

		wp_safe_redirect( $filtered_redirect );
		exit;
	}

	/**
	 * Render the clean, system-font Two-Step 2FA Challenge Screen on `wp-login.php`.
	 *
	 * @param string $token         Ephemeral challenge token.
	 * @param string $redirect_to   Redirect target URL.
	 * @param bool   $interim_login Whether running inside WP interim-login modal.
	 * @param string $error_message Optional validation error message.
	 * @return void
	 */
	private static function render_2fa_challenge_screen( $token, $redirect_to, $interim_login = false, $error_message = '' ) {
		if ( ! function_exists( 'login_header' ) ) {
			require_once ABSPATH . 'wp-login.php';
		}

		$action_url = add_query_arg( 'action', 'gls_2fa', site_url( 'wp-login.php', 'login_post' ) );
		$wp_error   = new WP_Error();
		if ( '' !== $error_message ) {
			$wp_error->add( 'gls_2fa_error', esc_html( $error_message ) );
		}

		nocache_headers();
		login_header( Gawao_Login_Shield_I18n::t( 'twofa_challenge_title' ), '', $wp_error );
		?>
		<style>
			.gls-2fa-box {
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			}
			.gls-2fa-badge {
				display: inline-flex;
				align-items: center;
				gap: 6px;
				padding: 4px 10px;
				border-radius: 999px;
				background: #eff6ff;
				border: 1px solid #bfdbfe;
				color: #1d4ed8;
				font-size: 12px;
				font-weight: 600;
				margin-bottom: 10px;
			}
			.gls-2fa-heading {
				margin: 0 0 8px !important;
				font-size: 18px !important;
				font-weight: 700 !important;
				color: #0f172a;
			}
			.gls-2fa-desc {
				margin: 0 0 16px !important;
				font-size: 13px;
				line-height: 1.5;
				color: #475569;
			}
			#gls_2fa_code {
				font-size: 22px;
				letter-spacing: 0.16em;
				text-align: center;
				font-weight: 700;
				padding: 8px 12px;
			}
			.gls-2fa-cancel {
				display: block;
				text-align: center;
				margin-top: 14px;
				font-size: 13px;
			}
		</style>
		<form name="gls_2fa_form" id="gls_2fa_form" class="gls-2fa-box" action="<?php echo esc_url( $action_url ); ?>" method="post" autocomplete="off">
			<span class="gls-2fa-badge">&#128737; Gawao Login Shield &middot; 2FA</span>
			<h2 class="gls-2fa-heading"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'twofa_challenge_title' ) ); ?></h2>
			<p class="gls-2fa-desc"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'twofa_challenge_desc' ) ); ?></p>

			<input type="hidden" name="gls_2fa_token" value="<?php echo esc_attr( $token ); ?>" />
			<input type="hidden" name="gls_2fa_nonce" value="<?php echo esc_attr( wp_create_nonce( 'gls_2fa_verify_' . $token ) ); ?>" />
			<?php if ( $interim_login ) : ?>
				<input type="hidden" name="interim-login" value="1" />
			<?php endif; ?>
			<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />

			<p>
				<label for="gls_2fa_code"><?php echo esc_html( Gawao_Login_Shield_I18n::t( 'twofa_code_label' ) ); ?></label>
				<input type="text"
					name="gls_2fa_code"
					id="gls_2fa_code"
					class="input"
					value=""
					size="20"
					maxlength="12"
					inputmode="text"
					autocomplete="one-time-code"
					placeholder="000000"
					autofocus
					required />
			</p>

			<p class="submit">
				<input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" style="width:100%;" value="<?php echo esc_attr( Gawao_Login_Shield_I18n::t( 'twofa_btn_verify' ) ); ?>" />
			</p>

			<a class="gls-2fa-cancel" href="<?php echo esc_url( wp_login_url( $redirect_to ) ); ?>">
				<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'twofa_back_to_login' ) ); ?>
			</a>
		</form>
		<?php
		login_footer( 'gls_2fa_code' );
	}

	/**
	 * Redirect back to `wp-login.php` displaying an ephemeral error banner without guest cookies.
	 *
	 * @param string $message Error message text.
	 * @return void
	 */
	private static function redirect_to_login_with_error( $message ) {
		if ( ! function_exists( 'login_header' ) ) {
			require_once ABSPATH . 'wp-login.php';
		}
		$err = new WP_Error( 'gls_2fa_session', esc_html( $message ) );
		nocache_headers();
		login_header( Gawao_Login_Shield_I18n::t( 'twofa_challenge_title' ), '', $err );
		?>
		<p style="text-align:center;margin-top:16px;">
			<a class="button button-primary" href="<?php echo esc_url( wp_login_url() ); ?>">
				<?php echo esc_html( Gawao_Login_Shield_I18n::t( 'twofa_back_to_login' ) ); ?>
			</a>
		</p>
		<?php
		login_footer();
		exit;
	}

	/**
	 * Show an admin notice when the logged-in user belongs to an enforced 2FA role and has not set up 2FA yet.
	 *
	 * @return void
	 */
	public static function maybe_render_role_enforcement_notice() {
		if ( ! self::is_globally_enabled() || ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! ( $user instanceof WP_User ) || $user->ID <= 0 ) {
			return;
		}
		if ( self::user_has_2fa( $user->ID ) || self::user_has_active_theme_2fa( $user->ID ) ) {
			return;
		}

		$settings = Gawao_Login_Shield::get_settings();
		$enforced = isset( $settings['twofa_enforced_roles'] ) && is_array( $settings['twofa_enforced_roles'] )
			? $settings['twofa_enforced_roles']
			: array();

		if ( empty( $enforced ) || ! array_intersect( (array) $user->roles, $enforced ) ) {
			return;
		}

		$profile_url = admin_url( 'profile.php#gls-2fa-profile-card' );
		?>
		<div class="notice notice-warning" style="border-left-color:#d97706;padding:12px 16px;">
			<p style="margin:0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
				<span>
					<strong>&#128737; Gawao Login Shield &amp; 2FA:</strong>
					<?php
					echo esc_html(
						Gawao_Login_Shield_I18n::tr(
							'Your user role requires Two-Factor Authentication (2FA). Please scan your Authenticator QR code and save your 10 backup recovery codes.',
							'บทบาทบัญชีของคุณกำหนดให้ต้องเปิดใช้งานการยืนยันตัวตน 2 ชั้น (2FA) กรุณาตั้งค่าแอป Authenticator และบันทึกรหัสสำรอง 10 ชุด'
						)
					);
					?>
				</span>
				<a href="<?php echo esc_url( $profile_url ); ?>" class="button button-primary">
					<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Set Up 2FA Now →', 'ตั้งค่า 2FA ทันที →' ) ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render Pure-PHP SVG QR + Backup Recovery Codes 2FA Setup Card on `Users -> Profile` (`profile.php` & `user-edit.php`).
	 *
	 * @param WP_User $user Profile user object.
	 * @return void
	 */
	public static function render_profile_2fa_section( $user ) {
		if ( ! ( $user instanceof WP_User ) || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$settings = Gawao_Login_Shield::get_settings();
		if ( '1' !== (string) $settings['twofa_enabled'] ) {
			return;
		}

		$is_active    = self::user_has_2fa( $user->ID );
		$has_theme2fa = self::user_has_active_theme_2fa( $user->ID );
		$backups      = get_user_meta( $user->ID, self::META_BACKUP_CODES, true );
		$rem_backups  = is_array( $backups ) ? count( $backups ) : 0;
		$enabled_at   = (string) get_user_meta( $user->ID, self::META_ENABLED_AT, true );
		$is_own       = ( get_current_user_id() === (int) $user->ID );

		$pending = '';
		$otp_uri = '';
		$qr_svg  = '';

		if ( ! $is_active ) {
			$pending = trim( (string) get_user_meta( $user->ID, self::META_PENDING_SECRET, true ) );
			if ( '' === $pending ) {
				$pending = self::generate_secret( 20 );
				update_user_meta( $user->ID, self::META_PENDING_SECRET, $pending );
			}
			$otp_uri = self::build_otpauth_uri( $user, $pending );
			$qr_svg  = Gawao_Login_Shield_QR_SVG::render_svg( $otp_uri, 176 );
		}
		?>
		<h2 id="gls-2fa-profile-card">
			<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Gawao Login Shield — Two-Factor Authentication (2FA)', 'Gawao Login Shield — ยืนยันตัวตน 2 ชั้น (TOTP 2FA)' ) ); ?>
		</h2>
		<table class="form-table" role="presentation">
			<tr>
				<th>
					<label><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Authenticator App (TOTP)', 'แอปยืนยันตัวตน (TOTP)' ) ); ?></label>
				</th>
				<td>
					<div class="gls-prof-card" data-user-id="<?php echo (int) $user->ID; ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'gls_profile_2fa_' . $user->ID ) ); ?>" data-account="<?php echo esc_attr( $user->user_login ); ?>">
						<?php if ( $has_theme2fa && ! $is_active ) : ?>
							<div class="gls-prof-coexist">
								<strong>&#8505; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Coexistence Active:', 'ตรวจพบระบบ 2FA ของธีม Gawao:' ) ); ?></strong>
								<?php
								echo esc_html(
									Gawao_Login_Shield_I18n::tr(
										'Gawao Theme Security Lite 2FA is currently active on this account. Gawao Login Shield avoids conflicting hooks automatically. You may keep using Theme 2FA or enable Login Shield 2-Step 2FA below.',
										'บัญชีนี้เปิดใช้ 2FA ของธีม Gawao อยู่แล้ว ระบบป้องกันการซ้อนทับให้อัตโนมัติ คุณสามารถใช้งานต่อได้ทันที หรือเปิดใช้ 2FA แบบ 2 ขั้นตอนของปลั๊กอินด้านล่าง'
									)
								);
								?>
							</div>
						<?php endif; ?>

						<?php if ( $is_active ) : ?>
							<div class="gls-prof-status is-on">
								<span class="gls-prof-pill is-green">&#10003; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( '2FA Enabled (Protected)', 'เปิดใช้งาน 2FA แล้ว (ปลอดภัย)' ) ); ?></span>
								<?php if ( '' !== $enabled_at ) : ?>
									<span class="gls-prof-meta"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Activated:', 'เปิดใช้เมื่อ:' ) . ' ' . $enabled_at ); ?></span>
								<?php endif; ?>
							</div>

							<p class="gls-prof-text">
								<?php
								echo esc_html(
									sprintf(
										Gawao_Login_Shield_I18n::tr(
											'Single-use 8-character Backup Recovery Codes remaining: %d / %d',
											'รหัสสำรองฉุกเฉิน 8 หลัก (ใช้ได้ครั้งเดียว) คงเหลือ: %d / %d ชุด'
										),
										$rem_backups,
										self::BACKUP_CODES_COUNT
									)
								);
								?>
							</p>

							<div class="gls-prof-actions">
								<?php if ( $is_own ) : ?>
									<button type="button" class="button" id="gls-prof-regen-btn">
										&#128260; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Regenerate 10 Backup Codes', 'สร้างรหัสสำรองชุดใหม่ 10 รหัส' ) ); ?>
									</button>
								<?php endif; ?>
								<button type="button" class="button gls-prof-danger-btn" id="gls-prof-disable-btn">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Disable 2FA', 'ปิดใช้งาน 2FA' ) ); ?>
								</button>
							</div>
						<?php elseif ( $is_own ) : ?>
							<div class="gls-prof-status">
								<span class="gls-prof-pill is-amber"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Not Enabled Yet', 'ยังไม่ได้เปิดใช้งาน' ) ); ?></span>
								<span class="gls-prof-meta"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( '100% Local SVG QR — zero data sent to external QR servers', 'สร้าง QR Code ด้วย SVG ในเครื่อง 100% ไม่ส่งรหัสลับออกนอกเซิร์ฟเวอร์' ) ); ?></span>
							</div>

							<div class="gls-prof-setup-grid">
								<div class="gls-prof-qr-box">
									<?php
									// Safe pure-PHP generated SVG markup containing only <svg>, <rect>, and <path>.
									echo $qr_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									?>
								</div>
								<div class="gls-prof-steps">
									<p class="gls-prof-step-title">
										<strong>1.</strong>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Scan this QR code with Google Authenticator, Microsoft Authenticator, Apple Passwords, 1Password, or Bitwarden.', 'สแกน QR Code นี้ด้วยแอป Google Authenticator, Microsoft Authenticator, Apple Passwords, 1Password หรือ Bitwarden' ) ); ?>
									</p>
									<div class="gls-prof-secret-row">
										<span class="gls-prof-secret-label"><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Manual Setup Key:', 'รหัสตั้งค่าด้วยตนเอง (Base32):' ) ); ?></span>
										<code id="gls-prof-secret-val"><?php echo esc_html( trim( chunk_split( $pending, 4, ' ' ) ) ); ?></code>
										<button type="button" class="button button-small" id="gls-prof-copy-secret" data-secret="<?php echo esc_attr( $pending ); ?>">
											<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Copy Key', 'คัดลอกคีย์' ) ); ?>
										</button>
									</div>

									<p class="gls-prof-step-title" style="margin-top:12px;">
										<strong>2.</strong>
										<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Enter the 6-digit code shown in your app to verify & generate 10 backup codes:', 'กรอกรหัส 6 หลักที่แสดงในแอปเพื่อยืนยันและรับรหัสสำรองฉุกเฉิน 10 ชุด:' ) ); ?>
									</p>
									<div class="gls-prof-verify-row">
										<input type="text"
											id="gls-prof-verify-input"
											class="regular-text"
											maxlength="6"
											inputmode="numeric"
											autocomplete="one-time-code"
											placeholder="000000"
											style="max-width:150px;font-size:18px;font-weight:700;letter-spacing:0.15em;text-align:center;" />
										<button type="button" class="button button-primary" id="gls-prof-enable-btn">
											&#128737; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Verify & Enable 2FA', 'ยืนยันและเปิดใช้งาน 2FA' ) ); ?>
										</button>
									</div>
								</div>
							</div>
						<?php else : ?>
							<p class="gls-prof-text">
								<?php echo esc_html( Gawao_Login_Shield_I18n::tr( '2FA is not currently enabled on this user account. Users must scan and verify their own Authenticator device while signed in.', 'บัญชีผู้ใช้นี้ยังไม่ได้เปิดใช้งาน 2FA (ผู้ใช้ต้องสแกน QR Code ด้วยอุปกรณ์ของตนเองเมื่อล็อกอิน)' ) ); ?>
							</p>
						<?php endif; ?>

						<div id="gls-prof-feedback" class="gls-prof-feedback" style="display:none;"></div>

						<!-- One-time Backup Recovery Codes Box (shown immediately after enabling or regenerating) -->
						<div id="gls-prof-backups-box" class="gls-prof-backups-box" style="display:none;">
							<h4>&#128273; <?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Save Your 10 Single-Use Backup Recovery Codes Now!', 'บันทึกรหัสสำรองฉุกเฉิน 10 ชุดของคุณไว้ในที่ปลอดภัยทันที!' ) ); ?></h4>
							<p><?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'For your security, these codes are stored hashed and will NEVER be shown again after you leave this page.', 'เพื่อความปลอดภัยสูงสุด รหัสเหล่านี้ถูกเข้ารหัสแบบทางเดียว (Hashed) และจะไม่แสดงซ้ำอีกเมื่อออกจากหน้านี้' ) ); ?></p>
							<pre id="gls-prof-backups-list" class="gls-prof-backups-pre"></pre>
							<div class="gls-prof-actions">
								<button type="button" class="button button-primary" id="gls-prof-copy-backups">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Copy Backup Codes', 'คัดลอกรหัสสำรอง' ) ); ?>
								</button>
								<button type="button" class="button" id="gls-prof-download-backups">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Download .txt', 'ดาวน์โหลดไฟล์ .txt' ) ); ?>
								</button>
								<button type="button" class="button" onclick="window.location.reload();">
									<?php echo esc_html( Gawao_Login_Shield_I18n::tr( 'Done — I Saved My Codes', 'บันทึกเรียบร้อยแล้ว' ) ); ?>
								</button>
							</div>
						</div>
					</div>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * AJAX: Verify 6-digit TOTP code against pending secret, activate 2FA, and return 10 hashed backup codes once.
	 *
	 * @return void
	 */
	public static function ajax_enable_2fa() {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
		}
		check_ajax_referer( 'gls_profile_2fa_' . $user_id, 'nonce' );

		$code    = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$pending = trim( (string) get_user_meta( $user_id, self::META_PENDING_SECRET, true ) );

		if ( '' === $pending ) {
			wp_send_json_error( array( 'message' => 'Setup session expired. Please reload your profile page.' ), 400 );
		}

		$matched_slice = null;
		$fail_reason   = '';
		if ( ! self::verify_code( $pending, $code, 0, $matched_slice, $fail_reason, 1 ) ) {
			wp_send_json_error(
				array(
					'message' => Gawao_Login_Shield_I18n::tr(
						'Invalid 6-digit verification code. Check your phone clock and try again.',
						'รหัสยืนยัน 6 หลักไม่ถูกต้อง กรุณาตรวจสอบเวลาบนสมาร์ตโฟนแล้วลองอีกครั้ง'
					),
				),
				400
			);
		}

		update_user_meta( $user_id, self::META_SECRET, $pending );
		update_user_meta( $user_id, self::META_ENABLED, '1' );
		update_user_meta( $user_id, self::META_LAST_SLICE, (int) $matched_slice );
		update_user_meta( $user_id, self::META_ENABLED_AT, current_time( 'Y-m-d H:i' ) );
		delete_user_meta( $user_id, self::META_PENDING_SECRET );

		$backup_codes = self::generate_and_store_backup_codes( $user_id );

		wp_send_json_success(
			array(
				'backup_codes' => $backup_codes,
				'site_host'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
				'message'      => Gawao_Login_Shield_I18n::tr(
					'Two-Factor Authentication is now ACTIVE! Please copy or download your 10 backup codes below.',
					'เปิดใช้งานการยืนยันตัวตน 2 ชั้น (2FA) สำเร็จแล้ว! กรุณาคัดลอกหรือดาวน์โหลดรหัสสำรอง 10 ชุดด้านล่างทันที'
				),
			)
		);
	}

	/**
	 * AJAX: Disable 2FA for a user (allowed for self or an Administrator resetting a locked-out user).
	 *
	 * @return void
	 */
	public static function ajax_disable_2fa() {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( $user_id <= 0 || ! current_user_can( 'edit_user', $user_id ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
		}
		check_ajax_referer( 'gls_profile_2fa_' . $user_id, 'nonce' );

		delete_user_meta( $user_id, self::META_ENABLED );
		delete_user_meta( $user_id, self::META_SECRET );
		delete_user_meta( $user_id, self::META_PENDING_SECRET );
		delete_user_meta( $user_id, self::META_BACKUP_CODES );
		delete_user_meta( $user_id, self::META_LAST_SLICE );
		delete_user_meta( $user_id, self::META_ENABLED_AT );

		wp_send_json_success(
			array(
				'message' => Gawao_Login_Shield_I18n::tr(
					'Two-Factor Authentication has been disabled for this account.',
					'ปิดใช้งานการยืนยันตัวตน 2 ชั้น (2FA) สำหรับบัญชีนี้เรียบร้อยแล้ว'
				),
			)
		);
	}

	/**
	 * AJAX: Regenerate 10 fresh single-use 8-character Backup Recovery Codes.
	 *
	 * @return void
	 */
	public static function ajax_regenerate_backups() {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
		}
		check_ajax_referer( 'gls_profile_2fa_' . $user_id, 'nonce' );

		if ( ! self::user_has_2fa( $user_id ) ) {
			wp_send_json_error( array( 'message' => '2FA is not enabled.' ), 400 );
		}

		$backup_codes = self::generate_and_store_backup_codes( $user_id );

		wp_send_json_success(
			array(
				'backup_codes' => $backup_codes,
				'site_host'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
				'message'      => Gawao_Login_Shield_I18n::tr(
					'Generated 10 new backup recovery codes. Previous unused codes are now invalid.',
					'สร้างรหัสสำรองชุดใหม่ 10 รหัสเรียบร้อยแล้ว (รหัสชุดเก่าถูกยกเลิกทันที)'
				),
			)
		);
	}
}
