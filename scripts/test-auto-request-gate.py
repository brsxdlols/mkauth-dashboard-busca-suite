#!/usr/bin/env python3
"""Two independent PHP workers + disposable native-like sessions. No installed accounts."""
import concurrent.futures,hashlib,http.client,json,os,pathlib,socket,subprocess,tempfile,time,urllib.request,urllib.error
ROOT=pathlib.Path(__file__).resolve().parents[1];PHP=os.environ.get('PHP_BIN','php')
def quote(v):return "'"+str(v).replace('\\','\\\\').replace("'","\\'")+"'"
with tempfile.TemporaryDirectory(prefix='suite-gate-test-') as tmp:
 p=pathlib.Path(tmp);sessions=p/'sessions';sessions.mkdir();key='isolated-gate-provider';cookie='_admin-'+hashlib.sha1(key.encode()).hexdigest()+'-MKA';sid='fixture-valid-session';other='fixture-other-session'
 for value in [sid,other]:
  seed="session_save_path("+quote(sessions)+");session_name("+quote(cookie)+");session_id($argv[1]);session_start();$_SESSION=array('MKA_Logado'=>true,'MKA_Usuario'=>'fixture','MKA_LLogout'=>time()+3600);session_write_close();"
  subprocess.run([PHP,'-r',seed,value],check=True)
 router="<?php if(strpos($_SERVER['REQUEST_URI'],'/legacy')===0)define('MKA_AUTOMATIC_LEGACY_READ',true);define('KEY2PROVEDOR',"+quote(key)+");define('MKA_ADMIN_JSON_REQUEST',true);session_save_path("+quote(sessions)+");ignore_user_abort(true);require "+quote(ROOT/'addons/shared/automatic_request_gate.php')+";mka_auto_request_enter();require_once "+quote(ROOT/'addons/shared/admin_session.php')+";mka_admin_session_preflight();if(!mka_admin_session_start()||!mka_admin_session_authenticated())mka_admin_session_failure('fixture_missing');session_write_close();if(strpos($_SERVER['REQUEST_URI'],'slow')!==false){file_put_contents("+quote(p/'ready')+",'ready');usleep(1800000);}header('Content-Type: application/json');echo '{\"ok\":true}';"
 (p/'router.php').write_text(router,encoding='utf-8');servers=[];ports=[];log=open(p/'log','wb')
 try:
  for i in range(2):
   with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
   ports.append(port);servers.append(subprocess.Popen([PHP,'-S','127.0.0.1:'+str(port),str(p/'router.php')],stdout=log,stderr=log))
   for j in range(100):
    try:
     with socket.create_connection(('127.0.0.1',port),timeout=.1):break
    except OSError:time.sleep(.03)
  def request(port,value=sid,automatic=True,path='/fast'):
   headers={'Cookie':cookie+'='+value}
   if automatic:headers['X-MKA-Automatic']='1'
   started=time.monotonic()
   try:r=urllib.request.urlopen(urllib.request.Request('http://127.0.0.1:'+str(port)+path,headers=headers),timeout=4)
   except urllib.error.HTTPError as e:r=e
   with r:return r.code,time.monotonic()-started,r.read()
  # Disconnect the browser while PHP intentionally continues its read-only work.
  conn=http.client.HTTPConnection('127.0.0.1',ports[0],timeout=3);conn.request('GET','/slow',headers={'Cookie':cookie+'='+sid,'X-MKA-Automatic':'1'});conn.close()
  for j in range(100):
   if (p/'ready').exists():break
   time.sleep(.02)
  assert (p/'ready').exists(),'Slow backend did not start'
  legacy_code,legacy_elapsed,_=request(ports[1],automatic=False,path='/legacy')
  assert legacy_code==429 and legacy_elapsed<.6, 'Previous frontend without automatic header bypassed admission gate'
  code,elapsed,body=request(ports[1]);assert code==429 and elapsed<.6,(code,elapsed,body)
  code,elapsed,body=request(ports[1],other);assert code==200,'Another administrative session was blocked'
  code,elapsed,body=request(ports[1],automatic=False);assert code==200,'Manual navigation was blocked by automatic admission'
  time.sleep(1.9)
  code,elapsed,body=request(ports[1]);assert code==200,'Gate not released after actual PHP completion'
  req=urllib.request.Request('http://127.0.0.1:'+str(ports[1])+'/fast',headers={'X-MKA-Automatic':'1'})
  try:urllib.request.urlopen(req,timeout=3);raise AssertionError('Anonymous automatic request authenticated')
  except urllib.error.HTTPError as e:assert e.code==401
  print('PASS backend gate: disconnected client, duplicate 429 before session lock, separate session/manual isolation, completion and native auth')
 finally:
  for server in servers:server.terminate();server.wait(timeout=5)
  log.close()
