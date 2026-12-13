<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<html lang="zh-CN" class="antialiased" data-netsuko-palette="<?php echo netsukoEscape(netsukoThemePalette()); ?>">

<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $this->archiveTitle(array(
            'category'  =>  _t('分类 %s 下的文章'),
            'search'    =>  _t('包含关键字 %s 的文章'),
            'tag'       =>  _t('标签 %s 下的文章'),
            'author'    =>  _t('%s 发布的文章')
        ), '', ' - '); ?><?php $this->options->title(); ?></title>

    <link rel="stylesheet" href="<?php echo netsukoEscape(netsukoVersionedAssetUrl(netsukoTailwindCssUrl())); ?>">
    <link rel="stylesheet" href="<?php echo netsukoEscape(netsukoVersionedAssetUrl(netsukoThemeAssetUrl('style.css'))); ?>">
    <?php echo netsukoBannerFontLink(); ?>
    <link rel="icon" id="site-favicon" href="<?php echo netsukoEscape(netsukoVersionedAssetUrl(netsukoThemeAssetUrl('img/favicon-light.png'))); ?>" type="image/png">

    <script>
        (function () {
            var isDark = localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            var faviconLight = <?php echo json_encode(netsukoVersionedAssetUrl(netsukoThemeAssetUrl('img/favicon-light.png')), JSON_UNESCAPED_SLASHES); ?>;
            var faviconDark = <?php echo json_encode(netsukoVersionedAssetUrl(netsukoThemeAssetUrl('img/favicon-dark.png')), JSON_UNESCAPED_SLASHES); ?>;

            function applyFavicon() {
                var link = document.getElementById('site-favicon');
                if (!link) return;
                link.href = document.documentElement.classList.contains('dark') ? faviconDark : faviconLight;
            }
            applyFavicon();
            window.applyFavicon = applyFavicon;

            window.toggleTheme = function () {
                var html = document.documentElement;
                if (html.classList.contains('dark')) {
                    html.classList.remove('dark');
                    localStorage.theme = 'light';
                } else {
                    html.classList.add('dark');
                    localStorage.theme = 'dark';
                }
                applyFavicon();
            };
        })();
    </script>


        <?php if ($this->options->customHeadCode): ?>
        <?php $this->options->customHeadCode(); ?>
    <?php endif; ?>

    <?php $this->header(); ?>
    <script src="https://res.wang.market/translate/translate.js"></script>
    <style>
        .translateSelectLanguage {
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, .12);
            background: transparent;
            color: #4b5563;
            font-size: 14px;
            outline: none;
            cursor: pointer;
            transition: border-color .2s;
            max-width: 110px;
        }
        .translateSelectLanguage:hover {
            border-color: #14b8a6;
        }
        .dark .translateSelectLanguage {
            border-color: rgba(255, 255, 255, .2);
            color: #d1d5db;
            background: rgba(255, 255, 255, .05);
        }
        .wx-qr-pop { opacity: 0; visibility: hidden; }
        .wx-qr-pop.open { opacity: 1; visibility: visible; }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof translate === 'undefined') { return; }
        translate.service.use('client.edge');
        try {
            translate.listener.start();
            translate.selectLanguageTag.show = true;
            translate.language.setLocal('chinese_simplified');
            translate.language.clearCacheLanguage();
            translate.language.setUrlParamControl();
        } catch (e) { console.log(e); }
        translate.execute();

        // 语言下拉同步到桌面端/手机端容器（响应式）
        function _syncTranslate() {
            var select = document.querySelector('select.translateSelectLanguage');
            if (!select) { return; }
            var isMobile = window.matchMedia('(max-width: 767px)').matches;
            var target = isMobile ? document.getElementById('translate-mobile') : document.getElementById('translate');
            if (target && select.parentNode !== target) {
                target.appendChild(select);
            }
        }
        // 防重复注册（header script 会被 PJAX 重新执行）
        if (!window._translateResizeBound) {
            window._translateResizeBound = true;
            window.addEventListener('resize', _syncTranslate);
        }
        // MutationObserver 监听 #translate：select 首次渲染或切换语言重建时立即同步
        var _tHost = document.getElementById('translate');
        if (_tHost && !window._translateObserved) {
            window._translateObserved = true;
            new MutationObserver(_syncTranslate).observe(_tHost, { childList: true });
        }
        // 轮询兜底（translate.js 异步渲染 select）
        var _tpollCount = 0;
        var _tpoll = setInterval(function () {
            _tpollCount++;
            if (document.querySelector('select.translateSelectLanguage')) {
                clearInterval(_tpoll);
                _syncTranslate();
            } else if (_tpollCount > 50) {
                clearInterval(_tpoll);
            }
        }, 300);
    });
    </script>
    <script src="<?php echo netsukoEscape(netsukoVersionedAssetUrl(netsukoThemeAssetUrl('assets/vendor/qrcode/qrcode.min.js'))); ?>"></script>
    <script>
    function _initWxQr() {
        document.querySelectorAll('.wx-qr').forEach(function (el) {
            if (el.dataset.iqapQr === 'done') { return; }
            el.dataset.iqapQr = 'done';
            var val = el.getAttribute('data-qr') || '';
            if (!val) { return; }
            if (/^https?:\/\/.+\.(png|jpe?g|gif|webp)(\?.*)?$/i.test(val)) {
                var img = document.createElement('img');
                img.src = val;
                img.className = 'w-32 h-32 max-w-none rounded-lg';
                el.appendChild(img);
            } else if (typeof QRCode !== 'undefined') {
                try {
                    new QRCode(el, { text: val, width: 128, height: 128, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
                } catch (e) {}
            }
        });
    }
    document.addEventListener('DOMContentLoaded', _initWxQr);
    // 微信二维码弹窗点击切换（防重复注册：header script 会被 PJAX 重新执行）
    if (!window._wxQrClickBound) {
        window._wxQrClickBound = true;
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-wx-toggle]');
            document.querySelectorAll('.wx-qr-pop.open').forEach(function (p) {
                if (!btn || p !== btn.parentNode.querySelector('.wx-qr-pop')) { p.classList.remove('open'); }
            });
            if (btn) {
                var pop = btn.parentNode.querySelector('.wx-qr-pop');
                if (pop) { pop.classList.toggle('open'); }
            }
        });
    }
    </script>
