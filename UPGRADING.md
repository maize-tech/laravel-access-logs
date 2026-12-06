# Upgrading

## From 1.x to 2.x

Access logs now have an `accessed_on` date column, with a unique index on the user and the day. The index guarantees a single access log per user per day even when several requests arrive at the same time, which the previous check-then-insert could not.

New installations get the column from the published migration. Existing installations must add it with a migration of their own, which also removes the duplicates that concurrent requests may have stored so far:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_logs', function (Blueprint $table) {
            $table->date('accessed_on')->nullable()->after('accessed_at');
        });

        DB::table('access_logs')->update(['accessed_on' => DB::raw('DATE(accessed_at)')]);

        $kept = DB::table('access_logs')
            ->selectRaw('MIN(id) as id')
            ->groupBy('user_type', 'user_id', 'accessed_on');

        DB::table('access_logs')
            ->whereNotIn('id', DB::query()->fromSub($kept, 'kept')->select('id'))
            ->delete();

        Schema::table('access_logs', function (Blueprint $table) {
            $table->date('accessed_on')->nullable(false)->change();
            $table->unique(['user_type', 'user_id', 'accessed_on']);
        });
    }

    public function down(): void
    {
        Schema::table('access_logs', function (Blueprint $table) {
            $table->dropUnique(['user_type', 'user_id', 'accessed_on']);
            $table->dropColumn('accessed_on');
        });
    }
};
```

On Laravel 10 the `change()` call requires the `doctrine/dbal` package.

If you use a custom model:

- add `accessed_on` to its `$fillable` attributes, if you override them;
- call `parent::booted()` if you override the `booted` method, since the day is filled there when an access log is created without it;
- if you override `registerAccess`, look the access log up by `accessed_on` instead of the date of `accessed_at`.

Rows written without Eloquent events, such as bulk inserts, must set `accessed_on` themselves.
