<?php
require_once __DIR__.'/_guard.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$out=[];
foreach(load_posts() as $r)$out[]=['文章 · '.$r['title'],'index.php?page=post-edit&id='.(int)$r['id']];
echo json_encode($out,JSON_INVALID_UTF8_SUBSTITUTE);
