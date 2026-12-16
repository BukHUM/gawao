/**
 * TinyMCE: ปุ่ม "แทรก Shortcode" + modal เลือก shortcode (Article Options + Buy on Amazon)
 * รองรับ TinyMCE 4 (WordPress Classic Editor) และ TinyMCE 5
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */
(function() {
    'use strict';

    var shortcodes = [
        { value: 'chrysoberyl_product_review', text: 'Product Review Box', needForm: false },
        { value: 'chrysoberyl_pros_cons', text: 'Pros & Cons', needForm: false },
        { value: 'chrysoberyl_comparison_table', text: 'Comparison Table', needForm: false },
        { value: 'chrysoberyl_newsletter', text: 'Newsletter', needForm: false },
        { value: 'chrysoberyl_buy_amazon', text: 'Buy on Amazon', needForm: true }
    ];

    function getFormItemRow(ctrl) {
        if (!ctrl) return null;
        var el = ctrl.getEl ? ctrl.getEl() : (ctrl.$el && ctrl.$el[0]);
        if (!el) return null;
        if (el.closest) return el.closest('.mce-formitem') || el.closest('tr') || el.parentNode;
        for (var p = el.parentNode; p; p = p.parentNode) {
            if (p.className && (p.className.indexOf('mce-formitem') >= 0 || p.tagName === 'TR')) return p;
        }
        return el.parentNode;
    }

    function openShortcodeDialog(editor) {
        var selected = shortcodes[0].value;
        var win;

        function setBuyAmazonFieldsVisibility(show) {
            var urlCtrl = win.find('#url')[0] || win.find('[name="url"]')[0];
            var titleCtrl = win.find('#title')[0] || win.find('[name="title"]')[0];
            var urlRow = getFormItemRow(urlCtrl);
            var titleRow = getFormItemRow(titleCtrl);
            if (urlRow) urlRow.style.display = show ? '' : 'none';
            if (titleRow) titleRow.style.display = show ? '' : 'none';
            if (urlCtrl && typeof urlCtrl.visible === 'function') urlCtrl.visible(show);
            if (titleCtrl && typeof titleCtrl.visible === 'function') titleCtrl.visible(show);
        }

        win = editor.windowManager.open({
            title: 'แทรก Shortcode',
            width: 540,
            height: 380,
            body: [
                {
                    type: 'listbox',
                    name: 'shortcode_type',
                    label: 'เลือก Shortcode',
                    value: selected,
                    values: shortcodes.map(function(s) { return { text: s.text, value: s.value }; })
                },
                {
                    type: 'textbox',
                    name: 'url',
                    label: 'ลิงค์ปลายทาง (URL)',
                    placeholder: 'https://...',
                    minWidth: 420
                },
                {
                    type: 'textbox',
                    name: 'title',
                    label: 'ข้อความปุ่ม',
                    placeholder: 'ซื้อที่ Amazon',
                    minWidth: 420
                }
            ],
            buttons: [
                { text: 'ยกเลิก', onclick: function() { win.close(); } },
                {
                    text: 'แทรก',
                    subtype: 'primary',
                    onclick: function() {
                        var ctrl = win.find('#shortcode_type')[0] || win.find('[name="shortcode_type"]')[0];
                        if (ctrl && typeof ctrl.value === 'function') {
                            selected = ctrl.value();
                        }

                        var item = shortcodes.filter(function(s) { return s.value === selected; })[0];
                        if (!item) {
                            win.close();
                            return;
                        }

                        if (item.needForm) {
                            var urlCtrl = win.find('#url')[0] || win.find('[name="url"]')[0];
                            var titleCtrl = win.find('#title')[0] || win.find('[name="title"]')[0];
                            var url = (urlCtrl && typeof urlCtrl.value === 'function') ? (urlCtrl.value() || '').trim() : '';
                            var title = (titleCtrl && typeof titleCtrl.value === 'function') ? (titleCtrl.value() || '').trim() : '';
                            var tag = '[chrysoberyl_buy_amazon url="' + (url || '').replace(/"/g, '&quot;') + '" title="' + (title || 'ซื้อที่ Amazon').replace(/"/g, '&quot;') + '"]';
                            editor.insertContent(tag);
                        } else {
                            editor.insertContent('[' + selected + ']');
                        }
                        win.close();
                    }
                }
            ]
        });

        setTimeout(function() {
            var listbox = win.find('#shortcode_type')[0] || win.find('[name="shortcode_type"]')[0];
            var val = listbox && typeof listbox.value === 'function' ? listbox.value() : selected;
            setBuyAmazonFieldsVisibility(val === 'chrysoberyl_buy_amazon');
            if (listbox && listbox.on) {
                listbox.on('change', function() {
                    var v = listbox.value();
                    setBuyAmazonFieldsVisibility(v === 'chrysoberyl_buy_amazon');
                });
            }
        }, 80);
    }

    var iconUrl = typeof window.chrysoberylShortcodeIconUrl !== 'undefined' ? window.chrysoberylShortcodeIconUrl : '';
    if (!iconUrl) {
        iconUrl = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="#50575e" stroke-width="1.8" stroke-linecap="round"><path d="M8 4L4 10l4 6M12 4l4 6-4 6"/></svg>');
    }

    if (typeof tinymce !== 'undefined' && tinymce.PluginManager) {
        tinymce.PluginManager.add('chrysoberyl_shortcode', function(editor, url) {
            if (editor.addButton) {
                editor.addButton('chrysoberyl_shortcode', {
                    title: 'แทรก Shortcode',
                    image: iconUrl,
                    cmd: 'chrysoberyl_shortcode_insert'
                });
                editor.addCommand('chrysoberyl_shortcode_insert', function() {
                    openShortcodeDialog(editor);
                });
            } else if (editor.ui && editor.ui.registry) {
                editor.ui.registry.addButton('chrysoberyl_shortcode', {
                    image: iconUrl,
                    tooltip: 'แทรก Shortcode',
                    onAction: function() {
                        openShortcodeDialog(editor);
                    }
                });
            }
        });
    }
})();
