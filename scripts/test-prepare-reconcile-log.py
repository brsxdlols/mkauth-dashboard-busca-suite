import gzip,importlib.util,tempfile,unittest
from pathlib import Path
from unittest.mock import patch
spec=importlib.util.spec_from_file_location('preparation',Path(__file__).with_name('prepare-reconcile-log.py'))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class PreparationTests(unittest.TestCase):
 def fixture(self,root):
  p=Path(root)/'var/log/mkauth_radius_ppp_reconcile.log';p.parent.mkdir(parents=True);p.write_bytes(b'Suite diagnostic only\n'*200);return p
 def test_normal_rotation_unchanged(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes();self.assertFalse(m.prepare(Path(d))['archived']);self.assertEqual(p.read_bytes(),data)
 def test_exact_archive_and_new_live_log(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes();mode=p.stat().st_mode&0o777
   result=m.prepare(Path(d),True);self.assertTrue(result['archived']);self.assertEqual(p.read_bytes(),b'');self.assertEqual(p.stat().st_mode&0o777,mode)
   self.assertEqual(gzip.decompress(Path(result['archive']).read_bytes()),data)
 def test_active_detached_writer_is_preserved_and_resumed(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes()
   with patch.object(m,'held',return_value=True):result=m.prepare(Path(d),True)
   self.assertTrue(result['deferred']);self.assertEqual(p.read_bytes(),b'')
   original=next((p.parent/'mka-suite-reconcile-recovery').glob('*.log'));self.assertEqual(original.read_bytes(),data)
   result=m.prepare(Path(d));self.assertTrue(result['archived']);self.assertEqual(gzip.decompress(Path(result['archive']).read_bytes()),data)
 def test_integrity_failure_keeps_detached_original(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes()
   with patch.object(m,'digest',side_effect=[(b'one',1),(b'two',1)]):
    with self.assertRaises(RuntimeError):m.prepare(Path(d),True)
   original=next((p.parent/'mka-suite-reconcile-recovery').glob('*.log'));self.assertEqual(original.read_bytes(),data)
   self.assertFalse(list(original.parent.glob('*.gz')))
 def test_concurrent_new_writer_is_not_overwritten(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes();real_link=m.os.link
   def link(source,target):
    if str(target)==str(p):p.write_bytes(b'new writer output');raise FileExistsError()
    return real_link(source,target)
   with patch.object(m.os,'link',side_effect=link):result=m.prepare(Path(d),True)
   self.assertEqual(p.read_bytes(),b'new writer output');self.assertEqual(gzip.decompress(Path(result['archive']).read_bytes()),data)
 def test_insufficient_compression_space_preserves_original(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);data=p.read_bytes();usage=m.shutil._ntuple_diskusage(100,99,1)
   with patch.object(m.shutil,'disk_usage',return_value=usage):
    with self.assertRaises(RuntimeError):m.prepare(Path(d),True)
   original=next((p.parent/'mka-suite-reconcile-recovery').glob('*.log'));self.assertEqual(original.read_bytes(),data)
   self.assertFalse(list(original.parent.glob('.gzip-*')))
 def test_symbolic_log_refused(self):
  with tempfile.TemporaryDirectory()as d:
   p=self.fixture(d);outside=Path(d)/'outside';outside.write_text('keep');p.unlink();p.symlink_to(outside)
   with self.assertRaises(RuntimeError):m.prepare(Path(d),True)
   self.assertEqual(outside.read_text(),'keep')
if __name__=='__main__':unittest.main()
