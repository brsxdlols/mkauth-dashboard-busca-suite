#!/usr/bin/env python3
"""Provision only Suite-owned private runtime directories; preserve /tmp ACLs."""
from pathlib import Path
import argparse
import hashlib
import json
import os
import pwd
import shutil


def prepare(admin=Path('/opt/mk-auth/admin'), temporary=Path('/tmp'), account=None):
    account = account or pwd.getpwnam('www-data')
    if temporary.is_symlink() or any(p.is_symlink() for p in temporary.parents):
        raise RuntimeError('Temporary directory symlink refused')
    records = []
    for runtime in (str(account.pw_uid), 'fpm-fcgi', 'apache2handler'):
        key = hashlib.sha256((str(admin) + '|' + runtime).encode()).hexdigest()[:16]
        for prefix in ('mka-suite-auto-', 'mka-suite-cache-'):
            path = temporary / (prefix + key)
            if path.is_symlink():
                raise RuntimeError('Suite runtime symlink refused')
            created = False
            try:
                path.mkdir(mode=0o700)
                created = True
            except FileExistsError:
                pass
            if created:
                os.chown(str(path), account.pw_uid, account.pw_gid)
            st = path.stat()
            if not path.is_dir() or st.st_uid != account.pw_uid or st.st_mode & 0o077:
                raise RuntimeError('Existing unsafe runtime preserved: ' + str(path))
            records.append({'path': str(path), 'created': created})
    return records


def install(backup):
    backup.mkdir(parents=True, exist_ok=True)
    backup.chmod(0o700)
    helper = Path('/opt/mk-auth/scripts/mkauth-suite-runtime.py')
    cron = Path('/etc/cron.d/mkauth-suite-runtime')
    for path in (helper, cron):
        if path.is_symlink() or any(p.is_symlink() for p in path.parents):
            raise RuntimeError('Runtime installer symlink refused')
    if cron.exists() and b'# MKA Suite private runtime directories' not in cron.read_bytes():
        raise RuntimeError('Custom runtime cron preserved')
    before = {}
    modes = {}
    for i, path in enumerate((helper, cron)):
        modes[path] = path.stat().st_mode & 0o777 if path.exists() else None
        before[path] = path.read_bytes() if path.exists() else None
        if before[path] is not None:
            saved = backup / ('before-' + str(i))
            saved.write_bytes(before[path])
            saved.chmod(0o600)
    try:
        helper.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(str(Path(__file__)), str(helper))
        helper.chmod(0o700)
        command = '/usr/bin/python3 ' + str(helper) + ' --ensure-only'
        cron.write_text('# MKA Suite private runtime directories\nSHELL=/bin/sh\nPATH=/usr/sbin:/usr/bin:/sbin:/bin\n'
                        '@reboot root ' + command + '\n'
                        '*/5 * * * * root ' + command + '\n', encoding='ascii')
        cron.chmod(0o644)
        records = prepare()
        (backup / 'runtime.json').write_text(json.dumps(records, indent=2))
        (backup / 'runtime.json').chmod(0o600)
    except Exception:
        for path, data in before.items():
            if data is None:
                if path.exists():
                    path.unlink()
            else:
                path.write_bytes(data)
                path.chmod(modes[path])
        raise
    commands = ['#!/bin/sh', 'set -eu']
    for i, path in enumerate((helper, cron)):
        if before[path] is None:
            commands.append('rm -f ' + str(path))
        else:
            import shlex
            commands.append('cp -p ' + shlex.quote(str(backup / ('before-' + str(i)))) + ' ' + str(path))
        if modes[path] is not None:
            commands.append('chmod '+oct(modes[path])[2:]+' '+str(path))
    rollback = backup / 'rollback.sh'
    rollback.write_text('\n'.join(commands) + '\n')
    rollback.chmod(0o700)
    print('[OK] Pastas privadas da Suite preparadas; ACL geral de /tmp preservada.')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('backup', nargs='?', type=Path)
    parser.add_argument('--ensure-only', action='store_true')
    args = parser.parse_args()
    if os.geteuid() != 0:
        raise SystemExit('Root required')
    if args.ensure_only:
        prepare()
    elif args.backup:
        install(args.backup)
    else:
        parser.error('Backup directory required')
