#!/usr/bin/env python3
"""Require one-use password authorization before native installation deletion."""
import os,pathlib,shutil,subprocess,sys
MARKER=b'/* MKA-INSTALLATION-DELETE-GUARD-v1 */'
def install(admin,backup):
 admin=pathlib.Path(admin);backup=pathlib.Path(backup);backup.mkdir(parents=True,exist_ok=True);os.chmod(backup,0o700)
 guard=admin/'addons/shared/installation_delete_guard.php'
 if not guard.is_file():raise RuntimeError('Protecao de exclusao ausente.')
 targets=[p for p in (admin/'executar_instalacao.hhvm',admin/'executar_instalacao.php') if p.is_file()]
 if not targets:raise RuntimeError('Executor nativo de instalacoes nao encontrado.')
 staged=[]
 try:
  for p in targets:
   if p.is_symlink():raise RuntimeError('Executor simbolico; preservado.')
   raw=p.read_bytes()
   if MARKER in raw:continue
   if not raw.startswith(b'<?php'):raise RuntimeError('Executor incompativel; preservado.')
   new=b'<?php\n'+MARKER+b"\nrequire_once __DIR__.'/addons/shared/installation_delete_guard.php';\n"+raw[5:]
   temp=p.with_name(p.name+'.delete-guard-next')
   if temp.exists():raise RuntimeError('Arquivo temporario inesperado.')
   temp.write_bytes(new);staged.append((p,temp));subprocess.run(['php','-l',str(temp)],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  for p,temp in staged:
   shutil.copy2(str(p),str(backup/p.name));a=p.stat();os.chmod(str(temp),a.st_mode&0o777)
   if hasattr(os,'chown'):os.chown(str(temp),a.st_uid,a.st_gid)
   os.replace(str(temp),str(p))
 finally:
  for p,temp in staged:
   if temp.exists():temp.unlink()
 print('[OK] Exclusao de pre-cadastro protegida por senha do operador.')
if __name__=='__main__':install(sys.argv[1],sys.argv[2])
