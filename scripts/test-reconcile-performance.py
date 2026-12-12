#!/usr/bin/env python3
import importlib.util,pathlib,re,unittest
from reconcile_performance import patch_reconcile_performance
ROOT=pathlib.Path(__file__).resolve().parent
class Tests(unittest.TestCase):
 def setUp(self):
  self.source=(ROOT/'install-radius-reconcile.sh').read_text()
  self.current=re.search(r"<<'PHP'\n(.*?)\nPHP\n",self.source,re.S).group(1)
 def test_idempotent(self):self.assertEqual(patch_reconcile_performance(self.current,self.source),self.current)
 def test_unknown_preserved(self):
  with self.assertRaises(ValueError):patch_reconcile_performance('<?php // unknown provider runtime',self.source)
 def test_custom_auth_preserved(self):
  custom=self.current.replace("$this->findRet($reply)","$this->findRet(array())",1)
  with self.assertRaisesRegex(ValueError,'Customized RouterOS'):patch_reconcile_performance(custom,self.source)
 def legacy_worker(self):
  # Reconstruct the recognized old lookup and runtime anchors from current template.
  from reconcile_performance import LEGACY_ONLINE
  text=self.current
  a=text.index('// mka-batch-open-v1');b=text.index('function log_line(',a);text=text[:a]+text[b:]
  a=text.index('    $openStmt = $db->prepare(');b=text.index('    foreach ($active as $ppp) {',a);text=text[:a]+text[b:]
  a=text.index('        $online = mka_reconcile_open_find(');b=text.index('        if ($online) {',a);text=text[:a]+LEGACY_ONLINE+text[b:]
  a=text.index('$batchCollationRows = array();');b=text.index('foreach ($nasRows as $nas) {',a);text=text[:a]+text[b:]
  a=text.index("$stats['duration_seconds'] =");b=text.index('$status = array(',a);text=text[:a]+text[b:]
  text=text.replace('$mkaReconcileStarted = microtime(true);\n','').replace('$mka_reconcile_query_count = 0;\n','')
  text=text.replace('mka_reconcile_execute($stmt)','$stmt->execute()').replace('mka_reconcile_query($db, ','$db->query(')
  text=text.replace("'api_port' => (int)(getenv('API_PORT') ?: 8728)","'api_port' => 19000")
  return text
 def test_no_template_replacement(self):
  text=self.legacy_worker()
  result=patch_reconcile_performance(text,self.source)
  self.assertIn("'api_port' => 19000",result)
  self.assertIn('$online = mka_reconcile_open_find(',result)
  self.assertEqual(result.count('function mka_reconcile_open_index('),1)
  self.assertEqual(result.count('$batchCollationRows = array();'),1)
  self.assertEqual(result.count('$mkaReconcileStarted = microtime(true);'),1)
 def test_provider_fast_path_replaced_as_a_whole(self):
  from reconcile_performance import LEGACY_ONLINE
  block=(ROOT/'fixtures/reconcile-bf-online-v25.txt').read_text()
  text=self.legacy_worker().replace(LEGACY_ONLINE,block,1)
  result=patch_reconcile_performance(text,self.source)
  self.assertNotIn('BF-RADIUS-PERFORMANCE-V2.5',result)
  self.assertNotIn('WHERE username = ?',result)
  self.assertIn('$online = mka_reconcile_open_find(',result)
  self.assertIn("'api_port' => 19000",result)
  altered=text.replace('Indexed fast path with original normalization.','Provider customization.',1)
  with self.assertRaisesRegex(ValueError,'Unknown provider lookup'):patch_reconcile_performance(altered,self.source)
 def test_previous_official_identity_upgrade(self):
  from reconcile_performance import LEGACY_ONLINE,IDENTITY_V1_ONLINE
  old=self.legacy_worker().replace(LEGACY_ONLINE,IDENTITY_V1_ONLINE,1)
  result=patch_reconcile_performance(old,self.source)
  self.assertIn('$online = mka_reconcile_open_find(',result)
  self.assertNotIn('AND COALESCE(acctupdatetime,acctstarttime) >= DATE_SUB(NOW(),INTERVAL 3 MINUTE)',result)
  self.assertEqual(patch_reconcile_performance(result,self.source),result)
 def test_unknown_variant_of_previous_lookup_refused(self):
  from reconcile_performance import LEGACY_ONLINE,IDENTITY_V1_ONLINE
  old=self.legacy_worker().replace(LEGACY_ONLINE,IDENTITY_V1_ONLINE.replace('INTERVAL 3 MINUTE','INTERVAL 4 MINUTE'),1)
  with self.assertRaisesRegex(ValueError,'Unknown online lookup'):patch_reconcile_performance(old,self.source)
 def test_previous_official_header_without_umask(self):
  from reconcile_performance import LEGACY_ONLINE,IDENTITY_V1_ONLINE
  old=self.legacy_worker().replace(LEGACY_ONLINE,IDENTITY_V1_ONLINE,1).replace('umask(0077);\n','',1)
  result=patch_reconcile_performance(old,self.source)
  self.assertEqual(result.count('umask(0077);'),1)
  self.assertIn('$online = mka_reconcile_open_find(',result)
  self.assertEqual(patch_reconcile_performance(result,self.source),result)
 def test_provider_umask_not_overridden(self):
  old=self.legacy_worker().replace('umask(0077);','umask(0027);',1)
  with self.assertRaisesRegex(ValueError,'Unknown runtime'):patch_reconcile_performance(old,self.source)
if __name__=='__main__':unittest.main()
