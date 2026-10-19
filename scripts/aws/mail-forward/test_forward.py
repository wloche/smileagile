"""Tests of forward.py, without AWS: boto3 replaced by stubs

    python3 -m unittest discover -s scripts/aws/mail-forward
"""
import email
import io
import os
import sys
import types
import unittest
from email import policy

#--- boto3 stubbed before forward.py imports it: the stored emails, the emails sent
STORED = {}
SENT = []


class _S3:
    def get_object(self, Bucket, Key):
        return {"Body": io.BytesIO(STORED[(Bucket, Key)])}


class _SES:
    def send_email(self, **kwargs):
        SENT.append(kwargs)


sys.modules["boto3"] = types.SimpleNamespace(client=lambda name: _S3() if name == "s3" else _SES())
os.environ.update(BUCKET="smileagile-mail", PREFIX="inbound/", FORWARD_FROM="forwarder@smileagile.io", FORWARD_TO="me@gmail.example")
import forward  # noqa: E402

RAW = (
    "Return-Path: <bounce@acme.example>\r\n"
    "DKIM-Signature: v=1; d=acme.example; b=abc\r\n"
    "DKIM-Signature: v=1; d=relay.example; b=def\r\n"
    "From: =?utf-8?q?Am=C3=A9lie_Test?= <amelie@acme.example>\r\n"
    "To: contact@smileagile.io\r\n"
    "Subject: =?utf-8?q?Une_question_=C3=A9t=C3=A9?=\r\n"
    "MIME-Version: 1.0\r\n"
    "Content-Type: text/plain; charset=utf-8\r\n"
    "Content-Transfer-Encoding: 8bit\r\n"
    "\r\n"
    "Bonjour, été !\r\n"
).encode()


def event(spam="PASS", virus="PASS"):
    """The SES event of the email m1 to contact@"""
    return {"Records": [{"ses": {
        "mail": {"messageId": "m1"},
        "receipt": {"recipients": ["contact@smileagile.io"], "spamVerdict": {"status": spam}, "virusVerdict": {"status": virus}},
    }}]}


class ForwardTest(unittest.TestCase):

    def setUp(self):
        STORED.clear()
        SENT.clear()
        STORED[("smileagile-mail", "inbound/m1")] = RAW

    def forwarded(self):
        """The one email sent, parsed"""
        self.assertEqual(1, len(SENT))
        return email.message_from_bytes(SENT[0]["Content"]["Raw"]["Data"], policy=policy.default)

    def test_forwarded_from_the_domain_the_sender_as_reply_to(self):
        forward.handler(event(), None)
        message = self.forwarded()

        self.assertEqual({"ToAddresses": ["me@gmail.example"]}, SENT[0]["Destination"])
        self.assertEqual("forwarder@smileagile.io", SENT[0]["FromEmailAddress"])
        self.assertEqual("Amélie Test via SmileAgile <forwarder@smileagile.io>", str(message["From"]))
        self.assertEqual("Amélie Test <amelie@acme.example>", str(message["Reply-To"]))
        self.assertEqual("contact@smileagile.io", str(message["To"]))
        self.assertEqual("Une question été", str(message["Subject"]))
        self.assertEqual("Bonjour, été !", message.get_content().strip())

    def test_the_sender_s_signatures_removed(self):
        forward.handler(event(), None)
        message = self.forwarded()

        self.assertIsNone(message.get_all("DKIM-Signature"), "Broken by the rewrite: SES signs with the domain's")
        self.assertIsNone(message["Return-Path"])
        self.assertIn(b"\r\n", SENT[0]["Content"]["Raw"]["Data"], "SMTP line ends")

    def test_its_own_reply_to_kept(self):
        STORED[("smileagile-mail", "inbound/m1")] = RAW.replace(b"To: ", b"Reply-To: list@acme.example\r\nTo: ", 1)
        forward.handler(event(), None)

        self.assertEqual("list@acme.example", str(self.forwarded()["Reply-To"]))

    def test_a_spam_or_a_virus_dropped(self):
        forward.handler(event(spam="FAIL"), None)
        forward.handler(event(virus="FAIL"), None)

        self.assertEqual([], SENT)


if __name__ == "__main__":
    unittest.main()
