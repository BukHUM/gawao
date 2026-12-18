<?php
/**
 * Gawao Suite Core — Unified Menu, Meow-Apps-Style Suite Dashboard,
 * 1-Click GitHub Product Installer/Activator/Updater & Shared UI Shell.
 *
 * @package Gawao_Suite
 * @version 1.0.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Gawao_Suite_Core' ) ) {

	class Gawao_Suite_Core {

		const VERSION       = '1.0.9';
		const MENU_SLUG     = 'gawao-suite';
		const CATALOG_URL   = 'https://raw.githubusercontent.com/BukHUM/gawao/main/catalog.json';
		const TRANSIENT_KEY = 'gawao_suite_github_catalog';
		const CACHE_TTL     = 43200;

		/**
		 * @var bool
		 */
		private static $initialized = false;

		/**
		 * Initialize hooks.
		 */
		public static function init() {
			if ( self::$initialized ) {
				return;
			}
			self::$initialized = true;

			// Load standalone updater class if present, or share hooks directly.
			$updater_file = __DIR__ . '/class-gawao-github-updater.php';
			if ( file_exists( $updater_file ) ) {
				require_once $updater_file;
			}

			self::sync_registered_products();

			if ( is_admin() ) {
				add_action( 'admin_menu', array( __CLASS__, 'register_menus' ), 9 );
				add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_hub_assets' ) );
				add_action( 'wp_ajax_gawao_suite_action', array( __CLASS__, 'handle_ajax_action' ) );
			}
		}

		/**
		 * Sync all registered products with Gawao_GitHub_Updater.
		 */
		public static function sync_registered_products() {
			if ( ! class_exists( 'Gawao_GitHub_Updater' ) || empty( $GLOBALS['gawao_suite_products'] ) ) {
				return;
			}

			foreach ( $GLOBALS['gawao_suite_products'] as $slug => $prod ) {
				if ( ! empty( $prod['plugin_file'] ) && ! empty( $prod['version'] ) ) {
					Gawao_GitHub_Updater::register_plugin( array(
						'slug'        => $slug,
						'plugin_file' => $prod['plugin_file'],
						'version'     => $prod['version'],
					) );
				}
			}
		}

		/**
		 * Simple bilingual helper (TH / EN fallback; matches WP user locale).
		 *
		 * @param string $en English string.
		 * @param string $th Thai string.
		 * @return string
		 */
		public static function t( $en, $th = '' ) {
			$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
			if ( '' !== $th && 0 === strpos( (string) $locale, 'th' ) ) {
				return $th;
			}
			return $en;
		}

		/**
		 * Monochrome SVG Data URI icon for wp-admin sidebar.
		 *
		 * @return string
		 */
		private static function get_menu_icon_svg() {
			$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="black"><path d="M12 2L3 6.5v5.5c0 5.25 3.84 10.15 9 11.35 5.16-1.2 9-6.1 9-11.35V6.5L12 2zm0 3.18l6 3v3.82c0 3.87-2.64 7.52-6 8.63-3.36-1.11-6-4.76-6-8.63V8.18l6-3zm-1.1 9.42l5.3-5.3-1.4-1.42-3.9 3.9-1.7-1.7-1.4 1.42 3.1 3.1z"/></svg>';
			return 'data:image/svg+xml;base64,' . base64_encode( $svg );
		}

		/**
		 * Register top-level `Gawao` menu and submenus for Suite Dashboard + all active Gawao plugins.
		 */
		public static function register_menus() {
			$badge_count = self::count_available_updates();
			$menu_label  = 'Gawao Suite';
			if ( $badge_count > 0 ) {
				$menu_label .= sprintf( ' <span class="update-plugins count-%1$d"><span class="plugin-count">%1$d</span></span>', $badge_count );
			}

			add_menu_page(
				'Gawao Suite',
				$menu_label,
				'manage_options',
				self::MENU_SLUG,
				array( __CLASS__, 'render_dashboard_page' ),
				self::get_menu_icon_svg(),
				58
			);
			$GLOBALS['admin_page_hooks'][ self::MENU_SLUG ] = 'gawao';

			add_submenu_page(
				self::MENU_SLUG,
				'Gawao Suite — Dashboard',
				'Dashboard',
				'manage_options',
				self::MENU_SLUG,
				array( __CLASS__, 'render_dashboard_page' )
			);

			if ( ! empty( $GLOBALS['gawao_suite_products'] ) ) {
				$products = $GLOBALS['gawao_suite_products'];
				uasort( $products, function( $a, $b ) {
					$pa = isset( $a['position'] ) ? (int) $a['position'] : 20;
					$pb = isset( $b['position'] ) ? (int) $b['position'] : 20;
					return $pa - $pb;
				} );

				foreach ( $products as $prod ) {
					if ( empty( $prod['menu_slug'] ) || empty( $prod['render_callback'] ) ) {
						continue;
					}
					$cap        = ! empty( $prod['capability'] ) ? $prod['capability'] : 'manage_options';
					$page_title = ! empty( $prod['name'] ) ? $prod['name'] : $prod['menu_slug'];
					$menu_title = ! empty( $prod['menu_title'] ) ? $prod['menu_title'] : $page_title;

					add_submenu_page(
						self::MENU_SLUG,
						$page_title,
						$menu_title,
						$cap,
						$prod['menu_slug'],
						$prod['render_callback']
					);
				}
			}
		}

		/**
		 * Count updates available among installed Gawao products.
		 *
		 * @return int
		 */
		private static function count_available_updates() {
			$cached = get_site_transient( self::TRANSIENT_KEY );
			if ( ! is_array( $cached ) || empty( $cached['products'] ) ) {
				return 0;
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$installed_plugins = get_plugins();
			$count             = 0;

			if ( ! empty( $cached['core']['version'] ) && version_compare( (string) $cached['core']['version'], self::VERSION, '>' ) ) {
				$count++;
			}

			foreach ( $cached['products'] as $slug => $item ) {
				$type = ! empty( $item['type'] ) ? $item['type'] : 'plugin';
				$rver = ! empty( $item['version'] ) ? $item['version'] : '';
				if ( ! $rver ) {
					continue;
				}
				if ( 'theme' === $type ) {
					$th = wp_get_theme( $slug );
					if ( $th->exists() && version_compare( $rver, (string) $th->get( 'Version' ), '>' ) ) {
						$count++;
					}
				} else {
					$pfile = ! empty( $item['plugin_file'] ) ? $item['plugin_file'] : ( $slug . '/' . $slug . '.php' );
					if ( isset( $installed_plugins[ $pfile ] ) && version_compare( $rver, (string) $installed_plugins[ $pfile ]['Version'], '>' ) ) {
						$count++;
					}
				}
			}

			return $count;
		}

		/**
		 * Enqueue CSS/JS for the Suite Dashboard page.
		 *
		 * @param string $hook Current admin page hook.
		 */
		public static function enqueue_hub_assets( $hook ) {
			if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
				return;
			}

			wp_register_style( 'gawao-suite-hub', false, array(), self::VERSION );
			wp_enqueue_style( 'gawao-suite-hub' );
			wp_add_inline_style( 'gawao-suite-hub', self::get_hub_css() );

			wp_register_script( 'gawao-suite-hub', '', array( 'jquery' ), self::VERSION, true );
			wp_enqueue_script( 'gawao-suite-hub' );
			wp_localize_script( 'gawao-suite-hub', 'GawaoSuiteHub', array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'pluginsUrl' => admin_url( 'plugins.php' ),
				'nonce'      => wp_create_nonce( 'gawao_suite_nonce' ),
				'i18n'       => array(
					'queued'             => self::t( 'Queued...', 'รอคิว...' ),
					'installing'         => self::t( 'Installing...', 'กำลังติดตั้ง...' ),
					'updating'           => self::t( 'Updating...', 'กำลังอัปเดต...' ),
					'activating'         => self::t( 'Activating...', 'กำลังเปิดใช้งาน...' ),
					'deactivating'       => self::t( 'Disabling...', 'กำลังปิดใช้งาน...' ),
					'activeBadge'        => self::t( 'Active', 'ใช้งานอยู่' ),
					'inactBadge'         => self::t( 'Inactive', 'ปิดอยู่' ),
					'notInstBadge'       => self::t( 'Not Installed', 'ยังไม่ได้ติดตั้ง' ),
					'openBtn'            => self::t( 'Open Settings', 'เปิดหน้าจัดการ' ),
					'actBtn'             => self::t( 'Activate', 'เปิดใช้งาน' ),
					'disableBtn'         => self::t( 'Disable', 'ปิดใช้งาน' ),
					'detailsBtn'         => self::t( 'Details', 'รายละเอียด' ),
					'installBtn'         => self::t( 'Install & Activate', 'ติดตั้งและเปิดใช้งาน' ),
					'installThemeBtn'    => self::t( 'Install Theme', 'ติดตั้งธีม' ),
					'updBtnPrefix'       => self::t( 'Update to v', 'อัปเดตเป็น v' ),
					'tabDesc'            => self::t( 'Description', 'รายละเอียด' ),
					'tabInstall'         => self::t( 'Installation', 'วิธีติดตั้ง & ใช้งาน' ),
					'tabShots'           => self::t( 'Screenshots', 'ภาพประกอบ' ),
					'tabChangelog'       => self::t( 'Changelog', 'ประวัติอัปเดต (Changelog)' ),
					'metaVersion'        => self::t( 'Latest Version:', 'เวอร์ชันล่าสุด:' ),
					'metaInstalled'      => self::t( 'Installed on Site:', 'ติดตั้งบนเว็บนี้:' ),
					'metaAuthor'         => self::t( 'Author:', 'ผู้พัฒนา:' ),
					'metaUpdated'        => self::t( 'Last Updated:', 'อัปเดตล่าสุด:' ),
					'metaReqWp'          => self::t( 'Requires WordPress:', 'รองรับ WordPress:' ),
					'metaTested'         => self::t( 'Compatible up to:', 'ทดสอบถึงเวอร์ชัน:' ),
					'metaReqPhp'         => self::t( 'Requires PHP:', 'รองรับ PHP:' ),
					'metaLicense'        => self::t( 'License:', 'สัญญาอนุญาต:' ),
					'orHigher'           => self::t( 'or higher', 'ขึ้นไป' ),
					'linkHomepage'       => self::t( 'Plugin Homepage & Guide »', 'หน้าคู่มือ & เว็บไซต์หลัก »' ),
					'linkGithub'         => self::t( 'GitHub Source Repository »', 'ซอร์สโค้ดบน GitHub »' ),
					'linkZip'            => self::t( 'Download Installable .ZIP »', 'ดาวน์โหลดไฟล์ติดตั้ง .ZIP »' ),
					'clickToZoom'        => self::t( 'Click screenshot to open full resolution in a new tab', 'คลิกที่รูปภาพเพื่อเปิดดูภาพขนาดเต็มความละเอียดสูง' ),
					'previewHeading'     => self::t( 'UI Preview', 'ภาพตัวอย่างหน้าใช้งานจริง' ),
					'freeNote'           => self::t( '100% Free & Open-Source (GPLv2+) · Zero Guest Cookies', 'แจกฟรี 100% (GPLv2+) · ไม่สร้างคุกกี้กวนแคชหน้าบ้าน' ),
					'byAuthor'           => self::t( 'By', 'พัฒนาโดย' ),
					'activatedDone'      => self::t( 'Plugin activated:', 'เปิดใช้งานปลั๊กอินแล้ว:' ),
					'disabledDone'       => self::t( 'Plugin disabled:', 'ปิดใช้งานปลั๊กอินแล้ว:' ),
					'doneItem'           => self::t( 'Updated successfully:', 'ดำเนินการสำเร็จ:' ),
					'allDone'            => self::t( 'All queued tasks completed!', 'อัปเดต/ติดตั้งครบทุกรายการในคิวแล้ว!' ),
					'error'              => self::t( 'Action failed:', 'เกิดข้อผิดพลาด:' ),
					'refreshed'          => self::t( 'Catalog refreshed!', 'อัปเดตรายการล่าสุดแล้ว!' ),
					'confirmLastDisable' => self::t(
						'This is the last active Gawao plugin on your site. Disabling it will hide the Gawao Suite menu until you re-activate a Gawao plugin on the WordPress Plugins page. Continue?',
						'นี่คือปลั๊กอิน Gawao ตัวสุดท้ายที่เปิดใช้งานอยู่บนเว็บ การปิดใช้งานจะซ่อนเมนู Gawao Suite ชั่วคราว (สามารถไปเปิดใหม่ได้ที่หน้า Plugins ของ WordPress) ต้องการปิดใช้งานต่อหรือไม่?'
					),
				),
			) );
			wp_add_inline_script( 'gawao-suite-hub', self::get_hub_js() );
		}

		/**
		 * Fetch catalog (reusing Gawao_GitHub_Updater when available).
		 *
		 * @param bool $force Force refresh.
		 * @return array
		 */
		public static function get_catalog_data( $force = false ) {
			if ( class_exists( 'Gawao_GitHub_Updater' ) ) {
				$cat = Gawao_GitHub_Updater::get_catalog( $force );
				if ( is_array( $cat ) && ! empty( $cat['products'] ) ) {
					return $cat;
				}
			}

			if ( ! $force ) {
				$cached = get_site_transient( self::TRANSIENT_KEY );
				if ( is_array( $cached ) && ! empty( $cached['products'] ) ) {
					return $cached;
				}
			}

			$resp = wp_remote_get( self::CATALOG_URL, array( 'timeout' => 12 ) );
			if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
				$data = json_decode( wp_remote_retrieve_body( $resp ), true );
				if ( is_array( $data ) && ! empty( $data['products'] ) ) {
					set_site_transient( self::TRANSIENT_KEY, $data, self::CACHE_TTL );
					return $data;
				}
			}

			return array( 'products' => array() );
		}

		/**
		 * Determine local installation status of a catalog item.
		 *
		 * @param string $slug Product slug.
		 * @param array  $item Catalog entry.
		 * @return array
		 */
		private static function get_product_status( $slug, array $item ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$type       = ! empty( $item['type'] ) ? $item['type'] : 'plugin';
			$remote_ver = ! empty( $item['version'] ) ? (string) $item['version'] : '1.0.0';

			if ( 'theme' === $type ) {
				$theme     = wp_get_theme( $slug );
				$installed = $theme->exists();
				$active    = $installed && ( get_stylesheet() === $slug || get_template() === $slug );
				$local_ver = $installed ? (string) $theme->get( 'Version' ) : '';
				$has_upd   = $installed && version_compare( $remote_ver, $local_ver, '>' );
				$menu_slug = '';
				$open_url  = $active ? admin_url( 'themes.php?page=chrysoberyl-settings' ) : admin_url( 'themes.php' );
			} else {
				$pfile             = ! empty( $item['plugin_file'] ) ? $item['plugin_file'] : ( $slug . '/' . $slug . '.php' );
				$installed_plugins = get_plugins();
				$installed         = isset( $installed_plugins[ $pfile ] );
				$active            = $installed && is_plugin_active( $pfile );
				$local_ver         = $installed ? (string) $installed_plugins[ $pfile ]['Version'] : '';
				$has_upd           = $installed && version_compare( $remote_ver, $local_ver, '>' );
				$menu_slug         = isset( $GLOBALS['gawao_suite_products'][ $slug ]['menu_slug'] )
					? $GLOBALS['gawao_suite_products'][ $slug ]['menu_slug']
					: $slug;
				$open_url          = $active ? admin_url( 'admin.php?page=' . $menu_slug ) : admin_url( 'plugins.php' );
			}

			return array(
				'installed'    => $installed,
				'active'       => $active,
				'local_ver'    => $local_ver,
				'remote_ver'   => $remote_ver,
				'has_update'   => $has_upd,
				'menu_slug'    => $menu_slug,
				'open_url'     => $open_url,
				'download_url' => ! empty( $item['download_url'] ) ? (string) $item['download_url'] : '',
			);
		}

		/**
		 * Render the unified Gawao Suite Dashboard.
		 */
		public static function render_dashboard_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$force   = isset( $_GET['gawao_refresh'] ) && '1' === (string) $_GET['gawao_refresh']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$catalog = self::get_catalog_data( $force );
			$items   = ! empty( $catalog['products'] ) ? $catalog['products'] : array();

			$active_count = 0;
			$update_count = 0;
			$enriched     = array();

			foreach ( $items as $slug => $item ) {
				$st = self::get_product_status( $slug, $item );
				if ( $st['active'] ) {
					$active_count++;
				}
				if ( $st['has_update'] ) {
					$update_count++;
				}
				$enriched[ $slug ] = array_merge( $item, array( '_status' => $st ) );
			}

			$remote_core_ver = ! empty( $catalog['core']['version'] ) ? (string) $catalog['core']['version'] : self::VERSION;
			$core_has_update = version_compare( $remote_core_ver, self::VERSION, '>' );
			if ( $core_has_update ) {
				$update_count++;
			}
			?>
			<div class="wrap gawao-hub-wrap">
				<div class="gawao-hub-header">
					<div class="gawao-hub-brand">
						<div class="gawao-hub-logo">G</div>
						<div>
							<h1>
								Gawao Suite
								<?php if ( $core_has_update ) : ?>
									<span class="gawao-badge is-update" id="gawao-core-ver-pill"><?php echo esc_html( 'Core v' . self::VERSION . ' → v' . $remote_core_ver ); ?></span>
								<?php else : ?>
									<span class="gawao-hub-pill" id="gawao-core-ver-pill">Core v<?php echo esc_html( self::VERSION ); ?></span>
								<?php endif; ?>
							</h1>
							<p class="gawao-hub-sub">
								<?php echo esc_html( self::t( 'Fast, zero-bloat WordPress theme & plugins — manage, install, and update your entire suite in one place.', 'ศูนย์รวมธีมและปลั๊กอินคุณภาพสูงจาก Gawao — ติดตั้ง เปิดใช้งาน และอัปเดตทุกตัวได้ในคลิกเดียว' ) ); ?>
							</p>
						</div>
					</div>
					<div class="gawao-hub-actions">
						<?php if ( $core_has_update ) : ?>
							<button type="button" class="button button-primary gawao-hub-btn gawao-hub-act" id="gawao-hub-update-core" data-action="update_core" data-slug="gawao-suite-core" data-had-update="1">
								<span class="dashicons dashicons-superhero-alt"></span>
								<?php echo esc_html( self::t( 'Update Suite Core to v', 'อัปเดต Suite Core เป็น v' ) . $remote_core_ver ); ?>
							</button>
						<?php endif; ?>
						<?php if ( $update_count > 1 ) : ?>
							<button type="button" class="button button-primary gawao-hub-btn" id="gawao-hub-update-all">
								<span class="dashicons dashicons-Saved" style="display:none"></span>
								<span class="dashicons dashicons-update-alt"></span>
								<?php echo esc_html( self::t( 'Update All', 'อัปเดตทั้งหมด' ) . ' (' . (int) $update_count . ')' ); ?>
							</button>
						<?php endif; ?>
						<button type="button" class="button gawao-hub-btn" id="gawao-hub-refresh">
							<span class="dashicons dashicons-update"></span>
							<?php echo esc_html( self::t( 'Check for Updates', 'เช็กอัปเดตและปลั๊กอินใหม่' ) ); ?>
						</button>
						<a href="https://github.com/BukHUM/gawao" target="_blank" rel="noopener" class="button gawao-hub-btn">
							<span class="dashicons dashicons-external"></span> GitHub Repo
						</a>
						<a href="https://gawao.com" target="_blank" rel="noopener" class="button gawao-hub-btn">
							<span class="dashicons dashicons-admin-site-alt3"></span> Gawao.com
						</a>
					</div>
				</div>

				<div class="gawao-hub-stats">
					<div class="gawao-hub-stat">
						<span class="gawao-hub-stat-label"><?php echo esc_html( self::t( 'Total in Suite', 'สินค้าทั้งหมดในชุด' ) ); ?></span>
						<strong class="gawao-hub-stat-val" id="gawao-stat-total"><?php echo (int) count( $enriched ); ?></strong>
					</div>
					<div class="gawao-hub-stat">
						<span class="gawao-hub-stat-label"><?php echo esc_html( self::t( 'Active on This Site', 'เปิดใช้งานอยู่บนเว็บนี้' ) ); ?></span>
						<strong class="gawao-hub-stat-val is-green" id="gawao-stat-active"><?php echo (int) $active_count; ?></strong>
					</div>
					<div class="gawao-hub-stat">
						<span class="gawao-hub-stat-label"><?php echo esc_html( self::t( 'Updates Available', 'มีอัปเดตเวอร์ชันใหม่' ) ); ?></span>
						<strong class="gawao-hub-stat-val <?php echo $update_count > 0 ? 'is-amber' : ''; ?>" id="gawao-stat-updates"><?php echo (int) $update_count; ?></strong>
					</div>
				</div>

				<div id="gawao-hub-toast" class="gawao-hub-toast"></div>

				<?php if ( empty( $enriched ) ) : ?>
					<div class="gawao-hub-empty">
						<p><?php echo esc_html( self::t( 'Could not load catalog from GitHub. Please click "Check for Updates" to try again.', 'ไม่สามารถดึงข้อมูล catalog.json จาก GitHub ได้ กรุณากดปุ่ม "เช็กอัปเดต" อีกครั้ง' ) ); ?></p>
					</div>
				<?php else :
					$locale_str    = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
					$is_th_ui      = ( 0 === strpos( (string) $locale_str, 'th' ) );
					$details_store = array();
					?>
					<div class="gawao-hub-grid">
						<?php foreach ( $enriched as $slug => $item ) :
							$st      = $item['_status'];
							$type    = ! empty( $item['type'] ) ? $item['type'] : 'plugin';
							$icon    = ! empty( $item['dashicon'] ) ? $item['dashicon'] : ( 'theme' === $type ? 'dashicons-admin-appearance' : 'dashicons-admin-plugins' );
							$p_name  = ! empty( $item['name'] ) ? $item['name'] : $slug;
							$tagline = ( $is_th_ui && ! empty( $item['tagline_th'] ) )
								? $item['tagline_th']
								: ( ! empty( $item['tagline'] ) ? $item['tagline'] : '' );

							$sec       = ! empty( $item['sections'] ) && is_array( $item['sections'] ) ? $item['sections'] : array();
							$desc_raw  = '';
							if ( $is_th_ui && ! empty( $sec['description_clean_th'] ) ) {
								$desc_raw = $sec['description_clean_th'];
							} elseif ( ! empty( $sec['description_clean_en'] ) ) {
								$desc_raw = $sec['description_clean_en'];
							} elseif ( ! empty( $sec['description'] ) ) {
								$desc_raw = $sec['description'];
							}
							if ( '' === $desc_raw ) {
								$desc_raw = '<p>' . esc_html( $tagline ) . '</p>';
							}

							$inst_raw = ( $is_th_ui && ! empty( $sec['installation_th'] ) )
								? $sec['installation_th']
								: ( ! empty( $sec['installation'] ) ? $sec['installation'] : '' );

							$shots_clean = array();
							if ( ! empty( $item['screenshots'] ) && is_array( $item['screenshots'] ) ) {
								foreach ( $item['screenshots'] as $sh ) {
									$s_url = ( $is_th_ui && ! empty( $sh['url_th'] ) ) ? $sh['url_th'] : ( ! empty( $sh['url_en'] ) ? $sh['url_en'] : '' );
									$s_cap = ( $is_th_ui && ! empty( $sh['caption_th'] ) ) ? $sh['caption_th'] : ( ! empty( $sh['caption_en'] ) ? $sh['caption_en'] : '' );
									if ( '' !== $s_url ) {
										$shots_clean[] = array(
											'url'     => esc_url_raw( $s_url ),
											'caption' => sanitize_text_field( $s_cap ),
										);
									}
								}
							}

							$details_store[ $slug ] = array(
								'slug'         => $slug,
								'type'         => $type,
								'name'         => sanitize_text_field( $p_name ),
								'icon'         => sanitize_html_class( $icon ),
								'tagline'      => sanitize_text_field( $tagline ),
								'version'      => ! empty( $item['version'] ) ? sanitize_text_field( $item['version'] ) : '1.0.0',
								'released_at'  => ! empty( $item['released_at'] ) ? sanitize_text_field( $item['released_at'] ) : '',
								'requires_wp'  => ! empty( $item['requires_wp'] ) ? sanitize_text_field( $item['requires_wp'] ) : '6.0',
								'tested_up_to' => ! empty( $item['tested_up_to'] ) ? sanitize_text_field( $item['tested_up_to'] ) : '7.2',
								'requires_php' => ! empty( $item['requires_php'] ) ? sanitize_text_field( $item['requires_php'] ) : '7.4',
								'author'       => ! empty( $item['author'] ) ? sanitize_text_field( $item['author'] ) : 'Gawao',
								'author_url'   => esc_url_raw( ! empty( $item['author_url'] ) ? $item['author_url'] : 'https://gawao.com' ),
								'homepage'     => esc_url_raw( ! empty( $item['homepage'] ) ? $item['homepage'] : 'https://github.com/BukHUM/gawao' ),
								'download_url' => esc_url_raw( ! empty( $item['download_url'] ) ? $item['download_url'] : '' ),
								'description'  => wp_kses_post( $desc_raw ),
								'installation' => wp_kses_post( $inst_raw ),
								'changelog'    => ! empty( $sec['changelog'] ) ? wp_kses_post( $sec['changelog'] ) : '',
								'screenshots'  => $shots_clean,
								'status'       => $st,
							);
							?>
							<div class="gawao-hub-card <?php echo $st['active'] ? 'is-active' : ''; ?>" data-card-slug="<?php echo esc_attr( $slug ); ?>" data-card-type="<?php echo esc_attr( $type ); ?>" data-menu-slug="<?php echo esc_attr( $st['menu_slug'] ); ?>" data-was-active="<?php echo $st['active'] ? '1' : '0'; ?>" data-had-update="<?php echo $st['has_update'] ? '1' : '0'; ?>">
								<div class="gawao-hub-card-top">
									<button type="button" class="gawao-hub-card-icon <?php echo 'theme' === $type ? 'is-theme' : 'is-plugin'; ?> gawao-open-details" data-slug="<?php echo esc_attr( $slug ); ?>" aria-label="<?php echo esc_attr( $p_name ); ?>">
										<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
									</button>
									<div class="gawao-hub-badges">
										<span class="gawao-badge is-type"><?php echo 'theme' === $type ? esc_html( self::t( 'Theme', 'ธีม' ) ) : esc_html( self::t( 'Plugin', 'ปลั๊กอิน' ) ); ?></span>
										<?php if ( ! empty( $item['is_new'] ) && ! $st['installed'] ) : ?>
											<span class="gawao-badge is-new">NEW</span>
										<?php endif; ?>
										<?php if ( $st['has_update'] ) : ?>
											<span class="gawao-badge is-update"><?php echo esc_html( sprintf( 'v%s → v%s', $st['local_ver'], $st['remote_ver'] ) ); ?></span>
										<?php elseif ( $st['active'] ) : ?>
											<span class="gawao-badge is-active"><?php echo esc_html( self::t( 'Active', 'ใช้งานอยู่' ) . ' · v' . $st['local_ver'] ); ?></span>
										<?php elseif ( $st['installed'] ) : ?>
											<span class="gawao-badge is-inactive"><?php echo esc_html( self::t( 'Inactive', 'ปิดอยู่' ) . ' · v' . $st['local_ver'] ); ?></span>
										<?php else : ?>
											<span class="gawao-badge is-avail"><?php echo esc_html( 'v' . $st['remote_ver'] ); ?></span>
										<?php endif; ?>
									</div>
								</div>

								<h3 class="gawao-hub-card-title">
									<button type="button" class="gawao-hub-title-btn gawao-open-details" data-slug="<?php echo esc_attr( $slug ); ?>">
										<?php echo esc_html( $p_name ); ?>
									</button>
								</h3>
								<p class="gawao-hub-card-desc"><?php echo esc_html( $tagline ); ?></p>

								<div class="gawao-hub-card-foot">
									<?php if ( $st['has_update'] ) : ?>
										<button type="button" class="button button-primary gawao-hub-act" data-action="update" data-slug="<?php echo esc_attr( $slug ); ?>">
											<span class="dashicons dashicons-update"></span>
											<?php echo esc_html( self::t( 'Update to v', 'อัปเดตเป็น v' ) . $st['remote_ver'] ); ?>
										</button>
									<?php endif; ?>

									<?php if ( ! $st['installed'] ) : ?>
										<button type="button" class="button button-primary gawao-hub-act" data-action="install" data-slug="<?php echo esc_attr( $slug ); ?>">
											<span class="dashicons dashicons-download"></span>
											<?php echo 'theme' === $type ? esc_html( self::t( 'Install Theme', 'ติดตั้งธีม' ) ) : esc_html( self::t( 'Install & Activate', 'ติดตั้งและเปิดใช้งาน' ) ); ?>
										</button>
									<?php elseif ( ! $st['active'] ) : ?>
										<button type="button" class="button <?php echo $st['has_update'] ? 'gawao-hub-btn' : 'button-primary'; ?> gawao-hub-act" data-action="activate" data-slug="<?php echo esc_attr( $slug ); ?>">
											<span class="dashicons dashicons-yes-alt"></span>
											<?php echo esc_html( self::t( 'Activate', 'เปิดใช้งาน' ) ); ?>
										</button>
									<?php endif; ?>

									<?php if ( $st['active'] ) : ?>
										<a href="<?php echo esc_url( $st['open_url'] ); ?>" class="button gawao-hub-btn">
											<span class="dashicons dashicons-admin-generic"></span>
											<?php echo esc_html( self::t( 'Open Settings', 'เปิดหน้าจัดการ' ) ); ?>
										</a>
										<?php if ( 'plugin' === $type ) : ?>
											<button type="button" class="button gawao-hub-btn gawao-hub-disable gawao-hub-act" data-action="deactivate" data-slug="<?php echo esc_attr( $slug ); ?>">
												<span class="dashicons dashicons-controls-pause"></span>
												<?php echo esc_html( self::t( 'Disable', 'ปิดใช้งาน' ) ); ?>
											</button>
										<?php endif; ?>
									<?php endif; ?>

									<button type="button" class="button gawao-hub-btn gawao-open-details" data-slug="<?php echo esc_attr( $slug ); ?>">
										<span class="dashicons dashicons-info-outline"></span>
										<?php echo esc_html( self::t( 'Details', 'รายละเอียด' ) ); ?>
									</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<script type="application/json" id="gawao-suite-details-data"><?php echo wp_json_encode( $details_store, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

					<div id="gawao-details-modal" class="gawao-modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true" style="display:none;">
						<div class="gawao-modal-window">
							<div class="gawao-modal-banner">
								<div class="gawao-modal-head-left">
									<div id="gawao-m-icon" class="gawao-modal-icon is-plugin"><span class="dashicons dashicons-admin-plugins"></span></div>
									<div>
										<div class="gawao-modal-title-row">
											<h2 id="gawao-m-title"></h2>
											<span id="gawao-m-status-badge" class="gawao-badge is-avail"></span>
										</div>
										<p id="gawao-m-author" class="gawao-modal-byline"></p>
									</div>
								</div>
								<button type="button" class="gawao-modal-close" id="gawao-m-close" aria-label="<?php echo esc_attr( self::t( 'Close', 'ปิดหน้าต่าง' ) ); ?>">
									<span class="dashicons dashicons-no-alt"></span>
								</button>
							</div>

							<div class="gawao-modal-tabs" role="tablist">
								<button type="button" class="gawao-modal-tab is-active" data-tab="description"></button>
								<button type="button" class="gawao-modal-tab" data-tab="screenshots"></button>
								<button type="button" class="gawao-modal-tab" data-tab="installation"></button>
								<button type="button" class="gawao-modal-tab" data-tab="changelog"></button>
							</div>

							<div class="gawao-modal-body">
								<div class="gawao-modal-main">
									<div class="gawao-modal-pane is-active" data-pane="description" id="gawao-m-pane-desc"></div>
									<div class="gawao-modal-pane" data-pane="screenshots" id="gawao-m-pane-shots"></div>
									<div class="gawao-modal-pane" data-pane="installation" id="gawao-m-pane-inst"></div>
									<div class="gawao-modal-pane" data-pane="changelog" id="gawao-m-pane-chg"></div>
								</div>
								<aside class="gawao-modal-side" id="gawao-m-sidebar"></aside>
							</div>

							<div class="gawao-modal-foot">
								<span class="gawao-modal-foot-note" id="gawao-m-foot-note"></span>
								<div class="gawao-modal-foot-actions" id="gawao-m-actions"></div>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<div class="gawao-hub-footer">
					<span>Gawao Suite Core v<?php echo esc_html( self::VERSION ); ?></span>
					<span>&middot;</span>
					<span>Suite by <a href="https://gawao.com" target="_blank" rel="noopener"><strong>Gawao</strong></a></span>
				</div>
			</div>
			<?php
		}

		/**
		 * Handle 1-Click Install / Activate / Update / Refresh via AJAX.
		 */
		public static function handle_ajax_action() {
			check_ajax_referer( 'gawao_suite_nonce', 'nonce' );

			$do   = isset( $_POST['suite_action'] ) ? sanitize_key( wp_unslash( $_POST['suite_action'] ) ) : '';
			$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

			if ( 'refresh' === $do ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_send_json_error( array( 'message' => 'Permission denied.' ) );
				}
				delete_site_transient( self::TRANSIENT_KEY );
				self::get_catalog_data( true );
				delete_site_transient( 'update_plugins' );
				delete_site_transient( 'update_themes' );
				wp_send_json_success( array( 'message' => 'Refreshed.' ) );
			}

			if ( 'update_core' === $do ) {
				self::handle_update_core();
			}

			$catalog = self::get_catalog_data();
			if ( empty( $slug ) || empty( $catalog['products'][ $slug ] ) ) {
				wp_send_json_error( array( 'message' => 'Unknown product slug.' ) );
			}

			$item = $catalog['products'][ $slug ];
			$type = ! empty( $item['type'] ) ? $item['type'] : 'plugin';
			$pkg  = ! empty( $item['download_url'] ) ? esc_url_raw( $item['download_url'] ) : '';

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/misc.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			require_once ABSPATH . 'wp-admin/includes/theme.php';

			if ( 'theme' === $type ) {
				if ( ! current_user_can( 'install_themes' ) ) {
					wp_send_json_error( array( 'message' => 'Insufficient permissions to manage themes.' ) );
				}

				if ( 'install' === $do || 'update' === $do ) {
					if ( empty( $pkg ) ) {
						wp_send_json_error( array( 'message' => 'Missing theme package URL.' ) );
					}
					$skin     = new WP_Ajax_Upgrader_Skin();
					$upgrader = new Theme_Upgrader( $skin );
					$res      = $upgrader->install( $pkg, array( 'overwrite_package' => true ) );
					if ( is_wp_error( $res ) || ! $res ) {
						$err = is_wp_error( $res ) ? $res->get_error_message() : $skin->get_error_messages();
						$msg = ! empty( $err ) ? $err : $skin->get_upgrade_messages();
						wp_send_json_error( array( 'message' => is_array( $msg ) ? implode( ' ', $msg ) : (string) $msg ) );
					}
					wp_clean_themes_cache( true );
					delete_site_transient( 'update_themes' );
					wp_send_json_success( array(
						'message' => 'Theme installed/updated.',
						'slug'    => $slug,
						'type'    => $type,
						'name'    => ! empty( $item['name'] ) ? $item['name'] : $slug,
						'status'  => self::get_product_status( $slug, $item ),
					) );
				} elseif ( 'activate' === $do ) {
					if ( ! current_user_can( 'switch_themes' ) ) {
						wp_send_json_error( array( 'message' => 'Cannot switch themes.' ) );
					}
					switch_theme( $slug );
					wp_send_json_success( array(
						'message' => 'Theme activated.',
						'slug'    => $slug,
						'type'    => $type,
						'name'    => ! empty( $item['name'] ) ? $item['name'] : $slug,
						'status'  => self::get_product_status( $slug, $item ),
					) );
				}
			} else {
				$pfile = ! empty( $item['plugin_file'] ) ? $item['plugin_file'] : ( $slug . '/' . $slug . '.php' );

				if ( 'install' === $do || 'update' === $do ) {
					if ( ! current_user_can( 'install_plugins' ) ) {
						wp_send_json_error( array( 'message' => 'Insufficient permissions to install or update plugins.' ) );
					}
					if ( empty( $pkg ) ) {
						wp_send_json_error( array( 'message' => 'Missing plugin package URL.' ) );
					}
					$was_active = is_plugin_active( $pfile );
					$skin       = new WP_Ajax_Upgrader_Skin();
					$upgrader   = new Plugin_Upgrader( $skin );
					$res        = $upgrader->install( $pkg, array( 'overwrite_package' => true ) );
					if ( is_wp_error( $res ) || ! $res ) {
						$err = is_wp_error( $res ) ? $res->get_error_message() : $skin->get_error_messages();
						$msg = ! empty( $err ) ? $err : $skin->get_upgrade_messages();
						wp_send_json_error( array( 'message' => is_array( $msg ) ? implode( ' ', $msg ) : (string) $msg ) );
					}
					wp_clean_plugins_cache( true );
					delete_site_transient( 'update_plugins' );
					if ( ( 'install' === $do || $was_active ) && current_user_can( 'activate_plugins' ) && ! is_plugin_active( $pfile ) ) {
						$act = activate_plugin( $pfile );
						if ( is_wp_error( $act ) && 'install' === $do ) {
							wp_send_json_error( array( 'message' => $act->get_error_message() ) );
						}
					}
					wp_send_json_success( array(
						'message' => 'Plugin installed/updated.',
						'slug'    => $slug,
						'type'    => $type,
						'name'    => ! empty( $item['name'] ) ? $item['name'] : $slug,
						'status'  => self::get_product_status( $slug, $item ),
					) );
				} elseif ( 'activate' === $do ) {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						wp_send_json_error( array( 'message' => 'Cannot activate plugins.' ) );
					}
					$act = activate_plugin( $pfile );
					if ( is_wp_error( $act ) ) {
						wp_send_json_error( array( 'message' => $act->get_error_message() ) );
					}
					wp_clean_plugins_cache( false );
					wp_send_json_success( array(
						'message' => 'Plugin activated.',
						'slug'    => $slug,
						'type'    => $type,
						'name'    => ! empty( $item['name'] ) ? $item['name'] : $slug,
						'status'  => self::get_product_status( $slug, $item ),
					) );
				} elseif ( 'deactivate' === $do ) {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						wp_send_json_error( array( 'message' => 'Cannot deactivate plugins.' ) );
					}
					if ( is_plugin_active( $pfile ) ) {
						deactivate_plugins( $pfile, false, false );
					}
					wp_clean_plugins_cache( false );

					$remaining_suite_plugins = 0;
					$active_plugins          = (array) get_option( 'active_plugins', array() );
					foreach ( $active_plugins as $ap ) {
						$ap_dir = dirname( WP_PLUGIN_DIR . '/' . $ap );
						if ( file_exists( $ap_dir . '/includes/gawao-suite/gawao-suite-loader.php' ) ) {
							$remaining_suite_plugins++;
						}
					}

					wp_send_json_success( array(
						'message'                 => 'Plugin deactivated.',
						'slug'                    => $slug,
						'type'                    => $type,
						'name'                    => ! empty( $item['name'] ) ? $item['name'] : $slug,
						'status'                  => self::get_product_status( $slug, $item ),
						'remaining_suite_plugins' => $remaining_suite_plugins,
					) );
				}
			}

			wp_send_json_error( array( 'message' => 'Invalid action.' ) );
		}

		/**
		 * Standalone 1-click updater for Gawao Suite Core across all installed Gawao plugins.
		 */
		private static function handle_update_core() {
			if ( ! current_user_can( 'install_plugins' ) ) {
				wp_send_json_error( array( 'message' => 'Insufficient permissions to update Suite Core.' ) );
			}

			$catalog  = self::get_catalog_data( true );
			$core_inf = ! empty( $catalog['core'] ) && is_array( $catalog['core'] ) ? $catalog['core'] : array();
			$pkg      = ! empty( $core_inf['download_url'] ) ? esc_url_raw( $core_inf['download_url'] ) : '';
			$new_ver  = ! empty( $core_inf['version'] ) ? sanitize_text_field( $core_inf['version'] ) : '';

			if ( empty( $pkg ) || empty( $new_ver ) ) {
				wp_send_json_error( array( 'message' => 'Missing Suite Core package metadata in catalog.json.' ) );
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
			global $wp_filesystem;

			if ( ! $wp_filesystem ) {
				wp_send_json_error( array( 'message' => 'Could not initialize WP_Filesystem.' ) );
			}

			$tmp_zip = download_url( $pkg, 30 );
			if ( is_wp_error( $tmp_zip ) ) {
				wp_send_json_error( array( 'message' => $tmp_zip->get_error_message() ) );
			}

			$extract_dir = trailingslashit( $wp_filesystem->wp_content_dir() ) . 'upgrade/gawao-core-' . wp_generate_password( 8, false );
			$wp_filesystem->mkdir( $extract_dir );

			$unzipped = unzip_file( $tmp_zip, $extract_dir );
			wp_delete_file( $tmp_zip );

			if ( is_wp_error( $unzipped ) ) {
				$wp_filesystem->delete( $extract_dir, true );
				wp_send_json_error( array( 'message' => $unzipped->get_error_message() ) );
			}

			$src_dir = trailingslashit( $extract_dir ) . 'gawao-suite-core/';
			if ( ! $wp_filesystem->is_dir( $src_dir ) ) {
				$src_dir = trailingslashit( $extract_dir );
			}

			$required_files = array(
				'gawao-suite-loader.php',
				'class-gawao-suite-core.php',
				'class-gawao-github-updater.php',
			);
			foreach ( $required_files as $rf ) {
				if ( ! $wp_filesystem->exists( $src_dir . $rf ) ) {
					$wp_filesystem->delete( $extract_dir, true );
					wp_send_json_error( array( 'message' => 'Invalid Suite Core archive: missing ' . $rf ) );
				}
			}

			// Propagate updated Suite Core into EVERY installed Gawao plugin that bundles gawao-suite
			$updated_targets = 0;
			$plugins_dir     = trailingslashit( WP_PLUGIN_DIR );
			$entries         = $wp_filesystem->dirlist( $plugins_dir );
			if ( is_array( $entries ) ) {
				foreach ( $entries as $folder => $info ) {
					if ( 'd' !== $info['type'] ) {
						continue;
					}
					$target_suite_dir = $plugins_dir . trailingslashit( $folder ) . 'includes/gawao-suite/';
					if ( $wp_filesystem->is_dir( $target_suite_dir ) ) {
						foreach ( $required_files as $rf ) {
							$dest_file = $target_suite_dir . $rf;
							$wp_filesystem->copy( $src_dir . $rf, $dest_file, true, FS_CHMOD_FILE );
							if ( function_exists( 'opcache_invalidate' ) ) {
								@opcache_invalidate( $dest_file, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
							}
						}
						$updated_targets++;
					}
				}
			}

			// Also keep Gawao Theme standalone updater in sync if theme is installed
			$theme_updater = trailingslashit( get_theme_root() ) . 'gawao/inc/class-gawao-github-updater.php';
			if ( $wp_filesystem->exists( $theme_updater ) ) {
				$wp_filesystem->copy( $src_dir . 'class-gawao-github-updater.php', $theme_updater, true, FS_CHMOD_FILE );
				if ( function_exists( 'opcache_invalidate' ) ) {
					@opcache_invalidate( $theme_updater, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				}
			}

			$wp_filesystem->delete( $extract_dir, true );

			wp_send_json_success( array(
				'message'         => sprintf( 'Gawao Suite Core updated to v%s across %d plugin(s).', $new_ver, $updated_targets ),
				'slug'            => 'gawao-suite-core',
				'type'            => 'core',
				'name'            => 'Gawao Suite Core v' . $new_ver,
				'core_version'    => $new_ver,
				'updated_targets' => $updated_targets,
			) );
		}

		/**
		 * Clean shared CSS for the Suite Hub.
		 *
		 * @return string
		 */
		private static function get_hub_css() {
			return '
			.wrap.gawao-hub-wrap { max-width: none !important; margin: 18px 20px 36px 0 !important; font-family: "Google Sans", "Noto Sans Thai", -apple-system, BlinkMacSystemFont, sans-serif; color: #0f172a; }
			.gawao-hub-wrap *, .gawao-hub-wrap *::before, .gawao-hub-wrap *::after { box-sizing: border-box; }
			.gawao-hub-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 24px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.04); }
			.gawao-hub-brand { display: flex; align-items: center; gap: 16px; }
			.gawao-hub-logo { width: 46px; height: 46px; border-radius: 13px; background: linear-gradient(135deg, #1a73e8, #1d4ed8); color: #fff; font-size: 22px; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(26,115,232,.28); flex-shrink: 0; }
			.gawao-hub-header h1 { margin: 0 !important; padding: 0 !important; font-size: 22px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 10px; }
			.gawao-hub-pill { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; color: #1d4ed8; background: #eff6ff; border: 1px solid #bfdbfe; }
			.gawao-hub-sub { margin: 5px 0 0; font-size: 13.5px; color: #64748b; }
			.gawao-hub-actions { display: flex; flex-wrap: wrap; gap: 8px; }
			.wp-core-ui .gawao-hub-wrap .button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 36px; padding: 0 14px; border-radius: 9px; font-weight: 600; line-height: 1.2; }
			.gawao-hub-wrap .button .dashicons { display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; font-size: 16px; line-height: 1; margin: 0; }
			.gawao-hub-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 18px; }
			.gawao-hub-stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; }
			.gawao-hub-stat-label { font-size: 13px; font-weight: 600; color: #64748b; }
			.gawao-hub-stat-val { font-size: 24px; font-weight: 800; color: #0f172a; }
			.gawao-hub-stat-val.is-green { color: #16a34a; }
			.gawao-hub-stat-val.is-amber { color: #d97706; }
			.gawao-hub-toast { display: none; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600; }
			.gawao-hub-toast.is-ok { display: block; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
			.gawao-hub-toast.is-err { display: block; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
			.gawao-hub-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 16px; }
			.gawao-hub-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 22px; display: flex; flex-direction: column; transition: border-color .15s ease, box-shadow .15s ease; box-shadow: 0 1px 3px rgba(15,23,42,.03); }
			.gawao-hub-card:hover { border-color: #93c5fd; box-shadow: 0 8px 24px rgba(15,23,42,.06); }
			.gawao-hub-card.is-active { border-color: #bfdbfe; }
			.gawao-hub-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
			.gawao-hub-card-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 0; cursor: pointer; padding: 0; transition: transform .15s ease; }
			.gawao-hub-card-icon:hover { transform: scale(1.06); }
			.gawao-hub-card-icon.is-plugin { background: #eff6ff; color: #1a73e8; }
			.gawao-hub-card-icon.is-theme { background: #f3e8ff; color: #7e22ce; }
			.gawao-hub-card-icon .dashicons { font-size: 22px; width: 22px; height: 22px; }
			.gawao-hub-badges { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
			.gawao-badge { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
			.gawao-badge.is-type { background: #f1f5f9; color: #475569; }
			.gawao-badge.is-new { background: #dcfce7; color: #15803d; }
			.gawao-badge.is-active { background: #eff6ff; color: #1d4ed8; }
			.gawao-badge.is-inactive { background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; }
			.gawao-badge.is-update { background: #fef3c7; color: #b45309; }
			.gawao-badge.is-avail { background: #f1f5f9; color: #334155; }
			.gawao-hub-card-title { margin: 0 0 6px !important; font-size: 17px; font-weight: 700; color: #0f172a; }
			.gawao-hub-title-btn { background: none; border: 0; padding: 0; margin: 0; font: inherit; color: #0f172a; cursor: pointer; text-align: left; transition: color .15s ease; }
			.gawao-hub-title-btn:hover, .gawao-hub-title-btn:focus { color: #1a73e8; text-decoration: underline; outline: none; }
			.gawao-hub-card-desc { margin: 0 0 18px; font-size: 13.5px; line-height: 1.55; color: #475569; flex: 1; }
			.gawao-hub-card-foot { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 14px; border-top: 1px solid #f1f5f9; }
			.wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable { color: #64748b; border-color: #cbd5e1; background: #fff; transition: color .15s ease, border-color .15s ease, background .15s ease; }
			.wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable:hover, .wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable:focus { color: #dc2626; border-color: #fca5a5; background: #fef2f2; box-shadow: none; }
			.gawao-hub-footer { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-top: 16px; font-size: 12.5px; color: #64748b; }
			.gawao-hub-footer a { color: #1a73e8; text-decoration: none; }
			.gawao-hub-footer a:hover { text-decoration: underline; }
			/* WordPress-Style Product Details Modal */
			body.gawao-modal-open { overflow: hidden; }
			.gawao-modal-backdrop { position: fixed; inset: 0; z-index: 100050; background: rgba(15, 23, 42, .62); backdrop-filter: blur(2px); display: flex; align-items: center; justify-content: center; padding: 28px 20px; }
			.gawao-modal-window { width: 100%; max-width: 960px; max-height: calc(100vh - 56px); background: #fff; border-radius: 18px; box-shadow: 0 28px 70px rgba(15, 23, 42, .34); display: flex; flex-direction: column; overflow: hidden; border: 1px solid #cbd5e1; }
			.gawao-modal-banner { padding: 20px 24px; background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-shrink: 0; }
			.gawao-modal-head-left { display: flex; align-items: center; gap: 16px; }
			.gawao-modal-icon { width: 54px; height: 54px; border-radius: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 12px rgba(26, 115, 232, .14); }
			.gawao-modal-icon.is-plugin { background: #fff; color: #1a73e8; border: 1px solid #bfdbfe; }
			.gawao-modal-icon.is-theme { background: #fff; color: #7e22ce; border: 1px solid #e9d5ff; }
			.gawao-modal-icon .dashicons { font-size: 28px; width: 28px; height: 28px; }
			.gawao-modal-title-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
			.gawao-modal-title-row h2 { margin: 0 !important; padding: 0 !important; font-size: 21px; font-weight: 800; color: #0f172a; line-height: 1.25; }
			.gawao-modal-byline { margin: 4px 0 0 !important; font-size: 13px; color: #475569; }
			.gawao-modal-byline a { color: #1a73e8; text-decoration: none; font-weight: 600; }
			.gawao-modal-byline a:hover { text-decoration: underline; }
			.gawao-modal-close { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #cbd5e1; background: #fff; color: #475569; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: all .15s ease; }
			.gawao-modal-close:hover { background: #f1f5f9; color: #0f172a; border-color: #94a3b8; }
			.gawao-modal-tabs { display: flex; flex-wrap: wrap; gap: 4px; padding: 0 24px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-shrink: 0; }
			.gawao-modal-tab { background: none; border: 0; border-bottom: 3px solid transparent; padding: 12px 16px; font-size: 13.5px; font-weight: 700; color: #64748b; cursor: pointer; transition: color .15s ease, border-color .15s ease; }
			.gawao-modal-tab:hover { color: #0f172a; }
			.gawao-modal-tab.is-active { color: #1a73e8; border-bottom-color: #1a73e8; background: #fff; border-radius: 8px 8px 0 0; }
			.gawao-modal-body { flex: 1; min-height: 0; overflow-y: auto; display: grid; grid-template-columns: minmax(0, 1fr) 265px; background: #fff; }
			@media (max-width: 782px) { .gawao-modal-body { grid-template-columns: 1fr; } }
			.gawao-modal-main { padding: 22px 26px; font-size: 14px; line-height: 1.65; color: #334155; }
			.gawao-modal-pane { display: none; }
			.gawao-modal-pane.is-active { display: block; }
			.gawao-modal-main p { margin: 0 0 14px; font-size: 14px; line-height: 1.65; }
			.gawao-modal-main ul, .gawao-modal-main ol { margin: 0 0 16px 20px; padding: 0; }
			.gawao-modal-main ul { list-style: disc; }
			.gawao-modal-main ol { list-style: decimal; }
			.gawao-modal-main li { margin-bottom: 8px; line-height: 1.6; }
			.gawao-modal-main h4 { margin: 18px 0 8px; font-size: 15px; font-weight: 800; color: #0f172a; padding-bottom: 5px; border-bottom: 1px solid #f1f5f9; }
			.gawao-modal-main h4:first-child { margin-top: 0; }
			.gawao-modal-main code { background: #f1f5f9; color: #0f172a; padding: 2px 6px; border-radius: 5px; font-size: 12.5px; }
			.gawao-modal-shot-card { margin: 0 0 18px; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #f8fafc; }
			.gawao-modal-shot-card a { display: block; line-height: 0; }
			.gawao-modal-shot-card img { width: 100%; height: auto; display: block; }
			.gawao-modal-shot-cap { padding: 10px 14px; font-size: 12.5px; color: #475569; border-top: 1px solid #e2e8f0; background: #fff; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
			.gawao-modal-side { padding: 20px 22px; background: #f8fafc; border-left: 1px solid #e2e8f0; font-size: 13px; color: #475569; }
			@media (max-width: 782px) { .gawao-modal-side { border-left: 0; border-top: 1px solid #e2e8f0; } }
			.gawao-meta-list { margin: 0; padding: 0; list-style: none; }
			.gawao-meta-list li { padding: 8px 0; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 2px; }
			.gawao-meta-list li:first-child { padding-top: 0; }
			.gawao-meta-lbl { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .02em; }
			.gawao-meta-val { font-size: 13px; font-weight: 600; color: #0f172a; }
			.gawao-meta-links { margin-top: 14px; display: flex; flex-direction: column; gap: 8px; }
			.gawao-meta-links a { color: #1a73e8; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 5px; }
			.gawao-meta-links a:hover { text-decoration: underline; }
			.gawao-modal-foot { padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0; }
			.gawao-modal-foot-note { font-size: 12.5px; color: #64748b; font-weight: 500; }
			.gawao-modal-foot-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
			@keyframes gawaoSpin { to { transform: rotate(360deg); } }
			.gawao-spin { animation: gawaoSpin .9s linear infinite; }
			';
		}

		/**
		 * JS for Sequential Queue + In-Place UI Updates (Zero page reload, just like WP plugins.php).
		 *
		 * @return string
		 */
		private static function get_hub_js() {
			return '
			jQuery(function($){
				var queue = [];
				var busy  = false;
				var detailsMap = {};
				var currentModalSlug = "";

				try {
					var rawJson = $("#gawao-suite-details-data").text();
					if (rawJson) {
						detailsMap = JSON.parse(rawJson) || {};
					}
				} catch (e) {
					detailsMap = {};
				}

				function showToast(msg, ok) {
					var $t = $("#gawao-hub-toast");
					$t.removeClass("is-ok is-err").addClass(ok ? "is-ok" : "is-err").text(msg).show();
				}

				function escHtml(s) {
					return $("<div>").text(s || "").html();
				}

				function setBtnLabel($btn, iconClass, text) {
					$btn.html("<span class=\"dashicons " + iconClass + "\"></span> " + escHtml(text));
				}

				function updateCountersAndSidebar(data) {
					var $card     = $(".gawao-hub-card[data-card-slug=\"" + data.slug + "\"]");
					var wasActive = $card.attr("data-was-active") === "1";
					var hadUpdate = $card.attr("data-had-update") === "1";
					var st        = data.status || {};

					if (!wasActive && st.active) {
						$card.attr("data-was-active", "1");
						var curAct = parseInt($("#gawao-stat-active").text(), 10) || 0;
						$("#gawao-stat-active").text(curAct + 1);
					} else if (wasActive && !st.active) {
						$card.attr("data-was-active", "0");
						var decAct = Math.max(0, (parseInt($("#gawao-stat-active").text(), 10) || 0) - 1);
						$("#gawao-stat-active").text(decAct);
					}

					if (hadUpdate && !st.has_update) {
						$card.attr("data-had-update", "0");
						var curUpd = Math.max(0, (parseInt($("#gawao-stat-updates").text(), 10) || 0) - 1);
						$("#gawao-stat-updates").text(curUpd);
						if (curUpd === 0) {
							$("#gawao-stat-updates").removeClass("is-amber");
							$("#gawao-hub-update-all").fadeOut(150);
							$("#toplevel_page_gawao-suite .update-plugins").remove();
						} else {
							$("#toplevel_page_gawao-suite .plugin-count").text(curUpd);
						}
					}

					// Dynamically sync sidebar submenu links for activated / deactivated plugins
					if (data.type === "plugin") {
						var $sub  = $("#toplevel_page_gawao-suite ul.wp-submenu");
						var mSlug = st.menu_slug || $card.attr("data-menu-slug") || data.slug;
						if ($sub.length) {
							if (st.active && st.open_url) {
								if (!$sub.find("a[href*=\"page=" + mSlug + "\"]").length) {
									var shortName = (data.name || data.slug).replace(/^Gawao\s+(SEO\s+)?/i, "");
									$sub.append("<li><a href=\"" + escHtml(st.open_url) + "\">" + escHtml(shortName) + "</a></li>");
								}
							} else if (!st.active) {
								$sub.find("a[href*=\"page=" + mSlug + "\"]").closest("li").remove();
								if (data.slug === "gawao-link-page") {
									$sub.find("a[href*=\"post_type=gawao_link\"]").closest("li").remove();
								} else if (data.slug === "gawao-timeline") {
									$sub.find("a[href*=\"post_type=gawao_timeline\"]").closest("li").remove();
								}
							}
						}
					}
				}

				function updateCardInPlace($card, data) {
					var st      = data.status || {};
					var $badges = $card.find(".gawao-hub-badges");
					var $foot   = $card.find(".gawao-hub-card-foot");

					$card.toggleClass("is-active", !!st.active);
					$badges.find(".is-new, .is-update, .is-active, .is-inactive, .is-avail").remove();
					if (st.has_update) {
						$badges.append("<span class=\"gawao-badge is-update\">" + escHtml("v" + st.local_ver + " → v" + st.remote_ver) + "</span>");
					} else if (st.active) {
						$badges.append("<span class=\"gawao-badge is-new\">&#10003; " + escHtml(GawaoSuiteHub.i18n.activeBadge + " · v" + st.local_ver) + "</span>");
					} else if (st.installed) {
						$badges.append("<span class=\"gawao-badge is-inactive\">" + escHtml(GawaoSuiteHub.i18n.inactBadge + " · v" + st.local_ver) + "</span>");
					}

					$foot.empty();
					if (st.has_update) {
						$foot.append("<button type=\"button\" class=\"button button-primary gawao-hub-act\" data-action=\"update\" data-slug=\"" + escHtml(data.slug) + "\"><span class=\"dashicons dashicons-update\"></span> " + escHtml(GawaoSuiteHub.i18n.updBtnPrefix + st.remote_ver) + "</button>");
					}
					if (st.installed && !st.active) {
						var actCls = st.has_update ? "button gawao-hub-btn gawao-hub-act" : "button button-primary gawao-hub-act";
						$foot.append("<button type=\"button\" class=\"" + actCls + "\" data-action=\"activate\" data-slug=\"" + escHtml(data.slug) + "\"><span class=\"dashicons dashicons-yes-alt\"></span> " + escHtml(GawaoSuiteHub.i18n.actBtn) + "</button>");
					}
					if (st.active) {
						if (st.open_url) {
							$foot.append("<a href=\"" + escHtml(st.open_url) + "\" class=\"button gawao-hub-btn\"><span class=\"dashicons dashicons-admin-generic\"></span> " + escHtml(GawaoSuiteHub.i18n.openBtn) + "</a>");
						}
						if (data.type === "plugin") {
							$foot.append("<button type=\"button\" class=\"button gawao-hub-btn gawao-hub-disable gawao-hub-act\" data-action=\"deactivate\" data-slug=\"" + escHtml(data.slug) + "\"><span class=\"dashicons dashicons-controls-pause\"></span> " + escHtml(GawaoSuiteHub.i18n.disableBtn) + "</button>");
						}
					}
					$foot.append("<button type=\"button\" class=\"button gawao-hub-btn gawao-open-details\" data-slug=\"" + escHtml(data.slug) + "\"><span class=\"dashicons dashicons-info-outline\"></span> " + escHtml(GawaoSuiteHub.i18n.detailsBtn) + "</button>");

					if (detailsMap[data.slug]) {
						detailsMap[data.slug].status = st;
						if (currentModalSlug === data.slug && $("#gawao-details-modal").is(":visible")) {
							renderModalStatusAndActions(detailsMap[data.slug]);
						}
					}
				}

				function processNext() {
					if (busy || queue.length === 0) {
						if (!busy && queue.length === 0) {
							$("#gawao-hub-update-all").prop("disabled", false);
						}
						return;
					}
					busy = true;
					var job   = queue.shift();
					var $b    = job.$btn;
					var $card = $(".gawao-hub-card[data-card-slug=\"" + job.slug + "\"]");
					var verb  = GawaoSuiteHub.i18n.updating;
					if (job.act === "install") {
						verb = GawaoSuiteHub.i18n.installing;
					} else if (job.act === "activate") {
						verb = GawaoSuiteHub.i18n.activating;
					} else if (job.act === "deactivate") {
						verb = GawaoSuiteHub.i18n.deactivating;
					}

					setBtnLabel($b, "dashicons-update gawao-spin", verb);

					$.post(GawaoSuiteHub.ajaxUrl, {
						action: "gawao_suite_action",
						nonce: GawaoSuiteHub.nonce,
						suite_action: job.act,
						slug: job.slug
					}).done(function(res){
						if (res && res.success && res.data) {
							if (job.act === "deactivate" && typeof res.data.remaining_suite_plugins !== "undefined" && parseInt(res.data.remaining_suite_plugins, 10) === 0) {
								window.location.href = GawaoSuiteHub.pluginsUrl;
								return;
							}
							if (res.data.type === "core") {
								$("#gawao-core-ver-pill").attr("class", "gawao-badge is-new").html("&#10003; Core v" + escHtml(res.data.core_version));
								$b.fadeOut(150, function(){ $(this).remove(); });
								var curUpd = Math.max(0, (parseInt($("#gawao-stat-updates").text(), 10) || 0) - 1);
								$("#gawao-stat-updates").text(curUpd);
								if (curUpd === 0) {
									$("#gawao-stat-updates").removeClass("is-amber");
									$("#gawao-hub-update-all").fadeOut(150);
									$("#toplevel_page_gawao-suite .update-plugins").remove();
								} else {
									$("#toplevel_page_gawao-suite .plugin-count").text(curUpd);
								}
							} else {
								updateCountersAndSidebar(res.data);
								updateCardInPlace($card, res.data);
							}
							if (job.act === "deactivate") {
								showToast(GawaoSuiteHub.i18n.disabledDone + " " + (res.data.name || job.slug), true);
							} else if (job.act === "activate") {
								showToast(GawaoSuiteHub.i18n.activatedDone + " " + (res.data.name || job.slug), true);
							} else if (queue.length === 0) {
								showToast(GawaoSuiteHub.i18n.allDone, true);
							} else {
								showToast(GawaoSuiteHub.i18n.doneItem + " " + (res.data.name || job.slug), true);
							}
						} else {
							showToast(GawaoSuiteHub.i18n.error + " " + ((res && res.data && res.data.message) || "Unknown error"), false);
							$b.prop("disabled", false).removeAttr("data-queued").html(job.origHtml);
						}
					}).fail(function(xhr){
						showToast(GawaoSuiteHub.i18n.error + " HTTP " + xhr.status, false);
						$b.prop("disabled", false).removeAttr("data-queued").html(job.origHtml);
					}).always(function(){
						busy = false;
						processNext();
					});
				}

				function enqueueButton($b) {
					if (!$b.length || $b.attr("data-queued") === "1") {
						return;
					}
					var act = $b.data("action");
					if (act === "deactivate") {
						var activePlugins = $(".gawao-hub-card[data-card-type=\"plugin\"][data-was-active=\"1\"]").length;
						if (activePlugins <= 1 && !window.confirm(GawaoSuiteHub.i18n.confirmLastDisable)) {
							return;
						}
					}
					var origHtml = $b.html();
					var slug     = $b.data("slug");
					$b.attr("data-queued", "1").prop("disabled", true);
					setBtnLabel($b, "dashicons-clock", GawaoSuiteHub.i18n.queued);
					queue.push({ $btn: $b, act: act, slug: slug, origHtml: origHtml });
					processNext();
				}

				function renderModalStatusAndActions(item) {
					var st     = item.status || {};
					var $badge = $("#gawao-m-status-badge");
					var $acts  = $("#gawao-m-actions");
					var $instLi = $("#gawao-m-installed-ver");

					if (st.has_update) {
						$badge.attr("class", "gawao-badge is-update").text("v" + st.local_ver + " → v" + st.remote_ver);
					} else if (st.active) {
						$badge.attr("class", "gawao-badge is-new").html("&#10003; " + escHtml(GawaoSuiteHub.i18n.activeBadge + " · v" + st.local_ver));
					} else if (st.installed) {
						$badge.attr("class", "gawao-badge is-inactive").text(GawaoSuiteHub.i18n.inactBadge + " · v" + st.local_ver);
					} else {
						$badge.attr("class", "gawao-badge is-avail").text("v" + (st.remote_ver || item.version));
					}

					if ($instLi.length) {
						$instLi.text(st.installed ? ("v" + st.local_ver + " (" + (st.active ? GawaoSuiteHub.i18n.activeBadge : GawaoSuiteHub.i18n.inactBadge) + ")") : GawaoSuiteHub.i18n.notInstBadge);
					}

					$acts.empty();
					if (st.has_update) {
						$acts.append("<button type=\"button\" class=\"button button-primary gawao-hub-act\" data-action=\"update\" data-slug=\"" + escHtml(item.slug) + "\"><span class=\"dashicons dashicons-update\"></span> " + escHtml(GawaoSuiteHub.i18n.updBtnPrefix + st.remote_ver) + "</button>");
					}
					if (!st.installed) {
						var instLbl = item.type === "theme" ? GawaoSuiteHub.i18n.installThemeBtn : GawaoSuiteHub.i18n.installBtn;
						$acts.append("<button type=\"button\" class=\"button button-primary gawao-hub-act\" data-action=\"install\" data-slug=\"" + escHtml(item.slug) + "\"><span class=\"dashicons dashicons-download\"></span> " + escHtml(instLbl) + "</button>");
					} else if (!st.active) {
						var actCls = st.has_update ? "button gawao-hub-btn gawao-hub-act" : "button button-primary gawao-hub-act";
						$acts.append("<button type=\"button\" class=\"" + actCls + "\" data-action=\"activate\" data-slug=\"" + escHtml(item.slug) + "\"><span class=\"dashicons dashicons-yes-alt\"></span> " + escHtml(GawaoSuiteHub.i18n.actBtn) + "</button>");
					}
					if (st.active) {
						if (st.open_url) {
							$acts.append("<a href=\"" + escHtml(st.open_url) + "\" class=\"button button-primary\"><span class=\"dashicons dashicons-admin-generic\"></span> " + escHtml(GawaoSuiteHub.i18n.openBtn) + "</a>");
						}
						if (item.type === "plugin") {
							$acts.append("<button type=\"button\" class=\"button gawao-hub-btn gawao-hub-disable gawao-hub-act\" data-action=\"deactivate\" data-slug=\"" + escHtml(item.slug) + "\"><span class=\"dashicons dashicons-controls-pause\"></span> " + escHtml(GawaoSuiteHub.i18n.disableBtn) + "</button>");
						}
					}
					if (item.download_url) {
						$acts.append("<a href=\"" + escHtml(item.download_url) + "\" class=\"button gawao-hub-btn\" target=\"_blank\" rel=\"noopener\"><span class=\"dashicons dashicons-media-archive\"></span> ZIP</a>");
					}
				}

				function switchModalTab(tabName) {
					$(".gawao-modal-tab").removeClass("is-active");
					$(".gawao-modal-tab[data-tab=\"" + tabName + "\"]").addClass("is-active");
					$(".gawao-modal-pane").removeClass("is-active");
					$(".gawao-modal-pane[data-pane=\"" + tabName + "\"]").addClass("is-active");
					$(".gawao-modal-body").scrollTop(0);
				}

				function openDetailsModal(slug, initialTab) {
					var item = detailsMap[slug];
					if (!item) {
						return;
					}
					currentModalSlug = slug;
					var i18n  = GawaoSuiteHub.i18n;
					var shots = item.screenshots || [];

					$("#gawao-m-icon")
						.attr("class", "gawao-modal-icon " + (item.type === "theme" ? "is-theme" : "is-plugin"))
						.html("<span class=\"dashicons " + escHtml(item.icon) + "\"></span>");
					$("#gawao-m-title").text(item.name);
					$("#gawao-m-author").html(escHtml(i18n.byAuthor) + " <a href=\"" + escHtml(item.author_url) + "\" target=\"_blank\" rel=\"noopener\">" + escHtml(item.author) + "</a> &middot; <code>" + escHtml(item.slug) + "</code>");
					$("#gawao-m-foot-note").text(i18n.freeNote);

					$(".gawao-modal-tab[data-tab=\"description\"]").text(i18n.tabDesc);
					$(".gawao-modal-tab[data-tab=\"screenshots\"]").text(i18n.tabShots + (shots.length ? " (" + shots.length + ")" : "")).toggle(shots.length > 0);
					$(".gawao-modal-tab[data-tab=\"installation\"]").text(i18n.tabInstall).toggle(!!item.installation);
					$(".gawao-modal-tab[data-tab=\"changelog\"]").text(i18n.tabChangelog).toggle(!!item.changelog);

					var descHtml = item.description || "";
					if (shots.length > 0) {
						descHtml += "<h4>" + escHtml(i18n.previewHeading) + "</h4>";
						descHtml += "<div class=\"gawao-modal-shot-card\"><a href=\"" + escHtml(shots[0].url) + "\" target=\"_blank\" rel=\"noopener\"><img src=\"" + escHtml(shots[0].url) + "\" alt=\"" + escHtml(shots[0].caption || item.name) + "\" loading=\"lazy\" /></a>";
						descHtml += "<div class=\"gawao-modal-shot-cap\"><span>" + escHtml(shots[0].caption || item.name) + "</span><span class=\"dashicons dashicons-external\"></span></div></div>";
					}
					$("#gawao-m-pane-desc").html(descHtml);

					var shotsHtml = "";
					for (var i = 0; i < shots.length; i++) {
						shotsHtml += "<div class=\"gawao-modal-shot-card\"><a href=\"" + escHtml(shots[i].url) + "\" target=\"_blank\" rel=\"noopener\" title=\"" + escHtml(i18n.clickToZoom) + "\"><img src=\"" + escHtml(shots[i].url) + "\" alt=\"" + escHtml(shots[i].caption || item.name) + "\" loading=\"lazy\" /></a>";
						shotsHtml += "<div class=\"gawao-modal-shot-cap\"><span><strong>" + (i + 1) + ".</strong> " + escHtml(shots[i].caption || item.name) + "</span><span style=\"color:#1a73e8;font-weight:600;\">&#8599;</span></div></div>";
					}
					$("#gawao-m-pane-shots").html(shotsHtml);
					$("#gawao-m-pane-inst").html(item.installation || "");
					$("#gawao-m-pane-chg").html(item.changelog || "");

					var sideHtml = "<ul class=\"gawao-meta-list\">";
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaVersion) + "</span><span class=\"gawao-meta-val\">v" + escHtml(item.version) + "</span></li>";
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaInstalled) + "</span><span class=\"gawao-meta-val\" id=\"gawao-m-installed-ver\"></span></li>";
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaAuthor) + "</span><span class=\"gawao-meta-val\"><a href=\"" + escHtml(item.author_url) + "\" target=\"_blank\" rel=\"noopener\" style=\"color:#1a73e8;text-decoration:none;\">" + escHtml(item.author) + "</a></span></li>";
					if (item.released_at) {
						sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaUpdated) + "</span><span class=\"gawao-meta-val\">" + escHtml(item.released_at) + "</span></li>";
					}
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaReqWp) + "</span><span class=\"gawao-meta-val\">" + escHtml(item.requires_wp + " " + i18n.orHigher) + "</span></li>";
					if (item.tested_up_to) {
						sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaTested) + "</span><span class=\"gawao-meta-val\">WordPress " + escHtml(item.tested_up_to) + "</span></li>";
					}
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaReqPhp) + "</span><span class=\"gawao-meta-val\">PHP " + escHtml(item.requires_php + " " + i18n.orHigher) + "</span></li>";
					sideHtml += "<li><span class=\"gawao-meta-lbl\">" + escHtml(i18n.metaLicense) + "</span><span class=\"gawao-meta-val\">GPL v2 or later</span></li>";
					sideHtml += "</ul><div class=\"gawao-meta-links\">";
					if (item.homepage) {
						sideHtml += "<a href=\"" + escHtml(item.homepage) + "\" target=\"_blank\" rel=\"noopener\">" + escHtml(i18n.linkHomepage) + "</a>";
					}
					sideHtml += "<a href=\"https://github.com/BukHUM/gawao\" target=\"_blank\" rel=\"noopener\">" + escHtml(i18n.linkGithub) + "</a>";
					if (item.download_url) {
						sideHtml += "<a href=\"" + escHtml(item.download_url) + "\" target=\"_blank\" rel=\"noopener\">" + escHtml(i18n.linkZip) + "</a>";
					}
					sideHtml += "</div>";
					$("#gawao-m-sidebar").html(sideHtml);

					renderModalStatusAndActions(item);
					switchModalTab(initialTab || "description");
					$("body").addClass("gawao-modal-open");
					$("#gawao-details-modal").attr("aria-hidden", "false").fadeIn(140);
				}

				function closeDetailsModal() {
					currentModalSlug = "";
					$("body").removeClass("gawao-modal-open");
					$("#gawao-details-modal").attr("aria-hidden", "true").fadeOut(120);
				}

				$(document).on("click", ".gawao-open-details", function(e){
					e.preventDefault();
					var slug = $(this).data("slug");
					openDetailsModal(slug, "description");
				});

				$(document).on("click", ".gawao-modal-tab", function(){
					switchModalTab($(this).data("tab"));
				});

				$("#gawao-m-close").on("click", closeDetailsModal);
				$("#gawao-details-modal").on("click", function(e){
					if (e.target === this) {
						closeDetailsModal();
					}
				});
				$(document).on("keydown", function(e){
					if (e.key === "Escape" && $("#gawao-details-modal").is(":visible")) {
						closeDetailsModal();
					}
				});

				$(document).on("click", ".gawao-hub-act", function(){
					enqueueButton($(this));
				});

				$("#gawao-hub-update-all").on("click", function(){
					$(this).prop("disabled", true);
					if ($("#gawao-hub-update-core").length) {
						enqueueButton($("#gawao-hub-update-core"));
					}
					$(".gawao-hub-act[data-action=\"update\"]").each(function(){
						enqueueButton($(this));
					});
				});

				$("#gawao-hub-refresh").on("click", function(){
					if (busy || queue.length > 0) {
						return;
					}
					var $b = $(this);
					$b.prop("disabled", true).find(".dashicons").addClass("gawao-spin");
					$.post(GawaoSuiteHub.ajaxUrl, {
						action: "gawao_suite_action",
						nonce: GawaoSuiteHub.nonce,
						suite_action: "refresh"
					}).done(function(res){
						if (res && res.success) {
							showToast(GawaoSuiteHub.i18n.refreshed, true);
							window.location.reload();
						} else {
							showToast(GawaoSuiteHub.i18n.error + " " + ((res && res.data && res.data.message) || ""), false);
							$b.prop("disabled", false).find(".dashicons").removeClass("gawao-spin");
						}
					}).fail(function(){
						showToast(GawaoSuiteHub.i18n.error + " Network error", false);
						$b.prop("disabled", false).find(".dashicons").removeClass("gawao-spin");
					});
				});
			});
			';
		}
	}
}
