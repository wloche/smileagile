"""The Lambda `smileagile-mail-forward`: forwards an email received by SES to a mailbox

SES stores each email to contact@, support@... smileagile.io in S3, then invokes this function: it forwards the email
to FORWARD_TO, from FORWARD_FROM (SES sends from a verified identity only), the sender as Reply-To; a virus or a spam
(SES's verdicts) is dropped. Set up, deploy, checks: aws-deployment.md, step 11. Tests: test_forward.py.

Environment: BUCKET, PREFIX (f.e. inbound/), FORWARD_FROM (forwarder@smileagile.io), FORWARD_TO (the mailbox)
"""
import email
import os
from email import policy
from email.utils import formataddr, parseaddr

import boto3

s3 = boto3.client("s3")
ses = boto3.client("sesv2")


def handler(event, context):
    record = event["Records"][0]["ses"]
    message_id = record["mail"]["messageId"]
    receipt = record["receipt"]

    #--- A virus or a spam: dropped, logged
    if "FAIL" in (receipt["virusVerdict"]["status"], receipt["spamVerdict"]["status"]):
        print(f"{message_id}: dropped (virus {receipt['virusVerdict']['status']}, spam {receipt['spamVerdict']['status']})")
        return

    raw = s3.get_object(Bucket=os.environ["BUCKET"], Key=os.environ["PREFIX"] + message_id)["Body"].read()
    message = email.message_from_bytes(raw, policy=policy.SMTP)

    #--- From the domain (SES sends from a verified identity only), the sender as Reply-To
    name, address = parseaddr(message["From"])
    if message["Reply-To"] is None:
        message["Reply-To"] = message["From"]
    for header in ("From", "Sender", "Return-Path", "DKIM-Signature"):
        del message[header]
    message["From"] = formataddr((f"{name or address} via SmileAgile", os.environ["FORWARD_FROM"]))

    ses.send_email(
        FromEmailAddress=os.environ["FORWARD_FROM"],
        Destination={"ToAddresses": [os.environ["FORWARD_TO"]]},
        Content={"Raw": {"Data": message.as_bytes()}},
    )
    print(f"{message_id}: forwarded, from {address} to {', '.join(record['receipt']['recipients'])}")
