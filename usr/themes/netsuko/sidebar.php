<?php
$authorName = netsukoOption('authorName', 'Netsuko');
$authorAvatar = netsukoOption('authorAvatar', 'https://cravatar.cn/avatar/default?d=mp');
$authorMotto = netsukoOption('motto', '永远相信美好的事情即将发生');
$mottoQuotes = netsukoOption('mottoQuotes', 'show');
$sidebarModuleLimit = netsukoSidebarModuleLimit();
$sidebarModules = array_slice(netsukoSidebarModules(), 0, $sidebarModuleLimit);
$sidebarModuleCount = min($sidebarModuleLimit, count($sidebarModules));
$sidebarOptions = \Typecho\Widget::widget('Widget_Options');
$sidebarDb = \Typecho\Db::get();
?>
<aside class="space-y-6 sticky top-20 netsuko-sidebar" data-module-limit="<?php echo $sidebarModuleLimit; ?>">
    <div class="mb-6">
        <form method="post" action="<?php $this->options->siteUrl(); ?>" class="relative group" role="search">
            <input type="text" name="s" class="w-full px-4 py-2.5 bg-white dark:bg-darkCard border border-gray-100 dark:border-white/5 rounded-2xl shadow-sm focus:outline-none focus:border-teal/50 focus:ring-2 focus:ring-teal/20 text-sm text-gray-900 dark:text-gray-100 transition-all placeholder-gray-400" placeholder="<?php _e('搜索...'); ?>" required />
            <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-teal transition-colors" aria-label="搜索">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-darkCard rounded-3xl p-6 border border-gray-100 dark:border-white/5 shadow-sm hover:shadow-glow transition-shadow duration-500 mb-8" data-sidebar-base>
        <div class="flex items-center gap-4 mb-6">
            <img src="<?php echo netsukoUrl($authorAvatar); ?>" alt="<?php echo netsukoEscape($authorName); ?>" class="w-16 h-16 rounded-2xl object-cover" />
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white"><?php echo netsukoEscape($authorName); ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo $mottoQuotes == 'show' ? '"' : ''; ?><?php echo netsukoEscape($authorMotto); ?><?php echo $mottoQuotes == 'show' ? '"' : ''; ?></p>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-3 mb-6">
            <?php if ($this->options->wechatQr1): ?>
                <div class="relative group/qr">
                    <button type="button" data-wx-toggle class="p-2 rounded-xl bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400 hover:text-teal hover:bg-teal/10 transition-colors flex flex-col items-center gap-1" aria-label="微信1">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8.225 3c-4.321 0-7.825 3.037-7.825 6.784 0 2.115 1.115 3.999 2.853 5.253-.166.582-.693 2.12-.733 2.215-.044.103.003.212.105.253.035.014.073.018.11.011.135-.027 1.831-.418 2.585-.624.893.307 1.871.476 2.905.476.242 0 .479-.011.713-.031-.247-.63-.384-1.313-.384-2.022 0-3.411 3.111-6.175 6.949-6.175.228 0 .452.011.673.031C15.19 5.378 12.046 3 8.225 3zm-2.88 3.731c.454 0 .823.369.823.823 0 .454-.369.823-.823.823-.454 0-.823-.369-.823-.823 0-.454.369-.823.823-.823zm5.761 0c.454 0 .823.369.823.823 0 .454-.369.823-.823.823-.454 0-.823-.369-.823-.823 0-.454.369-.823.823-.823zm7.042 3.858c-3.327 0-6.023 2.399-6.023 5.358s2.696 5.358 6.023 5.358c.795 0 1.547-.138 2.234-.383.58.158 1.884.459 1.987.48.104.021.21-.035.251-.137a.203.203 0 0 0 .01-.115c-.03-.105-.436-1.288-.564-1.736 1.337-.965 2.195-2.414 2.195-4.041.001-2.959-2.695-5.358-6.023-5.358zm-2.209 3.275c.349 0 .633.284.633.633s-.284.633-.633.633-.633-.284-.633-.633.284-.633.633-.633zm4.417 0c.349 0 .633.284.633.633s-.284.633-.633.633-.633-.284-.633-.633.284-.633.633-.633z"/></svg>
                        <span class="text-xs leading-none">微信1</span>
                    </button>
                    <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 p-3 bg-white dark:bg-darkCard rounded-xl shadow-xl border border-gray-100 dark:border-white/10 wx-qr-pop transition-all duration-300 z-50">
                        <div class="wx-qr" data-qr="<?php echo netsukoEscape($this->options->wechatQr1); ?>"></div>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center whitespace-nowrap">添加微信请备注来意</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($this->options->wechatQr2): ?>
                <div class="relative group/qr">
                    <button type="button" data-wx-toggle class="p-2 rounded-xl bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400 hover:text-teal hover:bg-teal/10 transition-colors flex flex-col items-center gap-1" aria-label="微信2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8.225 3c-4.321 0-7.825 3.037-7.825 6.784 0 2.115 1.115 3.999 2.853 5.253-.166.582-.693 2.12-.733 2.215-.044.103.003.212.105.253.035.014.073.018.11.011.135-.027 1.831-.418 2.585-.624.893.307 1.871.476 2.905.476.242 0 .479-.011.713-.031-.247-.63-.384-1.313-.384-2.022 0-3.411 3.111-6.175 6.949-6.175.228 0 .452.011.673.031C15.19 5.378 12.046 3 8.225 3zm-2.88 3.731c.454 0 .823.369.823.823 0 .454-.369.823-.823.823-.454 0-.823-.369-.823-.823 0-.454.369-.823.823-.823zm5.761 0c.454 0 .823.369.823.823 0 .454-.369.823-.823.823-.454 0-.823-.369-.823-.823 0-.454.369-.823.823-.823zm7.042 3.858c-3.327 0-6.023 2.399-6.023 5.358s2.696 5.358 6.023 5.358c.795 0 1.547-.138 2.234-.383.58.158 1.884.459 1.987.48.104.021.21-.035.251-.137a.203.203 0 0 0 .01-.115c-.03-.105-.436-1.288-.564-1.736 1.337-.965 2.195-2.414 2.195-4.041.001-2.959-2.695-5.358-6.023-5.358zm-2.209 3.275c.349 0 .633.284.633.633s-.284.633-.633.633-.633-.284-.633-.633.284-.633.633-.633zm4.417 0c.349 0 .633.284.633.633s-.284.633-.633.633-.633-.284-.633-.633.284-.633.633-.633z"/></svg>
                        <span class="text-xs leading-none">微信2</span>
                    </button>
                    <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 p-3 bg-white dark:bg-darkCard rounded-xl shadow-xl border border-gray-100 dark:border-white/10 wx-qr-pop transition-all duration-300 z-50">
                        <div class="wx-qr" data-qr="<?php echo netsukoEscape($this->options->wechatQr2); ?>"></div>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center whitespace-nowrap">添加微信请备注来意</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($this->options->socialEmail): ?>
                <a href="mailto:<?php echo netsukoEscape($this->options->socialEmail); ?>" class="p-2 rounded-xl bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-400 hover:text-teal hover:bg-teal/10 transition-colors flex flex-col items-center gap-1" aria-label="Email">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <span class="text-xs leading-none">邮箱</span>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($this->options->sidebarLinks): ?>
            <div class="space-y-3 pt-4 border-t border-gray-100 dark:border-white/5 text-sm">
                <?php 
                    $links = explode("\n", $this->options->sidebarLinks);
                    foreach ($links as $link): 
                        $link = trim($link);
                        if (empty($link)) continue;
                        $parts = explode('|', $link);
                        if (count($parts) >= 2):
                ?>
                    <a href="<?php echo netsukoUrl(trim($parts[1])); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-teal transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                        <?php echo htmlspecialchars(trim($parts[0])); ?>
                    </a>
                <?php endif; endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($sidebarModuleCount > 0): ?>
        <div class="space-y-6" data-sidebar-modules>
            <?php if (in_array('stats', $sidebarModules, true)): ?>
                <?php
                $sidebarPosts = $sidebarDb->fetchObject($sidebarDb->select('COUNT(cid) AS count')->from('table.contents')->where('type = ?', 'post')->where('status = ?', 'publish'));
                $sidebarComments = $sidebarDb->fetchObject($sidebarDb->select('COUNT(coid) AS count')->from('table.comments')->where('type = ?', 'comment')->where('status = ?', 'approved'));
                $sidebarLastPost = $sidebarDb->fetchObject($sidebarDb->select('modified')->from('table.contents')->where('type = ?', 'post')->where('status = ?', 'publish')->order('modified', \Typecho\Db::SORT_DESC)->limit(1));
                ?>
                <section class="netsuko-sidebar-card bg-white dark:bg-darkCard rounded-2xl p-5 border border-gray-100 dark:border-white/5 shadow-sm" data-sidebar-module>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-4">站点概览</h3>
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-gray-400 dark:text-gray-500">文章</dt><dd class="mt-1 font-semibold text-gray-800 dark:text-gray-200"><?php echo (int) ($sidebarPosts->count ?? 0); ?></dd></div>
                        <div><dt class="text-gray-400 dark:text-gray-500">评论</dt><dd class="mt-1 font-semibold text-gray-800 dark:text-gray-200"><?php echo (int) ($sidebarComments->count ?? 0); ?></dd></div>
                    </dl>
                    <?php if ($sidebarLastPost && !empty($sidebarLastPost->modified)): ?>
                        <p class="mt-4 text-xs text-gray-400 dark:text-gray-500">最后更新 <?php echo date('Y-m-d', (int) $sidebarLastPost->modified); ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (in_array('comments', $sidebarModules, true)): ?>
                <?php
                $sidebarRecentComments = $sidebarDb->fetchAll(
                    $sidebarDb->select('table.comments.coid', 'table.comments.cid', 'table.comments.author', 'table.comments.text', 'table.contents.title')
                        ->from('table.comments')
                        ->join('table.contents', 'table.comments.cid = table.contents.cid')
                        ->where('table.comments.type = ?', 'comment')
                        ->where('table.comments.status = ?', 'approved')
                        ->where('table.contents.status = ?', 'publish')
                        ->order('table.comments.created', \Typecho\Db::SORT_DESC)
                        ->limit(4)
                );
                ?>
                <?php if ($sidebarRecentComments): ?>
                    <section class="netsuko-sidebar-card bg-white dark:bg-darkCard rounded-2xl p-5 border border-gray-100 dark:border-white/5 shadow-sm" data-sidebar-module>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">最近评论</h3>
                        <div class="space-y-3">
                            <?php foreach ($sidebarRecentComments as $sidebarComment): ?>
                                <?php $sidebarCommentUrl = netsukoContentPermalink(['cid' => (int) $sidebarComment['cid'], 'type' => 'post']) . '#comment-' . (int) $sidebarComment['coid']; ?>
                                <a href="<?php echo netsukoUrl($sidebarCommentUrl); ?>" class="block text-sm group">
                                    <div class="flex items-center justify-between gap-2"><span class="font-medium text-gray-700 dark:text-gray-300 group-hover:text-teal"><?php echo netsukoEscape($sidebarComment['author']); ?></span><span class="text-xs text-gray-400">#<?php echo (int) $sidebarComment['coid']; ?></span></div>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2"><?php echo netsukoEscape(netsukoMailPlainText((string) $sidebarComment['text'])); ?></p>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>

            <?php foreach (['categories' => ['category', '分类目录'], 'tags' => ['tag', '标签']] as $sidebarMetaModule => $sidebarMetaConfig): ?>
                <?php if (!in_array($sidebarMetaModule, $sidebarModules, true)) continue; ?>
                <?php
                $sidebarMetaRows = $sidebarDb->fetchAll(
                    $sidebarDb->select('mid', 'name', 'slug')->from('table.metas')->where('type = ?', $sidebarMetaConfig[0])->order('order', \Typecho\Db::SORT_ASC)->limit(12)
                );
                ?>
                <?php if ($sidebarMetaRows): ?>
                    <section class="netsuko-sidebar-card bg-white dark:bg-darkCard rounded-2xl p-5 border border-gray-100 dark:border-white/5 shadow-sm" data-sidebar-module>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3"><?php echo $sidebarMetaConfig[1]; ?></h3>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($sidebarMetaRows as $sidebarMetaRow): ?>
                                <?php $sidebarMetaPath = \Typecho\Router::url($sidebarMetaConfig[0], ['mid' => (int) $sidebarMetaRow['mid'], 'slug' => (string) $sidebarMetaRow['slug']]); ?>
                                <a href="<?php echo netsukoUrl(\Typecho\Common::url($sidebarMetaPath, $sidebarOptions->index)); ?>" class="px-2.5 py-1 rounded-lg bg-gray-50 dark:bg-white/5 text-xs text-gray-600 dark:text-gray-400 hover:text-teal hover:bg-teal/10 transition-colors"><?php echo netsukoEscape($sidebarMetaRow['name']); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</aside>
