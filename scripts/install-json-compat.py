#!/usr/bin/env python3
"""Migrate suite JSON calls, including separately installed RADIUS variants."""
import os,pathlib,shutil,subprocess,sys,tempfile
PATHS=['addons/busca_inteligente/additional_connection_api.php', 'addons/busca_inteligente/agenda_settings_api.php', 'addons/busca_inteligente/attendance_api.php', 'addons/busca_inteligente/client_connection_status.php', 'addons/busca_inteligente/client_invoices_api.php', 'addons/busca_inteligente/client_support_api.php', 'addons/busca_inteligente/client_update_history_api.php', 'addons/busca_inteligente/connection_reasons.php', 'addons/busca_inteligente/installation_schedule_api.php', 'addons/busca_inteligente/invoice_notes_api.php', 'addons/busca_inteligente/live_client_states.php', 'addons/busca_inteligente/priority_colors_api.php', 'addons/busca_inteligente/ticket_schedule_api.php', 'addons/busca_inteligente/visit_agenda_api.php', 'addons/busca_inteligente/visit_reminders_api.php', 'addons/client_equipment/api.php', 'addons/dashboard/client_suggestions.php', 'addons/dashboard/installation_alert.php', 'addons/dashboard/ip_conflicts.php', 'addons/dashboard/multi_client_plans.php', 'addons/dashboard/payment_events.php', 'addons/dashboard/section_installations.php', 'addons/graf_faturamento/graf_bairro_cli.php', 'addons/graf_faturamento/graf_cidade_cli.php', 'addons/graf_faturamento/graf_ramal.php', 'addons/graf_faturamento/graf_ramal_cli.php', 'addons/radius/client_status.php', 'addons/radius/connection_settings_api.php', 'addons/radius/live.php', 'addons/radius/logs_data.php', 'addons/rel_clientes/report_model.php', 'addons/rel_cli_offline/mapa.php', 'addons/shared/connection_settings.php', 'addons/radius/connection_settings_model.php']

def call_end(text,pos):
 depth=0;quote=None;escaped=False
 for i in range(pos,len(text)):
  c=text[i]
  if quote:
   if escaped:escaped=False
   elif c=='\\':escaped=True
   elif c==quote:quote=None
  elif c in ('"',"'"):quote=c
  elif c=='(':depth+=1
  elif c==')':
   depth-=1
   if depth==0:return i+1
 raise RuntimeError('JSON PHP call nao reconhecida; arquivo preservado.')

def migrate(raw,shared=False):
 import re
 text=raw.decode('latin-1');edits=[];emergency='BF-JSON-COMPAT-FIX-v1' in text
 for m in re.finditer(r'\bjson_encode\s*\(',text):
  end=call_end(text,text.index('(',m.start()));call=text[m.start():end]
  if 'JSON_INVALID_UTF8_SUBSTITUTE' not in call and not emergency:continue
  call=call.replace("(defined('JSON_INVALID_UTF8_SUBSTITUTE')?constant('JSON_INVALID_UTF8_SUBSTITUTE'):0)",'mka_json_utf8_flag()').replace('JSON_INVALID_UTF8_SUBSTITUTE','mka_json_utf8_flag()')
  response=bool(re.search(r'echo\s*$',text[max(0,m.start()-12):m.start()]))
  hashed=bool(re.search(r"hash\(\s*['\"]sha256['\"]\s*,\s*$",text[max(0,m.start()-32):m.start()]))
  name='mka_json_required' if hashed else ('mka_json_response' if response else 'mka_json_encode')
  call=re.sub(r'^json_encode\s*\(',name+'(',call,count=1)
  edits.append((m.start(),end,call))
 if not edits:return raw
 for a,b,value in reversed(edits):text=text[:a]+value+text[b:]
 if 'json_compat.php' not in text:
  if not text.startswith('<?php'):raise RuntimeError('PHP header nao reconhecido; arquivo preservado.')
  text=text[:5]+"\nrequire_once __DIR__.'/"+('' if shared else '../shared/')+"json_compat.php';\n"+text[5:]
 return text.encode('latin-1')

def install(admin,backup):
 admin=pathlib.Path(admin);backup=pathlib.Path(backup);staged=[];applied=[]
 try:
  for rel in PATHS:
   p=admin/rel
   if not p.is_file():continue
   if p.is_symlink():raise RuntimeError('Arquivo JSON simbolico; preservado.')
   before=p.read_bytes();after=migrate(before,p.parent.name=='shared')
   if before==after:continue
   fd,name=tempfile.mkstemp(prefix='.'+p.name+'.json-',suffix='.php',dir=str(p.parent));temp=pathlib.Path(name)
   with os.fdopen(fd,'wb') as f:f.write(after)
   staged.append((p,temp,before));subprocess.run(['php','-l',str(temp)],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE)
  for p,temp,before in staged:
   if p.read_bytes()!=before:raise RuntimeError('Arquivo alterado durante migracao JSON; operacao interrompida.')
   saved=backup/p.relative_to(admin);saved.parent.mkdir(parents=True,exist_ok=True);os.chmod(backup,0o700);shutil.copy2(str(p),str(saved))
   st=p.stat();os.chmod(str(temp),st.st_mode&0o777)
   if hasattr(os,'chown'):os.chown(str(temp),st.st_uid,st.st_gid)
   os.replace(str(temp),str(p));applied.append((p,saved))
 except Exception:
  for p,saved in reversed(applied):shutil.copy2(str(saved),str(p))
  raise
 finally:
  for p,temp,before in staged:
   if temp.exists():temp.unlink()
 print('[OK] Compatibilidade JSON: %d arquivos atualizados; codigo especifico de cada addon preservado.'%len(applied))
if __name__=='__main__':install(sys.argv[1],sys.argv[2])
