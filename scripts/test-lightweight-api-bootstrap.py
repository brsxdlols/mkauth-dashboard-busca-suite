#!/usr/bin/env python3
"""Composed API bootstrap with private sessions/native-loader fixture; no native table access."""
import hashlib,json,os,pathlib,shutil,socket,subprocess,tempfile,time,urllib.request,urllib.error
ROOT=pathlib.Path(__file__).resolve().parents[1];PHP=os.environ.get('PHP_BIN','php')
def quote(value):return "'"+str(value).replace("\\","\\\\").replace("'","\\'")+"'"
class NoRedirect(urllib.request.HTTPRedirectHandler):
 def redirect_request(self,*args):return None
with tempfile.TemporaryDirectory(prefix='mka-light-bootstrap-') as tmp:
 base=pathlib.Path(tmp);shared=base/'admin/addons/shared';shared.mkdir(parents=True);dashboard=shared.parent/'dashboard';dashboard.mkdir();sessions=base/'sessions';sessions.mkdir(mode=0o700)
 for name in ['notification_bootstrap.php','admin_session.php','api_session.php','api_database.php','api_permissions.php','automatic_request_gate.php','json_compat.php','web_session_counts.php','private_cache.php']:shutil.copyfile(ROOT/'addons/shared'/name,shared/name)
 key='isolated-lightweight-provider';cookie='_admin-'+hashlib.sha1(key.encode()).hexdigest()+'-MKA'
 for sid,delta in [('fixture-good',3600),('fixture-second',3600),('fixture-expired',-3600)]:
  code="session_save_path("+quote(sessions)+");session_name("+quote(cookie)+");session_id($argv[1]);session_start();$_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'fixture_operator','MKA_LLogout'=>time()+(int)$argv[2],'native_untouched'=>'yes','mka_payment_csrf'=>str_repeat('a',48));session_write_close();"
  subprocess.run([PHP,'-r',code,sid,str(delta)],check=True)
 expired=(sessions/'sess_fixture-expired').read_bytes()
 (dashboard/'addons.class.php').write_text("<?php session_name("+quote(cookie)+");session_start();if(empty($_SESSION['MKA_Logado'])){echo 'NATIVE_DENIED';exit;}",encoding='utf-8')
 endpoint="<?php define('KEY2PROVEDOR',"+quote(key)+");define('MKA_ADMIN_LIGHTWEIGHT_API',true);define('MKA_ADMIN_API_TOKEN','mka_payment_csrf');define('MKA_AUTOMATIC_LEGACY_READ',true);session_save_path("+quote(sessions)+");require "+quote(shared/'notification_bootstrap.php')+";echo json_encode(array('session_active'=>session_status()===PHP_SESSION_ACTIVE,'db_connected'=>$conn instanceof mysqli,'csrf_preserved'=>$_SESSION['mka_payment_csrf']===str_repeat('a',48),'native_preserved'=>$_SESSION['native_untouched']==='yes'));"
 (dashboard/'payment_events.php').write_text(endpoint,encoding='utf-8')
 with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
 log=open(base/'php.log','wb');server=subprocess.Popen([PHP,'-S','127.0.0.1:'+str(port),'-t',str(base/'admin')],stdout=log,stderr=log)
 try:
  for i in range(100):
   try:
    with socket.create_connection(('127.0.0.1',port),timeout=.1):break
   except OSError:time.sleep(.03)
  def request(path='/addons/dashboard/payment_events.php',sid=None):
   headers={'Accept':'application/json'}
   if sid:headers['Cookie']=cookie+'='+sid
   try:r=urllib.request.build_opener(NoRedirect).open(urllib.request.Request('http://127.0.0.1:'+str(port)+path,headers=headers),timeout=5)
   except urllib.error.HTTPError as e:r=e
   with r:return r.code,dict(r.headers),json.loads(r.read())
  code,headers,data=request();assert code==401 and 'Location' not in headers
  code,headers,data=request(sid='fixture-good');assert code==200 and data=={'session_active':False,'db_connected':True,'csrf_preserved':True,'native_preserved':True};first=headers['X-MKA-Poll-Scope']
  code,headers,data=request(sid='fixture-good');assert code==200 and headers['X-MKA-Poll-Scope']==first
  code,headers,data=request(sid='fixture-second');assert code==200 and headers['X-MKA-Poll-Scope']!=first, 'Different sessions for the same operator shared CSRF scope'
  code,headers,data=request(sid='fixture-expired');assert code==401 and 'Location' not in headers;assert (sessions/'sess_fixture-expired').read_bytes()==expired
  code,headers,data=request('/addons/shared/api_database.php');assert code==404 and data['code']=='not_an_api_entrypoint'
  print('PASS composed native-loader fixture, API lock release, existing CSRF/native fields, independent session scopes, expiry and direct helper denial')
 finally:
  server.terminate();server.wait(timeout=5);log.close()
