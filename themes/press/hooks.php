<?php
defined('ROOT_DIR')||exit;
add_filter('qm_theme_blocks',static function($blocks){
    $blocks['theme-colophon']=static fn($ctx)=>'<div class="colophon">本期完　／　<a href="index.php?page=archive">往期目录 →</a></div>';
    return $blocks;
});
add_filter('qm_home_layout',static fn($layout)=>array_merge($layout,['theme-colophon']));
add_action('qm_after_article',static function($post){
    echo '<p class="endmark">◆　完　◆</p>';
});
add_filter('qm_view_blocks/projects',static fn($html,$ctx)=>'<aside class="press-projects">'.$html.'</aside>');
