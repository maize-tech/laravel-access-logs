# Changelog

All notable changes to `laravel-access-logs` will be documented in this file.

## 2.0.0 - 2026-12-06

### What's Changed

* Guarantee a single access log per user per day (#23)

### Breaking change

Access logs now have an `accessed_on` date column with a unique index on the user and the day, so concurrent requests can no longer store two access logs for the same user and day.

Existing installations must add the column and the index with their own migration: see [UPGRADING](https://github.com/maize-tech/laravel-access-logs/blob/main/UPGRADING.md) for the migration and the notes for custom models.

**Full Changelog**: https://github.com/maize-tech/laravel-access-logs/compare/1.1.0...2.0.0

## 1.1.0 - 2026-12-06

### What's Changed

* Keep access logs when the model is soft deleted (#20)
* Add `delete_logs_on_model_deletion` option to keep access logs when the model is deleted (#21)
* Add optional pruning of old access logs with the `prune_after_days` option (#22)

### Behaviour change

Models using `SoftDeletes` now keep their access logs on soft delete; the logs are removed only on force delete.

**Full Changelog**: https://github.com/maize-tech/laravel-access-logs/compare/1.0.0...1.1.0

## 1.0.0 - 2026-11-11

First release 🚀
