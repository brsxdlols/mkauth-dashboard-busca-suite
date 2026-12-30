from pathlib import Path
import importlib.util,os,tempfile
from types import SimpleNamespace
spec=importlib.util.spec_from_file_location('runtime',Path(__file__).with_name('prepare-suite-runtime.py'));module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)
with tempfile.TemporaryDirectory() as folder:
 root=Path(folder);temporary=root/'tmp';temporary.mkdir(mode=0o711);admin=root/'admin';account=SimpleNamespace(pw_uid=os.geteuid(),pw_gid=os.getegid())
 before=temporary.stat().st_mode
 first=module.prepare(admin,temporary,account);assert len(first)==6 and all(item['created'] for item in first)
 assert temporary.stat().st_mode==before
 second=module.prepare(admin,temporary,account);assert not any(item['created'] for item in second)
 for item in second:
  p=Path(item['path']);assert p.stat().st_uid==os.geteuid() and p.stat().st_mode&0o777==0o700
 target=Path(second[0]['path']);target.rmdir();outside=root/'outside';outside.mkdir();target.symlink_to(outside)
 try:module.prepare(admin,temporary,account);raise AssertionError('Symbolic path accepted')
 except RuntimeError:pass
 assert outside.stat().st_mode&0o777!=0o700
 print('PASS private runtime creation, repeated installation, parent permissions preserved and symlink refusal')
