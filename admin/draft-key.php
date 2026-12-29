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
