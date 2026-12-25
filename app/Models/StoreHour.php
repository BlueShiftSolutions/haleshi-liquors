<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreHour extends Model
{
    protected $fillable = ['iso_weekday', 'opens_at', 'closes_at', 'closes_next_day'];

    public function dayName(): string
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$this->iso_weekday - 1];
    }

    public function displayRange(): string
    {
        $format = fn ($time) => \DateTimeImmutable::createFromFormat('!H:i', substr($time, 0, 5), new \DateTimeZone('Asia/Kathmandu'))->format('g:i A');
        $end = $this->closes_next_day && substr($this->closes_at, 0, 5) === '00:00'
            ? 'Midnight'
            : $format($this->closes_at).($this->closes_next_day ? ' (next day)' : '');

        return $format($this->opens_at).' – '.$end;
    }

    protected function casts(): array
    {
        return ['closes_next_day' => 'boolean'];
    }
}
