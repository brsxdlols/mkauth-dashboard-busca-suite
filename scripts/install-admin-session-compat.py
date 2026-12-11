#!/usr/bin/env python3
"""Unify known legacy suite session headers without replacing package-specific code."""
import os,pathlib,re,shutil,subprocess,sys,tempfile
PATHS=['addons/busca_inteligente-legado/config.php', 'addons/dashboard/boletos_excluidos.php', 'addons/dashboard-legado/boletos_excluidos.php', 'addons/dashboard-legado/config.php', 'addons/rel_bloqueados/index.php', 'addons/rel_caixa/anomalias_content.php', 'addons/rel_caixa/evolucao_content.php', 'addons/rel_caixa/graficos_content.php', 'addons/rel_caixa/index.php', 'addons/rel_caixa/ticket_content.php', 'addons/rel_plano/index.php']

def migrate(raw):
 text=raw.decode('latin-1')
 if "session_name('mka')" not in text:return raw
 text=text.replace("session_name('mka');",'')
 text=re.sub(r'if\s*\(!isset\(\$_SESSION\)\)\s*session_start\(\);','',text)
 # An unconditional start occurs only in the original boletos_excluidos header.
 header_end=text.find('?>')
 if header_end>=0:text=text[:header_end].replace('session_start();','')+text[header_end:]
 pattern=r"(?:include|require)(?:_once)?\s*(?:\(\s*)?['\"]addons\.class\.php['\"]\s*\)?\s*;"
 replacement="mka_admin_session_begin_native();\nrequire_once __DIR__.'/addons.class.php';\nmka_admin_session_end_native();"
 text,count=re.subn(pattern,lambda m:replacement,text,count=1)
 if count!=1:raise RuntimeError('Carregador nativo nao reconhecido; modulo preservado.')
 if not text.startswith('<?php'):raise RuntimeError('Cabecalho PHP nao reconhecido; preservado.')
 text=text[:5]+"\nrequire_once __DIR__.'/../shared/admin_session_bootstrap.php';\n"+text[5:]
 return text.encode('latin-1')

def install(admin,backup):
 admin=pathlib.Path(admin);backup=pathlib.Path(backup);staged=[];applied=[]
 try:
  for rel in PATHS:
   p=admin/rel
   if not p.is_file():continue
   if p.is_symlink():raise RuntimeError('Arquivo de sessao simbolico; preservado.')
   before=p.read_bytes();after=migrate(before)
   if before==after:continue
   fd,name=tempfile.mkstemp(prefix='.'+p.name+'.json-',suffix='.php',dir=str(p.parent));temp=pathlib.Path(name)
   with os.fdopen(fd,'wb') as f:f.write(after)
   staged.append((p,temp,before));subprocess.run(['php','-l',str(temp)],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  for p,temp,before in staged:
   if p.read_bytes()!=before:raise RuntimeError('Arquivo alterado durante migracao de sessao; operacao interrompida.')
   saved=backup/p.relative_to(admin);saved.parent.mkdir(parents=True,exist_ok=True);os.chmod(backup,0o700);shutil.copy2(str(p),str(saved))
   st=p.stat();os.chmod(str(temp),st.st_mode&0o777)
   if hasattr(os,'chown'):os.chown(str(temp),st.st_uid,st.st_gid)
   os.replace(str(temp),str(p));applied.append((p,saved))
 except Exception:
  for p,saved in reversed(applied):shutil.copy2(str(saved),str(p))
  raise
 finally:
  for p,temp,before in staged:
   if temp.exists():temp.unlink()
 print('[OK] Compatibilidade de sessao: %d arquivos atualizados; codigo especifico de cada addon preservado.'%len(applied))
if __name__=='__main__':install(sys.argv[1],sys.argv[2])
