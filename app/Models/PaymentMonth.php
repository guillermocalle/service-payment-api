<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * @OA\Schema(
 *     schema="PaymentMonth",
 *     type="object",
 *     title="PaymentMonth",
 *
 *     @OA\Property(property="amount", type="number", format="float", example=45.50),
 *     @OA\Property(
 *           property="customer",
 *           ref="#/components/schemas/Customer"
 *       ),
 *     @OA\Property(
 *          property="service",
 *          ref="#/components/schemas/Service"
 *      ),
 *     @OA\Property(
 *          property="payment_period",
 *          ref="#/components/schemas/PaymentPeriod"
 *      ),
 *      @OA\Property(
 *          property="payment_method",
 *          ref="#/components/schemas/PaymentMethod"
 *      ),
 *      @OA\Property(
 *          property="payment_state",
 *          ref="#/components/schemas/PaymentState"
 *      )
 * )
 */

class PaymentMonth extends Model
{
    protected $fillable = ['amount', 'payment_period_id', 'payment_method_id', 'payment_state_id'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(float $amount, PaymentPeriod $paymentPeriod, PaymentMethod $paymentMethod, PaymentState $paymentState): PaymentMonth
    {
        if ($amount < 0) {
            throw new RuntimeException('Amount must be positive.');
        }

        return new self([
            'amount' => $amount,
            'payment_period_id' => $paymentPeriod->id,
            'payment_method_id' => $paymentMethod->id,
            'payment_state_id' => $paymentState->id,
        ]);
    }

    public function getAllPaymentMonths()
    {
        return self::with(['paymentPeriod', 'paymentMethod', 'paymentState'])->get();
    }

    public function getPaymentMonthById(int $id)
    {
        $paymentMonth = self::with(['paymentPeriod', 'paymentMethod', 'paymentState'])->find($id);

        if (!$paymentMonth) {
            throw new \RuntimeException("Payment Month not found.");
        }

        return $paymentMonth;
    }

    public function createPaymentMonth(float $amount, PaymentPeriod $paymentPeriod, PaymentMethod $paymentMethod, PaymentState $paymentState)
    {
        $paymentMonth = self::at($amount, $paymentPeriod, $paymentMethod, $paymentState);
        $paymentMonth->save();

        return $paymentMonth;
    }

    public function deletePaymentMonth()
    {
        return $this->delete();
    }

    public function deleteAnnualPayment()
    {
        return $this->delete();
    }

    public function updatePaymentMonth(array $data): self
    {
        $this->update([
            'amount' => $data['amount'],
            'payment_method_id' => $data['payment_method']['id'],
            'payment_state_id' => $data['payment_state']['id'],
            'payment_period_id' => $data['payment_period_id'] ?? $this->payment_period_id,
        ]);

        return $this->load([
            'companyCustomerServices.companyCustomer.customer',
            'companyCustomerServices.companyCustomer.company',
            'companyCustomerServices.service.coin',
            'paymentPeriod',
            'paymentMethod',
            'paymentState'
        ]);
    }

    public function paymentPeriod()
    {
        return $this->belongsTo(PaymentPeriod::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function paymentState()
    {
        return $this->belongsTo(PaymentState::class);
    }

    public function companyCustomerServices()
    {
        return $this->belongsToMany(CompanyCustomerService::class, 'company_customer_service_payment_month')->withTimestamps();
    }

    public function partialPayments()
    {
        return $this->belongsToMany(PartialPayment::class, 'partial_payment_payment_month')
            ->withTimestamps();
    }

}
