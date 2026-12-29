<?php
defined('ROOT_DIR')||exit;
add_filter('qm_view_sidebar',static fn($html,$ctx)=>'');
add_filter('qm_view_blocks/posts',static fn($html,$ctx)=>'<div class="film-notes">'.$html.'</div>');
