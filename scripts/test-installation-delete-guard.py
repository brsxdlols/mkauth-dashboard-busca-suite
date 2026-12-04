import importlib.util,pathlib,tempfile,unittest
from unittest import mock
path=pathlib.Path(__file__).with_name('install-installation-delete-guard.py');spec=importlib.util.spec_from_file_location('guard',path);m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class Tests(unittest.TestCase):
 def test_native_preserved_and_idempotent(self):
  with tempfile.TemporaryDirectory() as tmp:
   base=pathlib.Path(tmp);admin=base/'admin';(admin/'addons/shared').mkdir(parents=True);(admin/'addons/shared/installation_delete_guard.php').write_text('<?php')
   target=admin/'executar_instalacao.hhvm';original=b'<?php echo "native behavior";';target.write_bytes(original)
   with mock.patch.object(m.subprocess,'run'):m.install(admin,base/'backup')
   self.assertEqual((base/'backup'/target.name).read_bytes(),original);self.assertTrue(target.read_bytes().endswith(original[5:]));self.assertEqual(target.read_bytes().count(m.MARKER),1)
   before=target.read_bytes()
   with mock.patch.object(m.subprocess,'run'):m.install(admin,base/'second')
   self.assertEqual(target.read_bytes(),before)
 def test_incompatible_native_is_preserved(self):
  with tempfile.TemporaryDirectory() as tmp:
   base=pathlib.Path(tmp);admin=base/'admin';(admin/'addons/shared').mkdir(parents=True);(admin/'addons/shared/installation_delete_guard.php').write_text('<?php');target=admin/'executar_instalacao.hhvm';target.write_bytes(b'unsupported')
   with self.assertRaises(RuntimeError):m.install(admin,base/'backup')
   self.assertEqual(target.read_bytes(),b'unsupported')
if __name__=='__main__':unittest.main()
