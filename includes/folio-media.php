<?php
defined('ROOT_DIR') || exit;

// Thumbnails are disposable. Never modify originals or list thumbnails as media.
function f_thumb(string $path,int $size=420): string {
    $src=ROOT_DIR.'/'.$path;
    if(!is_file($src)||!function_exists('imagecreatetruecolor'))return $path;
    $jpeg=in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),['jpg','jpeg'],true);
    if($jpeg && (!function_exists('imagejpeg') || !function_exists('exif_read_data')))return $path;
    $stamp=hash('sha256','v2:'.$path.'|'.filemtime($src).'|'.filesize($src).'|'.$size);
    $dir=ROOT_DIR.'/assets/thumbs';
    $rel='assets/thumbs/'.$stamp.($jpeg?'.jpg':'.png');
    if(is_file(ROOT_DIR.'/'.$rel))return $rel;
    $info=@getimagesize($src);
    if(!$info||min($info[0],$info[1])<1||$info[0]*$info[1]>16000000)return $path;
    [$w,$h]=$info;
    if(max($w,$h)<=$size)return $path;
    $decoder=['image/jpeg'=>'imagecreatefromjpeg','image/png'=>'imagecreatefrompng','image/webp'=>'imagecreatefromwebp','image/gif'=>'imagecreatefromgif'][$info['mime']]??'';
    if(!function_exists($decoder)||!function_exists('imagepng'))return $path;
    if(!is_dir($dir)&&!@mkdir($dir,0755,true))return $path;
    if(!is_writable($dir))return $path;
    $limit=trim(ini_get('memory_limit'));
    $bytes=(int)$limit*(['g'=>1073741824,'m'=>1048576,'k'=>1024][strtolower(substr($limit,-1))]??1);
    if($bytes>0&&memory_get_usage(true)+$w*$h*7+16000000>$bytes)return $path;
    $im=@$decoder($src);
    if(!$im)return $path;
    $ratio=$size/max($w,$h);
    $ow=max(1,(int)round($w*$ratio));$oh=max(1,(int)round($h*$ratio));
    $small=imagecreatetruecolor($ow,$oh);
    imagealphablending($small,false);imagesavealpha($small,true);
    imagecopyresampled($small,$im,0,0,0,0,$ow,$oh,$w,$h);
    unset($im);
    if($jpeg){
        $exif=@exif_read_data($src,'IFD0',true);
        $orientation=(int)($exif['IFD0']['Orientation']??1);
        if(in_array($orientation,[2,5,7],true))imageflip($small,IMG_FLIP_HORIZONTAL);
        if($orientation===4)imageflip($small,IMG_FLIP_VERTICAL);
        $degrees=[3=>180,5=>90,6=>-90,7=>-90,8=>90][$orientation]??0;
        if($degrees)$small=imagerotate($small,$degrees,0);
        if(!$small)return $path;
    }
    $tmp=@tempnam($dir,'qm');
    if(!$tmp)return $path;
    $ok=$jpeg?@imagejpeg($small,$tmp,82):@imagepng($small,$tmp,5);
    if($ok && filesize($tmp)>0 && filesize($tmp)<filesize($src) && @rename($tmp,ROOT_DIR.'/'.$rel))return $rel;
    @unlink($tmp);
    return $path;
}

function f_references($media,$f){
    $refs=array_fill_keys(array_keys($media),[]);
    if(!$media)return $refs;
    $scan=static function($value,$label)use(&$refs,$media){
        if($value===false||$value===null)throw new RuntimeException('数据不可读，请检查 '.$label);
        $text=rawurldecode(html_entity_decode(json_encode($value,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),ENT_QUOTES,'UTF-8'));
        if(!str_contains($text,'uploads/'))return;
        foreach($media as $id=>$path)if(str_contains($text,$path))$refs[$id][$label]=true;
    };
    foreach(F_TYPES as $type=>$name)foreach($f[$type] as $key=>$r){
        $label=$name.' · '.($r['title']?:'#'.$key);
        foreach($r['images'] as $id)if(isset($refs[$id]))$refs[$id][$label]=true;
        $scan($r,$label);
    }
    $scan([$f['bio'],$f['name']],'首页名片');
    foreach(glob(POSTS_DIR.'/*.php') as $file){
        $p=load_data($file,[]);
        if(!isset($p['id']))throw new RuntimeException('文章读取异常，已停止删除');
        $scan($p,($p['status']?'文章':'草稿').' #'.$p['id'].' · '.$p['title']);
    }
    foreach(glob(DATA_DIR.'/*.php') as $file){
        $name=basename($file,'.php');
        if(in_array($name,['folio','users','counter','login-attempts','post-index-v1','post-search-v1'],true))continue;
        $label=match(true){
            str_starts_with($name,'folio-history-')=>'历史修订 #'.(int)substr($name,14),
            str_starts_with($name,'folio-drafts-')=>'工作草稿 #'.(int)substr($name,strrpos($name,'-')+1),
            default=>['about'=>'关于','config'=>'站点设置','comments'=>'评论','links'=>'友链'][$name]??$name
        };
        $scan(load_data($file,[]),$label);
    }
    return array_map('array_keys',$refs);
}
function f_bin(){
    $rows=[];
    foreach(glob(DATA_DIR.'/media-bin/*.php') as $file){
        $record=load_data($file);
        if(is_array($record))$rows[basename($file,'.php')]=$record;
    }
    return $rows;
}
function f_trash($id,$f){
    $media=f_media();
    if(!isset($media[$id]))throw new RuntimeException('图片不存在');
    $refs=f_references([$id=>$media[$id]],$f)[$id];
    if($refs)throw new RuntimeException('图片仍被引用：'.implode('、',$refs));
    $rel=$media[$id];$src=ROOT_DIR.'/'.$rel;
    $bin=DATA_DIR.'/media-bin';
    if(!is_dir($bin)&&!mkdir($bin,0700,true))throw new RuntimeException('回收站不可写');
    if(file_exists($bin.'/'.$id.'.php'))throw new RuntimeException('请先处理回收站中同名图片');
    $meta=['path'=>$rel,'checksum'=>hash_file('sha256',$src),'time'=>time()];
    save_data($bin.'/'.$id.'.php',$meta);
    if(!rename($src,$bin.'/'.$id.'.bin')){
        @unlink($bin.'/'.$id.'.php');throw new RuntimeException('移动失败，原图保留');
    }
    foreach([420,1080] as $size){
        $file=$bin.'/'.$id.'.bin';
        $stamp=hash('sha256',$rel.'|'.filemtime($file).'|'.filesize($file).'|'.$size);
        @unlink(ROOT_DIR.'/assets/thumbs/'.$stamp.($jpeg?'.jpg':'.png'));
    }
}
function f_untrash($id){
    $row=f_bin()[$id]??null;
    if(!$row||!str_starts_with($row['path'],'assets/uploads/')||str_contains($row['path'],'..'))throw new RuntimeException('记录无效');
    $dest=ROOT_DIR.'/'.$row['path'];$src=DATA_DIR.'/media-bin/'.$id;
    if(file_exists($dest)||!is_file($src.'.bin')||hash_file('sha256',$src.'.bin')!==$row['checksum'])throw new RuntimeException('原路径已占用或文件校验失败');
    if(!is_dir(dirname($dest)))mkdir(dirname($dest),0755,true);
    if(!rename($src.'.bin',$dest))throw new RuntimeException('恢复失败');
    unlink($src.'.php');
}
