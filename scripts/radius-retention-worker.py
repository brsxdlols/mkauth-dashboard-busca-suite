#!/usr/bin/env python3
"""Dashboard-owned RADIUS archives. No SQL history cleanup, restart or copytruncate."""
import argparse,datetime,fcntl,gzip,hashlib,json,os,pwd,re,shutil,signal,stat,subprocess,time
from pathlib import Path
PREFIX='radius.log.suite-'
PATTERN=re.compile(r'^radius\.log\.suite-(\d{8}T\d{6})-([0-9]+)(\.gz)?$')
MARKER=b'# Managed by mka-suite-radius-retention; policy is in the Dashboard.\n'
def regular(path):
 st=path.lstat()
 if not stat.S_ISREG(st.st_mode) or path.is_symlink():raise RuntimeError('Regular file required: '+str(path))
 return st

def candidates(directory,days,now=None):
 now=time.time() if now is None else now;cutoff=now-int(days)*86400;items=[]
 for path in directory.iterdir():
  match=PATTERN.fullmatch(path.name)
  if not match or path.is_symlink():continue
  try:
   stamp=datetime.datetime.strptime(match[1],'%Y%m%dT%H%M%S').timestamp();st=regular(path)
   if stamp<cutoff and st.st_mtime<cutoff:items.append(dict(name=path.name,bytes=st.st_size,device=st.st_dev,inode=st.st_ino,mtime=st.st_mtime))
  except (ValueError,OSError):continue
 return sorted(items,key=lambda x:x['name'])

def open_inodes():
 opened=set()
 for process in Path('/proc').glob('[0-9]*'):
  try:
   for fd in (process/'fd').iterdir():
    try:st=fd.stat();opened.add((st.st_dev,st.st_ino))
    except OSError:pass
  except OSError:pass
 return opened

def delete_archives(directory,items):
 if not items:return []
 opened=open_inodes();removed=[]
 for item in items:
  path=directory/item['name']
  if not PATTERN.fullmatch(path.name):continue
  try:
   fd=os.open(str(path),os.O_RDONLY|os.O_NOFOLLOW)
   try:
    fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB);st=os.fstat(fd);current=path.lstat()
    if (st.st_dev,st.st_ino)!=(item['device'],item['inode']) or (current.st_dev,current.st_ino)!=(st.st_dev,st.st_ino):continue
    if st.st_mtime!=item['mtime'] or st.st_size!=item['bytes'] or (st.st_dev,st.st_ino) in opened:continue
    path.unlink();removed.append(path.name)
   finally:os.close(fd)
  except (OSError,BlockingIOError):continue
 return removed

def radius_process():
 pidfile=Path('/run/freeradius/freeradius.pid');pid=int(pidfile.read_text().strip())
 if pid<2 or Path('/proc')/str(pid)==Path('/proc/self'):raise RuntimeError('Invalid FreeRADIUS PID')
 proc=Path('/proc')/str(pid);exe=os.readlink(str(proc/'exe'))
 if exe not in ('/usr/sbin/freeradius','/usr/sbin/radiusd'):raise RuntimeError('FreeRADIUS executable not verified')
 identity=(proc/'stat').read_text().split(') ',1)[1].split()[19]
 return pid,exe,identity

def same_process(expected):
 return radius_process()==expected

