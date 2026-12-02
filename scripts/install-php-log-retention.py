#!/usr/bin/env python3
"""Bound the native application PHP log group; preserve unrelated rotation policies."""
import argparse
import json
import os
from pathlib import Path
import re
import shutil
import subprocess

POLICY = b'''/opt/mk-auth/log/*.log {
    daily
    maxsize 20M
    rotate 7
    missingok
    notifempty
    compress
    copytruncate
}
'''
CHECK = b'''#!/bin/sh
set -eu
# Global validation catches duplicate definitions; never force rotations.
/usr/sbin/logrotate -d /etc/logrotate.conf >/dev/null 2>&1 || exit 1
exec /usr/sbin/logrotate /etc/logrotate.d/mk-auth
'''

def recognized(content):
    # No scripts, includes or other log paths can be changed by this migration.
    content=re.sub(r'(?m)#.*$', '', content).strip()
    match=re.fullmatch(r'/opt/mk-auth/log/\*\.log\s*\{([^{}]*)\}',content)
    if not match:
        return False
    return all(not line.strip() or re.fullmatch(r'(daily|weekly|monthly|missingok|notifempty|compress|nocompress|delaycompress|copytruncate|dateext|nodateext|rotate\s+\d+|(?:maxsize|size|minsize)\s+\d+[kKMGT]?)',line.strip()) for line in match[1].splitlines())

def install(root, backup):
    directory=root/'etc/logrotate.d'
    destination=directory/'mk-auth'
    candidates=[]
    for path in directory.iterdir():
        if path.is_symlink():
            continue
        if path.is_file():
            content=path.read_text()
            if '/opt/mk-auth/log/*.log' in content:
                if not recognized(content):
                    raise RuntimeError('Politica de logs personalizada preservada: '+str(path))
                candidates.append(path)
    if destination.exists() and destination not in candidates:
        raise RuntimeError('Politica nativa desconhecida; preservada')
    helper=root/'usr/local/sbin/mkauth-php-logrotate'
    cron=root/'etc/cron.d/mkauth-php-logrotate'
    targets=list(dict.fromkeys(candidates+[destination,helper,cron]))
    originals={}
    backup.mkdir(parents=True,exist_ok=False,mode=0o700)
    for index,path in enumerate(targets):
        if path.is_symlink():
            raise RuntimeError('Destino simbolico recusado')
        for parent in path.parents:
            if parent==root:break
            if parent.is_symlink():raise RuntimeError('Diretorio simbolico recusado')
        if path.exists():
            saved=backup/(str(index)+'.before')
            shutil.copy2(str(path),str(saved))
            originals[path]=saved
        else:originals[path]=None
    (backup/'manifest.json').write_text(json.dumps([{'path':str(p),'before':str(old) if old else None} for p,old in originals.items()]))
    try:
        # Copies live outside logrotate.d, where they cannot define duplicate rules.
        for path in candidates:
            if path!=destination:path.unlink()
        for path,data,mode in [(destination,POLICY,0o644),(helper,CHECK,0o755),(cron,b'17 * * * * root /usr/local/sbin/mkauth-php-logrotate\n',0o644)]:
            path.parent.mkdir(parents=True,exist_ok=True)
            stage=path.with_name(path.name+'.suite-stage')
            fd=os.open(str(stage),os.O_WRONLY|os.O_CREAT|os.O_EXCL,mode)
            with os.fdopen(fd,'wb') as stream:stream.write(data)
            os.chmod(str(stage),mode)
            os.replace(str(stage),str(path))
        if root==Path('/'):
            result=subprocess.run(['/usr/sbin/logrotate','-d','/etc/logrotate.conf'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,universal_newlines=True,timeout=30)
            (backup/'validation.log').write_text(result.stdout)
            if result.returncode:raise RuntimeError('Validacao global de logrotate falhou; configuracao restaurada')
    except Exception:
        for path,saved in originals.items():
            if saved:shutil.copy2(str(saved),str(path))
            elif path.exists():path.unlink()
        raise
    print('PHP logs: maxsize 20M, 7 rotacoes comprimidas, verificacao horaria; backup '+str(backup))

if __name__=='__main__':
    parser=argparse.ArgumentParser()
    parser.add_argument('backup')
    parser.add_argument('--root',default='/')
    args=parser.parse_args()
    install(Path(args.root),Path(args.backup))
