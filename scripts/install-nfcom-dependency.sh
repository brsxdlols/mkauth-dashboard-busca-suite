#!/usr/bin/env bash
set -euo pipefail
admin="${1:-/opt/mk-auth/admin}"
backup="${2:?Informe o diretorio de backup}"
if [ "$admin" != /opt/mk-auth/admin ]; then
  echo '[nfcom] Destino alternativo: pacote oficial nao executado (destino fixo /opt/mk-auth/admin).'
  exit 0
fi
mkdir -p "$backup"
chmod 0700 "$backup"
# Older MK-AUTH releases do not provide the native NFCom model. Do not
# fabricate fiscal layouts or touch a previously installed addon in that case.
native_model="$(dirname "$admin")/print_pdf/nfcom/modelo01"
if [ ! -d "$native_model" ]; then
  echo '[aviso] NFCom nativo ausente neste MK-AUTH; addon NFCom nao instalado/atualizado. Arquivos existentes preservados; Suite continua.'
  printf '%s\n' 'skipped: native NFCom model unavailable; existing addon preserved' > "$backup/nfcom-status"
  echo '[nfcom] Instalando/atualizando somente DICI e Relatorio de Trafego pelo instalador oficial.'
  curl --fail --silent --show-error --location --retry 3 --connect-timeout 15 --max-time 120 \
    'https://raw.githubusercontent.com/brsxdlols/mkauth-dici/main/install.sh' -o "$backup/install-dici.download"
  tr -d '\r' < "$backup/install-dici.download" > "$backup/install-dici.sh"
  chmod 0600 "$backup/install-dici.sh"
  sh -n "$backup/install-dici.sh"
  if ! sh "$backup/install-dici.sh" > "$backup/install.log" 2>&1; then
    echo "[erro] DICI/Trafego nao concluido; consulte $backup/install.log. NFCom preservado." >&2
    exit 1
  fi
  test -s "$admin/addons/dici/.installed-version" || { echo '[erro] Versao instalada do DICI ausente.' >&2; exit 1; }
  tr -d '\r' < "$admin/addons/dici/.installed-version" > "$backup/dici-installed-version"
  echo "[nfcom] DICI e Relatorio de Trafego instalados; NFCom ignorado por ausencia do recurso nativo. Log: $backup/install.log"
  exit 0
fi
url='https://raw.githubusercontent.com/brsxdlols/mkauth-gerador-nfcom/main/install-all.sh'
echo '[nfcom] Instalando/atualizando NFCOM, DICI e Relatorio de Trafego pelos instaladores oficiais.'
curl --fail --silent --show-error --location --retry 3 --connect-timeout 15 --max-time 120 "$url" -o "$backup/install-all.download"
tr -d '\r' < "$backup/install-all.download" > "$backup/install-all.sh"
chmod 0600 "$backup/install-all.sh"
sh -n "$backup/install-all.sh"
if ! sh "$backup/install-all.sh" > "$backup/install.log" 2>&1; then
  echo "[erro] Pacote NFCOM/DICI/Trafego nao concluido; consulte $backup/install.log. Os backups oficiais foram preservados." >&2
  exit 1
fi
version="$(tr -d '\r\n' < "$admin/addons/gerador_nf_dici/.installed-version")"
for required in print_xml.php nfcom_xml_render.php nfcom_pagination.php print/nota.html print/topo.html; do
  test -s "$admin/addons/gerador_nf_dici/$required" || { echo "[erro] Pacote NFCOM XML incompleto: $required" >&2; exit 1; }
done
printf '%s\n' "$version" > "$backup/nfcom-installed-version"
echo "[nfcom] Versao confirmada: $version; DANFE-COM XML no servidor e PDF na listagem."
python3 "$(dirname "${BASH_SOURCE[0]}")/install-nfcom-menu.py" "$admin"
echo "[nfcom] NFCOM, DICI e Relatorio de Trafego instalados. Log: $backup/install.log"
