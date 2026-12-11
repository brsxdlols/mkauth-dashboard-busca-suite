#!/usr/bin/env bash
# Optional renderer used by the read-only ART/TRT export; no database changes.
set -uo pipefail
if [ -x /usr/bin/wkhtmltopdf ]; then
  echo '[OK] Gerador PDF ART/TRT disponivel.'
  exit 0
fi
if command -v apt-get >/dev/null 2>&1 && [ "$(id -u)" -eq 0 ]; then
  if DEBIAN_FRONTEND=noninteractive apt-get -o DPkg::Lock::Timeout=60 install -y --no-install-recommends wkhtmltopdf; then
    echo '[OK] Gerador PDF ART/TRT instalado.'
    exit 0
  fi
fi
echo '[aviso] PDF ART/TRT: wkhtmltopdf indisponivel; instale o pacote wkhtmltopdf para habilitar o download.'
exit 0
