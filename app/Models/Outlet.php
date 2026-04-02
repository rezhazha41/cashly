<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    /** @use HasFactory<\Database\Factories\OutletFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    public function tables()
    {
        return $this->hasMany(Table::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
