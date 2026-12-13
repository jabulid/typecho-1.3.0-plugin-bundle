<?php
/**
 * 写文章/页面页的「签名档」工具栏（Vditor 版重构）
 *
 * 旧版签名档依附于已删除的 KindEditor 插件，其模板配置仍保留在数据库中的
 * plugin:KindEditor 选项里，这里直接复用，避免用户重新配置。
 * 插入目标优先使用 AdminBeautify 暴露的 window.__abVditor，其次原生 textarea。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$signatureDefaults = array(
    '打赏引导'   => '感谢阅读，如果本文对你有帮助，欢迎点赞、在看、{dashang}支持～',
    '打赏短代码' => '{dashang}',
    '赞助短代码' => '{BenPay}',
);

$signatureTemplates = $signatureDefaults;
try {
    $sigDb = \Typecho\Db::get();
    $sigRow = $sigDb->fetchRow(
        $sigDb->select('value')->from('table.options')->where('name = ?', 'plugin:KindEditor')
    );
    if ($sigRow && !empty($sigRow['value'])) {
        $sigPluginCfg = @json_decode($sigRow['value'], true);
        if (is_array($sigPluginCfg) && !empty($sigPluginCfg['signTemplates'])) {
            $sigDecoded = @json_decode($sigPluginCfg['signTemplates'], true);
            if (is_array($sigDecoded) && count($sigDecoded) > 0) {
                $signatureTemplates = $sigDecoded;
            }
        }
    }
} catch (\Throwable $e) {
    // 数据库读取失败时静默回退到内置默认模板
}

// 纯 ASCII 输出，规避 </script> / U+2028 等注入风险
$signatureJson = json_encode(
    $signatureTemplates,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
if (!is_string($signatureJson)) {
    $signatureJson = '{}';
}
?>
<div id="ab-signature-bar" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:8px 0 12px;padding:8px 12px;border-radius:8px;font-size:13px">
    <span style="font-weight:600;white-space:nowrap">签名档</span>
    <select id="ab-signature-select" style="padding:5px 10px;border-radius:6px;font-size:13px;font-family:inherit;max-width:220px"></select>
    <button type="button" id="ab-signature-insert" style="padding:5px 14px;border-radius:6px;font-size:13px;font-family:inherit">插入到光标处</button>
    <button type="button" id="ab-signature-append" style="padding:5px 14px;border-radius:6px;font-size:13px;font-family:inherit">追加到文末</button>
</div>
<style>
/* 签名栏主题适配：颜色统一交给 AdminBeautify 的 MD3 变量，深浅主题自动跟随。
   用 !important 覆盖后台对 select/button 的强规则，避免白底控件破坏深色编辑器。 */
#ab-signature-bar{background:var(--md-surface-container,#f5f5f5)!important;border:1px solid var(--md-outline-variant,#e5e5e5)!important;color:var(--md-on-surface,#555)!important}
#ab-signature-bar select,#ab-signature-bar button{background:var(--md-surface-container-lowest,#fff)!important;color:var(--md-on-surface,#333)!important;border:1px solid var(--md-outline-variant,#d5d5d5)!important;cursor:pointer}
#ab-signature-bar button:hover{background:var(--md-secondary-container,#e8e8e8)!important}
#ab-signature-bar select:focus,#ab-signature-bar button:focus-visible{outline:2px solid var(--md-primary,#6200ee);outline-offset:1px}
</style>
<script>
(function () {
    'use strict';
    var TEMPLATES = <?php echo $signatureJson; ?>;
    var bar = document.getElementById('ab-signature-bar');
    var sel = document.getElementById('ab-signature-select');
    if (!bar || !sel) { return; }

    Object.keys(TEMPLATES).forEach(function (key) {
        var opt = document.createElement('option');
        opt.value = key;
        opt.textContent = key;
        sel.appendChild(opt);
    });

    function getEditor() {
        if (window.__abVditor) { return window.__abVditor; }
        if (window.vditor && (typeof window.vditor.insertValue === 'function' || typeof window.vditor.insertMD === 'function')) {
            return window.vditor;
        }
        return null;
    }

    function getTextarea() {
        return document.getElementById('text') || document.querySelector('textarea[name="text"]');
    }

    function currentValue() {
        try {
            var ed = getEditor();
            if (ed && typeof ed.getValue === 'function') { return String(ed.getValue() || ''); }
        } catch (e) {}
        var ta = getTextarea();
        return ta ? String(ta.value || '') : '';
    }

    function insertAtCursor(text) {
        var ed = getEditor();
        if (ed && typeof ed.insertValue === 'function') { ed.insertValue(text); return true; }
        if (ed && typeof ed.insertMD === 'function') { ed.insertMD(text); return true; }
        var ta = getTextarea();
        if (!ta) { return false; }
        var start = ta.selectionStart, end = ta.selectionEnd;
        ta.value = ta.value.slice(0, start) + text + ta.value.slice(end);
        ta.selectionStart = ta.selectionEnd = start + text.length;
        ta.focus();
        return true;
    }

    function appendToEnd(text) {
        var ed = getEditor();
        var tail = currentValue().replace(/\s*$/, '') + '\n\n' + text + '\n';
        if (ed && typeof ed.setValue === 'function') { ed.setValue(tail); return true; }
        var ta = getTextarea();
        if (!ta) { return false; }
        ta.value = tail;
        ta.focus();
        return true;
    }

    function selectedText() { return String(TEMPLATES[sel.value] || ''); }

    var insertBtn = document.getElementById('ab-signature-insert');
    var appendBtn = document.getElementById('ab-signature-append');
    if (insertBtn) {
        insertBtn.addEventListener('click', function () { insertAtCursor(selectedText()); });
    }
    if (appendBtn) {
        appendBtn.addEventListener('click', function () { appendToEnd(selectedText()); });
    }
})();
</script>
