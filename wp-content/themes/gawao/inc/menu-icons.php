<?php
/**
 * Menu Icons Support
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add icon field to menu items
 */
function chrysoberyl_add_menu_icon_field( $item_id, $item, $depth = 0 ) {
    $menu_icon = get_post_meta( $item_id, '_menu_item_icon', true );
    $is_th     = strpos( (string) ( function_exists( 'determine_locale' ) ? determine_locale() : get_user_locale() ), 'th' ) === 0;
    ?>
    <p class="field-icon description description-wide">
        <label for="edit-menu-item-icon-<?php echo esc_attr( $item_id ); ?>">
            <?php _e( 'Icon Class (Font Awesome)', 'gawao' ); ?><br />
            <input type="text"
                   id="edit-menu-item-icon-<?php echo esc_attr( $item_id ); ?>"
                   class="widefat code edit-menu-item-icon"
                   name="menu-item-icon[<?php echo esc_attr( $item_id ); ?>]"
                   value="<?php echo esc_attr( $menu_icon ); ?>"
                   placeholder="fas fa-home" />
            <span class="description"><?php _e( 'Enter Font Awesome icon class (e.g., fas fa-home)', 'gawao' ); ?></span>
        </label>
    </p>
    <?php if ( 0 === (int) $depth ) : ?>
    <div class="description description-wide" style="margin:6px 0 8px;padding:8px 10px;background:#f8fafc;border-left:3px solid #1a73e8;border-radius:4px;font-size:11.5px;line-height:1.55;color:#334155;">
        <?php if ( $is_th ) : ?>
            <strong>สไตล์ปุ่มเด่น (ใส่ในช่อง CSS Classes):</strong><br />
            <code>nav-highlight</code> ปุ่มกรอบสีฟ้าเด่น &middot;
            <code>nav-highlight nav-icon-gift</code> ปุ่มเด่น + ไอคอนของขวัญ &middot;
            <code>nav-no-highlight</code> ปิดสไตล์เด่น<br />
            <span style="color:#64748b;">(เปิดช่อง CSS Classes ได้ที่ <em>Screen Options &rarr; CSS Classes</em> มุมขวาบน)</span>
        <?php else : ?>
            <strong>Highlight Button Style (CSS Classes):</strong><br />
            <code>nav-highlight</code> Soft blue pill &middot;
            <code>nav-highlight nav-icon-gift</code> Pill + gift icon &middot;
            <code>nav-no-highlight</code> Disable auto-highlight<br />
            <span style="color:#64748b;">(Enable CSS Classes via <em>Screen Options &rarr; CSS Classes</em> at top right)</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'chrysoberyl_add_menu_icon_field', 10, 3 );

/**
 * Save menu icon field
 */
function chrysoberyl_save_menu_icon_field( $menu_id, $menu_item_db_id ) {
    if ( isset( $_POST['menu-item-icon'][ $menu_item_db_id ] ) ) {
        $icon = sanitize_text_field( $_POST['menu-item-icon'][ $menu_item_db_id ] );
        update_post_meta( $menu_item_db_id, '_menu_item_icon', $icon );
    } else {
        delete_post_meta( $menu_item_db_id, '_menu_item_icon' );
    }
}
add_action( 'wp_update_nav_menu_item', 'chrysoberyl_save_menu_icon_field', 10, 2 );

/**
 * Get menu item icon
 *
 * @param int $item_id Menu item ID.
 * @return string Icon class.
 */
function chrysoberyl_get_menu_item_icon( $item_id ) {
    return get_post_meta( $item_id, '_menu_item_icon', true );
}
