<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'member_region_id',
        'name',
        'phone',
        'email',
        'address',
        'is_active',
    ];

    public function region()
    {
        return $this->belongsTo(MemberRegion::class, 'member_region_id');
    }
}
