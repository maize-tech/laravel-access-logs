<?php

namespace Maize\AccessLogs\Tests\Support\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Maize\AccessLogs\HasAccessLogs;
use Maize\AccessLogs\InteractsWithAccessLogs;

class Member extends Authenticatable implements HasAccessLogs
{
    use InteractsWithAccessLogs;
    use SoftDeletes;

    protected $fillable = [];
}
