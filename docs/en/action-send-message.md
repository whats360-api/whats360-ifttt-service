# Action: Send message

Live page: https://w360oct.alwaysdata.net/ifttt-staging/docs#action-send_message

Sends a WhatsApp message from your connected Whats360 device.

Endpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/actions/send_message`

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| message_body | string | yes | The message text |
| phone | string | yes | Recipient number in international format |

The response returns the created message id and the recipient number.
