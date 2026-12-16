# Query: Connected devices

Live page: https://w360oct.alwaysdata.net/ifttt-staging/docs#query-connected_devices

Returns the WhatsApp devices connected to your Whats360 account.

Endpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/queries/connected_devices`

| Ingredient | Type | Description |
| --- | --- | --- |
| device_name | string | Name of the connected WhatsApp device |

Pagination: when a full page comes back the response carries a `cursor`; send it back to read the next page. `cursor: null` in the response means there is nothing more to read.
