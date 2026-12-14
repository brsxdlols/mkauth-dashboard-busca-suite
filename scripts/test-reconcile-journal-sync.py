#!/usr/bin/env python3
import importlib.util,json,os,subprocess,sys,tempfile,unittest
from pathlib import Path
spec=importlib.util.spec_from_file_location('sync',Path(__file__).with_name('mkauth_radius_journal_sync.py'));m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class Sync(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory();self.root=Path(self.tmp.name);os.chmod(str(self.root),0o700)
  self.file=self.root/'reopen-rollback-20261213.jsonl';self.file.write_text('fixture');self.file.chmod(0o600)
 def tearDown(self):self.tmp.cleanup()
 def test_sync_applied(self):m.synchronize(self.root,str(self.file));self.assertEqual(self.file.read_text(),'fixture')
 def test_sync_pending(self):
  directory=self.root/'journal-pending';directory.mkdir(mode=0o700);path=directory/('a'*64+'.json');path.write_text('fixture');path.chmod(0o600);m.synchronize(self.root,str(path))
 def test_unknown_path_refused(self):
  with self.assertRaises(RuntimeError):m.synchronize(self.root,str(self.root/'database.ibd'))
 def test_symlink_refused(self):
  outside=self.root/'native';outside.write_text('preserved');self.file.unlink();self.file.symlink_to(outside)
  with self.assertRaises(OSError):m.synchronize(self.root,str(self.file))
  self.assertEqual(outside.read_text(),'preserved')
 def test_unsafe_mode_refused(self):
  self.file.chmod(0o644)
  with self.assertRaises(RuntimeError):m.synchronize(self.root,str(self.file))
 def test_hardlink_refused(self):
  os.link(str(self.file),str(self.root/'alias'))
  with self.assertRaises(RuntimeError):m.synchronize(self.root,str(self.file))
 def test_protocol_and_eof(self):
  request=json.dumps({'path':str(self.file)})+'\n'
  result=subprocess.run([sys.executable,str(Path(m.__file__)),'--root',str(self.root)],input=request*2,stdout=subprocess.PIPE,stderr=subprocess.PIPE,universal_newlines=True,timeout=5)
  self.assertEqual(result.returncode,0);self.assertEqual(result.stdout,'READY\nOK\nOK\n')
 def test_protocol_refuses_foreign(self):
  result=subprocess.run([sys.executable,str(Path(m.__file__)),'--root',str(self.root)],input=json.dumps({'path':'/var/lib/mysql/native.ibd'})+'\n',stdout=subprocess.PIPE,stderr=subprocess.PIPE,universal_newlines=True,timeout=5)
  self.assertEqual(result.stdout,'READY\nERR\n')
if __name__=='__main__':unittest.main()
