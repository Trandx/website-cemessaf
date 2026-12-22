#!/usr/bin/env bash
# Tests d'intégration S3 avec IAM appliqué (permissions minimales de la politique de référence).
# Prérequis : python3 avec moto[server] et boto3 (pip install "moto[server]" boto3).
# Usage : bash tests/s3/tester.sh            (depuis la racine du projet)
set -euo pipefail
cd "$(dirname "$0")/../.."
PORT=${S3_TEST_PORT:-5056}
OPEN_PORT=$((PORT + 1))
LOG=$(mktemp)
python3 tests/s3/serveur_s3_iam.py "$PORT" > "$LOG" 2>&1 &
IAM_PID=$!
python3 -m moto.server -p "$OPEN_PORT" > /dev/null 2>&1 &
OPEN_PID=$!
trap 'kill $IAM_PID $OPEN_PID 2>/dev/null || true; rm -f "$LOG"' EXIT
for _ in $(seq 1 40); do grep -q '^{' "$LOG" && break; sleep 0.5; done
JSON=$(grep '^{' "$LOG")
key() { python3 -c "import json,sys; print(json.loads(sys.argv[1])['keys'][sys.argv[2]][int(sys.argv[3])])" "$JSON" "$1" "$2"; }
for _ in $(seq 1 20); do python3 -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:$OPEN_PORT/moto-api/')" 2>/dev/null && break; sleep 0.5; done
# Serveur sans IAM : bucket lisible par tous (politique publique), pour vérifier qu'un espace privé
# exposé est refusé, et que les URL signées délivrées par le CMS fonctionnent.
python3 - "$OPEN_PORT" <<'PY'
import json, sys, boto3
s3 = boto3.client("s3", endpoint_url=f"http://127.0.0.1:{sys.argv[1]}", region_name="us-east-1", aws_access_key_id="x", aws_secret_access_key="x")
s3.create_bucket(Bucket="web-x-ouvert")
s3.put_bucket_policy(Bucket="web-x-ouvert", Policy=json.dumps({"Version": "2012-10-17", "Statement": [{
    "Effect": "Allow", "Principal": "*", "Action": "s3:GetObject", "Resource": "arn:aws:s3:::web-x-ouvert/*"}]}))
s3.create_bucket(Bucket="web-x-signe")
PY
export S3_TEST_ENDPOINT="http://127.0.0.1:$PORT" S3_TEST_OPEN_ENDPOINT="http://127.0.0.1:$OPEN_PORT"
export S3_TEST_KEY=$(key cms 0) S3_TEST_SECRET=$(key cms 1)
export S3_TEST_KEY_NO_LIST=$(key cms-sans-liste 0) S3_TEST_SECRET_NO_LIST=$(key cms-sans-liste 1)
export S3_TEST_KEY_NO_READ=$(key cms-sans-lecture 0) S3_TEST_SECRET_NO_READ=$(key cms-sans-lecture 1)
"${PHP:-php}" artisan test tests/Feature/Cms/StorageS3IntegrationTest.php "$@"
