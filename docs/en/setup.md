# Setup and connect

Live page: https://w360oct.alwaysdata.net/ifttt-staging/docs#setup

1. On IFTTT open the Whats360 service page and press **Connect Whats360**.
2. IFTTT asks for your Whats360 API token. In the Whats360 dashboard open **Developers (API)** at https://whats360.live/user/developers and copy the access token shown at the top.
3. Paste it into the IFTTT field and press **Connect**. IFTTT keeps the token and sends it on every request as `Authorization: Bearer <token>`.
4. The first request verifies the token against the Whats360 API. The service keeps the account identity, stores the API token encrypted (AES-256-GCM), and stores only a hash of the IFTTT token.
5. Optional but recommended: in the Whats360 dashboard open **Webhooks**, create a webhook with "send data", enable incoming and outgoing messages, paste your personal webhook URL and save. This is what makes the trigger fire immediately. To see your webhook URL, open `https://w360oct.alwaysdata.net/ifttt-staging/authorize` and paste the same token.

Revoking access: in the Whats360 dashboard open **Developers (API)** and press **تجديد التوكن** (regenerate the token), or disconnect Whats360 on IFTTT. Regenerating the token invalidates the connection.
