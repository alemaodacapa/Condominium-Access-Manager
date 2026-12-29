#!/usr/bin/env bash
# ============================================================
# PortariaProTech – Deploy via SSH (Hostinger)
# Uso:  ./deploy.sh u103709884@portariaprotech.com.br -p 65002
#   ou com alias do ~/.ssh/config:
#   ./deploy.sh hostinger-portariaprotech
# Requisitos: ssh, rsync (ou scp como fallback), chave registrada
# na Hostinger (Segurança -> Chaves SSH).
# ============================================================
set -euo pipefail

TARGET="${1:-${SSH_TARGET:-}}"
PORT="${2:-${SSH_PORT:-65002}}"
REMOTE_DIR="${REMOTE_DIR:-domains/portariaprotech.com.br/public_html}"

if [ -z "$TARGET" ]; then
  echo "Uso: $DEPLOY <user@host> [porta]"
  echo "Ex.: $DEPLOY uXXXXX@portariaprotech.com.br 65002"
  exit 1
fi

# Detecta se o alvo é um alias do ~/.ssh/config (não tem @ nem IP)
if [[ "$TARGET" != *"@"* ]]; then
  SSH_ARGS=(-o BatchMode=yes -i "$HOME/.ssh/portariaprotech_ed25519")
else
  SSH_ARGS=(-o BatchMode=yes -i "$HOME/.ssh/portariaprotech_ed25519" -p "$PORT")
fi

echo "==> Testando conexão SSH com $TARGET ..."
if ! ssh "${SSH_ARGS[@]}" "$TARGET" 'echo OK - autenticado como $(whoami) em $(hostname)'; then
  cat <<'EOF'
ERRO: não foi possível conectar. Checklist:
 1) A porta SSH está correta? Painel Hostinger -> Site -> Detalhes -> SSH (geralmente 65002)
 2) O usuário SSH está correto? (ex.: u103709884)
 3) A chave pública foi adicionada em hPanel -> Segurança -> Chaves SSH?
 4) O domínio já aponta para os nameservers da Hostinger?
EOF
  exit 1
fi

echo "==> Enviando arquivos (sem segredos/ignored) ..."
EXCLUDES=(--exclude '.git' --exclude 'config/config.local.php' --exclude 'uploads/residents/*' \
          --exclude 'uploads/visitors/*' --exclude 'uploads/services/*' --exclude 'uploads/packages/*' \
          --exclude 'uploads/general/*')

if command -v rsync >/dev/null 2>&1; then
  if [[ "$TARGET" == *"@"* ]]; then
    rsync -az --delete-after "${EXCLUDES[@]}" -e "ssh ${SSH_ARGS[*]}" ./ "$TARGET:$REMOTE_DIR/"
  else
    rsync -az --delete-after "${EXCLUDES[@]}" -e "ssh ${SSH_ARGS[*]}" ./ "$TARGET:$REMOTE_DIR/"
  fi
else
  tar --exclude='.git' --exclude='config/config.local.php' -czf - . | \
    ssh "${SSH_ARGS[@]}" "$TARGET" "cd $REMOTE_DIR && tar -xzf -"
fi

echo "==> Pós-deploy no servidor ..."
ssh "${SSH_ARGS[@]}" "$TARGET" bash -s <<REMOTE
set -e
cd "$REMOTE_DIR"
# Permissões corretas
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 775 uploads uploads/* 2>/dev/null || true
# Cria config.local.php se ainda não existir (preencha as credenciais do MySQL no hPanel)
if [ ! -f config/config.local.php ]; then
  cp config/config.local.example.php config/config.local.php
  echo 'AVISO: edite config/config.local.php com as credenciais do banco criado no hPanel!'
fi
echo 'Deploy concluído em $(date)'
REMOTE

echo "==> Pronto. Acesse https://portariaprotech.com.br"
