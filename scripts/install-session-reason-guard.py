#!/usr/bin/env python3
"""Route native session termination through the reason/audit controller."""
import pathlib,subprocess,shutil,os,sys
MARKER=b'/* MKA-SESSION-REASON-GUARD-v1 */'
def install(admin,backup):
 admin=pathlib.Path(admin);backup=pathlib.Path(backup);backup.mkdir(parents=True,exist_ok=True);backup.chmod(0o700)
 if not(admin/'addons/shared/web_session_native_guard.php').is_file():raise RuntimeError('Protecao de motivo ausente.')
 staged=[]
 try:
  for target in [admin/'executar_sessao.hhvm',admin/'executar_sessao.php']:
   if not target.exists():continue
   if target.is_symlink():raise RuntimeError('Executor simbolico; preservado.')
   raw=target.read_bytes()
   if MARKER in raw:continue
   if not raw.startswith(b'<?php'):raise RuntimeError('Executor de sessoes incompativel; preservado.')
   temp=target.with_name(target.name+'.reason-next')
   if temp.exists():raise RuntimeError('Arquivo temporario inesperado.')
   temp.write_bytes(b'<?php\n'+MARKER+b"\nrequire_once __DIR__.'/addons/shared/web_session_native_guard.php';\n"+raw[5:]);staged.append((target,temp))
   subprocess.run(['php','-l',str(temp)],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  for target,temp in staged:
   shutil.copy2(str(target),str(backup/target.name));a=target.stat();os.chmod(str(temp),a.st_mode&0o777)
   if hasattr(os,'chown'):os.chown(str(temp),a.st_uid,a.st_gid)
   os.replace(str(temp),str(target))
 finally:
  for target,temp in staged:
   if temp.exists():temp.unlink()
 print('[sessoes] Motivo e registro nativo obrigatorios para encerramento administrativo.')
if __name__=='__main__':install(sys.argv[1],sys.argv[2])
