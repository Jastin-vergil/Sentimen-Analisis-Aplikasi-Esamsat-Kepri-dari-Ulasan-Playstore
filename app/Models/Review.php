<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'analisis_ulasan';
    protected $fillable = [
        'user_id', 'text', 'rating', 'reviewed_at',
        'model', 'status', 'label', 'confidence',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
