<?php defined('ROOT_DIR')||exit; $person=$ctx['items'][0]; ?>
<header class="film-intro"><small>●　STUDIO NOTES</small><h1><?=e($person['title'])?></h1><p><?=nl2br(e($person['body']))?></p></header>
