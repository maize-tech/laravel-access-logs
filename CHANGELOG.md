# Changelog

All notable changes to `laravel-access-logs` will be documented in this file.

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
