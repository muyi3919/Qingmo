<?php
defined('ROOT_DIR') || exit;

// Published posts use their numeric ID. New documents get a persistent,
// per-editor key; 0 remains available for pre-migration draft recovery.
function qm_draft_key(int $postId, $key=null): string {
    if ($postId > 0) return (string)$postId;
    if ($key === null) return 'new'.bin2hex(random_bytes(12));
    if (!is_string($key) || !preg_match('/^(?:new[a-f0-9]{24}|0)$/D',$key)) {
        throw new InvalidArgumentException('草稿编号无效');
    }
    return $key;
}

function qm_delete_new_draft(int $user, string $key, string $version): bool {
    $path=DATA_DIR.'/folio-drafts-'.$user.'-'.qm_draft_key(0,$key).'.php';
    $draft=load_data($path,[]);
    if($version==='' || !hash_equals((string)($draft['version']??''),$version))return false;
    if(!unlink($path))throw new RuntimeException('无法删除草稿，请检查目录权限');
    qm_forget_file($path);
    return true;
}
