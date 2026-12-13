<?php
/**
 * 悦己绮世，自由如风。https://github.com/ScDuckXu/netsuko_typecho_theme
 * @package Netsuko
 * @author Nazuki_Etsuko
 * @version 1.3.0
 * @link https://duckxu.com
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<?php 
$bannerUrl = (string) $this->options->indexBanner;
$bannerDarkUrl = (string) $this->options->indexBannerDark;
// 首页 Banner 高度：响应式（移动端 / 桌面端），兼容旧的单值字段 indexBannerHeight
$bannerHeightPresets = array(
    'short'   => array(200, 260),
    'medium'  => array(240, 320),
    'default' => array(260, 300),
    'tall'    => array(300, 400),
    'xtall'   => array(340, 500),
);
$bannerHeightKey = (string) netsukoOption('bannerHeightMode', 'default');
if ($bannerHeightKey === 'custom') {
    $bannerCustomHeight = trim((string) netsukoOption('bannerHeightCustom', ''));
    $bannerHeightParts = array_map('trim', explode(',', $bannerCustomHeight));
    $bannerMobileHeight = isset($bannerHeightParts[0]) && is_numeric($bannerHeightParts[0]) ? (float) $bannerHeightParts[0] : 260;
    $bannerDesktopHeight = isset($bannerHeightParts[1]) && is_numeric($bannerHeightParts[1]) ? (float) $bannerHeightParts[1] : $bannerMobileHeight;
} else {
    $bannerHeightPair = isset($bannerHeightPresets[$bannerHeightKey]) ? $bannerHeightPresets[$bannerHeightKey] : $bannerHeightPresets['default'];
    $bannerMobileHeight = $bannerHeightPair[0];
    $bannerDesktopHeight = $bannerHeightPair[1];
}
// 兼容：旧字段 indexBannerHeight 有值且新字段未显式自定义时，用旧值作为两端高度
if ($bannerHeightKey !== 'custom') {
    $legacyBannerHeight = trim((string) netsukoOption('indexBannerHeight', ''));
    if ($legacyBannerHeight !== '' && is_numeric($legacyBannerHeight)) {
        $bannerMobileHeight = (float) $legacyBannerHeight;
        $bannerDesktopHeight = (float) $legacyBannerHeight;
    }
}
$bannerMobileHeight = max(120, min(800, $bannerMobileHeight));
$bannerDesktopHeight = max(120, min(800, $bannerDesktopHeight));
$bannerOpacity = max(0, min(100, (int) netsukoOption('bannerOpacity', '50'))) / 100;
$mottoBanner = netsukoOption('mottoBanner', netsukoOption('motto', '永远相信美好的事情即将发生'));
$mottoTyping = netsukoOption('mottoTyping', 'off');
$mottoFont = netsukoOption('mottoFont', 'playfair');
$mottoQuotes = netsukoOption('mottoQuotes', 'show');

// 首页 Banner 文本字号（设置页可配置，区分移动端/桌面端）
$bannerFontSizePresets = array(
    'small'   => array(24, 36),
    'medium'  => array(28, 40),
    'default' => array(30, 48),
    'large'   => array(36, 56),
    'xlarge'  => array(44, 68),
);
$bannerFontSizeKey = (string) netsukoOption('bannerFontSize', 'default');
if ($bannerFontSizeKey === 'custom') {
    $bannerCustomSize = trim((string) netsukoOption('bannerFontSizeCustom', ''));
    $bannerSizeParts = array_map('trim', explode(',', $bannerCustomSize));
    $bannerMobileSize = isset($bannerSizeParts[0]) && is_numeric($bannerSizeParts[0]) ? (float) $bannerSizeParts[0] : 30;
    $bannerDesktopSize = isset($bannerSizeParts[1]) && is_numeric($bannerSizeParts[1]) ? (float) $bannerSizeParts[1] : $bannerMobileSize * 1.6;
} else {
    $bannerSizePair = isset($bannerFontSizePresets[$bannerFontSizeKey]) ? $bannerFontSizePresets[$bannerFontSizeKey] : $bannerFontSizePresets['default'];
    $bannerMobileSize = $bannerSizePair[0];
    $bannerDesktopSize = $bannerSizePair[1];
}
$bannerMobileSize = max(12, min(120, $bannerMobileSize));
$bannerDesktopSize = max(12, min(120, $bannerDesktopSize));

// 首页 Banner 文本字体样式（独立于侧栏/关于页座右铭字体）
$bannerFontSans = 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
$bannerFontSerif = 'Cambria, "Times New Roman", serif';
$bannerFontSystemSerif = 'Georgia, "Times New Roman", "Songti SC", "SimSun", serif';
$bannerFontStyle = (string) netsukoOption('bannerFontStyle', 'inherit');
if ($bannerFontStyle === 'inherit') {
    $bannerFontFamilyCss = $mottoFont === 'sans' ? $bannerFontSans : $bannerFontSerif;
    $bannerFontStyleCss = $mottoFont === 'sans' ? 'normal' : 'italic';
} elseif ($bannerFontStyle === 'sans-normal') {
    $bannerFontFamilyCss = $bannerFontSans;
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'sans-italic') {
    $bannerFontFamilyCss = $bannerFontSans;
    $bannerFontStyleCss = 'italic';
} elseif ($bannerFontStyle === 'serif-normal') {
    $bannerFontFamilyCss = $bannerFontSystemSerif;
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'serif-italic') {
    $bannerFontFamilyCss = $bannerFontSystemSerif;
    $bannerFontStyleCss = 'italic';
} elseif ($bannerFontStyle === 'playfair-normal') {
    $bannerFontFamilyCss = $bannerFontSerif;
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'hei-system') {
    // 黑体：使用访客系统自带无衬线黑体，无需联网加载
    $bannerFontFamilyCss = '"Microsoft YaHei", "PingFang SC", "Heiti SC", "Noto Sans SC", sans-serif';
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'lishu-system') {
    // 隶书：Windows 隶书 / macOS 隶书体，未安装时回退楷体
    $bannerFontFamilyCss = '"LiSu", "STLiti", "FZLiShu", "KaiTi", serif';
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'kai-system') {
    // 楷体
    $bannerFontFamilyCss = '"KaiTi", "STKaiti", "Kaiti SC", serif';
    $bannerFontStyleCss = 'normal';
} elseif ($bannerFontStyle === 'yuan-system') {
    // 圆体
    $bannerFontFamilyCss = '"Yuanti SC", "Microsoft YaHei", "PingFang SC", sans-serif';
    $bannerFontStyleCss = 'normal';
} else {
    // 免费 Web 字体：从映射表取 font-family，斜体类字体用 italic，其余常规
    $bannerFontMap = netsukoBannerFontMap();
    if (isset($bannerFontMap[$bannerFontStyle])) {
        $bannerFontFamilyCss = $bannerFontMap[$bannerFontStyle][1];
        $bannerFontStyleCss = in_array($bannerFontStyle, array('web-playfair', 'web-dancingscript'), true) ? 'italic' : 'normal';
    } else {
        // playfair-italic 或未识别值
        $bannerFontFamilyCss = $bannerFontSerif;
        $bannerFontStyleCss = 'italic';
    }
}
$bannerFontFamilyCustom = trim((string) netsukoOption('bannerFontFamily', ''));
if ($bannerFontFamilyCustom !== '') {
    // 管理员自填字体：过滤可能破坏 CSS 声明的字符
    $bannerFontFamilyCss = str_replace(array(';', '{', '}', '<', '>', "\n", "\r"), '', $bannerFontFamilyCustom);
}
$bannerFontWeightRaw = (string) netsukoOption('bannerFontWeight', '600');
$bannerFontWeight = in_array($bannerFontWeightRaw, array('400', '500', '600', '700', '800'), true) ? $bannerFontWeightRaw : '600';
// Banner 自定义代码（整段 CSS/JS，日间/夜间分别配置）
$bannerCustomCode = (string) netsukoOption('bannerCustomCode', '');
$bannerCustomCodeDark = (string) netsukoOption('bannerCustomCodeDark', '');
// 兼容旧的拆分字段：若曾保存过，自动拼接为整段代码
if ($bannerCustomCode === '' && $bannerCustomCodeDark === '') {
    $legacyBannerCss = (string) netsukoOption('bannerCustomCss', '');
    $legacyBannerJs = (string) netsukoOption('bannerCustomJs', '');
    if ($legacyBannerCss !== '') {
        $bannerCustomCode .= "<style>\n" . $legacyBannerCss . "\n</style>";
    }
    if ($legacyBannerJs !== '') {
        $bannerCustomCode .= ($bannerCustomCode === '' ? '' : "\n") . "<script>\n" . $legacyBannerJs . "\n</script>";
    }
}

// 获取自定义颜色设置
$mottoColorLight = netsukoColor(netsukoOption('mottoColorLight', '#1f2937'), '#1f2937');
$mottoColorDark = netsukoColor(netsukoOption('mottoColorDark', '#ffffff'), '#ffffff');

$hasBanner = $bannerUrl || $bannerDarkUrl;
?>

<style>
    /* Banner 高度：响应式（移动 / 桌面） */
    #home-banner { min-height: <?php echo $bannerMobileHeight; ?>px; }
    @media (min-width: 768px) {
        #home-banner { min-height: <?php echo $bannerDesktopHeight; ?>px; }
    }

    /* Banner 背景逻辑 */
    <?php if($hasBanner): ?>
    #home-banner {
        background-image: url('<?php echo netsukoCssUrl($bannerUrl ? $bannerUrl : $bannerDarkUrl); ?>');
    }
    <?php if($bannerDarkUrl): ?>
    html.dark #home-banner {
        background-image: url('<?php echo netsukoCssUrl($bannerDarkUrl); ?>') !important;
    }
    <?php endif; ?>
    <?php endif; ?>

    /* 首页 Banner 文字：字号 / 字体 / 字重 / 配色（设置页可配置） */
    #home-motto {
        font-size: <?php echo $bannerMobileSize; ?>px;
        font-family: <?php echo $bannerFontFamilyCss; ?>;
        font-style: <?php echo $bannerFontStyleCss; ?>;
        font-weight: <?php echo $bannerFontWeight; ?>;
        color: <?php echo $mottoColorLight; ?>;
    }
    @media (min-width: 768px) {
        #home-motto {
            font-size: <?php echo $bannerDesktopSize; ?>px;
        }
    }
    html.dark #home-motto {
        color: <?php echo $mottoColorDark; ?> !important;
    }
