<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/includes/folio-upgrade.php';
try{
    if($argc<3)throw new RuntimeException('用法：php folio-upgrade.php check|apply|rollback 旧站目录 [还原点编号]');
    $upgrade=new FolioUpgrade($argv[2]);
    $lock=fopen(realpath($argv[2]).'/data/.storage.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('站点正在写入，请稍后重试。');
    switch($argv[1]){
        case 'check':
            $plan=$upgrade->plan(__DIR__);
            echo '待更新程序文件 '.count($plan).' 个，保留 data 和上传文件。'.PHP_EOL;
            foreach($plan as $rel=>$entry)echo ($entry['old']?'替换 ':'新增 ').$rel.PHP_EOL;
            break;
        case 'apply':echo '已更新 '.$upgrade->install(__DIR__).' 个文件'.PHP_EOL;break;
        case 'rollback':echo '已回滚 '.$upgrade->rollback($argv[3]??'').' 个文件'.PHP_EOL;break;
        default:throw new RuntimeException('未知操作');
    }
    echo '可回滚编号：'.($upgrade->latest()['id']??'无').PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
