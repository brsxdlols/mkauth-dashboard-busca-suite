#!/usr/bin/env python3
"""Upgrade an existing reconciler without running it or changing its cron."""
import pathlib, re, shutil, subprocess, sys, os, tempfile
from reconcile_session_identity import patch_session_identity
from reconcile_performance import patch_reconcile_performance
from reconcile_journal import patch_reconcile_journal
from reconcile_scope import patch_reconcile_scope
scripts=pathlib.Path(sys.argv[1]); backup=pathlib.Path(sys.argv[2])
target=scripts/'mkauth_radius_ppp_reconcile.php'
if not target.is_file():
    print('[reconcile] Rotina ausente; instalacao necessaria.'); sys.exit(1)
old=target.read_bytes(); text=old.decode('utf-8')
source=(pathlib.Path(__file__).parent/'install-radius-reconcile.sh').read_text()
guard=re.search(r"<<'GUARD_PHP'\n(.*?)\nGUARD_PHP",source,re.S).group(1)+'\n'
if 'offline_guard(' not in text:
    anchor='    foreach ($active as $ppp) {'
    if text.count(anchor)!=1 or text.count('$onlyLogin = null;')!=1:
        print('[reconcile] Versao desconhecida preservada; atualizacao manual necessaria.');sys.exit(1)
    text=text.replace('$onlyLogin = null;', "require_once __DIR__.'/mkauth_radius_offline_guard.php';\n$onlyLogin = null;",1)
    text=text.replace(anchor,'    offline_guard($db,$router,$active,$apply,$onlyLogin,$stats);\n'+anchor)
if 'flock(' not in text:
    text=text.replace('$onlyLogin = null;', "$runLock=fopen('/var/lib/mkauth_radius_ppp_reconcile/run.lock','c');\nif(!$runLock || !flock($runLock,LOCK_EX|LOCK_NB))exit(0);\n$onlyLogin = null;",1)
try:
    text=patch_session_identity(text)
    text=patch_reconcile_performance(text,source)
    text=patch_reconcile_journal(text)
    text=patch_reconcile_scope(text,source)
except ValueError as error:
    print('[reconcile] Formato desconhecido preservado: '+str(error));sys.exit(1)
helper=scripts/'mkauth_radius_offline_guard.php'
if target.read_bytes()==text.encode() and helper.is_file() and helper.read_bytes()==guard.encode():
    print('[reconcile] Confirmacao offline ja atualizada.');sys.exit(0)
backup.mkdir(parents=True,exist_ok=True); backup.chmod(0o700)
for f in (target,helper):
    if f.exists():shutil.copy2(f,backup/f.name)
for name,data in (('reconciler.checked.php',text),('guard.checked.php',guard)):
    stage=backup/name;stage.write_text(data);subprocess.run(['php','-l',str(stage)],check=True)
if target.read_bytes()!=old:raise RuntimeError('Reconciler changed during upgrade')
def atomic_replace(path,data,previous_stat=None):
    fd,name=tempfile.mkstemp(prefix='.reconcile-',dir=str(path.parent))
    try:
        with os.fdopen(fd,'wb') as output: output.write(data)
        os.chmod(name,(previous_stat.st_mode & 0o7777) if previous_stat else 0o600)
        if previous_stat is not None: os.chown(name,previous_stat.st_uid,previous_stat.st_gid)
        os.replace(name,str(path))
    finally:
        if os.path.exists(name): os.unlink(name)
old_helper=helper.read_bytes() if helper.exists() else None
helper_stat=helper.stat() if helper.exists() else None
target_stat=target.stat()
helper_written=False;target_written=False
try:
    atomic_replace(helper,guard.encode(),helper_stat);helper_written=True
    if target.read_bytes()!=old: raise RuntimeError('Reconciler changed before replacement')
    atomic_replace(target,text.encode(),target_stat);target_written=True
except Exception:
    if target_written: atomic_replace(target,old,target_stat)
    if helper_written:
        if old_helper is None: helper.unlink()
        else: atomic_replace(helper,old_helper,helper_stat)
    raise
print('[reconcile] Confirmacao offline atualizada; cron existente preservado; nenhuma sessao alterada na instalacao.')
