<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'image_url',
        'link_url',
        'position',
        'size',
        'theme',
        'sponsor',
        'is_active',
        'start_date',
        'end_date',
        'clicks',
        'views'
    ];

    protected $casts = [
        'size' => 'array',
        'sponsor' => 'array',
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'clicks' => 'integer',
        'views' => 'integer'
    ];

    // Scope for active ads
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    // Increment views
    public function incrementViews()
    {
        $this->increment('views');
    }

    // Increment clicks
    public function incrementClicks()
    {
        $this->increment('clicks');
    }
}