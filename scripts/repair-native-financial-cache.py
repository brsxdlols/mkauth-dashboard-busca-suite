#!/usr/bin/env python3
"""Repair only native disposable option-cache and boleto QR ownership."""
import argparse
import json
import os
from pathlib import Path
import pwd
import stat

RELATIVE = ('cache/xp', 'boleto/qrcode')


def apply(root, backup, account=None):
    root, backup = Path(root), Path(backup)
    if root.is_symlink() or any(p.is_symlink() for p in root.parents) or not root.is_dir():
        raise RuntimeError('Raiz MK-Auth invalida; nenhuma permissao alterada.')
    account = account or pwd.getpwnam('www-data')
    changes, missing = [], []
    for relative in RELATIVE:
        target = root / relative
        if target.is_symlink() or any(p.is_symlink() for p in target.parents):
            raise RuntimeError('Cache nativo simbolico preservado: '+relative)
        if not target.exists():
            missing.append(relative)
            continue
        if not target.is_dir():
            raise RuntimeError('Cache nativo nao e diretorio: '+relative)
        for directory, dirs, files in os.walk(str(target), followlinks=False):
            dirs[:] = [n for n in dirs if not (Path(directory)/n).is_symlink()]
            for path in [Path(directory)] + [Path(directory)/n for n in files]:
                info = path.lstat()
                if stat.S_ISLNK(info.st_mode):
                    continue
                if not (stat.S_ISDIR(info.st_mode) or stat.S_ISREG(info.st_mode)):
                    continue
                # Preserve any separately managed service account.
                if info.st_uid not in (0, account.pw_uid):
                    continue
                mode = stat.S_IMODE(info.st_mode)
                desired = mode | stat.S_IRUSR | stat.S_IWUSR
                if stat.S_ISDIR(info.st_mode):
                    desired |= stat.S_IXUSR
                if (info.st_uid, info.st_gid, mode) != (account.pw_uid, account.pw_gid, desired):
                    changes.append(dict(path=str(path), uid=info.st_uid, gid=info.st_gid,
                                        mode=mode, desired_mode=desired, inode=info.st_ino, device=info.st_dev))
    if not changes:
        print('[rotinas] Cache de opcoes e QR Code: permissoes ja compativeis.' if not missing else
              '[rotinas] Caches nativos ausentes preservados: '+', '.join(missing))
        return 0
    if backup.is_symlink() or any(p.is_symlink() for p in backup.parents):
        raise RuntimeError('Backup simbolico recusado.')
    backup.mkdir(parents=True, exist_ok=True)
    backup.chmod(0o700)
    report = backup/'native-financial-cache.json'
    with report.open('x', encoding='utf-8') as stream:
        os.chmod(str(report), 0o600)
        json.dump(dict(changes=changes, missing=missing), stream, indent=2)
    for entry in changes:
        flags = os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK
        descriptor = os.open(entry['path'], flags)
        try:
            current = os.fstat(descriptor)
            if (current.st_dev, current.st_ino, current.st_uid, current.st_gid, stat.S_IMODE(current.st_mode)) != (
                    entry['device'], entry['inode'], entry['uid'], entry['gid'], entry['mode']):
                raise RuntimeError('Cache alterado durante a verificacao; revise o backup.')
            os.fchown(descriptor, account.pw_uid, account.pw_gid)
            os.fchmod(descriptor, entry['desired_mode'])
        finally:
            os.close(descriptor)
    print('[rotinas] Cache de opcoes e QR Code ajustados; metadados anteriores: '+str(report))
    return len(changes)


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('admin', type=Path)
    parser.add_argument('backup', type=Path)
    args = parser.parse_args()
    try:
        if os.geteuid() != 0 or args.admin.name != 'admin':
            raise RuntimeError('Execute como root com o diretorio admin do MK-Auth.')
        apply(args.admin.parent, args.backup)
    except (OSError, RuntimeError, KeyError) as error:
        print('[aviso] Permissoes dos caches financeiros nao confirmadas: '+str(error))
        raise SystemExit(1)
