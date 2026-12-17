<?php
/**
 * Template part: Author box (single post) — Multilingual E-E-A-T Editorial Bio (v1.1.4)
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

$post_id          = get_the_ID();
$author_id        = get_post_field( 'post_author', $post_id );
$author_name      = chrysoberyl_get_author_name( $post_id );
$custom_bio       = chrysoberyl_get_author_bio( $post_id );
$author_bio       = $custom_bio;
$author_url       = get_the_author_meta( 'url', $author_id );
$author_posts_url = get_author_posts_url( $author_id );

$cur_lang = 'th';
if ( function_exists( 'pll_current_language' ) ) {
    $detected = pll_current_language( 'slug' );
    if ( ! empty( $detected ) ) {
        $cur_lang = strtolower( (string) $detected );
    }
}

$eeat_i18n = array(
    'th' => array(
        'badge'      => 'กองบรรณาธิการ & ทีมพัฒนา · ก่อตั้งปี 2016',
        'bio'        => 'กองบรรณาธิการและทีมผู้พัฒนา Gawao.com (ก่อตั้งปี 2016 โดย Paitoon Pairor) ถ่ายทอดความรู้ไอที ความปลอดภัยไซเบอร์ (CVE) ระบบเซิร์ฟเวอร์ ซอฟต์แวร์ทำงาน AI และความปลอดภัยสินทรัพย์ดิจิทัลจากการทดสอบจริงและอ้างอิงเอกสารทางการ พร้อมพัฒนา WordPress Theme & Plugin แจกฟรี',
        'about_lbl'  => 'เกี่ยวกับเรา & มาตรฐานกองบรรณาธิการ',
        'posts_lbl'  => 'บทความทั้งหมด',
        'about_slug' => '%e0%b9%80%e0%b8%81%e0%b8%b5%e0%b9%88%e0%b8%a2%e0%b8%a7%e0%b8%81%e0%b8%b1%e0%b8%9a%e0%b9%80%e0%b8%a3%e0%b8%b2',
    ),
    'en' => array(
        'badge'      => 'Editorial & Engineering Team · Est. 2016',
        'bio'        => 'Gawao Editorial & Engineering Team (founded in 2016 by Paitoon Pairor). We publish verifiable cybersecurity (CVE) advisories, server & OS troubleshooting guides, Office productivity series, AI & digital-asset security reviews, and free open WordPress themes & plugins.',
        'about_lbl'  => 'About & Editorial Standards',
        'posts_lbl'  => 'All Articles',
        'about_slug' => 'en/about',
    ),
    'vi' => array(
        'badge'      => 'Ban Biên tập & Kỹ thuật · Thành lập 2016',
        'bio'        => 'Đội ngũ Biên tập & Kỹ thuật Gawao.com (thành lập năm 2016 bởi Paitoon Pairor) chuyên biên soạn hướng dẫn xử lý lỗi hệ thống, cảnh báo lỗ hổng an ninh mạng (CVE), chuỗi bài học Office, đánh giá AI & bảo mật ví cứng cùng các công cụ WordPress miễn phí.',
        'about_lbl'  => 'Giới thiệu & Tiêu chuẩn Biên tập',
        'posts_lbl'  => 'Tất cả bài viết',
        'about_slug' => 'vi/gioi-thieu',
    ),
    'de' => array(
        'badge'      => 'Redaktion & Entwicklerteam · Gegr. 2016',
        'bio'        => 'Redaktions- und Entwicklerteam von Gawao.com (gegründet 2016 von Paitoon Pairor). Wir veröffentlichen geprüfte IT-Sicherheitsanalysen (CVEs), Linux-/Windows-Praxisanleitungen, Office-Lernreihen, KI- & Hardware-Reviews sowie kostenlose WordPress-Themes und -Plugins.',
        'about_lbl'  => 'Über uns & Redaktionsstandards',
        'posts_lbl'  => 'Alle Beiträge',
        'about_slug' => 'de/ueber-uns',
    ),
    'fr' => array(
        'badge'      => 'Équipe Éditoriale & Technique · Fondé en 2016',
        'bio'        => 'L’équipe éditoriale et technique de Gawao.com (fondé en 2016 par Paitoon Pairor) publie des alertes de cybersécurité (CVE) vérifiées, des guides système Linux/Windows, des séries bureautiques, des tests IA & sécurité crypto ainsi que des outils WordPress gratuits.',
        'about_lbl'  => 'À propos & Charte éditoriale',
        'posts_lbl'  => 'Tous les articles',
        'about_slug' => 'fr/a-propos',
    ),
    'zh' => array(
        'badge'      => '編輯暨開發團隊 · 創立於 2016 年',
        'bio'        => 'Gawao.com 編輯暨開發團隊（2016 年由 Paitoon Pairor 創立），專注於可驗證的資安漏洞（CVE）通報、Windows／Linux 伺服器排錯指南、Office 實戰教學、AI 與硬體錢包評測，以及免費開源 WordPress 佈景主題與外掛。',
        'about_lbl'  => '關於我們與編輯審核標準',
        'posts_lbl'  => '所有文章',
        'about_slug' => 'zh/about-zh',
    ),
    'es' => array(
        'badge'      => 'Equipo Editorial y de Ingeniería · Fundado en 2016',
        'bio'        => 'Equipo editorial y de desarrollo de Gawao.com (fundado en 2016 por Paitoon Pairor). Publicamos alertas verificables de ciberseguridad (CVE), guías prácticas de Windows y servidores Linux, cursos de ofimática, análisis de IA y seguridad cripto, además de temas y plugins gratuitos para WordPress.',
        'about_lbl'  => 'Sobre nosotros y estándares editoriales',
        'posts_lbl'  => 'Todos los artículos',
        'about_slug' => 'es/sobre-nosotros',
    ),
    'ja' => array(
        'badge'      => '編集・エンジニアリングチーム · 2016年創設',
        'bio'        => 'Gawao.com 編集・開発チーム（2016年 Paitoon Pairor 創設）。検証可能な脆弱性（CVE）対策、Windows／Linuxサーバー実践ガイド、実務Office学習シリーズ、AI・ハードウェアウォレット徹底レビュー、および無料オープンソースのWordPressテーマ＆プラグインを公開しています。',
        'about_lbl'  => '運営者情報・編集方針',
        'posts_lbl'  => 'すべての記事',
        'about_slug' => 'ja/about-ja',
    ),
    'ko' => array(
        'badge'      => '편집 & 엔지니어링 팀 · 2016년 설립',
        'bio'        => 'Gawao.com 편집 및 개발 팀(2016년 Paitoon Pairor 설립). 재현 가능한 사이버 보안(CVE) 대응 가이드, Windows/Linux 서버 트러블슈팅, 실무 오피스 시리즈, AI 및 하드웨어 지갑 심층 리뷰와 무료 오픈소스 WordPress 테마·플러그인을 제작합니다.',
        'about_lbl'  => '소개 및 편집·검증 원칙',
        'posts_lbl'  => '전체 글 보기',
        'about_slug' => 'ko/about-ko',
    ),
);

$lang_pack   = isset( $eeat_i18n[ $cur_lang ] ) ? $eeat_i18n[ $cur_lang ] : $eeat_i18n['en'];
$custom_role = trim( (string) get_user_meta( $author_id, '_gawao_author_role', true ) );
$badge_text  = '' !== $custom_role ? $custom_role : $lang_pack['badge'];
$social_list = function_exists( 'gawao_get_author_profile_links' ) ? gawao_get_author_profile_links( $author_id ) : array();

if ( empty( $author_bio ) ) {
    $wp_desc = (string) get_the_author_meta( 'description', $author_id );
    // Use localized E-E-A-T bio on non-TH languages when WP user bio is empty or written in Thai
    if ( 'th' !== $cur_lang && ( '' === trim( $wp_desc ) || preg_match( '/[\x{0E00}-\x{0E7F}]/u', $wp_desc ) ) ) {
        $author_bio = $lang_pack['bio'];
    } else {
        $author_bio = '' !== trim( $wp_desc ) ? $wp_desc : $lang_pack['bio'];
    }
}

// Resolve localized About & Editorial Standards URL via Polylang translation of Page 1595
$about_url = '';
if ( function_exists( 'pll_get_post' ) ) {
    $tr_about_id = (int) pll_get_post( 1595, $cur_lang );
    if ( $tr_about_id > 0 && 'publish' === get_post_status( $tr_about_id ) ) {
        $about_url = get_permalink( $tr_about_id );
    }
}
if ( empty( $about_url ) ) {
    $about_url = home_url( '/' . trim( $lang_pack['about_slug'], '/' ) . '/' );
}
?>

<div class="gawao-author-wrap mt-16 pt-8 border-t border-gray-200" aria-label="<?php esc_attr_e( 'About the author', 'gawao' ); ?>">
    <div class="gawao-author-card">
        <a href="<?php echo esc_url( $author_posts_url ); ?>" class="gawao-author-avatar-link" tabindex="-1" aria-hidden="true">
            <?php echo get_avatar( $author_id, 200, '', $author_name, array( 'class' => 'gawao-author-avatar', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
        </a>
        <div class="gawao-author-body">
            <div class="gawao-author-head">
                <h3 class="gawao-author-name">
                    <a href="<?php echo esc_url( $author_posts_url ); ?>">
                        <?php echo esc_html( $author_name ); ?>
                    </a>
                </h3>
                <span class="gawao-author-badge">
                    <?php echo esc_html( $badge_text ); ?>
                </span>
            </div>
            <?php if ( ! empty( $author_bio ) ) : ?>
                <p class="gawao-author-bio">
                    <?php echo wp_kses_post( nl2br( $author_bio ) ); ?>
                </p>
            <?php endif; ?>
            <div class="gawao-author-actions">
                <a href="<?php echo esc_url( $about_url ); ?>" class="gawao-author-btn is-primary">
                    <svg class="gawao-author-btn-ico" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span><?php echo esc_html( $lang_pack['about_lbl'] ); ?></span>
                </a>
                <a href="<?php echo esc_url( $author_posts_url ); ?>" class="gawao-author-btn is-secondary" aria-label="<?php esc_attr_e( 'All posts by author', 'gawao' ); ?>">
                    <svg class="gawao-author-btn-ico" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6" />
                    </svg>
                    <span><?php echo esc_html( $lang_pack['posts_lbl'] ); ?></span>
                </a>
                <?php if ( ! empty( $social_list ) ) : ?>
                    <span class="gawao-author-divider" aria-hidden="true"></span>
                    <?php foreach ( $social_list as $soc ) : ?>
                        <a href="<?php echo esc_url( $soc['url'] ); ?>" class="gawao-author-btn is-social" target="_blank" rel="noopener noreferrer me" title="<?php echo esc_attr( $soc['label'] ); ?>" aria-label="<?php echo esc_attr( $soc['label'] ); ?>">
                            <span class="gawao-author-soc-ico"><?php echo $soc['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                            <span><?php echo esc_html( $soc['label'] ); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
