# Trigger: New WhatsApp message

Live page: https://w360oct.alwaysdata.net/ifttt-staging/docs#trigger-new_message

Fires every time a new WhatsApp message arrives on your connected Whats360 device.

Endpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/triggers/new_message`

| Ingredient | Type | Example |
| --- | --- | --- |
| message | string | Hello from IFTTT |
| phone | string | 201000000000 |
| sender_name | string | Example Sender |
| chat_jid | string | 201000000000@s.whatsapp.net |
| media_url | string | (empty when the message has no media) |
| created_at | datetime (ISO-8601) | 2026-01-01T00:00:00Z |

Each item also carries `meta.id` and `meta.timestamp`. Items come back newest first, at most `limit` of them, and `limit: 0` returns an empty list.
