#!/usr/bin/env python3
from pathlib import Path
import tempfile,subprocess,json,time,os
php=os.environ.get('PHP_BIN','php')
helper=Path(__file__).resolve().parent.parent/'addons/shared/native_notification_performance.php'
def literal(s):return "'"+str(s).replace("\\","\\\\").replace("'","\\'")+"'"
with tempfile.TemporaryDirectory(prefix='mka-notification-lock-') as tmp:
 d=Path(tmp)
 (d/'sessao_admin.hhvm').write_text("<?php ini_set('session.use_strict_mode','0');session_save_path(__DIR__);session_id('isolated-notification-fixture');session_start();if(session_status()!==PHP_SESSION_ACTIVE){fwrite(STDERR,json_encode(error_get_last()));exit(3);}$_SESSION['MKA_Usuario']='fixture';$_SESSION['MKA_Horario']='sim';$_SESSION['MKA_Tempoil']='00:00';$_SESSION['MKA_Tempofl']='23:59';$_SESSION['MKA_LLogout']=123;")
 body="include('sessao_admin.hhvm');file_put_contents('ready','1');usleep(1000000);if($_SESSION['MKA_Horario']==='sim'&&$_SESSION['MKA_Tempoil']==='00:00'&&$_SESSION['MKA_Tempofl']==='23:59'&&$_SESSION['MKA_LLogout']===123)echo $_SESSION['MKA_Usuario'];"
 times=[]
 for patched in (False,True):
  ready=d/'ready'
  if ready.exists():ready.unlink()
  program="<?php require "+literal(helper)+";chdir(__DIR__);$body="+literal(body)+";eval("+('mka_notification_patch_body($body)' if patched else '$body')+");"
  (d/'run.php').write_text(program)
  probeReady=d/'probe-ready'
  if probeReady.exists():probeReady.unlink()
  probe="ini_set('session.use_strict_mode','0');session_save_path("+literal(d)+");session_id('isolated-notification-fixture');file_put_contents("+literal(probeReady)+",'1');$deadline=microtime(true)+15;while(!file_exists("+literal(ready)+")){if(microtime(true)>$deadline)exit(3);usleep(10000);}$t=microtime(true);session_start();if(session_status()!==PHP_SESSION_ACTIVE)exit(4);echo microtime(true)-$t;session_write_close();"
  waiter=subprocess.Popen([php,'-r',probe],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  deadline=time.monotonic()+15
  while not probeReady.exists():
   if waiter.poll() is not None:raise RuntimeError(waiter.communicate()[1].decode())
   if time.monotonic()>deadline:raise RuntimeError('Probe readiness timed out')
   time.sleep(.01)
  child=subprocess.Popen([php,str(d/'run.php')],stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  output,probeError=waiter.communicate(timeout=20)
  assert waiter.returncode==0,probeError
  elapsed=float(output);out,err=child.communicate(timeout=10)
  assert child.returncode==0 and out==b'fixture' and not err,err
  times.append(elapsed)
 assert times[0]>.65 and times[1]<.4,times
 bad=["include('sessao_admin.hhvm');$alias=&$_SESSION['MKA_Usuario'];","include('sessao_admin.hhvm');echo $_SESSION['unknown'];","include('sessao_admin.hhvm');$_SESSION['MKA_Horario']='changed';","include('sessao_admin.hhvm');$_SESSION['MKA_Usuario']='changed';","include('sessao_admin.hhvm');session_start();","include('sessao_admin.hhvm');unset($_SESSION);","include('sessao_admin.hhvm');$_SESSION['unknown']=1;"]
 for body in bad:
  code="require "+literal(helper)+";try{mka_notification_patch_body("+literal(body)+");exit(2);}catch(RuntimeException $e){exit(0);}"
  assert subprocess.run([php,'-r',code]).returncode==0
 print('PASS native auth ordering, retained read access, session mutation refusal; lock wait %.3fs -> %.3fs'%tuple(times))
