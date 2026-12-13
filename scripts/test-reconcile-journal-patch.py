#!/usr/bin/env python3
import re,unittest
from pathlib import Path
from reconcile_journal import patch_reconcile_journal,OLD_HEADER,NEW_HEADER,LEGACY_HEADER,OLD_RESULT,NEW_RESULT
class Patch(unittest.TestCase):
 def test_current(self):
  source=Path(__file__).with_name('install-radius-reconcile.sh').read_text()
  runtime=re.search(r"<<'PHP'\n(.*?)\nPHP\n",source,re.S)[1]
  self.assertEqual(patch_reconcile_journal(runtime),runtime)
 def test_known_headers(self):
  for header in (OLD_HEADER,LEGACY_HEADER):
   updated=patch_reconcile_journal(header+OLD_RESULT)
   self.assertIn('mka_journal_prepare($rollbackFile',updated)
   self.assertIn(NEW_RESULT,updated)
   self.assertEqual(patch_reconcile_journal(updated),updated)
 def test_unknown(self):
  with self.assertRaises(ValueError):patch_reconcile_journal('<?php // custom')
 def test_partial(self):
  with self.assertRaises(ValueError):patch_reconcile_journal(NEW_HEADER+OLD_RESULT)
if __name__=='__main__':unittest.main()
