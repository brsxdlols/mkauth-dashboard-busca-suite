#!/usr/bin/env python3
"""Versioned, bounded maintenance of suite-owned technical files only (Python 3.7+)."""
import argparse
import base64
import contextlib
import datetime
import fcntl
import gzip
import hashlib
import json
import math
import os
from pathlib import Path
import re
import shutil
import stat
import tempfile
import time

VERSION = '1.0.1'
MIB = 1024 * 1024
DEFAULTS = dict(rollback_days=7, codex_snapshots=3, install_log_days=30,
                max_seconds=300, max_bytes_per_run=4*1024*MIB,
                minimum_free_bytes=256*MIB, history_entries=30, php_log_limit_mib=20, php_log_rotations=7)
ROLLBACK = re.compile(r'^(reopen|offline)-rollback-([0-9]{8})[.]jsonl([.]gz)?$')
SNAPSHOT = re.compile(r'^[0-9]{8}_[0-9]{6}$')
MARKER = 'suite-installation.json'
PROTECT = ('.keep', '.protected', 'KEEP', 'PROTECTED', 'storage-protect.json')


def safe(root, name):
    root = Path(root)
    if root.is_symlink():
        raise RuntimeError('Symbolic root refused')
    result = root
    for part in Path(name).parts:
        if part in ('/', '..', '.'):
            raise RuntimeError('Invalid managed path')
        result = result / part
        if result.is_symlink():
            raise RuntimeError('Symbolic managed path refused: '+str(result))
    return result


def atomic_json(path, data, mode=0o600):
    path.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    if path.is_symlink():
        raise RuntimeError('Symbolic report refused')
    fd, name = tempfile.mkstemp(prefix='.storage-', dir=str(path.parent))
    try:
        with os.fdopen(fd, 'w') as stream:
            json.dump(data, stream, ensure_ascii=True)
            stream.write('\n'); stream.flush(); os.fsync(stream.fileno())
        os.chmod(name, mode)
        os.replace(name, str(path))
    finally:
        if os.path.exists(name): os.unlink(name)


def settings(root):
    result = dict(DEFAULTS)
    path = safe(root, 'etc/mkauth-suite-storage.json')
    if path.exists():
        if path.stat().st_mode & 0o022:
            raise RuntimeError('Writable storage configuration refused')
        result.update(json.loads(path.read_text()))
    legacy = safe(root, 'etc/mkauth-suite-cleanup.json')
    if legacy.exists():
        previous = json.loads(legacy.read_text())
        result['rollback_days'] = max(int(result['rollback_days']), int(math.ceil(float(previous.get('radius_rollback_hours', 168))/24)))
    for key in DEFAULTS: result[key] = int(result[key])
    if result['rollback_days'] < 7 or result['codex_snapshots'] < 3:
        raise RuntimeError('Minimum retention: 7 rollback days and 3 valid snapshots')
    if not 1 <= result['max_seconds'] <= 1800 or result['max_bytes_per_run'] < 1:
        raise RuntimeError('Invalid processing budget')
    if result['minimum_free_bytes'] < 32*MIB or not 1 <= result['history_entries'] <= 100:
        raise RuntimeError('Invalid storage safety limits')
    if not 1 <= result['php_log_limit_mib'] <= 1024 or not 1 <= result['php_log_rotations'] <= 90:
        raise RuntimeError('Invalid PHP log rotation limits')
    if result['install_log_days'] < 7: raise RuntimeError('Install logs: minimum 7 days')
    return result


def opened_inodes():
    result = set()
    for process in Path('/proc').glob('[0-9]*'):
        if process.name == str(os.getpid()): continue
        try:
            for handle in (process/'fd').iterdir():
                try:
                    info = handle.stat(); result.add((info.st_dev, info.st_ino))
                except OSError: pass
        except OSError: pass
    return result


