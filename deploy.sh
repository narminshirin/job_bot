#!/bin/bash
# deploy.sh — jobs-bot.narmin.dev üçün ilk qurulum skripti
# İstifadə: bash deploy.sh
set -e

DOMAIN="jobs-bot.narmin.dev"
APP_DIR="/var/www/job_bot"
REPO="https://github.com/narminshirin/job_bot.git"

echo "======================================"
echo "  AzJobBot Deploy Skripti"
echo "  Domain: $DOMAIN"
echo "======================================"

# 1. Lazımlı paketlər
echo ""
echo "[1/6] Paketlər yüklənir..."
sudo apt update -q
sudo apt install -y docker.io docker-compose-plugin nginx certbot python3-certbot-nginx git

sudo systemctl enable --now docker nginx

# 2. Repo
echo ""
echo "[2/6] Repo çəkilir..."
if [ -d "$APP_DIR" ]; then
    cd "$APP_DIR" && git pull
else
    sudo git clone "$REPO" "$APP_DIR"
    sudo chown -R "$USER:$USER" "$APP_DIR"
    cd "$APP_DIR"
fi

# 3. .env
echo ""
echo "[3/6] .env faylı..."
if [ ! -f "$APP_DIR/.env" ]; then
    cp "$APP_DIR/.env.example" "$APP_DIR/.env"
    echo ""
    echo ">>> .env faylını doldurun:"
    echo "    nano $APP_DIR/.env"
    echo ""
    echo "    TELEGRAM_BOT_TOKEN=  ← BotFather-dən aldığınız token"
    echo "    TELEGRAM_CHANNEL_ID= ← Kanalınızın @username-i (istəyə bağlı)"
    echo ""
    read -p "Doldurduqdan sonra ENTER basın..." _
fi

# 4. Nginx
echo ""
echo "[4/6] Nginx konfiqurasiyası..."
sudo cp "$APP_DIR/docker/nginx-server.conf" "/etc/nginx/sites-available/$DOMAIN"
sudo ln -sf "/etc/nginx/sites-available/$DOMAIN" "/etc/nginx/sites-enabled/$DOMAIN"
sudo nginx -t && sudo systemctl reload nginx

# 5. SSL (Certbot)
echo ""
echo "[5/6] SSL sertifikatı alınır..."
sudo certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m admin@narmin.dev

# 6. Docker
echo ""
echo "[6/6] Docker başladılır..."
cd "$APP_DIR"
docker compose up -d --build

# 7. Webhook
echo ""
echo "Docker hazırdır. Webhook qurulur..."
sleep 5
docker exec job_bot php artisan bot:webhook "https://$DOMAIN"

echo ""
echo "======================================"
echo "  TAMAMLANDI!"
echo "  Bot ünvanı: https://$DOMAIN"
echo "  Webhook:    https://$DOMAIN/webhook/telegram"
echo ""
echo "  Logları görmək üçün:"
echo "  docker logs -f job_bot"
echo "======================================"
