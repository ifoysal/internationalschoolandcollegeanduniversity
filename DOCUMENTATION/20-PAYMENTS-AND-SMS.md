# Payment Gateways & SMS Providers

Modular, driver-based integrations for online fee collection and SMS
delivery. Business logic never talks to a gateway directly — everything
goes through `PaymentManager` / `SmsService`.

## Architecture

```
app/Services/Payments/
  Contracts/PaymentGateway.php      # strategy interface (initiate/verify/status/refund/cancel/handleCallback)
  DTO/                              # PaymentIntent, PaymentSession, PaymentVerification, RefundResult
  Drivers/                          # one class per gateway + AbstractPaymentDriver (HTTP/timeout helpers)
  PaymentFactory.php                # key → driver class map
  PaymentService.php                # orchestration: transactions, callbacks, idempotency, settlement
  PaymentManager.php                # stable facade for controllers
  InvoiceSettlementService.php      # paid txn → payments + allocations + journal (mirrors manual receipts)
  Enums/PaymentTransactionStatus.php
  Exceptions/                       # init/auth/timeout/callback/signature/refund failures

app/Services/Sms/
  Contracts/SmsProvider.php         # send/sendOtp/balance
  Drivers/                          # BulkSmsBdDriver, AlphaSmsDriver + AbstractSmsDriver
  SmsFactory.php / SmsService.php   # provider resolution + sms_logs bookkeeping
app/Jobs/SendSmsJob.php             # queued SMS with exponential backoff (10s/60s/300s)
```

## Payment flow

`POST /payments/initiate` (auth; invoice owner or `payments.manage`)
→ `PaymentTransaction` row (status `pending`) → driver `initiate()` →
`redirect_url` returned → payer completes on gateway →
`GET|POST /payments/callback/{gateway}` (public, throttled) →
driver re-verifies **server-to-server** (callback params are never
trusted) → transaction `paid` → `PaymentSucceeded` event →
`SettleInvoiceOnPayment` listener creates the `payments` receipt,
allocates to the invoice, posts the journal, updates invoice status.

Guarantees:
- **Idempotent callbacks** — `payment_callbacks` logs every event;
  already-`paid`/`refunded` transactions are returned untouched.
- **Amount check** — a callback whose verified amount differs from the
  transaction is marked `failed` and rejected.
- **Masked payloads** — secrets/signature/card fields are redacted
  before persisting callback payloads.
- **Replay protection** — verification is always a fresh server call.

## Gateways

All drivers live in `config/payment.php` (`payment.gateways.{key}`),
credentials from `.env` only. `PAYMENT_DEFAULT_GATEWAY` picks the
default; `payment_gateways.is_active` (admin UI) enables/disables.

| Key | Driver | Flow | Notes |
|---|---|---|---|
| `sslcommerz` | `SslCommerzDriver` | hosted checkout + validator API | refund via merchant refund API |
| `aamarpay` | `AamarpayDriver` | tran_init + tran_details | refund endpoint |
| `bkash` | `BkashDriver` | tokenized checkout (token→create→execute→status) | refund supported |
| `nagad` | `NagadDriver` | initialize/complete + verify | RSA-signed; **no public refund API** |
| `rocket` | `RocketDriver` | configurable REST paths + HMAC | partner-onboarded; paths in config |
| `zinipay` | `ZinipayDriver` | invoice create/verify | public/secret key headers |
| `uddoktapay` | `UddoktapayDriver` | checkout v2 create/verify | bearer api_key |

**Sandbox before production:** set `*_MODE=production` and production
credentials only after validating each gateway's sandbox flow. Nagad
requires RSA keys issued at merchant onboarding (`NAGAD_MERCHANT_PRIVATE_KEY`,
`NAGAD_PG_PUBLIC_KEY` — PEM or base64). Rocket endpoint paths may need
to match the contract issued to your merchant account
(`ROCKET_*_PATH` overrides can be added to `config/payment.php`).

## SMS providers

`SMS_PROVIDER` (`bulksmsbd` default | `alphasms`) selects the driver;
`SmsFactory` resolves it, `SmsService` sends and writes `sms_logs`
(`purpose`: otp/transactional/promotional). `SendSmsJob` queues sends
with retries. Balance is queryable via `SmsService::balance()`.

- **BulkSMSBD** — `POST /api/smsapi`, balance via `/api/balance.php`.
- **AlphaSMS** — `api-key`/`app-name` headers, dedicated `/otp` route
  with SMS fallback.

**OTP delivery:** users can pick Email or SMS under `/security`
(`otp_channel`); `OtpCodeNotification` routes `sms` through
`SmsChannel` → `SmsService::queue()` → `SendSmsJob`. Requires
`QUEUE_CONNECTION` worker running (`php artisan queue:work`) for
delivery; `php artisan schedule:run` handles `payments:expire` hourly.

## Admin UI

- `/admin/payment-gateways` (`integrations.manage`) — enable/disable
  gateways, configured/mode badges, transaction browser with
  verify-now / cancel / refund actions.
- `/admin/sms` (`integrations.manage`) — provider status, balance,
  test send, SMS log browser.

## API

| Endpoint | Auth | Purpose |
|---|---|---|
| `GET /payments/gateways` | session | list enabled gateways |
| `POST /payments/initiate` | session | `{invoice_id, gateway, idempotency_key?}` → `{transaction_id, redirect_url}` |
| `GET /payments/status/{id}` | owner/staff | transaction state |
| `POST /payments/verify` | owner/staff | force server verify |
| `GET /payments/result/{id}` | owner/staff | result page |
| `GET /payments/checkout/{invoice}` | owner/staff | gateway picker page |
| `POST /payments/checkout/{invoice}` | owner/staff | initiate + redirect to hosted checkout |
| `GET|POST /payments/callback/{gateway}` | public | gateway callback |

Self-service students/guardians see a **Pay Now** button on unpaid
invoices in `/me` → student card → fees table, leading to the
checkout page.

## Logs

Dedicated daily channels: `storage/logs/payment.log`, `sms.log`,
`webhook.log`. Callback payloads are masked before persistence;
secrets never appear in logs or responses.

## Testing

`tests/Feature/PaymentGatewayTest.php` (initiate/callback/settle/
idempotency/amount-mismatch/disabled-gateway) and
`tests/Feature/SmsServiceTest.php` (send/failure/headers/queue/job)
run fully offline via `Http::fake`.
