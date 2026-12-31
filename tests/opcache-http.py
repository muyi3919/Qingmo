"""python tests/opcache-http.py [rounds] -- isolated PHP HTTP regression."""
import json
import re
import shutil
import socket
import subprocess as sp
import sys
import tempfile
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler

ROOT = Path(__file__).resolve().parents[1]
ROUNDS = int(sys.argv[1]) if len(sys.argv) > 1 else 20
if ROUNDS < 1:
    raise ValueError("Expected positive round count")


def client():
    return build_opener(ProxyHandler({}), HTTPCookieProcessor())


def request(browser, url, data=None):
    with browser.open(url, data, timeout=15) as response:
        return response.read().decode()


def test(root, processes):
    for name in ['includes', 'themes/default']:
        shutil.copytree(ROOT / name, root / name)
    for name in ['index.php', 'rss.php', 'atom.php']:
        shutil.copy(ROOT / name, root)
    (root / 'data/posts').mkdir(parents=True)

    def cli(script):
        return sp.check_output(['php', '-d', 'opcache.enable_cli=0', '-r',
                                "require 'includes/functions.php';" + script], cwd=root)

    cli("""save_config(['site_title'=>'QA','site_description'=>'QA','theme'=>'default',
        'posts_per_page'=>10,'active_plugins'=>[],'allow_comments'=>1,'comment_moderation'=>0]);
        save_comments([]);
        save_categories([['id'=>1,'name'=>'QA','post_count'=>1]]);
        save_post(1,['title'=>'QA','status'=>1,'category_id'=>1,'created_at'=>time(),
        'author_name'=>'QA','author_id'=>1,'summary'=>'QA','comment_count'=>0,
        'view_count'=>0,'content'=>'<img src="assets/uploads/test.jpg">']);""")
    (root / 'probe.php').write_text("""<?php
        define('QM_PUBLIC_READ', true);
        require 'includes/functions.php';
        load_comments();
        echo (int)(opcache_get_status(false)['opcache_enabled'] &&
            opcache_is_script_cached(DATA_DIR.'/comments.php') &&
            ini_get('opcache.revalidate_freq') == 2);
    """)
    args = ['php']
    if cli("echo (int)function_exists('opcache_get_status');") == b'0':
        args += ['-d', 'zend_extension=opcache']
    args += ['-d', 'opcache.enable=1', '-d', 'opcache.enable_cli=1',
             '-d', 'opcache.file_update_protection=0', '-d', 'opcache.revalidate_freq=2',
             '-d', 'opcache.validate_timestamps=1', '-d', 'opcache.memory_consumption=32']
    urls = []
    for i in range(5):
        with socket.socket() as s:
            s.bind(('127.0.0.1', 0))
            addr = '127.0.0.1:%d' % s.getsockname()[1]
        # Independent caches make stale reads reproducible across workers.
        proc = sp.Popen(args + ['-d', f'opcache.cache_id={root.name}{i}', '-S', addr],
                        cwd=root, stdout=sp.DEVNULL, stderr=sp.DEVNULL)
        processes.append(proc)
        url = 'http://' + addr + '/'
        urls.append(url)
        for attempt in range(50):
            try:
                probe = request(client(), url + 'probe.php')
                break
            except OSError:
                if proc.poll() is not None or attempt == 49:
                    raise
                time.sleep(.05)
        if probe != '1':
            raise RuntimeError('OPcache probe failed: ' + probe[:300])

    post = 'index.php?page=post&id=1'
    visitors = [client(), client()]
    tokens = [re.search(r'name="csrf_token" value="([^"]+)"',
                        request(browser, urls[i]+post))[1] for i, browser in enumerate(visitors)]

    def comment(i, label):
        data = urlencode(dict(author_name='QA', author_email='qa@example.org',
                              content=label, csrf_token=tokens[i])).encode()
        page = request(visitors[i], urls[i]+post, data)
        if '评论提交成功' not in page:
            raise RuntimeError('Missing success message: ' + label + page[:200])

    expected = []
    with ThreadPoolExecutor(11) as pool:
        for n in range(ROUNDS):
            expected.extend([f'A{n}', f'B{n}'])
            reads = [pool.submit(request, client(), urls[2+j%3]) for j in range(10)]
            comment(0, expected[-2])
            comment(1, expected[-1])
            for read in reads:
                read.result()
    rows, count = json.loads(cli("echo json_encode([array_values(load_comments()),load_post(1)['comment_count']]);"))
    if (sorted(r['content'] for r in rows) != sorted(expected) or
            len(set(r['id'] for r in rows)) != len(expected) or count != len(expected)):
        raise AssertionError(f'{len(expected)} acknowledged, {len(rows)} stored, counter={count}')
    print(f'PASS {count} comments, {10*ROUNDS} home requests, OPcache revalidate_freq=2')


with tempfile.TemporaryDirectory() as tmp:
    servers = []
    try:
        test(Path(tmp), servers)
    finally:
        for server in servers:
            server.terminate()
            server.wait()
