# Changelog

All notable changes to `criq/katu` **8.x** (PHP 8.4+) are documented in this file.

Tag format is `{major}.YYYYMMDD.N`. For upgrading from **4.x** (PHP 7.4) to **8.x** (PHP 8.4), also read [`MIGRATION-4-TO-8.md`](MIGRATION-4-TO-8.md).

---

## [8.20261201.1] - 2026-12-01

### Changed

- `Katu\Tools\Rest\RestResponse::getStream(bool $pretty = false)` now encodes compact JSON via `getInlineJSON()` (without `JSON_PRETTY_PRINT`) by default; pass `$pretty = true` to retain `JSON_PRETTY_PRINT` output. `getJSON()` continues to return pretty-printed JSON.

---

## [8.20261130.2] - 2026-11-30

### Fixed

- Restored `"aws/aws-sdk-php": "^3.337"` dependency in `composer.json` (required by `Katu\Tools\Emails\Services\AmazonSESService`, which was inadvertently broken when `8.20261128.5` dropped it).

---

## [8.20261130.1] - 2026-11-30

### Fixed

- `Katu\PDO\Query::getResult()` now reconnects and retries once on MySQL 8.0 inactivity timeout (`4031`, `ER_CLIENT_INTERACTION_TIMEOUT`) in addition to `2006` (`CR_SERVER_GONE_ERROR`), via `Query::isReconnectableError()`.

---

## [8.20261128.6] - 2026-11-28

### Security

- `Katu\Tools\Security\EncodedPassword::validatePlainPassword()` now compares hashes using constant-time `hash_equals()` instead of loose `==`, and returns `false` on malformed encoded payloads instead of throwing.

---

## [8.20261128.5] - 2026-11-28

### Security

- Added `SameSite=Lax` default (`CookieConfig::getSameSite()`) for `Katu\Tools\Cookies\Cookie` (`persist()` / `expire()`) and `Katu\Tools\Session\Session` (`cookie_samesite`).
- Dropped unused `aws/aws-sdk-php` dependency from `composer.json`.

---

## [8.20261128.4] - 2026-11-28

### Removed

- Dropped unused abandoned dependencies `mtdowling/cron-expression` and `oscarotero/psr7-middlewares` from `composer.json` (neither was referenced anywhere in `criq/katu`).

### Upgrade notes for consuming apps

- If your app relied on `mtdowling/cron-expression` or `oscarotero/psr7-middlewares` transitively, require `dragonmantank/cron-expression` or `middlewares/*` directly in the app's `composer.json`.

---

## [8.20261128.3] - 2026-11-28

### Documentation

- Added `CHANGELOG.md` with per-release breaking changes and app upgrade checklists.
- Brought the tag changelog table in `MIGRATION-4-TO-8.md` up to date and linked `CHANGELOG.md` from `README.md` and `AGENTS.md`.

---

## [8.20261128.2] - 2026-11-28

### Fixed

- Pinned `"intervention/image": "^2.7"` (previously `"^2"`) in `composer.json` so Composer cannot silently downgrade `intervention/image` to `2.2.2` when resolving `guzzlehttp/guzzle` 8 / `guzzlehttp/psr7` 3.

### Upgrade notes for consuming apps

- Require **`^8.20261128.2`** (skip `8.20261128.1`).
- If your app requires `intervention/image` directly in its own `composer.json`, ensure it is `"^2.7"` (or `^3`), not `"^2"`.

---

## [8.20261128.1] - 2026-11-28

### Breaking / Major Dependency Upgrades

- **Twig 3 (`twig/twig: ^3.31.1`)** — removed abandoned `twig/extensions` from `composer.json`.
  - Updated `Katu\Tools\Profile\ProfileTokenParser::parse(Token $token): Node` (now calls `$this->parser->parseExpression()` instead of deprecated `getExpressionParser()`).
  - Updated `Katu\Tools\Profile\ProfileNode` with `#[YieldReady]` and removed the deprecated 4th `$tag` constructor argument.
- **Google Cloud GAPIC v2 (`google/cloud: ^0.342`)** — replaces legacy GAPIC v1 clients (unblocking `google/protobuf` v5 and `google/gax` v1.30+).
  - Updated `Katu\Config\ThirdParty\Google\SecretManagerConfig`:
    - Client class changed from `Google\Cloud\SecretManager\V1\SecretManagerServiceClient` to `Google\Cloud\SecretManager\V1\Client\SecretManagerServiceClient`.
    - Credentials are now instantiated explicitly via `Google\Auth\Credentials\ServiceAccountCredentials` instead of passing a file path string.
    - Positional calls replaced with Request objects (`AccessSecretVersionRequest::build()`, `GetSecretRequest::build()`, `CreateSecretRequest::build()`, `AddSecretVersionRequest::build()`).
    - Resource name helpers (`secretName()`, `secretVersionName()`) are called statically on `SecretManagerServiceClient`.
  - Removed unused `Google\Cloud\Security\PrivateCA\V1beta1\ReusableConfig` import from `Katu\Tools\Calendar\Timeout` and tightened `$timeout` typing to `string|int|float`.

### Upgrade notes for consuming apps

