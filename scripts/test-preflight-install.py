#!/usr/bin/env python3
"""Isolated filesystem only; never install a timer or run server diagnostics."""
import importlib.util,pathlib,tempfile,unittest
from unittest.mock import patch
HERE=pathlib.Path(__file__).resolve().parent
spec=importlib.util.spec_from_file_location('preflight_install',HERE/'install-preflight-audit.py');module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)
class Tests(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory();self.addCleanup(self.tmp.cleanup);self.base=pathlib.Path(self.tmp.name);self.root=self.base/'root';self.root.mkdir();self.backup=self.base/'backup'
 def test_install_repeat_and_rollback(self):
  module.install(self.root,self.backup)
  worker=self.root/module.FILES[0];before=worker.read_bytes();stamp=worker.stat().st_mtime_ns
  for name in module.FILES:self.assertEqual((self.root/name).stat().st_mode&0o7777,0o700)
  module.install(self.root,self.base/'repeat');self.assertEqual(worker.read_bytes(),before);self.assertEqual(worker.stat().st_mtime_ns,stamp)
  self.assertFalse((self.root/'etc/cron.d').exists());self.assertFalse((self.root/'etc/sudoers.d').exists())
  module.restore(self.root,self.backup)
  for name in module.FILES:self.assertFalse((self.root/name).exists())
 def test_custom_alias_refused(self):
  path=self.root/module.FILES[1];path.parent.mkdir(parents=True);path.write_text('#!/bin/sh\necho custom\n')
  with self.assertRaises(RuntimeError):module.install(self.root,self.backup)
  self.assertIn('custom',path.read_text());self.assertFalse((self.root/module.FILES[0]).exists())
 def test_modified_install_refuses_rollback(self):
  module.install(self.root,self.backup);path=self.root/module.FILES[1];path.write_text('custom after installation')
  with self.assertRaises(RuntimeError):module.restore(self.root,self.backup)
  self.assertEqual(path.read_text(),'custom after installation')
 def test_failed_validation_restores_original_state(self):
  with patch.object(module.subprocess,'run',side_effect=RuntimeError('fixture validation failure')):
   with self.assertRaises(RuntimeError):module.install(self.root,self.backup)
  for name in module.FILES:self.assertFalse((self.root/name).exists())
  self.assertFalse(list(self.root.glob('**/*.suite-new')))
if __name__=='__main__':unittest.main()
