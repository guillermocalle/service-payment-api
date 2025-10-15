<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="PaymentState",
 *     type="object",
 *     title="PaymentState",
 *     @OA\Property(property="id", type="integer", example=2),
 *     @OA\Property(property="state_name", type="string", example="Paid"),
 * )
 */

class PaymentState extends Model
{
    protected $fillable = ['state_name'];

    public const PENDING = 'Pending';
    public const PAID = 'Paid';

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $stateName): PaymentState
    {
        if (empty($stateName)) {
            throw new \RuntimeException("PaymentState name cannot be empty");
        }

        return new PaymentState(['state_name' => $stateName]);
    }

    public function getAllPaymentStates()
    {
        return self::all();
    }

    public function getPaymentStateById(int $id)
    {
        $paymentState = self::find($id);
        if (!$paymentState) {
            throw new \RuntimeException("Payment State not found");
        }

        return $paymentState;
    }

    public function createPaymentState(string $stateName)
    {
        $paymentState = self::at($stateName);
        $paymentState->save();
        return $paymentState;
    }

    public function updatePaymentState(string $stateName)
    {
        $stateName = trim($stateName);

        if (empty($stateName)) {
            throw new \RuntimeException("Payment State name cannot be empty");
        }

        if (self::where('state_name', [$stateName])
            ->where('id', '<>', $this->id)
            ->exists()) {
            throw new \RuntimeException("Payment State name already exists.");
        }

        $this->state_name = $stateName;
        $this->save();

        return $this;
    }

    public function paymentMonths()
    {
        return $this->hasMany(PaymentMonth::class);
    }

}