</head>


<body class="min-h-screen flex flex-col pt-16">


    <header id="header" class="fixed top-0 left-0 right-0 z-50 bg-white/70 dark:bg-darkBg/70 backdrop-blur-xl border-b border-gray-200/50 dark:border-white/5 transition-colors duration-500">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <a href="<?php $this->options->siteUrl(); ?>" class="text-xl font-semibold tracking-tight hover:text-teal transition-colors">
                    <?php $this->options->title() ?>
                </a>
            </div>
            
            <div class="hidden md:flex items-center gap-6">
                <nav class="flex items-center gap-6 text-sm font-medium">
                    <a href="<?php $this->options->siteUrl(); ?>" class="hover:text-teal transition-colors <?php if($this->is('index')): ?>text-teal<?php endif; ?>"><?php _e('Home'); ?></a>
                    <?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
                    <?php while ($pages->next()): ?>
                        <a href="<?php $pages->permalink(); ?>" class="hover:text-teal transition-colors <?php if($this->is('page', $pages->slug)): ?>text-teal<?php endif; ?>"><?php $pages->title(); ?></a>
                    <?php endwhile; ?>
                </nav>
                
                <div id="translate" class="flex items-center"></div>
                <button onclick="toggleTheme()" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-white/10 transition-colors duration-300 group theme-toggle-btn" aria-label="Toggle Dark Mode">
                    <svg class="w-5 h-5 text-gray-600 dark:text-gray-300 group-hover:text-teal transition-colors duration-300 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    <svg class="w-5 h-5 text-gray-600 dark:text-gray-300 group-hover:text-teal transition-colors duration-300 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </button>
            </div>

            <div class="flex md:hidden items-center gap-4">
                <button onclick="toggleTheme()" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-white/10 transition-colors duration-300 group" aria-label="Toggle Dark Mode">
                    <svg class="w-5 h-5 text-gray-600 dark:text-gray-300 group-hover:text-teal dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    <svg class="w-5 h-5 text-gray-600 dark:text-gray-300 group-hover:text-teal hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </button>
                <div id="translate-mobile" class="flex items-center"></div>
                <button id="mobile-menu-open" class="text-gray-600 dark:text-gray-300 hover:text-teal transition-colors" aria-label="Open Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
            </div>
        </div>
    </header>

    <div id="mobile-drawer" class="fixed inset-0 z-[60] hidden">
        <div id="drawer-overlay" class="absolute inset-0 bg-black/20 dark:bg-black/50 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>
        <div id="drawer-panel" class="absolute top-0 right-0 bottom-0 w-64 bg-white dark:bg-darkCard border-l border-gray-200 dark:border-white/5 shadow-2xl transform translate-x-full transition-transform duration-300 ease-out flex flex-col">
            <div class="h-16 flex items-center justify-end px-4 border-b border-gray-100 dark:border-white/5">
                <button id="mobile-menu-close" class="p-2 text-gray-500 hover:text-teal transition-colors rounded-full hover:bg-gray-100 dark:hover:bg-white/5" aria-label="Close Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <nav class="flex-grow py-6 px-6 flex flex-col gap-4 text-base font-medium overflow-y-auto">
                <a href="<?php $this->options->siteUrl(); ?>" class="py-2 border-b border-gray-100 dark:border-white/5 text-gray-800 dark:text-gray-200 hover:text-teal transition-colors <?php if($this->is('index')): ?>text-teal border-teal dark:border-teal<?php endif; ?>"><?php _e('Home'); ?></a>
                <?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
                <?php while ($pages->next()): ?>
                    <a href="<?php $pages->permalink(); ?>" class="py-2 border-b border-gray-100 dark:border-white/5 text-gray-800 dark:text-gray-200 hover:text-teal transition-colors <?php if($this->is('page', $pages->slug)): ?>text-teal border-teal dark:border-teal<?php endif; ?>"><?php $pages->title(); ?></a>
                <?php endwhile; ?>
            </nav>
        </div>
    </div>

    <div id="netsuko-pjax-container" class="contents">
