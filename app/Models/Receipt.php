<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receipt extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'store_name',
        'total_amount',
        'receipt_date',
        'items',
        'photo_path',
        'source',
        'note',
        'is_archived',
    ];

    protected $casts = [
        'items'       => 'array',
        'total_amount'=> 'decimal:2',
        'receipt_date'=> 'date',
        'is_archived' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
