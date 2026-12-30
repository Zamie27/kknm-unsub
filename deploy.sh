#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
APP_CONTAINER="kknm-app"
NGINX_CONTAINER="kknm-nginx"
BRANCH="${1:-main}"
LOG_DIR="$APP_DIR/storage/logs"
mkdir -p "$LOG_DIR"
LOG_FILE="$LOG_DIR/deploy-$(date +%Y%m%d-%H%M%S).log"

# Stream semua output (stdout + stderr) ke terminal DAN simpan ke file log
exec > >(tee -a "$LOG_FILE") 2>&1

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m'

log_step() {
    echo -e "\n${CYAN}[$(date '+%H:%M:%S')] [$1] $2${NC}"
}

log_ok() {
    echo -e "${GREEN}[$(date '+%H:%M:%S')] [OK] $1${NC}"
}

log_warn() {
    echo -e "${YELLOW}[$(date '+%H:%M:%S')] [WARN] $1${NC}"
}

on_error() {
    local exit_code=$?
    local line_no=$1
    local cmd=$2
    echo -e "\n${RED}============================================================${NC}"
    echo -e "${RED}[ERROR] Deploy GAGAL pada baris $line_no (exit code: $exit_code)${NC}"
    echo -e "${RED}[ERROR] Perintah gagal: $cmd${NC}"
    echo -e "${YELLOW}[INFO] Status container saat ini:${NC}"
    docker compose -f "$APP_DIR/docker-compose.yml" ps || true
    echo -e "${YELLOW}[INFO] 20 baris terakhir log container ($APP_CONTAINER):${NC}"
    docker logs --tail 20 "$APP_CONTAINER" 2>&1 || true
    echo -e "${YELLOW}[INFO] Log lengkap tersimpan di: $LOG_FILE${NC}"
    echo -e "${RED}============================================================${NC}"
    exit "$exit_code"
}

trap 'on_error $LINENO "$BASH_COMMAND"' ERR

echo -e "${CYAN}============================================================${NC}"
echo -e "${CYAN}  AUTO DEPLOY KKNM-UNSUB (Branch: $BRANCH)${NC}"
echo -e "${CYAN}  Direktori : $APP_DIR${NC}"
echo -e "${CYAN}  File Log  : $LOG_FILE${NC}"
echo -e "${CYAN}============================================================${NC}"

# 1. Pull kode terbaru dari GitHub
log_step "1/7" "Mengambil kode terbaru dari origin/$BRANCH..."
BEFORE_COMMIT=$(git -C "$APP_DIR" rev-parse --short HEAD 2>/dev/null || echo "none")
git -C "$APP_DIR" fetch origin "$BRANCH"
git -C "$APP_DIR" reset --hard "origin/$BRANCH"
AFTER_COMMIT=$(git -C "$APP_DIR" rev-parse --short HEAD)
log_ok "Kode diperbarui: $BEFORE_COMMIT -> $AFTER_COMMIT ($(git -C "$APP_DIR" log -1 --pretty=%s))"

# 2. Pastikan container Docker aktif
log_step "2/7" "Memastikan container Docker ($APP_CONTAINER & $NGINX_CONTAINER) berjalan..."
docker compose -f "$APP_DIR/docker-compose.yml" up -d
docker compose -f "$APP_DIR/docker-compose.yml" ps

# 3. Install dependensi PHP (Composer)
log_step "3/7" "Menginstall dependensi Composer (--no-dev)..."
docker exec "$APP_CONTAINER" composer install --no-dev --optimize-autoloader --no-interaction
log_ok "Composer dependencies selesai."

# 4. Install dependensi JS & Build aset frontend (Vite + Vue + Inertia)
log_step "4/7" "Menginstall dependensi NPM & build frontend..."
docker exec "$APP_CONTAINER" sh -c "npm ci --prefer-offline || npm install"
docker exec "$APP_CONTAINER" npm run build
log_ok "Build frontend selesai."

# 5. Jalankan migrasi database
log_step "5/7" "Menjalankan database migration (--force)..."
docker exec "$APP_CONTAINER" php artisan migrate --force
log_ok "Migrasi database selesai."

# 6. Clear & Cache konfigurasi Laravel + perbaiki permission storage
log_step "6/7" "Membersihkan & melakukan cache konfigurasi Laravel..."
docker exec "$APP_CONTAINER" php artisan optimize:clear
docker exec "$APP_CONTAINER" php artisan config:cache
docker exec "$APP_CONTAINER" php artisan route:cache
docker exec "$APP_CONTAINER" php artisan view:cache
docker exec "$APP_CONTAINER" php artisan event:cache
docker exec "$APP_CONTAINER" sh -c "chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwx storage bootstrap/cache" || log_warn "Lewati chown www-data (cek user container)."
log_ok "Cache & permission selesai."

# 7. Verifikasi akhir
log_step "7/7" "Verifikasi status container & endpoint lokal..."
docker compose -f "$APP_DIR/docker-compose.yml" ps
if command -v curl >/dev/null 2>&1; then
    HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000 || echo "000")
    echo "[INFO] HTTP Check http://127.0.0.1:8000 -> Status: $HTTP_CODE"
fi

echo -e "\n${GREEN}============================================================${NC}"
echo -e "${GREEN}  DEPLOY SELESAI SUKSES! Commit: $AFTER_COMMIT${NC}"
echo -e "${GREEN}  Log tersimpan di: $LOG_FILE${NC}"
echo -e "${GREEN}============================================================${NC}"
