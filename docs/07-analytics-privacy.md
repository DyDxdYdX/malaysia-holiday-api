# Analytics and Privacy

The application records request counts by UTC date. The middleware counts API responses with HTTP status 200 and API not-found responses with HTTP status 404, subject to the existing path exclusions. Each eligible response increments one daily counter after the response is sent. `ANALYTICS_ENABLED=false` disables new counting. The analytics counter stores dates and counts only.

The admin dashboard shows daily, monthly, annual, and all-time recorded traffic. An unavailable period has no recorded API count. Period totals can cover only part of the selected dates. The API historically surpassed **1 million cumulative requests**. The milestone is shown separately because some of the underlying records are unavailable.

## Historical cutover

The previous daily `analytics:prune` command removed expired raw requests and summaries older than `ANALYTICS_RETENTION_DAYS`, which defaulted to 90 days. Daily counts now have no scheduled retention limit.

Before deploying, back up the database. Once the new code is deployed, let any old requests and scheduled analytics commands finish before importing so the legacy tables stay fixed during verification. Build or deploy the frontend assets using the existing release process.

```shell
php artisan migrate --force --no-interaction
php artisan analytics:import-history --no-interaction
```

The import groups surviving raw rows by UTC day and route type, compares those counts with the old daily rollups, and retains the larger count where the sources overlap. The all-route count also uses the old all-route rollup when it exceeds the combined route counts. The sources lack a shared request watermark, so a partially overlapping day can still be undercounted. The import verifies the daily historical values. It can be rerun against the same sources and the live counter continues independently.

Review the reported import totals and the dashboard. With a restorable backup, run the following command to verify the historical counts again and reclaim the legacy tables.

```shell
php artisan analytics:import-history --drop-legacy --no-interaction
```

After cleanup, raw rows, latency samples, endpoint breakdowns and visitor-level data require the backup to restore. If reverting the application, keep a copy of `analytics_daily_requests` so you can preserve traffic recorded since cutover. The previous dashboard reads the legacy tables.

## Security and hosting

The daily `audit:prune` command preserves the existing audit-log retention policy. It runs only when `AUDIT_LOG_PRUNING_ENABLED=true`, with the cutoff set by `AUDIT_LOG_RETENTION_DAYS`. Application error logging and admin security audit records are separate from traffic analytics.

`ANALYTICS_TRUSTED_PROXIES` continues to configure explicit trusted proxy IPs or CIDR ranges for Laravel. Hostinger access logs are managed independently.