def rotate(directory,state):
 path=directory/'radius.log';st=regular(path)
 if st.st_size==0:return None
 # Bounded configuration validation; output may contain secrets and is never exported.
 if shutil.disk_usage(str(directory)).free<67108864:raise RuntimeError('Insufficient free space for safe rotation')
 process=radius_process()
 checked=subprocess.run([process[1],'-C'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,timeout=30)
 if checked.returncode:raise RuntimeError('FreeRADIUS configuration validation failed; rotation preserved')
 if not same_process(process):raise RuntimeError('FreeRADIUS process changed before rotation')
 name=PREFIX+datetime.datetime.now().strftime('%Y%m%dT%H%M%S')+'-'+str(st.st_ino);archive=directory/name
 if archive.exists():raise RuntimeError('Archive already exists')
 # Save only the operational tail for the live reader, never copy the whole log.
 with path.open('rb') as f:
  f.seek(max(0,st.st_size-8388608));tail=f.read(8388608)
  if st.st_size>8388608:tail=tail.partition(b'\n')[2]
 recent=state/'radius-recent.log';temp=state/'radius-recent.next'
 temp.write_bytes(tail);os.chmod(str(temp),0o640);os.chown(str(temp),0,pwd.getpwnam("www-data").pw_gid);os.replace(str(temp),str(recent))
 os.rename(str(path),str(archive))
 try:
  fd=os.open(str(path),os.O_CREAT|os.O_EXCL|os.O_WRONLY,st.st_mode&0o777)
  os.fchown(fd,st.st_uid,st.st_gid);os.close(fd)
 except Exception:
  if not path.exists():os.rename(str(archive),str(path))
  raise
 if not same_process(process):raise RuntimeError('Process changed; archive retained, no signal sent')
 os.kill(process[0],signal.SIGHUP)
 for unused in range(100):
  if not same_process(process):raise RuntimeError('Process changed after reopen request; review service')
  held=False
  for fd in (Path('/proc')/str(process[0])/'fd').iterdir():
   try:
    x=fd.stat()
    if (x.st_dev,x.st_ino)==(st.st_dev,st.st_ino):held=True
   except OSError:pass
  if not held:return name
  time.sleep(.1)
 raise RuntimeError('Old log still open; archive retained and further rotation paused')

def adopt_policy(state,dry_run=False):
 directory=Path('/etc/logrotate.d');found=[]
 for path in directory.iterdir():
  if path.is_file() and not path.is_symlink():
   data=path.read_bytes()
   if b'/var/log/freeradius/radius.log' in data:found.append((path,data))
 owned=state/'native-policy.json'
 if owned.exists():
  saved=json.loads(owned.read_text());path=Path(saved['path'])
  if path.read_bytes()!=MARKER:raise RuntimeError('Rotation policy changed externally; preserved')
  return
 if len(found)!=1:raise RuntimeError('Missing or duplicate native rotation policy; review required')
 path,data=found[0];text=re.sub(r'(?m)#.*$','',data.decode()).strip()
 match=re.fullmatch(r'/var/log/freeradius/radius\.log\s*\{([^{}]*)\}',text)
 allowed=r'(daily|weekly|monthly|missingok|notifempty|compress|nocompress|delaycompress|copytruncate|rotate\s+\d+|(?:maxsize|size|minsize)\s+\d+[kKMGT]?)'
 if not match or not all(not line.strip() or re.fullmatch(allowed,line.strip()) for line in match[1].splitlines()):raise RuntimeError('Custom native policy preserved; review required')
 if dry_run:return
 (state/'native-policy.before').write_bytes(data);os.chmod(str(state/'native-policy.before'),0o600)
 owned.write_text(json.dumps(dict(path=str(path),sha256=hashlib.sha256(data).hexdigest())))
 temp=path.with_name(path.name+'.suite-next');temp.write_bytes(MARKER);os.chmod(str(temp),0o644);os.replace(str(temp),str(path))

def restore_policy(state):
 owned=state/'native-policy.json'
 if not owned.exists():return
 saved=json.loads(owned.read_text());path=Path(saved['path']);before=(state/'native-policy.before').read_bytes()
 if path.read_bytes()!=MARKER or hashlib.sha256(before).hexdigest()!=saved['sha256']:raise RuntimeError('Native policy changed; automatic restore refused')
 temp=path.with_name(path.name+'.suite-next');temp.write_bytes(before);os.chmod(str(temp),0o644);os.replace(str(temp),str(path));owned.unlink()

def compress_one(directory,exclude):
 opened=open_inodes()
 for path in sorted(directory.iterdir()):
  match=PATTERN.fullmatch(path.name)
  if not match or match[3] or path.name==exclude or path.is_symlink():continue
  st=regular(path)
  if time.time()-st.st_mtime<86400 or (st.st_dev,st.st_ino) in opened:continue
  # Conservative worst case space, at most one archive per hourly invocation.
  if shutil.disk_usage(str(directory)).free<st.st_size+268435456:return None
  dest=path.with_name(path.name+'.gz');temp=path.with_name(path.name+'.compressing')
  if dest.exists() or temp.exists():continue
  with path.open('rb') as source:
   fcntl.flock(source,fcntl.LOCK_EX|fcntl.LOCK_NB)
   with temp.open('xb') as raw:
    os.chmod(str(temp),st.st_mode&0o777);os.chown(str(temp),st.st_uid,st.st_gid)
    with gzip.GzipFile(filename=path.name,mode='wb',compresslevel=1,fileobj=raw) as gz:shutil.copyfileobj(source,gz,1024*1024)
   current=path.stat()
   if (current.st_dev,current.st_ino,current.st_size,current.st_mtime)!=(st.st_dev,st.st_ino,st.st_size,st.st_mtime):temp.unlink();return None
   os.utime(str(temp),(st.st_atime,st.st_mtime));os.replace(str(temp),str(dest));path.unlink();return dest.name
 return None

def main():
 parser=argparse.ArgumentParser();parser.add_argument('--bridge',required=True);parser.add_argument('--state',default='/var/lib/mka-suite-radius-retention');parser.add_argument('--preview-only',action='store_true');args=parser.parse_args()
 state=Path(args.state)
 if state.is_symlink():raise RuntimeError('Symbolic state directory refused')
 state.mkdir(mode=0o750,parents=True,exist_ok=True)
 os.chown(str(state),0,pwd.getpwnam("www-data").pw_gid)
 os.chmod(str(state),0o750)
 with (state/'run.lock').open('a') as lock:
  try:fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
  except BlockingIOError:return
  def bridge(action,payload=None):
   p=subprocess.run(['php',args.bridge,action],input=None if payload is None else json.dumps(payload).encode(),stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=15)
   if p.returncode:raise RuntimeError('Dashboard retention bridge unavailable')
   return json.loads(p.stdout)
  cfg=bridge('read');directory=Path('/var/log/freeradius');regular(directory/'radius.log')
  items=candidates(directory,cfg['days']);report=dict(days=cfg['days'],revision=cfg['revision'],generated_at=int(time.time()),files=items,free_bytes=shutil.disk_usage(str(directory)).free,enabled=bool(cfg['enabled']))
  if args.preview_only:
   try:
    adopt_policy(state,dry_run=True)
    process=radius_process()
    check=subprocess.run([process[1],'-C'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,timeout=30)
    if check.returncode:raise RuntimeError('FreeRADIUS configuration validation failed; native rotation preserved')
   except Exception as e:report['error']=str(e)
   bridge('report',report);return
  try:
   if not cfg['enabled']:
    restore_policy(state);adopt_policy(state,dry_run=True)
   else:
    if (state/'blocked').exists():raise RuntimeError('Previous rotation requires review; archives preserved')
    if bridge('read')!=cfg:raise RuntimeError('Configuration changed before activation')
    adopt_policy(state)
    st=regular(directory/'radius.log');today=datetime.date.today().isoformat();marker=state/'last-rotation.json'
    last=json.loads(marker.read_text()) if marker.exists() else {}
    rotated=None
    if st.st_size>=20*1024*1024 or (last.get('day')!=today and st.st_size):
     try:rotated=rotate(directory,state)
     except Exception:(state/'blocked').touch();raise
     marker.write_text(json.dumps(dict(day=today,archive=rotated)))
    if bridge('read')!=cfg:raise RuntimeError('Configuration changed; archive deletion deferred')
    report['removed']=delete_archives(directory,items)
    compression=state/'last-compress'
    if not compression.exists() or time.time()-compression.stat().st_mtime>=3600:
     report['compressed']=compress_one(directory,rotated);compression.touch()
    report['rotated']=rotated
  except Exception as e:report['error']=str(e)
  bridge('report',report)
if __name__=='__main__':main()
