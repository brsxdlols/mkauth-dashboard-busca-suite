import pathlib,importlib.util,unittest,tempfile
from unittest import mock
p=pathlib.Path(__file__).with_name('install-admin-session-compat.py');s=importlib.util.spec_from_file_location('sessionmigration',p);m=importlib.util.module_from_spec(s);s.loader.exec_module(m)
class Tests(unittest.TestCase):
 def test_native_order_and_encoding(self):
  raw=b"<?php include('addons.class.php');session_name('mka');session_start();if(!isset($_SESSION['MKA_Logado']))exit('denied'); ?>LATIN \xe3"
  after=m.migrate(raw);self.assertIn(b'LATIN \xe3',after);self.assertNotIn(b'session_name',after);self.assertNotIn(b'session_start()',after);self.assertLess(after.index(b'begin_native'),after.index(b"require_once __DIR__.'/addons.class.php'"));self.assertIn(b'end_native',after);self.assertEqual(m.migrate(after),after)
 def test_unknown_loader_preserved(self):self.assertRaises(RuntimeError,m.migrate,b"<?php session_name('mka'); vendor_custom_loader();")
 def test_transaction(self):
  with tempfile.TemporaryDirectory() as tmp:
   root=pathlib.Path(tmp);p=root/m.PATHS[0];p.parent.mkdir(parents=True);raw=b"<?php include('addons.class.php');session_name('mka'); ?>";p.write_bytes(raw)
   with mock.patch.object(m.subprocess,'run',side_effect=RuntimeError('lint')):self.assertRaises(RuntimeError,m.install,root,root/'backup')
   self.assertEqual(p.read_bytes(),raw)
if __name__=='__main__':unittest.main()
