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

def configured_policy(root):
    path = root/'etc/mkauth-suite-storage.json'
    if not path.exists(): return POLICY
    if path.is_symlink() or path.stat().st_mode & 0o022:
        raise PolicyPreserved('Configuracao de logs insegura; politica anterior preservada')
    config = json.loads(path.read_text())
    size, rotations = int(config.get('php_log_limit_mib', 20)), int(config.get('php_log_rotations', 7))
    if not 1 <= size <= 1024 or not 1 <= rotations <= 90:
        raise PolicyPreserved('Limites de logs invalidos; politica anterior preservada')
    return POLICY.replace(b'maxsize 20M', ('maxsize %dM'%size).encode()).replace(b'rotate 7', ('rotate %d'%rotations).encode())


def recognized(content):
    # No scripts, includes or other log paths can be changed by this migration.
    content=re.sub(r'(?m)#.*$', '', content).strip()
    match=re.fullmatch(r'/opt/mk-auth/log/\*\.log\s*\{([^{}]*)\}',content)
    if not match:
        return False
    return all(not line.strip() or re.fullmatch(r'(daily|weekly|monthly|missingok|notifempty|compress|nocompress|delaycompress|copytruncate|dateext|nodateext|rotate\s+\d+|(?:maxsize|size|minsize)\s+\d+[kKMGT]?)',line.strip()) for line in match[1].splitlines())

class PolicyPreserved(RuntimeError):
    """Expected incompatibility: preserve the existing optional policy."""


def validate_global(root, backup, phase, validator=None):
    if validator is not None:
        code,output=validator(phase)
    elif root==Path('/'):
        if not Path('/usr/sbin/logrotate').is_file():
            raise PolicyPreserved('logrotate ausente; politica de logs PHP preservada')
        try:result=subprocess.run(['/usr/sbin/logrotate','-d','/etc/logrotate.conf'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,universal_newlines=True,timeout=30)
        except subprocess.TimeoutExpired:raise PolicyPreserved('Validacao do logrotate excedeu 30 segundos; politica preservada')
        code,output=result.returncode,result.stdout
    else:return
    path=backup/(phase+'.log');path.write_text(output);os.chmod(str(path),0o600)
    if code:raise PolicyPreserved('Validacao global do logrotate falhou; politicas anteriores preservadas. Consulte '+str(path))


def install(root, backup, validator=None):
    backup.mkdir(parents=True,exist_ok=False,mode=0o700)
    policy=configured_policy(root)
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
                    raise PolicyPreserved('Politica de logs personalizada preservada: '+str(path))
                candidates.append(path)
    if destination.exists() and destination not in candidates:
        raise PolicyPreserved('Politica nativa desconhecida; preservada')
    helper=root/'usr/local/sbin/mkauth-php-logrotate'
    cron=root/'etc/cron.d/mkauth-php-logrotate'
    targets=list(dict.fromkeys(candidates+[destination,helper,cron]))
    originals={}
    validate_global(root,backup,'preflight',validator)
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
        for path,data,mode in [(destination,policy,0o644),(helper,CHECK,0o755),(cron,b'7,17,27,37,47,57 * * * * root /usr/local/sbin/mkauth-php-logrotate\n',0o644)]:
            path.parent.mkdir(parents=True,exist_ok=True)
            stage=path.with_name(path.name+'.suite-stage')
            fd=os.open(str(stage),os.O_WRONLY|os.O_CREAT|os.O_EXCL,mode)
            with os.fdopen(fd,'wb') as stream:stream.write(data)
            os.chmod(str(stage),mode)
            os.replace(str(stage),str(path))
        validate_global(root,backup,'validation',validator)
    except Exception:
        for path,saved in originals.items():
            if saved:shutil.copy2(str(saved),str(path))
            elif path.exists():path.unlink()
        raise
    print('PHP logs: politica configurada, verificacao a cada 10 minutos; backup '+str(backup))

if __name__=='__main__':
    parser=argparse.ArgumentParser()
    parser.add_argument('backup')
    parser.add_argument('--root',default='/')
    args=parser.parse_args()
    try:install(Path(args.root),Path(args.backup))
    except PolicyPreserved as error:
        print('[aviso] Rotacao PHP nao alterada: '+str(error))
        (Path(args.backup)/'preserved.json').write_text(json.dumps({'status':'preserved','reason':str(error)}))