@contextlib.contextmanager
def exclusive(path, create=False):
    flags = os.O_RDWR | getattr(os, 'O_NOFOLLOW', 0)
    if create:
        path.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
        flags |= os.O_CREAT
    try: fd = os.open(str(path), flags, 0o600)
    except FileNotFoundError:
        yield None; return
    stream = os.fdopen(fd, 'r+b')
    try:
        if not stat.S_ISREG(os.fstat(stream.fileno()).st_mode):
            raise RuntimeError('Nonregular lock refused')
        try: fcntl.flock(stream, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            yield None; return
        yield stream
    finally: stream.close()


def rollback_records(path):
    """Common recovery reader for legacy JSONL and validated gzip archives."""
    opener = gzip.open if path.name.endswith('.gz') else open
    with opener(str(path), 'rt', encoding='utf-8') as stream:
        for number, line in enumerate(stream, 1):
            if len(line) > 4*MIB: raise RuntimeError('Oversized rollback record')
            if not line.strip(): continue
            item = json.loads(line)
            if not isinstance(item, dict) or not (
                isinstance(item.get('row_php_base64'), str) or
                isinstance(item.get('row'), dict) and 'radacctid' in item['row']
            ): raise RuntimeError('Unknown technical rollback schema at line '+str(number))
            if 'row_php_base64' in item:
                raw = base64.b64decode(item['row_php_base64'], validate=True)
                if not raw.startswith(b'a:') or b's:9:"radacctid";' not in raw:
                    raise RuntimeError('Unknown serialized accounting rollback; preserved')
            yield item


def digest(stream):
    checksum = hashlib.sha256(); size = 0
    while True:
        chunk = stream.read(MIB)
        if not chunk: break
        size += len(chunk); checksum.update(chunk)
    return checksum.hexdigest(), size


def unchanged(path, info):
    try:
        now = path.lstat()
        return stat.S_ISREG(now.st_mode) and (now.st_dev, now.st_ino, now.st_size, now.st_mtime_ns) == (info.st_dev, info.st_ino, info.st_size, info.st_mtime_ns)
    except FileNotFoundError: return False


def active_rollback_days(directory):
    # Filename dates follow the producer PHP clock; its timezone can differ from Python.
    days = {datetime.date.today()}
    status = directory/'status.json'
    try:
        if status.is_symlink() or not status.is_file() or status.stat().st_uid != os.geteuid() or status.stat().st_mode & 0o022 or status.stat().st_size > 65536 or status.stat().st_mtime < time.time()-86400:
            return days
        data = json.loads(status.read_text())
        label = data.get('journal_day') or str(data.get('generated_at',''))[:10].replace('-','')
        days.add(datetime.datetime.strptime(label,'%Y%m%d').date())
    except (OSError, ValueError, TypeError, AttributeError):
        pass
    return days


def is_active_rollback(path):
    match = ROLLBACK.fullmatch(path.name)
    if not match: return False
    return datetime.datetime.strptime(match.group(2),'%Y%m%d').date() in active_rollback_days(path.parent)


def compress_rollback(path, run_lock, report, config):
    info = path.lstat(); destination = path.with_name(path.name+'.gz')
    if destination.exists() or destination.is_symlink():
        if destination.is_symlink() or not destination.is_file():
            report['deferred'] += 1; return
        # Resume an interrupted successful compression without overwriting either file.
        with exclusive(path) as original, exclusive(destination) as archive:
            if original is None or archive is None:
                report['deferred'] += 1; return
            with gzip.open(str(destination), 'rb') as restored: equivalent = digest(original) == digest(restored)
            if not equivalent: raise RuntimeError('Existing gzip differs from original; both preserved')
            count = sum(1 for _ in rollback_records(destination))
            with exclusive(run_lock) as producer:
                if producer is None or is_active_rollback(path) or (info.st_dev, info.st_ino) in opened_inodes() or not unchanged(path, info):
                    report['deferred'] += 1; return
                path.unlink(); report['resumed_compressions'] = report.get('resumed_compressions', 0)+1
                report['validated_records'] += count
        return
    if (info.st_dev, info.st_ino) in opened_inodes() or info.st_nlink != 1:
        report['deferred'] += 1; return
    if shutil.disk_usage(str(path.parent)).free < info.st_size + config['minimum_free_bytes']:
        report['space_deferred'] += 1; return
    fd, name = tempfile.mkstemp(prefix='.storage-gzip-', dir=str(path.parent))
    temporary = Path(name)
    try:
        with exclusive(path) as original:
            if original is None: report['deferred'] += 1; return
            with os.fdopen(fd, 'wb') as output:
                fd = None
                with gzip.GzipFile(filename=path.name, mode='wb', fileobj=output,
                                   compresslevel=6, mtime=int(info.st_mtime)) as compressed:
                    shutil.copyfileobj(original, compressed, MIB)
                output.flush(); os.fsync(output.fileno())
            original.seek(0); before = digest(original)
            with gzip.open(str(temporary), 'rb') as restored: after = digest(restored)
            if before != after: raise RuntimeError('Gzip integrity mismatch; original preserved')
            # Validate JSONL ownership/schema as well as gzip CRC and byte identity.
            validation_name = temporary.with_name(temporary.name+'.gz')
            temporary.rename(validation_name); temporary = validation_name
            count = sum(1 for _ in rollback_records(temporary))
            if count == 0 and info.st_size: raise RuntimeError('Empty rollback validation')
            # Do not unlink an inode opened by a writer after the initial scan.
            with exclusive(run_lock) as producer:
                if producer is None or is_active_rollback(path) or (info.st_dev, info.st_ino) in opened_inodes() or not unchanged(path, info):
                    report['deferred'] += 1; return
                os.chmod(str(temporary), stat.S_IMODE(info.st_mode))
                if os.geteuid() == 0: os.chown(str(temporary), info.st_uid, info.st_gid)
                os.utime(str(temporary), ns=(info.st_atime_ns, info.st_mtime_ns))
                # link() refuses a concurrent destination instead of overwriting it.
                os.link(str(temporary), str(destination)); temporary.unlink()
                directory_fd = os.open(str(path.parent), os.O_RDONLY | getattr(os, 'O_DIRECTORY', 0))
                try: os.fsync(directory_fd)
                finally: os.close(directory_fd)
                path.unlink()
                report['compressed'] += 1; report['validated_records'] += count
                report['compressed_input_bytes'] += info.st_size
                report['compressed_output_bytes'] += destination.stat().st_size
    finally:
        if fd is not None: os.close(fd)
        if temporary.exists(): temporary.unlink()


def maintain_rollbacks(root, config, apply, prune, report, deadline):
    directory = safe(root, 'var/lib/mkauth_radius_ppp_reconcile')
    result = dict(candidates=0, compressed=0, validated_records=0, compressed_input_bytes=0,
                  compressed_output_bytes=0, removed=0, removed_bytes=0, deferred=0, space_deferred=0)
    report['rollbacks'] = result
    if not directory.is_dir(): return
    run_lock = safe(root, 'var/lib/mkauth_radius_ppp_reconcile/run.lock')
    if not run_lock.is_file():
        result['reason'] = 'Producer lock absent; all rollback files preserved'; return
    active_days = active_rollback_days(directory)
    result['protected_producer_days'] = sorted(day.isoformat() for day in active_days)
    today = datetime.date.today(); cutoff = time.time()-config['rollback_days']*86400
    processed = 0
    for path in sorted(directory.iterdir()):
        match = ROLLBACK.fullmatch(path.name)
        if not match or path.is_symlink(): continue
        try: day = datetime.datetime.strptime(match.group(2), '%Y%m%d').date()
        except ValueError: continue
        info = path.lstat()
        if not stat.S_ISREG(info.st_mode) or day >= today or day in active_days: continue
        if time.time() > deadline or processed + info.st_size > config['max_bytes_per_run']:
            result['budget_deferred'] = True; break
        if info.st_mtime > time.time()-60: result['deferred'] += 1; continue
        result['candidates'] += 1; processed += info.st_size
        if not apply: continue
        expired = prune and day < today-datetime.timedelta(days=config['rollback_days']) and info.st_mtime < cutoff
        if expired:
            # Expired recovery data needs schema/CRC validation, not a temporary
            # compressed duplicate. This also works when free disk is very low.
            if info.st_nlink != 1:
                result['deferred'] += 1; continue
            with exclusive(path) as archive:
                if archive is None or (info.st_dev, info.st_ino) in opened_inodes():
                    result['deferred'] += 1; continue
                count = sum(1 for _ in rollback_records(path))
                with exclusive(run_lock) as producer:
                    if producer is None or is_active_rollback(path) or not unchanged(path, info) or (info.st_dev, info.st_ino) in opened_inodes():
                        result['deferred'] += 1; continue
                    path.unlink(); result['removed'] += 1; result['removed_bytes'] += info.st_size
                    result['validated_records'] += count
            continue
        if not match.group(3):
            compress_rollback(path, run_lock, result, config)



def inventory(directory, deadline=None):
    rows = {}; database = False
    for folder, names, files in os.walk(str(directory), followlinks=False):
        if deadline is not None and time.time() > deadline:
            raise RuntimeError('Snapshot validation time budget exceeded; snapshot preserved')
        base = Path(folder)
        for name in names+files:
            path = base/name; rel = str(path.relative_to(directory))
            if rel == MARKER: continue
            info = path.lstat()
            if path.is_symlink(): rows[rel] = dict(link=os.readlink(str(path))); continue
            if os.path.ismount(str(path)) or info.st_dev != directory.stat().st_dev:
                raise RuntimeError('Mounted/foreign snapshot content preserved')
            if path.is_dir(): continue
            if not stat.S_ISREG(info.st_mode): raise RuntimeError('Special file in snapshot')
            if len(rows) >= 50000: raise RuntimeError('Snapshot inventory budget exceeded')
            with path.open('rb') as stream: checksum, size = digest(stream)
            rows[rel] = dict(sha256=checksum, bytes=size)
            if re.search(r'[.](sql|db|sqlite|maz)([.]gz)?$', name, re.I): database = True
    return rows, database


def mark_success(root, snapshot):
    base = safe(root, 'opt/mk-auth/backups/codex-install')
    snapshot = Path(snapshot)
    if snapshot.parent != base or not SNAPSHOT.fullmatch(snapshot.name) or snapshot.is_symlink():
        raise RuntimeError('Only standard suite Codex snapshots can be finalized')
    rows, database = inventory(snapshot)
    atomic_json(snapshot/MARKER, dict(version=VERSION, status='complete',
                finished_at=datetime.datetime.now().isoformat(), inventory=rows, database_backup=database))


def retain_snapshots(root, config, apply, report, current=None, deadline=None):
    directory = safe(root, 'opt/mk-auth/backups/codex-install')
    result = dict(valid=0, protected=0, unclassified=0, candidates=0, removed=0)
    report['codex_snapshots'] = result
    if not directory.is_dir(): return
    valid = []
    for path in sorted(directory.iterdir(), reverse=True):
        if not SNAPSHOT.fullmatch(path.name) or path.is_symlink() or not path.is_dir(): continue
        marker = path/MARKER
        if any((path/name).exists() for name in PROTECT) or str(path) == str(current):
            result['protected'] += 1; continue
        if not marker.is_file() or marker.is_symlink(): result['unclassified'] += 1; continue
        data = json.loads(marker.read_text())
        if data.get('status') != 'complete' or data.get('database_backup'):
            result['protected'] += 1; continue
        # Marker is a manifest, not permission to delete changed/foreign files.
        rows, database = inventory(path, deadline)
        if database or rows != data.get('inventory'):
            result['protected'] += 1; continue
        valid.append(path)
    result['valid'] = len(valid)
    keep = config['codex_snapshots'] - (1 if current else 0)
    for path in valid[max(0, keep):]:
        result['candidates'] += 1
        if not apply: continue
        held = opened_inodes(); entries = list(path.rglob('*'))
        if any((p.lstat().st_dev, p.lstat().st_ino) in held for p in entries):
            result['protected'] += 1; continue
        # Descriptor-relative removal cannot follow a renamed directory/symlink
        # into native data between validation and unlink. fwalk pins directories.
        device = path.stat().st_dev
        for folder, directories, files, descriptor in os.fwalk(str(path), topdown=False, follow_symlinks=False):
            if os.fstat(descriptor).st_dev != device:
                raise RuntimeError('Mounted snapshot content preserved')
            for name in files:
                info = os.stat(name, dir_fd=descriptor, follow_symlinks=False)
                if not (stat.S_ISREG(info.st_mode) or stat.S_ISLNK(info.st_mode)):
                    raise RuntimeError('Snapshot changed during retention')
                os.unlink(name, dir_fd=descriptor)
            for name in directories:
                info = os.stat(name, dir_fd=descriptor, follow_symlinks=False)
                if stat.S_ISLNK(info.st_mode): os.unlink(name, dir_fd=descriptor)
                else: os.rmdir(name, dir_fd=descriptor)
        path.rmdir(); result['removed'] += 1


def migrate_legacy_markers(root, apply, report, deadline):
    """Classify an old snapshot only with a matching completed installer log."""
    base = safe(root, 'opt/mk-auth/backups/codex-install')
    report['legacy_snapshots_classified'] = 0
    if not base.is_dir(): return
    proven = set()
    for log in sorted(base.glob('install-run-*.log'), reverse=True)[:200]:
        if time.time() > deadline: break
        if log.is_symlink() or not log.is_file() or log.stat().st_size > 32*MIB: continue
        completed = False
        with log.open(errors='replace') as stream:
            for line in stream:
                if '[erro]' in line.lower(): completed = False
                if '[OK] Todas as etapas da suite concluidas' in line: completed = True
                match = re.search(r'Backup salvo em: (/opt/mk-auth/backups/codex-install/[0-9]{8}_[0-9]{6})\s*$', line)
                if completed and match: proven.add(Path(match.group(1)).name)
    for name in proven:
        path = base/name
        if path.is_symlink() or not path.is_dir() or (path/MARKER).exists(): continue
        if not apply: report['legacy_snapshots_classified'] += 1; continue
        if time.time() > deadline: break
        rows, database = inventory(path, deadline)
        atomic_json(path/MARKER, dict(version=VERSION, status='complete', legacy_log_verified=True,
                    inventory=rows, database_backup=database))
        report['legacy_snapshots_classified'] += 1


def install_logs(root, config, apply, report):
    base = safe(root, 'opt/mk-auth/backups/codex-install')
    result = dict(candidates=0, removed=0); report['installation_logs'] = result
    if not base.is_dir(): return
    cutoff = time.time()-config['install_log_days']*86400
    opened = opened_inodes() if apply else set()
    for path in base.glob('install-run-*.log'):
        if path.is_symlink() or not path.is_file() or path.with_name(path.name+'.keep').exists(): continue
        info = path.stat()
        if info.st_mtime >= cutoff or info.st_nlink != 1: continue
        result['candidates'] += 1
        if apply and (info.st_dev, info.st_ino) not in opened and unchanged(path, info):
            path.unlink(); result['removed'] += 1


def snapshot_copy(source, destination, snapshot, backup_base=None):
    """Complete logical snapshots; identical immutable backup files share disk blocks."""
    source, destination, snapshot = Path(source), Path(destination), Path(snapshot)
    canonical = Path(backup_base) if backup_base is not None else Path('/opt/mk-auth/backups/codex-install')
    if snapshot.parent != canonical or not SNAPSHOT.fullmatch(snapshot.name):
        raise RuntimeError('Snapshot copy outside the suite backup root refused')
    destination.relative_to(snapshot)
    for parent in [destination]+list(destination.parents):
        if parent.is_symlink(): raise RuntimeError('Symbolic snapshot destination refused')
        if parent == snapshot: break
    previous = None
    for item in sorted(canonical.iterdir(), reverse=True):
        if item == snapshot or item.is_symlink() or not SNAPSHOT.fullmatch(item.name): continue
        marker = item/MARKER
        if marker.is_file() and not marker.is_symlink():
            info = item.stat()
            if info.st_uid == os.geteuid() and not info.st_mode & 0o077 and json.loads(marker.read_text()).get('status') == 'complete': previous = item; break
    result = dict(copied_files=0, reused_files=0, reused_bytes=0)
    def copy(src, dst):
        info = src.lstat(); dst.parent.mkdir(parents=True, exist_ok=True)
        if dst.exists() or dst.is_symlink(): raise RuntimeError('Snapshot destination already exists')
        if src.is_symlink():
            os.symlink(os.readlink(str(src)), str(dst))
            if os.geteuid() == 0: os.lchown(str(dst), info.st_uid, info.st_gid)
        elif src.is_dir():
            dst.mkdir()
            for child in src.iterdir(): copy(child, dst/child.name)
            shutil.copystat(str(src), str(dst), follow_symlinks=False)
            if os.geteuid() == 0: os.chown(str(dst), info.st_uid, info.st_gid)
        elif stat.S_ISREG(info.st_mode):
            prior = previous/dst.relative_to(snapshot) if previous else None
            reused = False
            if prior and any(parent.is_symlink() for parent in prior.parents if parent != canonical):
                raise RuntimeError('Symbolic previous snapshot ancestor refused')
            if prior and prior.is_file() and not prior.is_symlink():
                old = prior.stat()
                if (old.st_size, old.st_mode, old.st_uid, old.st_gid) == (info.st_size, info.st_mode, info.st_uid, info.st_gid):
                    with src.open('rb') as left, prior.open('rb') as right: equal = digest(left) == digest(right)
                    if equal:
                        os.link(str(prior), str(dst)); reused = True
                        result['reused_files'] += 1; result['reused_bytes'] += info.st_size
            if not reused:
                shutil.copy2(str(src), str(dst), follow_symlinks=False)
                if os.geteuid() == 0: os.chown(str(dst), info.st_uid, info.st_gid)
                result['copied_files'] += 1
            if not unchanged(src, info): raise RuntimeError('Live file changed during snapshot; installation stopped')
        else: raise RuntimeError('Special file in snapshot source')
    copy(source, destination)
    return result


def disk_report(root):
    data = shutil.disk_usage(str(root)); percent = round(100.0*data.used/data.total, 2)
    level = 'healthy' if percent < 75 else 'attention' if percent < 85 else 'alert' if percent < 90 else 'critical'
    if data.free < 256*MIB: level = 'critical'
    elif data.free < 1024*MIB and level == 'healthy': level = 'attention'
    return dict(total=data.total, used=data.used, free=data.free, percent=percent, level=level)


def deleted_open_files(pids=None):
    result = dict(files=0, bytes=0, entries=[], scanned_fds=0, truncated=False)
    known = {'/var/log/auth.log','/var/log/syslog','/var/log/kern.log','/var/log/messages',
             '/opt/mk-auth/log/php-central.log','/opt/mk-auth/log/php-publico.log','/opt/mk-auth/log/php-admin.log'}
    processes = [Path('/proc')/str(pid) for pid in pids] if pids is not None else Path('/proc').glob('[0-9]*')
    seen = set(); deadline = time.monotonic()+2
    for process in processes:
        try:
            name = (process/'comm').read_text().strip()
            role = name if name in ('rsyslogd','mysqld','apache2','freeradius') else 'php-fpm' if name.startswith('php-fpm') else 'other'
            for handle in (process/'fd').iterdir():
                result['scanned_fds'] += 1
                if time.monotonic()>deadline or result['scanned_fds']>25000:
                    result['truncated']=True;return result
                try:
                    target = os.readlink(str(handle))
                    if not target.endswith(' (deleted)'):continue
                    info = handle.stat(); key=(info.st_dev,info.st_ino)
                    if not stat.S_ISREG(info.st_mode) or info.st_nlink or not info.st_size or key in seen:continue
                    seen.add(key);result['files']+=1;result['bytes']+=info.st_size
                    if len(result['entries'])<20:
                        path = target[:-10]
                        result['entries'].append(dict(path=path if path in known else '<other deleted regular file>',bytes=info.st_size,holder_pid=int(process.name),holder_role=role))
                except OSError:pass
        except OSError:pass
    return result


def audit_technical_storage(root):
    state = safe(root, 'var/lib/mkauth_radius_ppp_reconcile')
    result = dict(rollback_files=0, rollback_bytes=0, pending_records=0, pending_bytes=0,
                  large_logs=[], external_backup_catalog=[])
    if root == Path('/'): result['deleted_open_files'] = deleted_open_files()
    if state.is_dir():
        for path in state.iterdir():
            if ROLLBACK.fullmatch(path.name) and not path.is_symlink() and path.is_file():
                result['rollback_files'] += 1; result['rollback_bytes'] += path.stat().st_size
        pending = state/'journal-pending'
        if pending.is_dir() and not pending.is_symlink():
            for path in pending.glob('*.json'):
                if re.fullmatch(r'[a-f0-9]{64}[.]json', path.name) and path.is_file() and not path.is_symlink():
                    result['pending_records'] += 1; result['pending_bytes'] += path.stat().st_size
    for relative in ('opt/mk-auth/log/php-central.log','opt/mk-auth/log/php-publico.log',
                     'opt/mk-auth/log/php-admin.log','var/log/syslog','var/log/kern.log','var/log/messages'):
        path = safe(root, relative)
        if path.is_file() and path.stat().st_size > 20*MIB:
            result['large_logs'].append(dict(path=relative, bytes=path.stat().st_size))
    # Inventory only: these components are owned by other projects.
    for relative in ('opt/mk-auth/backups/vpscloud-branding','opt/mk-auth/backups/vpscloud-hotsite','root/backups'):
        path = safe(root, relative)
        if path.is_dir():
            result['external_backup_catalog'].append(dict(path=relative, entries=sum(1 for _ in path.iterdir()), action='preserved'))
    return result


def run(root=Path('/'), apply=False, prune=True, current=None):
    root = Path(root); config = settings(root)
    if root == Path('/') and apply and os.geteuid() != 0: raise RuntimeError('Run effective maintenance as root')
    if root == Path('/') and apply:
        try:
            priority = os.getpriority(os.PRIO_PROCESS, 0)
            if priority < 10: os.nice(10-priority)
        except (OSError, AttributeError):
            pass
    before = disk_report(root); start = time.monotonic()
    report = dict(module='mkauth-suite-storage-maintenance', version=VERSION,
                  time=datetime.datetime.now().isoformat(), apply=apply, disk_before=before,
                  policies=config, errors=[], docker='Preserved; no automatic Docker cleanup',
                  native_backups='Preserved; no native backup index or archive is modified')
    with exclusive(safe(root, 'run/mkauth-suite-storage.lock'), create=True) as lock:
        if lock is None: report['busy'] = True; return report
        report['technical_before'] = audit_technical_storage(root)
        deadline = time.time()+config['max_seconds']
        for action in (lambda: maintain_rollbacks(root, config, apply, prune, report, deadline),
                       lambda: migrate_legacy_markers(root, apply and prune, report, deadline),
                       lambda: retain_snapshots(root, config, apply and prune, report, current, deadline),
                       lambda: install_logs(root, config, apply and prune, report)):
            try: action()
            except Exception as error: report['errors'].append(str(error))
        report['technical_after'] = audit_technical_storage(root)
        after = disk_report(root); report['disk_after'] = after
        report['free_bytes_delta'] = after['free']-before['free']
        report['duration_seconds'] = round(time.monotonic()-start, 3)
        if apply:
            state = safe(root, 'var/lib/mkauth-suite-storage'); state.mkdir(parents=True, exist_ok=True, mode=0o700)
            atomic_json(state/'last-report.json', report)
            history = state/'history.json'
            old = json.loads(history.read_text()) if history.is_file() else []
            summary = {k:report[k] for k in ('time','version','free_bytes_delta','duration_seconds','errors')}
            atomic_json(history, (old+[summary])[-config['history_entries']:])
    return report


def preflight(path, needed=0, reserve=256*MIB):
    data = shutil.disk_usage(str(path))
    if data.free < needed+reserve:
        raise RuntimeError('Insufficient disk space: free=%d required=%d; installation not started' % (data.free, needed+reserve))
    return dict(free=data.free, required=needed+reserve)


def prepare_install(path, needed=0, root=Path('/')):
    """Run bounded Suite-owned retention before installation snapshots.

    Expired validated recovery archives follow the configured retention; current
    recovery data is compacted with byte/schema validation and writer locks.
    Unknown files, native backups, databases and Docker data remain untouched.
    """
    reserve = settings(root)['minimum_free_bytes']
    maintenance = run(root, apply=True, prune=True)
    result = preflight(path, needed, reserve)
    result['preparation'] = {key: maintenance.get(key) for key in
                             ('busy', 'rollbacks', 'snapshots', 'free_bytes_delta', 'errors')}
    return result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', default='/'); parser.add_argument('--apply', action='store_true')
    parser.add_argument('--compress-only', action='store_true')
    parser.add_argument('--finalize-snapshot'); parser.add_argument('--read-rollback')
    parser.add_argument('--prepare-install'); parser.add_argument('--preflight'); parser.add_argument('--needed-bytes', type=int, default=0)
    parser.add_argument('--snapshot-copy'); parser.add_argument('--destination'); parser.add_argument('--snapshot-root')
    args = parser.parse_args(); root = Path(os.path.abspath(args.root))
    if args.snapshot_copy:
        if not args.destination or not args.snapshot_root: parser.error('Snapshot destination and root required')
        print(json.dumps(snapshot_copy(args.snapshot_copy, args.destination, args.snapshot_root))); return
    if args.read_rollback:
        path = Path(args.read_rollback)
        for item in rollback_records(path): print(json.dumps(item, ensure_ascii=True))
        return
    if args.prepare_install:
        print(json.dumps(prepare_install(args.prepare_install, args.needed_bytes, root))); return
    if args.preflight:
        print(json.dumps(preflight(args.preflight, args.needed_bytes))); return
    if args.finalize_snapshot:
        if not args.apply: parser.error('Finalizing a successful installation requires --apply')
        mark_success(root, args.finalize_snapshot)
    report = run(root, args.apply, not args.compress_only, args.finalize_snapshot)
    print(json.dumps(report, ensure_ascii=True))
    if report['errors']: raise SystemExit(1)


if __name__ == '__main__': main()