</style>

<div id="home-banner" class="w-full relative mb-12 flex items-center justify-center overflow-hidden border-b border-gray-200/50 dark:border-white/5 <?php echo $hasBanner ? 'bg-cover bg-center' : 'bg-white/30 dark:bg-darkCard/30 backdrop-blur-md'; ?>">
    
    <?php if($hasBanner): ?>
        <div class="absolute inset-0 z-0 pointer-events-none" style="background-color: rgba(0,0,0, <?php echo $bannerOpacity; ?>);"></div>
    <?php else: ?>
        <div class="absolute inset-0 z-0 opacity-20 pointer-events-none" style="background: radial-gradient(circle at center, var(--teal) 0%, transparent 60%); filter: blur(40px);"></div>
    <?php endif; ?>

    <div class="relative z-10 text-center px-4">
        <h1 id="home-motto" class="text-glow transition-all duration-500" data-motto-text="<?php echo netsukoEscape($mottoBanner); ?>" data-motto-typing="<?php echo netsukoEscape($mottoTyping === 'on' ? 'on' : 'off'); ?>" data-motto-quotes="<?php echo netsukoEscape($mottoQuotes === 'show' ? 'show' : 'hide'); ?>" aria-live="polite">
            <?php echo $mottoQuotes == 'show' ? '"' : ''; ?><?php echo netsukoEscape($mottoBanner); ?><?php echo $mottoQuotes == 'show' ? '"' : ''; ?>
        </h1>
    </div>
