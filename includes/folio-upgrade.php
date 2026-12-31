<?php
// Code-only snapshots. Does not load the target site's PHP or plugin files.
if (!defined('ROOT_DIR') && PHP_SAPI!=='cli') exit;
final class FolioUpgrade {
    private const GUARD="<?php exit; __halt_compiler();\n";
    private string $root;
    private string $store;
    function __construct(string $root){
        $dir=realpath($root);
        if(!$dir||!is_file($dir.'/index.php')||!is_file($dir.'/includes/functions.php')||!is_dir($dir.'/data')||is_link($dir.'/data'))throw new RuntimeException('请选择有效的轻墨站点。');
        $this->root=$dir;
        $this->store=$dir.'/data/restore-points';
        if(is_link($this->store))throw new RuntimeException('还原目录不能为链接');
    }
    private function allowed($path){
        return preg_match('~^(?:(?:includes|admin|themes|assets|plugins)/.+|(?:index|install|rss|atom|local-router|folio-import|folio-upgrade)\.php)$~D',$path)
            && !preg_match('~(^|/)\.|[:\\\\]|^assets/(uploads|thumbs)(/|$)~i',$path);
    }
    private function dest($path){
        if(!$this->allowed($path))throw new RuntimeException('程序路径无效');
        $dest=$this->root;
        foreach(explode('/',$path) as $part){
            $dest.='/'.$part;
            if(is_link($dest))throw new RuntimeException('跳过链接目录，已中止：'.$path);
        }
        return $dest;
    }
    private function digest($file){
        if(!file_exists($file))return null;
        if(!is_file($file)||!is_readable($file)||!($h=hash_file('sha256',$file)))throw new RuntimeException('无法校验文件：'.basename($file));
        return $h;
    }
    private function write($file,$bytes,$mode=0644){
        $dir=dirname($file);
        if(!is_dir($dir)&&!@mkdir($dir,0755,true))throw new RuntimeException('无法创建目录');
        $tmp=@tempnam($dir,'.qm-');
        if(!$tmp)throw new RuntimeException('无法创建临时文件');
        try{
            if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!chmod($tmp,$mode))throw new RuntimeException('临时文件写入失败');
            if(!@rename($tmp,$file)){
                // Windows keeps the front controller open for the duration of this request.
                if(PHP_OS_FAMILY!=='Windows'||realpath($file)!==realpath($_SERVER['SCRIPT_FILENAME']??''))throw new RuntimeException('写入失败：'.$file);
                $previous=file_get_contents($file);
                if($previous===false||@file_put_contents($file,$bytes,LOCK_EX)!==strlen($bytes)){
                    if($previous!==false)@file_put_contents($file,$previous,LOCK_EX);
                    throw new RuntimeException('入口文件被占用，请暂停服务后用 CLI 回滚。');
                }
            }
        }finally{if(file_exists($tmp))@unlink($tmp);}
        if(function_exists('opcache_invalidate'))@opcache_invalidate($file,true);
    }
    private function save($dir,$name,$data){
        $this->write($dir.'/'.$name.'.php',self::GUARD.$data,0600);
    }
    private function read($dir,$name){
        $raw=@file_get_contents($dir.'/'.$name.'.php');
        if(!$raw||!str_starts_with($raw,self::GUARD))throw new RuntimeException('还原点缺失或损坏');
        return substr($raw,strlen(self::GUARD));
    }
    public function latest(){
        $list=glob($this->store.'/*/manifest.php')?:[];
        rsort($list);
        foreach($list as $file){
            $dir=dirname($file);
            if(is_link($dir)||file_exists($dir.'/restored.php'))continue;
            $manifest=json_decode($this->read($dir,'manifest'),true,512,JSON_THROW_ON_ERROR);
            return ['id'=>basename($dir),'files'=>$manifest,'complete'=>is_file($dir.'/complete.php')];
        }
        return null;
    }
    private function clearIndexes(): void {
        foreach(['post-index-v1.php','post-search-v1.php'] as $name){
            $file=$this->root.'/data/'.$name;
            if(is_file($file)&&!@unlink($file))throw new RuntimeException('无法清除文章缓存，请检查 data 目录权限。');
            if(function_exists('opcache_invalidate'))@opcache_invalidate($file,true);
        }
    }
    private function version(string $root): ?string {
        $php=file_get_contents($root.'/includes/functions.php');
        return preg_match('~define\s*\(\s*[\'"]QM_VERSION[\'"]\s*,\s*[\'"]([0-9][0-9A-Za-z.+-]*)[\'"]\s*\)~',$php,$m)?$m[1]:null;
    }
    public function plan($source){
        $src=realpath($source);
        if(!$src||$src===$this->root||!is_file($src.'/index.php')||!is_file($src.'/includes/functions.php'))throw new RuntimeException('更新源缺少轻墨核心文件或与目标相同。');
        $current=$this->version($this->root);
        $incoming=$this->version($src);
        if(!$current || !$incoming)throw new RuntimeException('无法识别更新包版本，已停止更新。');
        if(version_compare($incoming,$current,'<')){
            throw new RuntimeException("禁止从 $current 降级到 {$incoming}，请检查更新源或使用还原点。");
        }
        $plan=[];
        $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src,FilesystemIterator::SKIP_DOTS));
        foreach($iterator as $file){
            if(!$file->isFile()||$file->isLink())continue;
            $rel=str_replace(chr(92),'/',substr($file->getPathname(),strlen($src)+1));
            if(!$this->allowed($rel))continue;
            $dest=$this->dest($rel);
            if($rel==='install.php'&&!file_exists($dest))continue;
            if($rel==='install.php'&&is_file($this->root.'/data/config.php'))continue;
            $before=$this->digest($dest);
            $after=$this->digest($file->getPathname());
            if($before===$after)continue;
            $plan[$rel]=['old'=>$before,'new'=>$after,'mode'=>$before?(fileperms($dest)&0777):0644];
        }
        return $plan;
    }
    public function install($source){
        $last=$this->latest();
        if($last&&!$last['complete'])throw new RuntimeException('上次更新未完成，请先回滚。');
        $plan=$this->plan($source);
        $this->clearIndexes();
        if(!$plan)return 0;
        $dir=$this->store.'/'.date('Ymd-His').'-'.sprintf('%06d',(int)((microtime(true)*1000000)%1000000));
        if(!mkdir($dir,0700,true))throw new RuntimeException('无法建立还原点，站点未修改。');
        foreach($plan as $path=>$entry){
            if(!$entry['old'])continue;
            $key=hash('sha256',$path);
            $this->save($dir,$key,file_get_contents($this->dest($path)));
            if(hash('sha256',$this->read($dir,$key))!==$entry['old'])throw new RuntimeException('备份校验失败，站点未修改。');
        }
        $this->save($dir,'manifest',json_encode($plan,JSON_THROW_ON_ERROR));
        try{
            foreach($plan as $path=>$entry){
                $dest=$this->dest($path);
                $bytes=@file_get_contents($source.'/'.$path);
                if($bytes===false||hash('sha256',$bytes)!==$entry['new']||$this->digest($dest)!==$entry['old'])throw new RuntimeException('源文件或目标在更新时发生变化');
                $this->write($dest,$bytes,$entry['mode']);
                if($this->digest($dest)!==$entry['new'])throw new RuntimeException('写入校验失败');
            }
            $this->save($dir,'complete','ok');
        }catch(Throwable $e){
            $this->rollback(basename($dir));
            throw new RuntimeException('更新失败，已回滚。'.$e->getMessage());
        }
        return count($plan);
    }
    public function rollback(string $id){
        $point=$this->latest();
        if(!$point||$point['id']!==$id)throw new RuntimeException('还原点已变，请重新检查');
        $dir=$this->store.'/'.$id;
        $changes=[];
        foreach(array_reverse($point['files'],true) as $path=>$entry){
            $now=$this->digest($this->dest($path));
            // 用户已删除整套扩展时保持删除状态；单文件丢失仍视为冲突。
            if($now===null && preg_match('~^(plugins|themes)/([a-zA-Z0-9_-]+)/~',$path,$m)
                && !is_dir($this->root.'/'.$m[1].'/'.$m[2]))continue;
            if($now===$entry['old'])continue;
            if($now!==$entry['new'])throw new RuntimeException('检测到更新后的手动修改，未覆盖：'.$path);
            if($entry['old']&&hash('sha256',$this->read($dir,hash('sha256',$path)))!==$entry['old'])throw new RuntimeException('还原点校验失败');
            $changes[$path]=$entry;
        }
        $this->clearIndexes();
        // Check the running entry point first so a platform lock cannot leave a mixed build.
        if(isset($changes['admin/index.php']))$changes=['admin/index.php'=>$changes['admin/index.php']]+$changes;
        foreach($changes as $path=>$entry){
            $dest=$this->dest($path);
            if($entry['old'])$this->write($dest,$this->read($dir,hash('sha256',$path)),$entry['mode']);
            elseif(!unlink($dest))throw new RuntimeException('无法移除新增文件，请检查权限再重试。');
            if($this->digest($dest)!==$entry['old'])throw new RuntimeException('回滚校验失败，请重新执行回滚');
        }
        $this->save($dir,'restored','ok');
        return count($changes);
    }
}
