<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="PaymentPeriod",
 *     type="object",
 *     title="PaymentPeriod",
 *
 *     @OA\Property(property="month", type="integer", example=1),
 *     @OA\Property(property="year", type="integer", example=2025)
 * )
 */

class PaymentPeriod extends Model
{
    protected $fillable = ['month', 'year'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(int $month, int $year): PaymentPeriod
    {
        $currentYear = (int) date('Y');

        if ($year < 1900 || $year > $currentYear) {
            throw new \RuntimeException("Invalid year");
        }

        if ($month > 12) {
            throw new \RuntimeException("Invalid month 1-12.");
        }

        if ($month < 1) {
            throw new \RuntimeException("Invalid");
        }

        return new PaymentPeriod(['month' => $month, 'year' => $year]);
    }

    public function getAllPaymentPeriods()
    {
        return self::all();
    }

    public function getPaymentPeriodById(int $id)
    {
        $paymentPeriod = self::find($id);

        if (!$paymentPeriod) {
            throw new \RuntimeException("Payment Period not found");
        }

        return $paymentPeriod;
    }

    public function createPaymentPeriod(int $month, int $year)
    {
        $exists = self::where('month', $month)
            ->where('year', $year)
            ->exists();

        if ($exists) {
            throw new \RuntimeException("Payment Period already exists.");
        }

        $paymentPeriod = self::at($month, $year);
        $paymentPeriod->save();

        return $paymentPeriod;
    }

    public function updatePaymentPeriod(int $month, int $year)
    {
        $exists = self::where('month', $month)
            ->where('year', $year)
            ->where('id', '!=', $this->id)
            ->exists();

        if ($exists) {
            throw new \RuntimeException("Payment Period already exists.");
        }

        $this->month = $month;
        $this->year = $year;
        $this->save();
    }

    public function paymentMonths()
    {
        return $this->hasMany(PaymentMonth::class);
    }

}
