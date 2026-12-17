#!/usr/bin/env python3
"""Reproduce native login -> home -> addon loops in disposable PHP sessions."""
from pathlib import Path
import sys, os, subprocess, tempfile, socket, time, hashlib, urllib.request, urllib.error, json, shutil

PHP=os.environ.get('PHP_BIN','php')
FLAG=sys.argv[1] if len(sys.argv)>1 else 'MKA_Logado'
LEGACY=len(sys.argv)>2 and sys.argv[2]=='legacy'
assert FLAG in ['MKA_Logado','mka_logado','MM_Usuario']
EXT='php' if LEGACY else 'hhvm'
def native(path):return path.replace('.hhvm','.'+EXT)
SOURCE=Path(__file__).resolve().parents[1]/'addons/shared/admin_session.php'
def literal(value):return "'"+str(value).replace('\\','\\\\').replace("'","\\'")+"'"
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args):return None

with tempfile.TemporaryDirectory(prefix='suite-relogin-') as name:
    root=Path(name);admin=root/'admin';shared=admin/'addons/shared';shared.mkdir(parents=True)
    shutil.copyfile(SOURCE,shared/'admin_session.php')
    for n in ['login.'+EXT,'logout.'+EXT]:(admin/n).touch()
    sessions=root/'sessions';sessions.mkdir();key='isolated-relogin-provider'
    cookie='mka' if LEGACY else '_admin-'+hashlib.sha1(key.encode()).hexdigest()+'-MKA'
    seed="session_save_path("+literal(sessions)+");session_name("+literal(cookie)+");session_id($argv[1]);session_start();$_SESSION=array('MKA_Logado'=>'native-flag','MKA_Usuario'=>'fixture','MKA_LLogout'=>time()+(int)$argv[2],'native_permission'=>'preserved');session_write_close();"
    seed=seed.replace("'MKA_Logado'", "'"+FLAG+"'")
    for sid,delta in [('expired-browser',-300),('another-valid-browser',3600)]:subprocess.run([PHP,'-r',seed,sid,str(delta)],check=True)
    other=sessions/'sess_another-valid-browser';before=other.read_bytes()
    router="""<?php
define('KEY2PROVEDOR',KEY);session_save_path(SESSIONS);ini_set('session.gc_probability','0');
require SHARED;
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/admin/login.hhvm'||$path==='/admin/logout.hhvm'){
 session_name(COOKIE);session_start();
 if($path==='/admin/logout.hhvm'){session_unset();session_destroy();header('Location: /admin/login.hhvm');exit;}
 if(!empty($_SESSION['MKA_Logado'])){header('Location: /admin/index.hhvm');exit;}
 echo 'NATIVE_LOGIN_FORM';exit;
}
if($path==='/admin/index.hhvm'){header('Location: /admin/addons/dashboard/');exit;}
if($path==='/api')define('MKA_ADMIN_JSON_REQUEST',true);
mka_admin_session_preflight();mka_admin_session_begin_native();mka_admin_session_start();mka_admin_session_end_native();echo 'DASHBOARD';
""".replace('SESSIONS',literal(sessions)).replace('SHARED',literal(shared/'admin_session.php')).replace('COOKIE',literal(cookie)).replace('KEY)',literal(key)+')')
    router=router.replace("['MKA_Logado']", "['"+FLAG+"']").replace('.hhvm','.'+EXT)
    (root/'router.php').write_text(router,encoding='utf-8')
    with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
    log=(root/'server.log').open('wb');server=subprocess.Popen([PHP,'-S','127.0.0.1:'+str(port),str(root/'router.php')],stdout=log,stderr=log)
    try:
        end=time.monotonic()+8
        while True:
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:
                if time.monotonic()>end:raise RuntimeError('PHP test server unavailable')
                time.sleep(.05)
        def request(path,sid):
            headers={'Cookie':cookie+'='+sid} if sid else {}
            req=urllib.request.Request('http://127.0.0.1:'+str(port)+path,headers=headers)
            try:r=urllib.request.build_opener(NoRedirect).open(req,timeout=5)
            except urllib.error.HTTPError as error:r=error
            with r:return r.code,r.headers,r.read().decode()
        code,h,body=request('/api','expired-browser')
        assert code==401 and 'Location' not in h and json.loads(body)['login_url']==native('/admin/logout.hhvm')
        assert (sessions/'sess_expired-browser').exists(),'API must not destroy the session itself'
        path='/admin/addons/dashboard/';trace=[]
        for i in range(6):
            code,h,body=request(path,'expired-browser');trace.append((path,code))
            if code==200:break
            path=h.get('Location','')
        assert body=='NATIVE_LOGIN_FORM',trace
        assert trace==[(native(p),status) for p,status in [('/admin/addons/dashboard/',302),('/admin/logout.hhvm',302),('/admin/login.hhvm',200)]],trace
        code,h,body=request('/admin/addons/dashboard/','another-valid-browser')
        assert code==200 and body=='DASHBOARD'
        assert other.read_bytes()==before,'Another browser session was changed'
        code,h,body=request('/admin/addons/dashboard/',None)
        assert code==302 and h['Location']==native('/admin/login.hhvm'),'Missing cookie must not invoke logout'
        print(FLAG,EXT,'PASS expired native flag reproducer: native logout only for current expired session, login form reached, API 401, other sessions preserved')
    finally:server.terminate();server.wait(timeout=5);log.close()
