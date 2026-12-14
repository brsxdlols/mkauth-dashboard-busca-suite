#!/usr/bin/env python3
"""Upgrade an existing reconciler without running it or changing its cron."""
import pathlib, re, shutil, subprocess, sys, os, tempfile, fcntl, time, stat
from reconcile_session_identity import patch_session_identity
from reconcile_performance import patch_reconcile_performance
from reconcile_journal import patch_reconcile_journal
from reconcile_scope import patch_reconcile_scope
scripts=pathlib.Path(sys.argv[1]); backup=pathlib.Path(sys.argv[2])
# Existing producers cooperate on this lock. Bound installer waiting to 30 seconds.
producer_lock = None
if scripts.resolve() == pathlib.Path('/opt/mk-auth/scripts'):
    lock_path = pathlib.Path('/var/lib/mkauth_radius_ppp_reconcile/run.lock')
    if any(p.is_symlink() for p in [lock_path]+list(lock_path.parents)):raise RuntimeError('Symbolic producer lock refused')
    lock_path.parent.mkdir(parents=True,exist_ok=True,mode=0o755)
    fd = os.open(str(lock_path),os.O_RDWR|os.O_CREAT|os.O_NOFOLLOW,0o600)
    if not stat.S_ISREG(os.fstat(fd).st_mode):
        os.close(fd);raise RuntimeError('Nonregular producer lock refused')
    producer_lock = os.fdopen(fd,'r+')
    deadline = time.monotonic()+30
    while True:
        try:
            fcntl.flock(producer_lock,fcntl.LOCK_EX|fcntl.LOCK_NB);break
        except BlockingIOError:
            if time.monotonic()>=deadline:raise RuntimeError('Producer busy; no reconciliation artifact changed')
            time.sleep(0.1)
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
sync=scripts/'mkauth_radius_journal_sync.py'
sync_bytes=(pathlib.Path(__file__).parent/'mkauth_radius_journal_sync.py').read_bytes()
compile(sync_bytes,'mkauth_radius_journal_sync.py','exec')
if sync.is_symlink():raise RuntimeError('Symbolic journal sync helper preserved; manual review required')
if target.read_bytes()==text.encode() and helper.is_file() and helper.read_bytes()==guard.encode() and sync.is_file() and sync.read_bytes()==sync_bytes and sync.stat().st_mode & 0o777 == 0o700:
    print('[reconcile] Confirmacao offline ja atualizada.');sys.exit(0)
backup.mkdir(parents=True,exist_ok=True); backup.chmod(0o700)
for f in (target,helper,sync):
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
old_sync=sync.read_bytes() if sync.exists() else None
sync_stat=sync.stat() if sync.exists() else None
old_helper=helper.read_bytes() if helper.exists() else None
helper_stat=helper.stat() if helper.exists() else None
target_stat=target.stat()
helper_written=False;target_written=False;sync_written=False
try:
    atomic_replace(sync,sync_bytes,sync_stat);sync_written=True;os.chmod(str(sync),0o700)
    atomic_replace(helper,guard.encode(),helper_stat);helper_written=True
    if target.read_bytes()!=old: raise RuntimeError('Reconciler changed before replacement')
    atomic_replace(target,text.encode(),target_stat);target_written=True
except Exception:
    if target_written: atomic_replace(target,old,target_stat)
    if helper_written:
        if old_helper is None: helper.unlink()
        else: atomic_replace(helper,old_helper,helper_stat)
    if sync_written:
        if old_sync is None:sync.unlink()
        else:atomic_replace(sync,old_sync,sync_stat)
    raise
print('[reconcile] Confirmacao offline atualizada; cron existente preservado; nenhuma sessao alterada na instalacao.')
