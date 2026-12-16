# Setup and connect

Live page: https://w360oct.alwaysdata.net/ifttt-staging/docs#setup

1. Open the authorize URL: `https://w360oct.alwaysdata.net/ifttt-staging/authorize?client_id=whats360-ifttt&response_type=code&redirect_uri=https%3A%2F%2Fifttt.com%2Fchannels%2Fwhats360%2Fauthorize&state=demo`
2. The page asks for your Whats360 API token. In the Whats360 dashboard open **Developers (API)** and copy the token.
3. Paste it and press the login button. The service checks the token against the Whats360 API and keeps only the account identity in the session; the token itself is stored encrypted.
4. On the permission screen press **أوافق وأكمل** (approve and continue). IFTTT receives the authorization code and exchanges it for an access token.
5. Optional but recommended: in the Whats360 dashboard open **Webhooks**, create a webhook with "send data", enable incoming and outgoing messages, paste the webhook URL shown on the permission screen and save. This is what makes the trigger fire immediately.

Revoking access: remove the app from the Whats360 dashboard, or simply stop using the applet. The stored token can be rotated in the dashboard, which invalidates the connection.
