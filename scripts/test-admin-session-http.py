#!/usr/bin/env python3
"""Private local PHP server + disposable sessions. No MK-AUTH accounts or sessions."""
import os,pathlib,socket,subprocess,tempfile,time,urllib.request,urllib.error,json,hashlib
ROOT=pathlib.Path(__file__).resolve().parents[1];PHP=os.environ.get('PHP_BIN','php')
def literal(s):return "'"+str(s).replace("\\","\\\\").replace("'","\\'")+"'"
class NoRedirect(urllib.request.HTTPRedirectHandler):
 def redirect_request(self,*args):return None
with tempfile.TemporaryDirectory(prefix='suite-admin-auth-') as tmp:
 root=pathlib.Path(tmp);web=root/'web';web.mkdir();sessions=root/'sessions';sessions.mkdir();key='isolated-provider-fixture'
 expected='_admin-'+hashlib.sha1(key.encode()).hexdigest()+'-MKA';foreign='_admin-'+('f'*40)+'-MKA'
 seed="ini_set('session.use_strict_mode','0');session_save_path("+literal(sessions)+");session_name("+literal(expected)+");session_id($argv[1]);session_start();$_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'before_update_fixture','native_permission'=>'unchanged','MKA_LLogout'=>time()+(int)$argv[2]);session_write_close();"
 for sid,delta in [('prior-update-valid',3600),('prior-update-expired',-3600)]:subprocess.run([PHP,'-r',seed,sid,str(delta)],check=True)
 valid=sessions/'sess_prior-update-valid';expired=sessions/'sess_prior-update-expired';before=valid.read_bytes();expired_time=expired.stat().st_mtime_ns
 router="<?php define('KEY2PROVEDOR',"+literal(key)+");ini_set('session.use_strict_mode','0');ini_set('session.gc_probability','0');session_save_path("+literal(sessions)+");if(strpos($_SERVER['REQUEST_URI'],'/api')===0)define('MKA_ADMIN_JSON_REQUEST',true);require "+literal(ROOT/'addons/shared/admin_session.php')+";mka_admin_session_preflight();mka_admin_session_begin_native();if(strpos($_SERVER['REQUEST_URI'],'unavailable')!==false){echo 'NATIVE_STORAGE_ERROR';exit;}if(strpos($_SERVER['REQUEST_URI'],'fatal')!==false){missing_native_fixture_function();}session_name("+literal(expected)+");if(!isset($_SESSION))session_start();if(!isset($_SESSION['MKA_Logado'])){echo 'NATIVE_DENIED';exit;}mka_admin_session_end_native();if(strpos($_SERVER['REQUEST_URI'],'permission')!==false){http_response_code(403);echo '{\"error\":\"permission denied\"}';exit;}echo json_encode(array('user'=>$_SESSION['MKA_Usuario'],'permission'=>$_SESSION['native_permission']));"
 (web/'router.php').write_text(router,encoding='utf-8')
 with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
 log=open(root/'server.log','wb');server=subprocess.Popen([PHP,'-S','127.0.0.1:'+str(port),'-t',str(web),str(web/'router.php')],stdout=log,stderr=log)
 try:
  deadline=time.monotonic()+8
  while True:
   try:
    with socket.create_connection(('127.0.0.1',port),timeout=.2):break
   except OSError:
    if server.poll() is not None or time.monotonic()>deadline:raise RuntimeError('Isolated PHP server unavailable')
    time.sleep(.05)
  def request(path='/',cookie=None,method='GET',headers=None):
   h=headers or {}
   if cookie:h['Cookie']=cookie
   req=urllib.request.Request('http://127.0.0.1:'+str(port)+path,headers=h,data=b'' if method=='POST' else None,method=method)
   try:response=urllib.request.build_opener(NoRedirect).open(req,timeout=5)
   except urllib.error.HTTPError as e:response=e
   with response:return response.code,dict(response.headers),response.read().decode()
  code,h,b=request();assert code==302 and h.get('Location','').startswith('/admin/login.') and 'Sessao administrativa necessaria' not in b and 'Set-Cookie' not in h
  code,h,b=request(method='POST');assert code==303
  code,h,b=request('/api');assert code==401 and json.loads(b)['code']=='authentication_required' and 'Location' not in h and 'Set-Cookie' not in h
  code,h,b=request(cookie=foreign+'=foreign-id');assert code==302
  code,h,b=request(cookie=expected+'=missing-file');assert code==302 and 'NATIVE_DENIED' not in b
  code,h,b=request('/api',cookie=expected+'=missing-file');assert code==401 and json.loads(b)['code']=='authentication_required'
  for host in ['provider.example','alias.example']:
   for cookie in [expected+'=prior-update-valid',foreign+'=foreign-id; '+expected+'=prior-update-valid']:
    code,h,b=request(cookie=cookie,headers={'Host':host});assert code==200 and json.loads(b)=={'user':'before_update_fixture','permission':'unchanged'},(code,b)
  code,h,b=request(cookie=expected+'=prior-update-expired');assert code==302
  code,h,b=request('/api',cookie=expected+'=prior-update-expired');assert code==401 and 'Location' not in h
  code,h,b=request('/api-unavailable',cookie=expected+'=prior-update-valid');assert code==503 and 'Location' not in h and json.loads(b)['code']=='session_bootstrap_unavailable'
  code,h,b=request('/api-fatal',cookie=expected+'=prior-update-valid');assert code==500 and 'Location' not in h
  code,h,b=request('/api-permission',cookie=expected+'=prior-update-valid');assert code==403 and 'Location' not in h
  code,h,b=request(cookie=expected+'=prior-update-valid');assert code==200
  assert valid.read_bytes()==before,'Native identity/permissions changed'
  assert expired.stat().st_mtime_ns==expired_time,'Expired session was kept alive by failed checks'
  assert not (sessions/'sess_foreign-id').exists(),'Foreign session was opened'
  print('PASS native cookie selection, pre-update session, multiple cookies/domains, expiry, HTML redirect, JSON 401, permission 403 isolation')
 finally:server.terminate();server.wait(timeout=5);log.close()
