#!/usr/bin/env python3
import re,unittest
from pathlib import Path
from reconcile_scope import patch_reconcile_scope,OLD_SCOPE
class ScopePatch(unittest.TestCase):
 def setUp(self):
  self.installer=Path(__file__).with_name('install-radius-reconcile.sh').read_text()
  self.runtime=re.search(r"<<'PHP'\n(.*?)\nPHP\n",self.installer,re.S)[1]
 def test_idempotent(self):self.assertEqual(patch_reconcile_scope(self.runtime,self.installer),self.runtime)
 def test_known_upgrade(self):
  text=self.runtime;a=text.index('    // mka-owner-snapshot-v1:');b=text.index('    // END mka-owner-snapshot-v1',a)+len('    // END mka-owner-snapshot-v1');text=text[:a]+'    offline_guard($db, $router, $active, $apply, $onlyLogin, $stats);'+text[b:]
  a=text.index('        if (!mka_reconcile_is_owned($login))');b=text.index("        $stats['active_seen']++;",a);text=text[:a]+text[b:]
  self.assertEqual(patch_reconcile_scope(text,self.installer),self.runtime)
 def test_pilot_upgrade(self):
  text=self.runtime;a=text.index('    // mka-owner-snapshot-v1:');b=text.index('    // END mka-owner-snapshot-v1',a)+len('    // END mka-owner-snapshot-v1');text=text[:a]+OLD_SCOPE+text[b:]
  self.assertEqual(patch_reconcile_scope(text,self.installer),self.runtime)
 def test_unknown(self):
  with self.assertRaises(ValueError):patch_reconcile_scope('<?php // provider custom',self.installer)
 def test_partial(self):
  with self.assertRaises(ValueError):patch_reconcile_scope(self.runtime.replace('if (!mka_reconcile_is_owned($login))','if (false)',1),self.installer)
if __name__=='__main__':unittest.main()
