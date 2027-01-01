# Architecture

## Folders

Each kind of code has its own folder, and files inside are grouped by topic. There are no module packages and no folder per module.

```
backend/app/
  Http/
    Controllers/Api/   thin: call a service, return a resource
    Requests/          validation     (Imports/StoreImportRequest)
    Resources/         response shape (Imports/ImportResource)
  Filters/             list filters   (Transactions/TransactionFilter)
  Services/            business logic
    Imports/  Categories/  Ledger/  Reconciliation/  Recurring/
    Reports/  Dashboards/  Alerts/  Access/
  Parsers/             one parent class; each bank's class extends it
  Widgets/             one class per kind of dashboard block
  Jobs/                background work (ProcessStatementJob, SendPasswordResetJob)
  Mcp/                 what a connected AI app can ask: one server, one class per tool
  Policies/            who may see or change a record
  Enums/               fixed lists such as account type
  Models/
  Traits/              ApiResponseTrait

frontend/src/          TypeScript
  features/            imports, transactions, categories, recurring, reconcile,
                       dashboard, reports, ledger, settings, admin
  widgets/             one component per kind of dashboard block
  components/          shared buttons, tables, charts
  lib/                 API client, money and date formatting
```

Adding a bank means one new class that extends the parent, or a saved layout when its table is simple. Adding a new kind of dashboard block means one backend class and one React component. Existing banks and blocks stay untouched.

## Sign-in

- Sanctum's cookie sign-in for the web app: an `HttpOnly` session cookie plus CSRF protection. No token is kept in browser storage. A password or a passkey starts the same session.
- Anyone can register, always with the `user` role. The first admin is created by a terminal command, never through the website.
- An AI app that the user connects gets a Sanctum token. It opens only `/mcp` in `routes/ai.php`: `routes/api.php` uses `auth:web`, so that no token works there.

## One response shape

Every API reply has the same four parts: `success`, `message`, `data` and `errors`. Lists also carry paging details in `meta`.

| Helper in `ApiResponseTrait` | Code | Used when |
| --- | --- | --- |
| `success` | 200 | Data returned or updated |
| `created` | 201 | New record saved |
| `accepted` | 202 | Statement received, still processing |
| `noContent` | 204 | Deleted, sent with no body |
| `badRequest` | 400 | Request makes no sense |
| `unauthorized` | 401 | Not signed in |
| `forbidden` | 403 | Signed in, not allowed |
| `notFound` | 404 | No such record |
| `conflict` | 409 | Same PDF again, or month is closed |
| `validationError` | 422 | A field is wrong |
| `tooManyRequests` | 429 | Too many attempts |
| `serverError` | 500 | Unexpected failure, details hidden |

Unexpected errors are converted to this shape in one place, `bootstrap/app.php`.

## Example request: importing a statement

```
routes/api.php                             POST /api/imports
Http/Controllers/Api/ImportController      thin: calls the service, returns a resource
Http/Requests/Imports/StoreImportRequest   validates the PDF, account and password
Services/Imports/StatementImportService    runs the import steps, opens the PDF (qpdf, pdftotext)
Parsers/SbiParser (extends BaseStatementParser)   turns text into standard rows
Jobs/ProcessStatementJob                   background work, encrypted, receives extracted text only
Http/Resources/Imports/ImportResource      shapes the JSON reply (202 while processing)
```

## Money

- MySQL `DECIMAL(15,2)`; never FLOAT or DOUBLE.
- PHP: `brick/math` `BigDecimal`, rounding `HALF_UP` to 2 decimals. Never a PHP float, even for a moment.
- The API sends amounts as strings, such as `"450.00"`, so JavaScript never does float maths on them. Totals are worked out in the backend.
- GST: round once per line item, store the result, don't round again.
