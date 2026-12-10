#!/usr/bin/env python3
"""Restore exact vendor bytes; install an endpoint-scoped external delete guard."""
import os,pathlib,re,shutil,subprocess,sys,tempfile,urllib.request,urllib.error
MARKER=b'/* MKA-INSTALLATION-DELETE-GUARD-v1 */'
V1=b"<?php\n"+MARKER+b"\nrequire_once __DIR__.'/addons/shared/installation_delete_guard.php';\n"
FIX=b"<?php\n"+MARKER+b"\n/* BF-INSTALLATION-FIX-v1 */\nif (in_array('del.instalar', array($_GET['acao'] ?? null, $_POST['acao'] ?? null, $_REQUEST['acao'] ?? null), true)) {\n    require_once __DIR__.'/addons/shared/installation_delete_guard.php';\n}\n"
START=b'# BEGIN MKA-INSTALLATION-DELETE-EXTERNAL';END=b'# END MKA-INSTALLATION-DELETE-EXTERNAL'
def recover(raw):
 for prefix in (FIX,V1):
  if raw.startswith(prefix):
   native=b'<?php'+raw[len(prefix):]
   if not native.startswith(b'<?php eval(base64_decode('):raise RuntimeError('Conteudo nativo inesperado; arquivo preservado.')
   return native
 if MARKER in raw or b'BF-INSTALLATION-FIX-v1' in raw:raise RuntimeError('Prefixo desconhecido; arquivo preservado para auditoria.')
 return raw

def replace(path,data,backup):
 before=path.read_bytes() if path.exists() else None
 if before==data:return
 backup.mkdir(parents=True,exist_ok=True);os.chmod(backup,0o700)
 if before is not None:shutil.copy2(str(path),str(backup/path.name))
 fd,name=tempfile.mkstemp(prefix='.'+path.name+'.suite-',dir=str(path.parent))
 try:
  with os.fdopen(fd,'wb') as f:f.write(data)
  if before is not None:
   st=path.stat();os.chmod(name,st.st_mode&0o777)
   if hasattr(os,'chown'):os.chown(name,st.st_uid,st.st_gid)
  else:os.chmod(name,0o644)
  os.replace(name,str(path))
 finally:
  if os.path.exists(name):os.unlink(name)

def external_config(raw,helper):
 clean=re.sub(re.escape(START)+b'.*?'+re.escape(END)+b'\r?\n?',b'',raw,flags=re.S)
 # A custom prepend may match any filename expression: never override it silently.
 sections=re.findall(rb'<Files(?:Match)?[^>]*>.*?</Files(?:Match)?>',clean,re.I|re.S)
 outside=clean
 for section in sections:
  outside=outside.replace(section,b'')
  if (b'auto_prepend_file' in section or b'PHP_VALUE' in section) and not any(name in section for name in (b'ramal_det',b'pgcorte',b'executar_login|logout',b'hotsite_layout')):
   raise RuntimeError('Prepend personalizado; protecao externa nao aplicada.')
 if re.search(rb'(?mi)^\s*(?:(?:php_value|php_admin_value)\s+auto_prepend_file\b|SetEnv\s+PHP_VALUE\b)',outside):raise RuntimeError('Prepend global personalizado; preservado.')
 block=START+b'\n<FilesMatch "^executar_instalacao\\.(?:hhvm|php)$">\n'
 block+=('SetEnv PHP_VALUE \"auto_prepend_file='+str(helper)+'\"\n').encode()
 for module in ('php5_module','php7_module','php8_module','php_module'):
  block+=('<IfModule '+module+'>\nphp_value auto_prepend_file "'+str(helper)+'"\n</IfModule>\n').encode()
 return clean.rstrip(b'\r\n')+b'\n'+block+b'</FilesMatch>\n'+END+b'\n'

