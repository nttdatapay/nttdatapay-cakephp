# cakephp-v2

NTT DATA Payment Services integration kit for CakePHP (OTSv2). A CakePHP 4 sample that takes a payment through the NTT DATA Payment Gateway using the OTSv2 `ORDER_API` flow.

## Payment flow

1. `GET /pay` requests an OAuth2 access token (`merchId` and client secret).
2. The order payload is encrypted with AES-256-GCM and posted to the Order API with the Bearer token (`encData`, `merchId`).
3. The returned `orderId` is passed to AtomCheckout as `atomTokenId`. The customer clicks **Pay Now**.
4. The gateway posts `encData` back to `POST /response`.
5. The kit decrypts it and shows the transaction result. Status code `OTS0000` means success.

## Requirements

- PHP 8.2 or 8.3 with the committed `composer.lock` (tested on 8.2.12). `composer.json` allows PHP 7.4 and later, but older versions need `composer update` and hav.
- Composer 2
- PHP extensions: `curl`, `openssl`, `intl`, `mbstring`, `json`.
- UAT merchant ID, client secret, product code, API URLs and encryption keys from NTT DATA Payment Services

No database is needed for the payment flow.

## Installation

```bash
composer install
# create config/.env with your UAT values (see Configuration)
bin/cake server          # Windows: bin\cake server
```

Open <http://localhost:8765/pay>.

If cURL reports `unable to get local issuer certificate`, download a CA bundle from <https://curl.se/ca/cacert.pem> and save it as `bin/cacert.pem`, or set `ATOMPAY_CACERT_PATH`.

To run under Apache or XAMPP, point the virtual host at `webroot/`, and set the return URL to match the address you serve the kit from.

## Configuration

The app loads `config/.env` (git-ignored) at startup. Put one variable per line, for example `export ATOMPAY_MERCH_ID="YOUR_MERCHANT_ID"`. Variables already set in the server or shell take priority over the file. Leave out optional variables you don't change, because an empty value replaces the default.

You can also override the matching keys in `config/atompay_local.php` (git-ignored, see `atompay_local.example.php`), which takes priority over both. Defaults are in `config/atompay.php`.

| Environment variable | Config key | Default | Description |
|---|---|---|---|
| `ATOMPAY_MERCH_ID` | `merchId` | required | Merchant ID |
| `ATOMPAY_CLIENT_SECRET` | `clientSecret` | required | OAuth client secret |
| `ATOMPAY_PRODUCT` | `product` | required | Product code |
| `ATOMPAY_OAUTH_URL` | `oauthUrl` | required | OAuth token endpoint |
| `ATOMPAY_ORDER_URL` | `orderUrl` | required | Order API endpoint |
| `ATOMPAY_REQ_ENC_KEY` | `reqEncKey` | required | Base64 32-byte request encryption key |
| `ATOMPAY_RESP_ENC_KEY` | `respEncKey` | required | Base64 32-byte response decryption key |
| `ATOMPAY_RETURN_URL` | `returnUrl` | `http://localhost:8765/response` | Callback URL |
| `ATOMPAY_DEFAULT_AMOUNT` | `defaultAmount` | `10.00` | Amount of the sample order |
| `ATOMPAY_TXN_CURRENCY` | `txnCurrency` | `INR` | Currency |
| `ATOMPAY_CUST_EMAIL` | `custEmail` | `test@example.com` | Sample customer email |
| `ATOMPAY_CUST_MOBILE` | `custMobile` | `9999999999` | Sample customer mobile |
| `ATOMPAY_CUST_ACC_NO` | `custAccNo` | empty | Customer account number |
| `ATOMPAY_UDF1` to `ATOMPAY_UDF5` | `udf1` to `udf5` | empty | Merchant-defined fields |
| `ATOMPAY_CHECKOUT_JS` | `checkoutScript` | UAT script URL | AtomCheckout JavaScript |
| `ATOMPAY_MODE` | `mode` | `uat` | AtomCheckout mode |
| `ATOMPAY_CACERT_PATH` | `cacertPath` | `bin/cacert.pem` | CA bundle, used if the file exists |

## Routes

| Method | URL | Purpose |
|---|---|---|
| GET | `/pay` (or `/AtomPay`) | Create the order and show the checkout page |
| POST | `/response` (or `/AtomPay/response`) | Receive and decrypt the gateway callback |

CSRF checking is skipped for `AtomPayController`, because the gateway posts the callback from another site.

## Project layout

```
config/atompay.php                          Gateway settings
config/atompay_local.example.php            Template for local credentials
src/Controller/AtomPayController.php        Payment and callback actions
src/Service/AtomPay/AtomPayService.php      Order payload and Order API call
src/Service/AtomPay/AtomOAuthService.php    Access token
src/Service/AtomPay/AtomGcmCryptoService.php AES-256-GCM encryption
src/Service/AtomPay/AtomResponseService.php Callback decryption and parsing
templates/AtomPay/                          Checkout and result pages
```

## Using it in your application

The sample builds its order from configuration. Replace these with your own data:

- Transaction ID (`AtomPayController::index`, currently `uniqid()`): use your unique order reference.
- Amount, customer email, mobile and account number: take them from your order, on the server side.

## Going live

- Get the production URLs, checkout script, mode value and keys from NTT DATA Payment Services.
- Set `DEBUG=false` (or `debug` in `config/app_local.php`). The "Show JSON" buttons appear only in debug mode.
- Serve the site over HTTPS.
- Before fulfilling an order, check the callback's transaction ID and amount against your own order record, and make sure each transaction is processed only once. The sample only displays the result.
- Keep credentials and keys out of source control.

## Troubleshooting

The customer sees a generic message when a request fails. The cause is written to `logs/error.log`.

| Log message | Check |
|---|---|
| `Missing AtomPay configuration: ...` | The named setting is empty |
| `Failed to obtain access token` | OAuth URL, merchant ID, client secret |
| `Invalid key length` | Keys must be base64 strings that decode to 32 bytes |
| `GCM decryption failed` | Request and response keys are correct and not swapped |
