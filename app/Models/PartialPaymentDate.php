<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartialPaymentDate extends Model
{
    protected $fillable = ['day', 'month'];

    public static function at(int $day, int $month): PartialPaymentDate
    {
        if ($day < 1 || $day > 31) {
            throw new \RuntimeException("Invalid day (1–31).");
        }

        if ($month < 1 || $month > 12) {
            throw new \RuntimeException("Invalid month (1–12).");
        }

        if ($month == 2 && $day > 29) {
            throw new \RuntimeException("Invalid date: February has max 29 days.");
        }

        return new PartialPaymentDate(['day' => $day, 'month' => $month]);
    }

    public function partialPayments()
    {
        return $this->hasMany(PartialPayment::class);
    }

}
