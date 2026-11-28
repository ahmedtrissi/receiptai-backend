<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroqCall extends Model
{
    protected $fillable = [
        'user_id',
        'input_tokens',
        'output_tokens',
        'success',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
