<?php
defined('ROOT_DIR') || exit;
function qm_boot_theme(){
    static $loaded=false;
    if($loaded)return;
    $loaded=true;
    $bootstrap=THEMES_DIR.'/'.get_active_theme().'/hooks.php';
    if(is_file($bootstrap))require $bootstrap;
    do_action('qm_theme_ready',get_active_theme());
}
function qm_view(string $part,string $fallback,array $context=[]):string{
    if(!preg_match('~^[a-z0-9_-]+(?:/[a-z0-9_-]+)?$~D',$part))return $fallback;
    $file=THEMES_DIR.'/'.get_active_theme().'/views/'.$part.'.php';
    $html=$fallback;
    if(is_file($file)){
        ob_start();
        (static function($file,$ctx,$default){include $file;})($file,$context,$fallback);
        $html=ob_get_clean();
    }
    $html=apply_filters('qm_view_'.$part,$html,$context);
    return (string)apply_filters('qm_view',$html,$part,$context);
}
function qm_menu_defaults(){
    $f=folio();
    $links=['index.php?page=archive'=>'全部归档'];
    if(f_public($f,'books'))$links['index.php?page=books']='专题书架';
    foreach(load_categories() as $cat)$links['index.php?page=category&id='.(int)$cat['id']]=$cat['name'];
    $feed=[];
    foreach(['moments'=>'时间线','albums'=>'相册'] as $k=>$label)
        if(f_public($f,$k))$feed['index.php?page='.$k]=$label;
    $more=['index.php?page=about'=>'关于'];
    if(f_public($f,'projects'))$more['index.php?page=projects']='项目';
    foreach(f_public($f,'pages') as $r)if($r['nav'])$more['index.php?page=pages&slug='.rawurlencode($r['slug'])]=$r['title'];
    $more+=['index.php?page=guestbook'=>'留言板','index.php?page=links'=>'友链'];
    $rows=[['label'=>'首页','url'=>'index.php','children'=>[]]];
    foreach(['文章'=>$links,'动态'=>$feed,'更多'=>$more] as $label=>$group){
        if(!$group)continue;
        $children=[];
        foreach($group as $url=>$title)$children[]=['label'=>$title,'url'=>$url];
        $rows[]=['label'=>$label,'url'=>'','children'=>$children];
    }
    return $rows;
}
function qm_menu_url($url){
    return (bool)preg_match('~^(?:index\.php(?:\?[^\s]*)?|(?:rss|atom)\.php|/(?!/)[^\s]*|https?://[^\s]+)$~iD',$url)&&!str_contains($url,chr(92));
}
function qm_menu_link($entry){
    if($entry['url']!=='admin/'&&!qm_menu_url($entry['url']))return '';
    return '<a href="'.e($entry['url']).'">'.e($entry['label']).'</a>';
}
function f_nav(){
    $menu=folio()['navigation']??qm_menu_defaults();
    ob_start();
    $classic=get_active_theme()==='default';
    if($classic&&!isset(folio()['navigation'])){
        $legacy=['index.php'=>'首页','index.php?page=archive'=>'文章归档','index.php?page=guestbook'=>'留言板','index.php?page=links'=>'友链','index.php?page=about'=>'关于'];
        $items=[];
        foreach($legacy as $url=>$label)$items[]=['url'=>$url,'label'=>$label,'children'=>[]];
        $other=[];
        foreach($menu as $entry)foreach($entry['children'] as $child){
            if(!isset($legacy[$child['url']])&&!str_starts_with($child['url'],'index.php?page=category'))$other[]=$child;
        }
        if($other)$items[]=['label'=>'更多','children'=>$other,'url'=>''];
        $menu=$items;
    }
    $menu=apply_filters('qm_navigation',$menu);
    if(is_logged_in()&&$classic)$menu[]=['label'=>'管理后台','url'=>'admin/','children'=>[]];
    if(is_logged_in()&&!$classic){
        $last=array_key_last($menu);
        if($last!==null&&$menu[$last]['children'])$menu[$last]['children'][]=['label'=>'管理后台','url'=>'admin/'];
        else $menu[]=['label'=>'管理后台','url'=>'admin/','children'=>[]];
    }
    foreach($menu as $i=>$row){
        if($classic&&$i)echo '<span class="nav-sep">|</span>';
        if(!$row['children']){echo qm_menu_link($row);continue;}
        echo '<details class="qm-drop" name="front-menu"><summary>'.e($row['label']).'</summary><div>';
        foreach($row['children'] as $sub)echo qm_menu_link($sub);
        echo '</div></details>';
    }
    echo qm_view('navigation',ob_get_clean(),['menu'=>$menu]);
}
