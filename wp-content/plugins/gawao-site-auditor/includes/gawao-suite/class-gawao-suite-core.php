<?php
/**
 * Gawao Suite Core — Unified Menu, Meow-Apps-Style Suite Dashboard,
 * 1-Click GitHub Product Installer/Activator/Updater & Shared UI Shell.
 *
 * @package Gawao_Suite
 * @version 1.0.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Gawao_Suite_Core' ) ) {

	class Gawao_Suite_Core {

		const VERSION       = '1.0.6';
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
				self::t( 'Gawao Suite Dashboard', 'Gawao Suite แดชบอร์ดรวม' ),
				self::t( 'Suite Dashboard', 'แดชบอร์ดรวม (Suite)' ),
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
					'openBtn'            => self::t( 'Open Settings', 'เปิดหน้าจัดการ' ),
					'actBtn'             => self::t( 'Activate', 'เปิดใช้งาน' ),
					'disableBtn'         => self::t( 'Disable', 'ปิดใช้งาน' ),
					'updBtnPrefix'       => self::t( 'Update to v', 'อัปเดตเป็น v' ),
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
				<?php else : ?>
					<div class="gawao-hub-grid">
						<?php foreach ( $enriched as $slug => $item ) :
							$st   = $item['_status'];
							$type = ! empty( $item['type'] ) ? $item['type'] : 'plugin';
							$icon = ! empty( $item['dashicon'] ) ? $item['dashicon'] : ( 'theme' === $type ? 'dashicons-admin-appearance' : 'dashicons-admin-plugins' );
							?>
							<div class="gawao-hub-card <?php echo $st['active'] ? 'is-active' : ''; ?>" data-card-slug="<?php echo esc_attr( $slug ); ?>" data-card-type="<?php echo esc_attr( $type ); ?>" data-menu-slug="<?php echo esc_attr( $st['menu_slug'] ); ?>" data-was-active="<?php echo $st['active'] ? '1' : '0'; ?>" data-had-update="<?php echo $st['has_update'] ? '1' : '0'; ?>">
								<div class="gawao-hub-card-top">
									<div class="gawao-hub-card-icon <?php echo 'theme' === $type ? 'is-theme' : 'is-plugin'; ?>">
										<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
									</div>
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

								<h3 class="gawao-hub-card-title"><?php echo esc_html( ! empty( $item['name'] ) ? $item['name'] : $slug ); ?></h3>
								<p class="gawao-hub-card-desc"><?php echo esc_html( ! empty( $item['tagline'] ) ? $item['tagline'] : '' ); ?></p>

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
									<?php elseif ( ! empty( $item['download_url'] ) ) : ?>
										<a href="<?php echo esc_url( $item['download_url'] ); ?>" class="button gawao-hub-btn" target="_blank" rel="noopener">
											<span class="dashicons dashicons-media-archive"></span> ZIP
										</a>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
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
			@unlink( $tmp_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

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
			.gawao-hub-card-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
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
			.gawao-hub-card-desc { margin: 0 0 18px; font-size: 13.5px; line-height: 1.55; color: #475569; flex: 1; }
			.gawao-hub-card-foot { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 14px; border-top: 1px solid #f1f5f9; }
			.wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable { color: #64748b; border-color: #cbd5e1; background: #fff; transition: color .15s ease, border-color .15s ease, background .15s ease; }
			.wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable:hover, .wp-core-ui .gawao-hub-wrap .button.gawao-hub-disable:focus { color: #dc2626; border-color: #fca5a5; background: #fef2f2; box-shadow: none; }
			.gawao-hub-footer { display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-top: 16px; font-size: 12.5px; color: #64748b; }
			.gawao-hub-footer a { color: #1a73e8; text-decoration: none; }
			.gawao-hub-footer a:hover { text-decoration: underline; }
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
						if (st.download_url) {
							$foot.append("<a href=\"" + escHtml(st.download_url) + "\" class=\"button gawao-hub-btn\" target=\"_blank\" rel=\"noopener\"><span class=\"dashicons dashicons-media-archive\"></span> ZIP</a>");
						}
					}
					if (st.active) {
						if (st.open_url) {
							$foot.append("<a href=\"" + escHtml(st.open_url) + "\" class=\"button gawao-hub-btn\"><span class=\"dashicons dashicons-admin-generic\"></span> " + escHtml(GawaoSuiteHub.i18n.openBtn) + "</a>");
						}
						if (data.type === "plugin") {
							$foot.append("<button type=\"button\" class=\"button gawao-hub-btn gawao-hub-disable gawao-hub-act\" data-action=\"deactivate\" data-slug=\"" + escHtml(data.slug) + "\"><span class=\"dashicons dashicons-controls-pause\"></span> " + escHtml(GawaoSuiteHub.i18n.disableBtn) + "</button>");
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
					var $card = $b.closest(".gawao-hub-card");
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
