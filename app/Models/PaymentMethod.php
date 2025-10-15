<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Event\RuntimeException;
use function PHPUnit\Framework\throwException;

/**
 * @OA\Schema(
 *     schema="PaymentMethod",
 *     type="object",
 *     title="PaymentMethod",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="method_name", type="string", example="Cash"),
 * )
 */
class PaymentMethod extends Model
{
    protected $fillable = ['method_name'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $nameMethod): PaymentMethod
    {
        if (empty($nameMethod)) {
            throw new \RuntimeException("PaymentMethod name cannot be empty");
        }

        return new PaymentMethod(['method_name' => $nameMethod]);
    }

    public function getAllPaymentMethods()
    {
        return self::all();
    }

    public function getPaymentMethodById(int $id)
    {
        $paymentMethod = self::find($id);
        if (!$paymentMethod) {
            throw new \RuntimeException("Payment Method not found");
        }

        return $paymentMethod;
    }

    public function createPaymentMethod(string $methodName)
    {
        $paymentMethod = self::at($methodName);
        $paymentMethod->save();
        return $paymentMethod;
    }

    public function updatePaymentMethod(string $methodName)
    {
        $methodName = trim($methodName);

        if (empty($methodName)) {
            throw new \RuntimeException("Payment Method name cannot be empty");
        }

        if (self::where('method_name', [$methodName])
            ->where('id', '<>', $this->id)
            ->exists()) {
            throw new \RuntimeException("Payment Method name already exists.");
        }

        $this->method_name = $methodName;
        $this->save();

        return $this;
    }

    public function paymentMonths()
    {
        return $this->hasMany(PaymentMonth::class);
    }

}
