<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartialPayment extends Model
{
    protected $table = 'partial_payment';

    protected $fillable = ['partial_amount', 'partial_payment_date_id'];

    public static function at(float $partialAmount, PartialPaymentDate $date): PartialPayment
    {
        if ($partialAmount <= 0) {
            throw new \RuntimeException('Partial amount must be positive.');
        }

        return new self([
            'partial_amount' => $partialAmount,
            'partial_payment_date_id' => $date->id,
        ]);
    }

    public function partialPaymentDate()
    {
        return $this->belongsTo(PartialPaymentDate::class, 'partial_payment_date_id');
    }

    public function paymentMonths()
    {
        return $this->belongsToMany(PaymentMonth::class, 'partial_payment_payment_month')
            ->withTimestamps();
    }

}
