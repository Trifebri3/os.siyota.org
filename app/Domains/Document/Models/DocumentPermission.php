<?php

namespace App\Domains\Document\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentPermission extends Model
{
    protected $fillable = [
        'permissionable_type',
        'permissionable_id',
        'grantee_type',
        'grantee_id',
        'access_level',
    ];
}