1. **Twig 3 & `twig/extensions` removal:**
   - Remove `twig/extensions` (and `twig/cache-extension` if installed) from your app's `composer.json` and `TwigEngine` extension registration (`\Twig\Extensions\TextExtension`, etc.).
   - Replace `|truncate(...)` in `.twig` templates with Katu's built-in `|shorten(length, { append: "..." })` filter (or install `twig/string-extra` for `|u.truncate(...)`).
   - Update any app-level custom Twig token parsers / nodes: add `: Node` return type to `AbstractTokenParser::parse(Token $token)`, replace `$this->parser->getExpressionParser()->parseExpression()` with `$this->parser->parseExpression()`, and add `#[Twig\Attribute\YieldReady]` to custom `Node` subclasses.
   - Replace any remaining Twig 1/2 template syntax (`{% spaceless %}` → `{% apply spaceless %}`, `{% for x in list if cond %}` → `|filter(...)`, unnamespaced `Twig_*` classes → `Twig\*`).
2. **Google Cloud GAPIC v2:**
   - Remove any app-level `"google/cloud": "0.236.0"` (or similar 0.2xx) pin.
   - Update any direct Google Cloud GAPIC v1 usages in your app to `*\Client\*Client` classes and pass `*Request` objects instead of positional arguments. For example:
     - GA4 Data: `\Google\Analytics\Data\V1beta\Client\BetaAnalyticsDataClient` + `RunReportRequest`
     - GA4 Admin: `\Google\Analytics\Admin\V1alpha\Client\AnalyticsAdminServiceClient` + `ListAccountsRequest` / `ListPropertiesRequest`
3. **Optional transitive upgrades when updating with `-W`:**
   - If your app runs `composer update -W` without `monolog/monolog <3` conflicts, `monolog/monolog` may jump to `3.x`. Update any custom `Monolog\Handler\HandlerInterface` classes to accept `Monolog\LogRecord $record` (`$record->level->value`, `$record->message`) instead of `array $record`.
   - If your app still has abandoned `cache/apcu-adapter`, removing it lets `psr/cache` upgrade to `3.0` and `symfony/cache` to `8.x`.

---

## [8.20261020.1] - 2026-10-20

### Changed

- Updated `Katu\Files\Formats\CSV` and `Katu\Tools\Tables\TableCollection` to use `League\Csv\Reader::from()` / `Writer::from()` instead of deprecated `createFromPath()`.
- Required `"league/csv": "^9.27"` in `composer.json`.

---

## [8.20261013.3] - 2026-10-13

### Changed

- `GoogleCloudStorageService` and `GoogleCloudStorageObject` now emit `gs://` URIs for new objects (matching Google Console / `gsutil`) while remaining backwards-compatible when reading existing `gcs://` URIs.

---

## [8.20261013.2] - 2026-10-13

### Changed

- Restricted `GoogleCloudStorageService` URI parsing to `gcs://` (superseded by `8.20261013.3` which restored `gs://` as preferred emit prefix alongside `gcs://` reads).

---

## [8.20261013.1] - 2026-10-13

### Added

- Added `Katu\Types\TURL::getPathWithQuery()` for host-agnostic path + query serialization.

---

## [8.20261009.1] - 2026-10-09

### Added

- Added `Katu\Tools\Session\WarningFlash` for soft admin warning flash messages.

---

## [8.20261002.1] - 2026-10-02

### Changed

- Improved `TString::getSearchable()` and `TString::getWithAccentsRemoved()` to fold Slovak diacritics (`ľ`, `ĺ`, `ŕ`, `ô`, `ä`) into ASCII letters rather than spaces.

---

## [8.20260826.1] - 2026-08-26

### Fixed

- Merged `Base::$_undeclaredProperties` into `Model::saveWithoutCallback()` so the legacy `save()` path persists undeclared PDO-hydrated columns.

---

## [8.20260818.4] - 2026-08-18

### Removed

- Dropped unused abandoned `mandrill/mandrill` from `composer.json`.

---

## [8.20260818.3] - 2026-08-18

### Documentation

- Added `MIGRATION-4-TO-8.md` for upgrading apps from `criq/katu` 4.x (PHP 7.4) to 8.x (PHP 8.4).

---

## [8.20260818.2] - 2026-08-18

### Fixed

- PHP 8.4 deprecation fixes: `Katu\Tools\Calendar\Time` (`DateTime::createFromTimestamp(int|float): static`, no `null` passed to `DateTime`), `ArrayAccess` / `Iterator` return types on Katu collections, `Base::__set()` / `__get()` undeclared-column bag, `Locale::setPreference()` string guard for `preg_match()`, and `Sortable` string `str_pad()` arguments.

---

## [8.20260818.1] - 2026-08-18

### Changed

- Initial `8.x` major release requiring `"php": ">=8.4"`.
- Dropped `jwage/easy-csv` and `ralouphie/mimey`.
- Replaced `FILTER_SANITIZE_STRING` with `FILTER_UNSAFE_RAW` in `ColumnDescription`.
- Cast `File` to `(string)` before `realpath()`.
- Added explicit nullable types on `File`, `Setting`, `View`, and `Route`.
