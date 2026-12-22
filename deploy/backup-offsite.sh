#!/usr/bin/env bash
# Copie chiffrée des sauvegardes CEMESSAF vers un serveur distant.
# À planifier après la sauvegarde nocturne, par exemple à 3 h 30 :
#   30 3 * * * /var/www/cemessaf/deploy/backup-offsite.sh >> /var/log/cemessaf-backup.log 2>&1
set -euo pipefail

APP_DIR="/var/www/cemessaf"
SRC="$APP_DIR/storage/app/private/backups"
REMOTE="sauvegarde@serveur-distant.example:/srv/backups/cemessaf/"   # à adapter (clé SSH dédiée)
GPG_RECIPIENT="sauvegardes@cemessaf.example"                         # clé publique GPG importée sur le serveur

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

for f in "$SRC"/*-"$(date +%Y-%m-%d)"_*.gz; do
    [ -e "$f" ] || continue
    gpg --batch --yes --trust-model always --encrypt --recipient "$GPG_RECIPIENT" --output "$TMP/$(basename "$f").gpg" "$f"
done

rsync -a --chmod=F600 "$TMP"/ "$REMOTE"
echo "$(date -Is) sauvegardes du jour copiées vers $REMOTE"
