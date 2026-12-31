<?php
defined('ROOT_DIR') || exit;
require_once __DIR__.'/folio-media.php';
const F_BLOCKS=['profile'=>'个人名片','posts'=>'最新文章','moments'=>'说说','albums'=>'相册','projects'=>'项目卡','books'=>'专题书架'];
const F_TYPES=['pages'=>'独立页面','moments'=>'说说','albums'=>'相册','projects'=>'项目卡','books'=>'专题书架'];
const F_PRESETS=['博客'=>['posts'],'摄影'=>['albums','profile','posts'],'作品集'=>['profile','projects','albums','posts']];
const F_COMBOS=F_PRESETS+[
    '博客+摄影'=>['albums','profile','posts','moments','books'],
    '博客+作品集'=>['profile','projects','posts','albums','books','moments'],
    '摄影+作品集'=>['profile','albums','projects','posts'],
    '博客+摄影+作品集'=>['profile','albums','projects','posts','moments','books']
];
function f_selection($f){
    return array_values(array_intersect(array_keys(F_PRESETS),$f['templates']??[$f['template']??'博客']))?:['博客'];
}
function folio(){
    return load_data(DATA_DIR.'/folio.php',[])+array_fill_keys(array_keys(F_TYPES),[])+['layout'=>[],'bio'=>'','name'=>''];
}
function f_media(){
    $out=[];
    $root=ROOT_DIR.'/assets/uploads';
    if(is_dir($root)) foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file){
        if(!$file->isFile()||$file->isLink()||!preg_match('/\.(png|jpe?g|gif|webp)$/i',$file->getFilename()))continue;
        $path='assets/uploads/'.str_replace(chr(92),'/',substr($file->getPathname(),strlen($root)+1));
        $out[substr(hash('sha256',$path),0,16)]=$path;
    }
    arsort($out);
    return $out;
}
function f_public($f,$type){
    $list=array_filter($f[$type],fn($r)=>!empty($r['public']));
    uasort($list,fn($a,$b)=>($a['rank']<=>$b['rank'])?:($b['time']<=>$a['time']));
    return $list;
}
require_once __DIR__.'/folio-views.php';
function f_chapters($book){
    $out=[];
    foreach($book['refs'] as $id){
        $p=load_post((int)$id);
        if($p&&!empty($p['status']))$out[(int)$id]=$p['title'];
    }
    return $out;
}
function f_chapter_nav($postId){
    $key=(int)($_GET['book']??0);
    if(!$key)return;
    $book=f_public(folio(),'books')[$key]??null;
    if(!$book)return;
    $ids=array_keys(f_chapters($book));
    $i=array_search((int)$postId,$ids,true);
    if($i===false)return;
    echo '<p class="folio-nav">';
    foreach([-1=>'上一章',0=>e($book['title']),1=>'下一章'] as $offset=>$label){
        if(isset($ids[$i+$offset]))echo '<a style="margin-right:1em" href="index.php?page='.($offset?'post&amp;id='.$ids[$i+$offset].'&amp;book=':'books&amp;id=').$key.'">'.$label.'</a>';
    }
    echo '</p>';
}
function f_render($f,$type,$detail=0,$limit=0){
    static $media=null;
    if($type==='profile'){
        echo '<div class="fc"><h2>'.e($f['name']?:get_setting('site_title')).'</h2>'.nl2br(e($f['bio']?:get_setting('site_description'))).'</div>';
        return;
    }
    $items=f_public($f,$type);
    if($detail)$items=isset($items[$detail])?[$detail=>$items[$detail]]:[];
    if(!$items && $limit)return;
    if($limit)echo '<h2>'.e(F_BLOCKS[$type]).'</h2>';
    $month='';
    foreach($items as $key=>$r){
        if($type==='moments'&&$month!==date('Y-m',$r['time'])){
            $month=date('Y-m',$r['time']);
            echo '<h3>'.$month.'</h3>';
        }
        echo '<article class="fc">';
        $url='index.php?page='.$type.'&amp;id='.$key;
        if($type==='projects')$url=e($r['url']);
        if($type==='moments')echo '<small>'.date('m/d H:i',$r['time']).'</small>';
        else echo '<h2>'.($detail?e($r['title']):'<a href="'.$url.'">'.e($r['title']).'</a>').'</h2>';
        if($type==='pages')echo ($r['format']??'md')==='html'?$r['body']:md_to_html($r['body']);
        else echo '<p>'.nl2br(e($r['body'])).'</p>';
        if($r['images']){
            $media??=f_media();
            $cover=$type==='albums'&&!$detail;
            echo '<div class="fpics">';
            foreach($cover?array_slice($r['images'],0,1):$r['images'] as $m)if(isset($media[$m])){
                $src=e($media[$m]);
                echo '<a href="'.($cover?$url:$src).'"><img loading="lazy" alt="'.e($r['title']?:'动态配图').'" src="'.e(f_thumb($media[$m],$cover?1080:420)).'"></a>';
            }
            echo '</div>';
        }
        if($type==='books'){
            echo '<ol>';
            foreach(f_chapters($r) as $pid=>$title)echo '<li><a href="index.php?page=post&amp;id='.$pid.'&amp;book='.$key.'">'.e($title).'</a></li>';
            echo '</ol>';
        }
        echo '</article>';
        if($limit&&!--$limit){
            if($key!==array_key_last($items))echo '<a href="index.php?page='.$type.'">查看全部 →</a>';
            break;
        }
    }
}
function f_home($settings,$articles){
    $modes=f_selection($settings);
    $mixed=count($modes)>1;
    $classes=array_intersect_key(['博客'=>'journal','摄影'=>'gallery','作品集'=>'portfolio'],array_flip($modes));
    $custom=apply_filters('qm_theme_blocks',[],$modes);
    foreach($custom as $key=>$callback){
        if(!preg_match('/^theme-[a-z0-9-]+$/D',$key)||!is_callable($callback))unset($custom[$key]);
    }
    $layout=array_values(array_unique(array_intersect(apply_filters('qm_home_layout',$settings['layout'],$modes),array_keys(F_BLOCKS+$custom))));
    do_action('qm_before_home',$layout);
    $blocks=[];
    ob_start();
    echo '<div class="folio-home '.implode(' ',$classes).($mixed?' blend':'').'">';
    foreach($layout as $key){
        if(isset($custom[$key])){
            $ctx=['key'=>$key,'modes'=>$modes,'mixed'=>$mixed,'items'=>[]];
            do_action('qm_before_block',$key,$ctx);
            $blocks[$key]=qm_view('blocks/'.$key,(string)$custom[$key]($ctx),$ctx);
            echo $blocks[$key];
            do_action('qm_after_block',$key,$ctx);
            continue;
        }
        if($key!=='posts'&&$key!=='profile'&&!f_public($settings,$key))continue;
        $items=match($key){
            'profile'=>[['title'=>$settings['name']?:get_setting('site_title'),'body'=>$settings['bio']?:get_setting('site_description')]],
            'posts'=>qm_post_window(1, max(5,(int)get_setting('posts_per_page',10)))[0],
            default=>f_public($settings,$key)
        };
        $ctx=['key'=>$key,'items'=>$items,'modes'=>$modes,'mixed'=>$mixed];
        do_action('qm_before_block',$key,$ctx);
        ob_start();
        echo '<section class="block-'.$key.'">';
        if($key==='posts'&&$mixed&&get_active_theme()!=='default'){
            $allPosts=$items;
            echo '<h2>最近文章</h2>';
            foreach(array_slice($allPosts,0,count($modes)===3?3:5) as $article){
                echo '<a class="story-link" href="index.php?page=post&amp;id='.(int)$article['id'].'"><span>'.e($article['title']).'</span><time>'.date('m/d',$article['created_at']).'</time></a>';
            }
            echo '<a href="index.php?page=archive">全部文章 →</a>';
        }elseif($key==='posts')echo $articles;
        else f_render($settings,$key,0,$mixed?(['albums'=>1,'projects'=>2,'moments'=>2,'books'=>2][$key]??1):($modes[0]==='博客'?3:6));
        echo '</section>';
        $blocks[$key]=qm_view('blocks/'.$key,ob_get_clean(),$ctx);
        echo $blocks[$key];
        do_action('qm_after_block',$key,$ctx);
    }
    echo '</div>';
    echo qm_view('home',ob_get_clean(),compact('blocks','layout','modes','mixed'));
    do_action('qm_after_home',$layout);
}
function f_route($type){
    $settings=folio();
    $rows=f_public($settings,$type);
    $detail=(int)($_GET['id']??0);
    if($type==='pages'){
        $detail=-1;
        foreach($rows as $key=>$row)if($row['slug']===($_GET['slug']??''))$detail=$key;
    }
    $missing=$detail&&!isset($rows[$detail]);
    if($missing)http_response_code(404);
    $page=$type;
    $pageTitle=$missing?'内容不存在':($rows[$detail]['title']??F_TYPES[$type]);
    include __DIR__.'/header.php';
    ob_start();
    if(!$detail||$missing)echo '<h2>'.e($pageTitle).'</h2>';
    if(!$missing)f_render($settings,$type,$detail);
    $html=ob_get_clean();
    echo $missing?$html:qm_view('pages/'.$type,$html,['items'=>$detail?[$detail=>$rows[$detail]]:$rows,'detail'=>$detail]);
    include __DIR__.'/footer.php';
}