def check_existing_prepend(admin,helper):
 directory=pathlib.Path(tempfile.mkdtemp(prefix='.suite-prepend-check-',dir=str(admin)))
 try:
  os.chmod(directory,0o755);fixture=directory/'executar_instalacao.hhvm'
  fixture.write_bytes(b'<?php echo "mka-prepend-check:".base64_encode(ini_get("auto_prepend_file"));');os.chmod(fixture,0o644)
  with urllib.request.urlopen('http://127.0.0.1/admin/'+directory.name+'/executar_instalacao.hhvm',timeout=10) as response:body=response.read(4096)
  import base64
  if not body.startswith(b'mka-prepend-check:'):raise RuntimeError('Prepend existente nao pode ser auditado; configuracao preservada.')
  current=base64.b64decode(body[len(b'mka-prepend-check:'):],validate=True).decode()
  if current not in ('','none',str(helper)):raise RuntimeError('Prepend herdado personalizado; configuracao preservada.')
 finally:
  (directory/'executar_instalacao.hhvm').unlink();directory.rmdir()

def probe(admin):
 # Harmless fixture: verify the HTTP handler and scope without invoking a vendor action.
 directory=pathlib.Path(tempfile.mkdtemp(prefix='.suite-installation-probe-',dir=str(admin)))
 try:
  os.chmod(directory,0o755);fixture=directory/'executar_instalacao.hhvm'
  fixture.write_bytes(b'<?php echo "suite-native-byte-probe";');os.chmod(fixture,0o644)
  url='http://127.0.0.1/admin/'+directory.name+'/executar_instalacao.hhvm'
  for method,action in (('GET','ins.instalar'),('POST','alt.instalar'),('GET','del.instalar'),('POST','del.instalar')):
   req=urllib.request.Request(url+'?acao='+action,data=b'' if method=='POST' else None,method=method)
   try:response=urllib.request.urlopen(req,timeout=10)
   except urllib.error.HTTPError as error:response=error
   with response:
    body=response.read(4096)
    if action=='del.instalar':
     if response.code!=403 or 'Confirme a exclus'.encode() not in body:raise RuntimeError('Protecao externa nao foi executada pelo handler HTTP.')
    elif response.code!=200 or body!=b'suite-native-byte-probe':raise RuntimeError('Handler HTTP alterou uma operacao fora da exclusao.')
 finally:
  (directory/'executar_instalacao.hhvm').unlink();directory.rmdir()

def install(admin,backup,verify_http=None):
 admin=pathlib.Path(admin);backup=pathlib.Path(backup)
 targets=[p for p in (admin/'executar_instalacao.hhvm',admin/'executar_instalacao.php') if p.is_file()]
 if not targets:raise RuntimeError('Executor nativo nao encontrado.')
 for p in targets:
  if p.is_symlink():raise RuntimeError('Executor simbolico; preservado.')
  before=p.read_bytes();after=recover(before)
  if before!=after:
   fd,tmp=tempfile.mkstemp(dir=str(p.parent),suffix='.php')
   try:
    with os.fdopen(fd,'wb') as f:f.write(after)
    subprocess.run(['php','-l',tmp],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
   finally:os.unlink(tmp)
   replace(p,after,backup)
 print('[OK] Executor nativo preservado; prefixos antigos nao serao reaplicados.')
 helper=admin/'addons/shared/installation_delete_guard.php'
 if not helper.is_file():raise RuntimeError('Helper de exclusao ausente.')
 ht=admin/'.htaccess'
 if ht.is_symlink():raise RuntimeError('Configuracao Apache simbolica; preservada.')
 before=ht.read_bytes() if ht.exists() else None
 if verify_http is None:verify_http=str(admin)=='/opt/mk-auth/admin'
 if verify_http:check_existing_prepend(admin,helper)
 replace(ht,external_config(before or b'',helper),backup)
 if verify_http:
  try:probe(admin)
  except Exception:
   if before is None:ht.unlink()
   else:replace(ht,before,backup/'http-rollback')
   raise
 print('[OK] Protecao externa configurada exclusivamente no executor; codigo nativo intacto.')
if __name__=='__main__':install(sys.argv[1],sys.argv[2])
