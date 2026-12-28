#!/usr/bin/env python3
"""Preserve an oversized Suite diagnostic log without a full copytruncate copy."""
import argparse, datetime, fcntl, gzip, hashlib, json, os, shutil, stat, tempfile
from pathlib import Path

MIB = 1024*1024

def digest(stream):
    h=hashlib.sha256();size=0
    for data in iter(lambda:stream.read(MIB),b''):
        h.update(data);size+=len(data)
    return h.digest(),size

def held(info):
    for process in Path('/proc').glob('[0-9]*'):
        if process.name==str(os.getpid()):continue
        try:
            for fd in (process/'fd').iterdir():
                try:
                    value=fd.stat()
                    if (value.st_dev,value.st_ino)==(info.st_dev,info.st_ino):return True
                except OSError:pass
        except OSError:pass
    return False

def same(path,info):
    now=path.lstat()
    return stat.S_ISREG(now.st_mode) and (now.st_dev,now.st_ino,now.st_size,now.st_mtime_ns)==(info.st_dev,info.st_ino,info.st_size,info.st_mtime_ns)

def prepare(root=Path('/'),force=False):
    root=Path(root)
    if root.is_symlink():raise RuntimeError('Symbolic root refused')
    directory=root/'var/log';live=directory/'mkauth_radius_ppp_reconcile.log'
    for p in [directory,live]+list(directory.parents):
        if p.is_symlink():raise RuntimeError('Symbolic log path refused')
    result={'archived':False,'deferred':False}
    if not live.exists():return result
    info=live.lstat()
    if not stat.S_ISREG(info.st_mode) or info.st_nlink!=1:raise RuntimeError('Nonregular or linked diagnostic log refused')
    # Small normal rotations keep the provider's existing logrotate policy.
    reserve=64*MIB
    recovery=directory/'mka-suite-reconcile-recovery'
    if recovery.is_symlink():raise RuntimeError('Symbolic recovery directory refused')
    pending_exists=recovery.is_dir() and any(recovery.glob('oversize-*.log'))
    if not force and not pending_exists and info.st_size+reserve<=shutil.disk_usage(str(directory)).free:return result
    lock=directory/'.mka-suite-reconcile-prepare.lock'
    fd=os.open(str(lock),os.O_CREAT|os.O_RDWR|getattr(os,'O_NOFOLLOW',0),0o600)
    with os.fdopen(fd,'r+b') as guard:
        try:fcntl.flock(guard,fcntl.LOCK_EX|fcntl.LOCK_NB)
        except BlockingIOError:result['deferred']=True;return result
        archive_dir=directory/'mka-suite-reconcile-recovery'
        if archive_dir.is_symlink():raise RuntimeError('Symbolic recovery directory refused')
        archive_dir.mkdir(mode=0o700,exist_ok=True)
        meta=archive_dir.stat()
        if meta.st_uid!=os.geteuid() or meta.st_mode&0o077:raise RuntimeError('Unsafe recovery directory')
        # Resume old detached logs before detaching another inode.
        pending=list(archive_dir.glob('oversize-*.log'))
        if not pending and info.st_size:
            # Closing is not required: an existing writer may finish on the
            # detached inode. It will never be compressed/unlinked while held.
            fd,new=tempfile.mkstemp(prefix='.reconcile-new-',dir=str(directory))
            try:
                os.fchmod(fd,stat.S_IMODE(info.st_mode));os.fchown(fd,info.st_uid,info.st_gid);os.fsync(fd)
                stamp=datetime.datetime.now().strftime('%Y%m%d-%H%M%S')
                pending_path=archive_dir/('oversize-'+stamp+'-'+str(os.getpid())+'.log')
                if pending_path.exists() or not same(live,info):raise RuntimeError('Log changed before safe detach; retry')
                os.rename(str(live),str(pending_path))
                try:os.link(new,str(live))
                except FileExistsError:
                    # A cron writer may create the new pathname in this gap.
                    # Keep that file instead of overwriting any of its output.
                    if live.is_symlink() or not live.is_file():raise RuntimeError('Unexpected replacement log; recovery preserved')
                except Exception:
                    if not live.exists() and not live.is_symlink():
                        os.link(str(pending_path),str(live));pending_path.unlink()
                    raise
                pending=[pending_path]
            finally:
                os.close(fd)
                if os.path.exists(new):os.unlink(new)
        for source in pending:
            if source.is_symlink():raise RuntimeError('Symbolic pending log refused')
            before=source.lstat()
            if not stat.S_ISREG(before.st_mode) or before.st_nlink!=1:raise RuntimeError('Unsafe pending log')
            if held(before):result['deferred']=True;continue
            target=source.with_name(source.name+'.gz')
            if target.exists() or target.is_symlink():raise RuntimeError('Recovery destination exists; both files preserved')
            fd,name=tempfile.mkstemp(prefix='.gzip-',dir=str(archive_dir))
            try:
                with source.open('rb') as original,os.fdopen(fd,'wb') as output:
                    fd=None
                    with gzip.GzipFile(filename=source.name,fileobj=output,mode='wb',compresslevel=1,mtime=int(before.st_mtime)) as compressed:
                        while True:
                            data=original.read(MIB)
                            if not data:break
                            if shutil.disk_usage(str(archive_dir)).free<reserve:raise RuntimeError('Insufficient compression space; detached original preserved')
                            compressed.write(data)
                    output.flush();os.fsync(output.fileno())
                    original.seek(0);expected=digest(original)
                with gzip.open(name,'rb') as restored:
                    if digest(restored)!=expected:raise RuntimeError('Archive integrity failed; original preserved')
                if held(before) or not same(source,before):result['deferred']=True;continue
                os.link(name,str(target));os.unlink(name)
                directory_fd=os.open(str(archive_dir),os.O_RDONLY|getattr(os,'O_DIRECTORY',0))
                try:os.fsync(directory_fd)
                finally:os.close(directory_fd)
                source.unlink()
                result.update(archived=True,original_bytes=before.st_size,archive_bytes=target.stat().st_size,archive=str(target))
            finally:
                if fd is not None:os.close(fd)
                if os.path.exists(name):os.unlink(name)
        return result

if __name__=='__main__':
    parser=argparse.ArgumentParser();parser.add_argument('--root',default='/');args=parser.parse_args()
    try:print(json.dumps(prepare(Path(args.root))))
    except (OSError,RuntimeError) as error:
        print('[erro] Preparacao do log: '+str(error));raise SystemExit(1)
