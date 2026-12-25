<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AboutPage extends Model
{
    public $incrementing = false;

    protected function casts(): array
    {
        return ['draft' => 'array', 'published' => 'array', 'revision' => 'integer'];
    }

    public function imageKeys(): array
    {
        return array_values(array_unique(array_filter([
            ...array_column($this->draft['gallery'] ?? [], 'key'),
            ...array_column($this->published['gallery'] ?? [], 'key'),
            ...array_column(array_column($this->draft['sections'], 'photo'), 'key'),
            ...array_column(array_column($this->published['sections'], 'photo'), 'key'),
        ])));
    }
}
