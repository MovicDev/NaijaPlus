<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsletterSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'name',
        'is_active',
        'preferences',
        'last_sent_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'preferences' => 'array',
        'last_sent_at' => 'datetime'
    ];
}