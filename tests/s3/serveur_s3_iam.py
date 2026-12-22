#!/usr/bin/env python3
"""
Serveur S3 de test avec contrôle IAM appliqué (moto), pour vérifier que le CMS fonctionne
avec les seules permissions de la politique de référence (docs/STOCKAGE.md, § IAM).

Crée :
  - les buckets « web-x » (public/ et private/) et « web-x-prive » ;
  - le compte « cms » : politique de référence (ListBucket, GetBucketLocation sur le bucket ;
    GetObject, PutObject, DeleteObject sur les objets) pour web-x et web-x-prive ;
  - le compte « cms-sans-liste » : sans s3:ListBucket (pour vérifier le classement des erreurs) ;
  - le compte « cms-sans-lecture » : sans s3:GetObject (intégrité non vérifiable par relecture) ;
  - une politique de bucket de lecture publique limitée à web-x/public/*.

Usage : python3 tests/s3/serveur_s3_iam.py [port]   (défaut 5056)
Affiche les clés, puis reste au premier plan (Ctrl+C pour arrêter).
"""
import json
import os
import sys
import time

PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 5056
SETUP_CALLS = 17  # requêtes de préparation non authentifiées, ensuite l'IAM s'applique
os.environ["INITIAL_NO_AUTH_ACTION_COUNT"] = str(SETUP_CALLS)
os.environ.setdefault("MOTO_ALLOW_NONEXISTENT_REGION", "true")

from moto.server import ThreadedMotoServer  # noqa: E402
import boto3  # noqa: E402

server = ThreadedMotoServer(ip_address="127.0.0.1", port=PORT)
server.start()
url = f"http://127.0.0.1:{PORT}"
kw = dict(endpoint_url=url, region_name="us-east-1", aws_access_key_id="admin", aws_secret_access_key="admin")
s3 = boto3.client("s3", **kw)
iam = boto3.client("iam", **kw)


def policy(actions_bucket, buckets, object_actions=("s3:GetObject", "s3:PutObject", "s3:DeleteObject")):
    statements = []
    if actions_bucket:
        statements.append({"Effect": "Allow", "Action": actions_bucket, "Resource": [f"arn:aws:s3:::{b}" for b in buckets]})
    statements.append({"Effect": "Allow", "Action": list(object_actions), "Resource": [f"arn:aws:s3:::{b}/*" for b in buckets]})
    return json.dumps({"Version": "2012-10-17", "Statement": statements})


s3.create_bucket(Bucket="web-x")                                                     # 1
s3.create_bucket(Bucket="web-x-prive")                                               # 2
s3.put_bucket_policy(Bucket="web-x", Policy=json.dumps({"Version": "2012-10-17", "Statement": [{
    "Effect": "Allow", "Principal": "*", "Action": "s3:GetObject", "Resource": "arn:aws:s3:::web-x/public/*"}]}))  # 3
keys = {}
REFERENCE = ["s3:ListBucket", "s3:GetBucketLocation"]
for user, bucket_actions, object_actions in (
    ("cms", REFERENCE, ("s3:GetObject", "s3:PutObject", "s3:DeleteObject")),
    ("cms-sans-liste", ["s3:GetBucketLocation"], ("s3:GetObject", "s3:PutObject", "s3:DeleteObject")),
    ("cms-sans-lecture", REFERENCE, ("s3:PutObject", "s3:DeleteObject")),
):
    arn = iam.create_policy(PolicyName=f"{user}-policy", PolicyDocument=policy(bucket_actions, ["web-x", "web-x-prive"], object_actions))["Policy"]["Arn"]
    iam.create_user(UserName=user)
    iam.attach_user_policy(UserName=user, PolicyArn=arn)
    k = iam.create_access_key(UserName=user)["AccessKey"]  # 4 requêtes par compte (4 à 15)
    keys[user] = (k["AccessKeyId"], k["SecretAccessKey"])
s3.list_buckets()                                                                    # 16
s3.head_bucket(Bucket="web-x")                                                       # 17

print(json.dumps({"endpoint": url, "keys": keys}), flush=True)
try:
    while True:
        time.sleep(3600)
except KeyboardInterrupt:
    server.stop()
