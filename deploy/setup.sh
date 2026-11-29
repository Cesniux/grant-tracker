#!/usr/bin/env bash
#
# One-time setup of Grant Tracker on a fresh Ubuntu 24.04 server.
# Runs two copies of the app from the same code:
#   private  - your real calls, sends reminder emails through Resend
#   demo     - made-up calls, public demo login, no emails, reset every night
# Caddy sits in front of both and gets HTTPS certificates by itself.
#
# Usage (as root):  bash /opt/grant-tracker/deploy/setup.sh
# Safe to run again: existing settings in /etc/grant-tracker are kept.

set -euo pipefail

APP_DIR=/opt/grant-tracker
ENV_DIR=/etc/grant-tracker
PRIVATE_PORT=8081
DEMO_PORT=8082

say()  { printf '\n\033[1m==> %s\033[0m\n' "$*"; }
fail() { printf '\n\033[31mError: %s\033[0m\n' "$*" >&2; exit 1; }

ask() {
    local prompt=$1 default=${2:-} reply
    read -r -p "$prompt${default:+ [$default]}: " reply
    printf '%s' "${reply:-$default}"
}

ask_secret() {
    local prompt=$1 reply
    read -r -s -p "$prompt: " reply
    echo >&2
    printf '%s' "$reply"
}

random_password() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-32}"; }
new_app_key()     { printf 'base64:%s' "$(openssl rand -base64 32)"; }

compose() {
    local project=$1; shift
    docker compose --project-directory "$APP_DIR" -p "gt-$project" --env-file "$ENV_DIR/$project.env" "$@"
}

[[ $EUID -eq 0 ]] || fail "Please run as root."
[[ -f $APP_DIR/docker-compose.yml ]] || fail "Expected the app in $APP_DIR. Clone it there first."

say "Installing basic packages"
apt-get update -q
apt-get install -y -q git openssl curl ca-certificates gnupg debian-keyring debian-archive-keyring apt-transport-https

if ! command -v docker >/dev/null || ! docker compose version >/dev/null 2>&1; then
    say "Installing Docker"
    curl -fsSL https://get.docker.com | sh
fi
docker compose version

if ! command -v caddy >/dev/null; then
    if ss -ltnH '( sport = :80 or sport = :443 )' | grep -q .; then
        fail "Something else is already using port 80 or 443. Stop it first (see: ss -ltnp)."
    fi
    say "Installing Caddy (web server with automatic HTTPS)"
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' | gpg --dearmor --yes -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' > /etc/apt/sources.list.d/caddy-stable.list
    apt-get update -q
    apt-get install -y -q caddy
fi

mkdir -p "$ENV_DIR"
chmod 700 "$ENV_DIR"
first_run_private=false

if [[ ! -f $ENV_DIR/private.env ]]; then
    say "Settings for your private copy"
    private_domain=$(ask "Address of your private copy" "tracker.domantascesna.com")
    owner_email=$(ask "Your email (your login, and where reminders go)")
    [[ $owner_email == *@* ]] || fail "That does not look like an email address."
    mail_from=$(ask "Send reminders from" "reminders@mail.domantascesna.com")
    resend_key=$(ask_secret "Resend API key (input is hidden)")
    [[ $resend_key == re_* ]] || fail "Resend API keys start with re_. Please check and run again."

    install -m 600 /dev/null "$ENV_DIR/private.env"
    cat > "$ENV_DIR/private.env" <<ENV
APP_ENV=production
APP_DEBUG=false
APP_KEY=$(new_app_key)
APP_URL=https://$private_domain
APP_PORT=$PRIVATE_PORT
DB_PASSWORD=$(random_password)
SESSION_SECURE_COOKIE=true
DEMO_MODE=false
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=$resend_key
MAIL_FROM_ADDRESS=$mail_from
OWNER_EMAIL=$owner_email
ENV
    first_run_private=true
fi

if [[ ! -f $ENV_DIR/demo.env ]]; then
    say "Settings for the public demo"
    demo_domain=$(ask "Address of the demo" "grants.domantascesna.com")
    demo_password=$(ask "Demo login password (shown on the demo's login page)" "demo-$(random_password 8)")

    install -m 600 /dev/null "$ENV_DIR/demo.env"
    cat > "$ENV_DIR/demo.env" <<ENV
APP_ENV=production
APP_DEBUG=false
APP_KEY=$(new_app_key)
APP_URL=https://$demo_domain
APP_PORT=$DEMO_PORT
DB_PASSWORD=$(random_password)
SESSION_SECURE_COOKIE=true
DEMO_MODE=true
DEMO_PASSWORD=$demo_password
MAIL_MAILER=log
ENV
fi

private_host=$(grep '^APP_URL=' "$ENV_DIR/private.env" | sed 's#APP_URL=https://##')
demo_host=$(grep '^APP_URL=' "$ENV_DIR/demo.env" | sed 's#APP_URL=https://##')

say "Building the app and starting the private copy (first time takes a few minutes)"
compose private up -d --build --wait

say "Starting the demo"
compose demo up -d --wait

say "Filling the demo with made-up calls"
compose demo exec -T -u www-data app php artisan demo:reset

if $first_run_private; then
    say "Creating your login for the private copy"
    owner_email=$(grep '^OWNER_EMAIL=' "$ENV_DIR/private.env" | cut -d= -f2-)
    compose private exec -u www-data app php artisan users:create "$owner_email"
fi

say "Configuring Caddy for $private_host and $demo_host"
if [[ -f /etc/caddy/Caddyfile && ! -f /etc/caddy/Caddyfile.before-grant-tracker ]]; then
    cp /etc/caddy/Caddyfile /etc/caddy/Caddyfile.before-grant-tracker
fi
cat > /etc/caddy/Caddyfile <<CADDY
# Managed by /opt/grant-tracker/deploy/setup.sh

$private_host {
    encode gzip
    request_body {
        max_size 25MB
    }
    reverse_proxy 127.0.0.1:$PRIVATE_PORT
}

$demo_host {
    encode gzip
    request_body {
        max_size 2MB
    }
    reverse_proxy 127.0.0.1:$DEMO_PORT
}
CADDY
caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
systemctl enable --now caddy
systemctl reload caddy

if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
    say "Opening ports 80 and 443 in the firewall"
    ufw allow 80/tcp
    ufw allow 443/tcp
fi

say "Done"
cat <<DONE
  Private copy: https://$private_host
  Demo:         https://$demo_host

  HTTPS certificates are fetched on the first visit; that can take up to a minute.
  Settings live in $ENV_DIR (only root can read them).
  To update later: bash $APP_DIR/deploy/update.sh
DONE
