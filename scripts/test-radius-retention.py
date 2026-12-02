import importlib.util,tempfile,os,time,json
from pathlib import Path
path=Path(__file__).with_name('radius-retention-worker.py');spec=importlib.util.spec_from_file_location('retention',str(path));m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
with tempfile.TemporaryDirectory() as tmp:
 root=Path(tmp);old=time.time()-40*86400;stamp=m.datetime.datetime.fromtimestamp(old).strftime('%Y%m%dT%H%M%S')
 def make(name,when):
  p=root/name;p.write_bytes(b'recent connection log\n');os.utime(str(p),(when,when));return p
 eligible=make('radius.log.suite-'+stamp+'-111',old)
 compressed=make('radius.log.suite-'+stamp+'-112.gz',old)
 opened=make('radius.log.suite-'+stamp+'-113',old)
 foreign=make('radius.log.1',old);active=make('radius.log',old)
 recent=make('radius.log.suite-'+m.datetime.datetime.now().strftime('%Y%m%dT%H%M%S')+'-114',old)
 link=root/('radius.log.suite-'+stamp+'-115');link.symlink_to(foreign)
 with opened.open('rb') as handle:
  items=m.candidates(root,30);assert len(items)==3
  removed=m.delete_archives(root,items);assert set(removed)=={eligible.name,compressed.name};assert opened.exists()
 assert active.exists() and foreign.exists() and recent.exists() and link.is_symlink()
 print('PASS own archive age, legacy/current/recent/symlink preservation and open-file exclusion')
 assert len(m.candidates(root,60))==0
 print('PASS configurable retention')
 # Identity swap after preview must not delete the replacement file.
 items=m.candidates(root,30);opened.rename(root/'moved');make(opened.name,old);m.delete_archives(root,items);assert opened.exists()
 print('PASS inode identity checked again at deletion')
