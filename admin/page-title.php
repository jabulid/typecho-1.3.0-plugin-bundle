<?php if (!defined('__TYPECHO_ADMIN__')) exit; ?>
<?php
// 仅写文章页展示两个工具按钮
$isWritePost = str_starts_with($menu->getCurrentMenuUrl(), 'write-post.php');
if ($isWritePost) {
    // 样式作用域限定在 .typecho-page-title 内，避免影响后台其他区域
    echo '<style>'
        // [布局] AB 主题用 justify-content:space-between 把按钮推到最右；写文章页改为标题后紧邻排列
        . '.typecho-page-title.ab-tools-inline'
        . '{justify-content:flex-start !important;gap:12px !important}'
        . '.typecho-page-title .tool-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;margin-left:8px;border-radius:6px;font-size:.85em;font-weight:500;line-height:1.4;white-space:nowrap;text-decoration:none;border:1px solid transparent;transition:background .18s,border-color .18s,transform .18s}'
        . '.typecho-page-title .tool-btn:hover{text-decoration:none;transform:translateY(-1px)}'
        . '.typecho-page-title .tool-btn svg{width:14px;height:14px;flex:none;fill:currentColor}'
        . '.typecho-page-title .tool-btn-bed{background:#e8f4fb;color:#2577a3;border-color:#cfe8f5}'
        . '.typecho-page-title .tool-btn-bed:hover{background:#d6ecf8;border-color:#a9d4ec}'
        . '.typecho-page-title .tool-btn-editor{background:#e9f7f0;color:#1f8155;border-color:#cbeedc}'
        . '.typecho-page-title .tool-btn-editor:hover{background:#d8f0e3;border-color:#a4e0c4}'
        . '</style>';
}
?>
<div class="typecho-page-title<?php echo $isWritePost ? ' ab-tools-inline' : ''; ?>">
    <h2><?php echo $menu->title; ?></h2>
    <?php
    if ($isWritePost) {
        // 后台上下文已注入 $options（Widget_Options），fallback 到 Helper 以兼容特殊入口
        $bedIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>';
        // [EditorOnline 集成] 原「在线增强编辑器」按钮与注入脚本已迁移至 AdminBeautify 插件
        // （配置项：编辑器设置 → 在线增强编辑器），此处不再输出，避免双重注入冲突。
        echo '<a class="tool-btn tool-btn-bed" href="https://imgbed.example.com/dashboard" target="_blank" rel="noopener">' . $bedIcon . _t('开启图床') . '</a>';
    }
    if (!empty($menu->addLink)) {
        echo "<a href=\"{$menu->addLink}\">" . _t("新增") . "</a>";
    }
    ?>
</div>
<?php /* [EditorOnline 集成] 注入脚本已迁移至 AdminBeautify 插件，此处不再输出，避免双重注入冲突。 */ ?>
