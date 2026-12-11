#!/usr/bin/env python3
"""Install manual shared diagnostics; no timer, service, recovery action or privilege grant."""
import argparse,hashlib,importlib.util,json,os,pathlib,shutil,subprocess,sys
HERE=pathlib.Path(__file__).resolve().parent
spec=importlib.util.spec_from_file_location('preflight_file_operations',HERE/'install-cleanup.py')
files=importlib.util.module_from_spec(spec);spec.loader.exec_module(files)
FILES=('usr/local/lib/mkauth-suite/suite-preflight-audit.py','usr/local/sbin/mk-auth-audit','usr/local/sbin/mkauth-guardian-audit')
files.FILES=FILES
MARKER=b'# MKA-SUITE-PREFLIGHT-v1'

def digest(data):return hashlib.sha256(data).hexdigest()

def restore(root,backup):
    records=json.loads((backup/'manifest.json').read_text())
    for item in records:
        if item['path'] not in FILES:raise RuntimeError('Unexpected diagnostic rollback target')
        path=files.target(root,item['path'])
        if item['exists'] and digest((backup/item['path']).read_bytes())!=item['original_sha256']:raise RuntimeError('Diagnostic backup changed; rollback refused')
        if path.exists() and digest(path.read_bytes())!=item['installed_sha256']:raise RuntimeError('Diagnostic modified after install; preserved for review')
    files.restore(root,backup)

def install(root,backup):
    worker=(HERE/'suite-preflight-audit.py').read_bytes();compile(worker,'suite-preflight-audit.py','exec')
    wrapper=b"""#!/bin/sh
# MKA-SUITE-PREFLIGHT-v1
set -eu
export PYTHONDONTWRITEBYTECODE=1
if [ -x /usr/bin/timeout ]; then
 exec /usr/bin/timeout --signal=TERM 12 /usr/bin/python3 -B /usr/local/lib/mkauth-suite/suite-preflight-audit.py "$@"
fi
exec /usr/bin/python3 -B /usr/local/lib/mkauth-suite/suite-preflight-audit.py "$@"
"""
    data=dict(zip(FILES,(worker,wrapper,wrapper)))
    if backup.exists():raise RuntimeError('Use a fresh diagnostic installation backup directory')
    records=[]
    for name in FILES:
        path=files.target(root,name);record={'path':name,'exists':path.exists(),'installed_sha256':digest(data[name])}
        if path.exists():
            old=path.read_bytes()
            if (name.endswith('.py') and b'Bounded, read-only, manual audit.' not in old) or (not name.endswith('.py') and MARKER not in old):raise RuntimeError('Custom diagnostic preserved: '+name)
            info=path.stat();record.update(mode=info.st_mode&0o7777,uid=info.st_uid,gid=info.st_gid,original_sha256=digest(old))
        records.append(record)
    backup.mkdir(parents=True,mode=0o700);backup.chmod(0o700)
    for item in records:
        if item['exists']:
            saved=backup/item['path'];saved.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(str(root/item['path']),str(saved))
    manifest=backup/'manifest.json';manifest.write_text(json.dumps(records,indent=2));manifest.chmod(0o600)
    applied=[]
    try:
        for item in records:
            path=files.target(root,item['path']);desired=data[item['path']]
            if path.exists() and path.read_bytes()==desired:continue
            files.put(path,desired,item.get('mode',0o700));applied.append(item)
            if item['exists']:os.chown(str(path),item['uid'],item['gid'])
        for name in FILES[1:]:subprocess.run(['sh','-n',str(files.target(root,name))],check=True)
    except Exception:
        # Internal failure restores the protected snapshot before returning failure.
        files.restore(root,backup)
        raise
    print('[auditoria] Manual: mk-auth-audit --json ou mkauth-guardian-audit --json. Sem agendamento, reinicio ou novas permissoes administrativas.')

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__);parser.add_argument('admin');parser.add_argument('backup',type=pathlib.Path);parser.add_argument('--root',type=pathlib.Path,default=pathlib.Path('/'));parser.add_argument('--restore',action='store_true');args=parser.parse_args()
    if args.admin!='/opt/mk-auth/admin':print('[auditoria] Destino alternativo preservado.');sys.exit(0)
    if os.geteuid()!=0:raise SystemExit('Execute como root')
    (restore if args.restore else install)(args.root.resolve(),args.backup.resolve())