</div>

<?php if ($bannerCustomCode !== '' || $bannerCustomCodeDark !== ''): ?>
<?php $bannerCodePayload = json_encode(array('light' => $bannerCustomCode, 'dark' => $bannerCustomCodeDark), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<script>
(function () {
    // 用户代码以 JSON 字符串注入（< 已转成 \u003C），其中即便写了闭合标签也不会截断本脚本
    var payload = <?php echo $bannerCodePayload; ?>;
    if (!window._netsukoBannerCodeState) {
        window._netsukoBannerCodeState = { mode: '', nodes: [] };
    }
    var state = window._netsukoBannerCodeState;

    function clearNodes() {
        state.nodes.forEach(function (node) {
            if (node.parentNode) { node.parentNode.removeChild(node); }
        });
        state.nodes = [];
    }

    function parseCode(code) {
        var tpl = document.createElement('template');
        tpl.innerHTML = code;
        return Array.prototype.slice.call(tpl.content.childNodes);
    }

    function apply(mode) {
        var code = payload[mode] || '';
        if (!code) { return; }
        parseCode(code).forEach(function (node) {
            if (node.nodeType === 3 && !node.textContent.trim()) { return; }
            var isStyle = node.nodeName === 'STYLE';
            var target = isStyle ? document.head : document.body;
            // innerHTML 创建出来的 script 不会自动执行，克隆一份再插入才能运行
            var insert = node.nodeName === 'SCRIPT' ? node.cloneNode(true) : node;
            target.appendChild(insert);
            state.nodes.push(insert);
        });
    }

    function sync() {
        var mode = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        if (mode === state.mode) { return; }
        state.mode = mode;
        clearNodes();
        apply(mode);
    }

    // PJAX 每次进入首页此脚本都会重跑：先清理上一次注入的节点，再按当前主题应用
    clearNodes();
    state.mode = '';
    sync();

    // 监听黑白主题切换，自动换用对应主题的代码
    if (!window._netsukoBannerCodeObserver) {
        window._netsukoBannerCodeObserver = new MutationObserver(sync);
        window._netsukoBannerCodeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }
})();
</script>
<?php endif; ?>

<main class="flex-grow w-full max-w-6xl mx-auto px-4 sm:px-6 pb-12">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8" id="main" role="main">
        <div class="md:col-span-8 lg:col-span-9 space-y-8">
            <?php
            $stickyPosts = ((int) $this->getCurrentPage() <= 1) ? netsukoStickyPosts() : [];
            $stickyCids = array_map('intval', array_column($stickyPosts, 'cid'));
            foreach ($stickyPosts as $stickyPost) {
                netsukoRenderPostCardFromArray($stickyPost, true);
            }
            ?>

            <?php if ($this->have()): ?>
                <?php while ($this->next()): ?>
                    <?php if (in_array((int) $this->cid, $stickyCids, true)) continue; ?>
                    <article class="bg-white dark:bg-darkCard rounded-2xl border border-gray-200/50 dark:border-white/5 shadow-sm overflow-hidden transition-all duration-500 hover:scale-[1.02] hover:border-teal/50 hover:shadow-glow flex flex-col sm:flex-row group" itemscope itemtype="http://schema.org/BlogPosting">
                        <div class="w-full sm:w-1/3 h-48 sm:h-auto bg-cover bg-center transition-transform duration-500 group-hover:scale-105" style="background-image: url('<?php echo netsukoCssUrl(getPostThumb($this)); ?>');"></div>
                        
                        <div class="p-6 md:p-8 sm:w-2/3 flex flex-col justify-center relative z-10 bg-white dark:bg-darkCard">
                            <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100 group-hover:text-teal transition-colors mb-2">
                                <a itemprop="url" href="<?php $this->permalink() ?>"><?php if ($this->hidden): ?><?php _e('此内容被密码保护'); ?><?php else: ?><?php $this->title(); ?><?php endif; ?></a>
                            </h2>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-4 flex items-center gap-4">
                                <time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time>
                                <span><?php $this->category(','); ?></span>
                            </div>
                            <div class="post-content text-gray-600 dark:text-gray-300 leading-relaxed text-sm line-clamp-3">
                                <?php 
                                    if ($this->hidden) {
                                        _e('请输入密码访问');
                                    } elseif ($this->fields->custom_excerpt) {
                                        echo netsukoEscape($this->fields->custom_excerpt);
                                    } else {
                                        $this->excerpt(30, '...'); 
                                    }
                                ?>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-20 text-gray-500"><?php _e('没有找到内容'); ?></div>
            <?php endif; ?>

            <div class="flex justify-between items-center py-4 font-medium">
                <?php $this->pageNav('&laquo; Prev', 'Next &raquo;', 3, '...', ['wrapTag' => 'ul', 'wrapClass' => 'pagination flex gap-4', 'itemTag' => 'li', 'currentClass' => 'current']); ?>
            </div>
        </div>
        
        <aside class="md:col-span-4 lg:col-span-3">
            <?php $this->need('sidebar.php'); ?>
        </aside>
    </div>
</main>

<?php $this->need('footer.php'); ?>
