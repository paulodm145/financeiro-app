<?php

namespace App\Models;

use App\Core\Model;

final class Tenant extends Model
{
    protected $table = 'tenants';
    protected $fillable = ['name'];
    protected $uuidColumn = 'uuid';
}
