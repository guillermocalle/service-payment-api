<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use function Symfony\Component\String\s;

/**
 * @OA\Schema(
 *     schema="Service",
 *     type="object",
 *     title="Service",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Internet 100MB"),
 *     @OA\Property(property="price", type="number", format="float", example=45.50),
 *     @OA\Property(
 *           property="coin",
 *           ref="#/components/schemas/Coin"
 *       ),
 * )
 */

class Service extends Model
{
    protected $fillable = ['name', 'price', 'coin_id'];
    private array $arrayPaymentMonth = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $name, float $price, Coin $coin): Service
    {
        if (empty($name)) {
            throw new \RuntimeException("Service name cannot be empty");
        }

        $normalized = mb_strtolower(trim($name));
        $exists = self::whereRaw('LOWER(name) = ?', [$normalized])->exists();

        if ($exists) {
            throw new \RuntimeException("Service already exists");
        }

        if ($price === null) {
            throw new \RuntimeException("Service price cannot be null");
        }

        if (!is_numeric($price)) {
            throw new \RuntimeException("Service price must be a number");
        }

        $price = (float)$price;

        if ($price <= 0) {
            throw new \RuntimeException("Service price must be greater than 0");
        }

        return new Service([
            'name' => $name,
            'price' => $price,
            'coin_id' => $coin->id,
        ]);
    }

    public function getAllServices()
    {
        return self::all();
    }

    public function getServiceById(int $id)
    {
        $service = self::find($id);
        if (!$service) {
            throw new \RuntimeException("Service not found");
        }

        return $service;
    }

    public function createService(string $name, float $price, Coin $coin)
    {
        $service = self::at($name, $price, $coin);
        $service->save();
        return $service;
    }

    public function updateService(string $name, float $price, Coin $coin)
    {
        $aux = self::at($name, $price, $coin);

        $existing = self::where('name', $aux->name)
            ->where('id', '!=', $this->id)
            ->first();

        if ($existing) {
            throw new \RuntimeException("A service with the same name already exists.");
        }

        $this->name = $aux->name;
        $this->price = $aux->price;
        $this->coin_id = $aux->coin_id;

        $this->save();
        return $this;
    }

    public function getArrayPaymentMonth(): array
    {
        return $this->arrayPaymentMonth;
    }

    public function addPaymentMonth(PaymentMonth $paymentMonth): void
    {
        $period = $paymentMonth->getPaymentPeriod();
        $year = $period->getYear();
        $month = $period->getMonth();

        if ($paymentMonth->getAmount() != $this->price) {
            throw new \RuntimeException("Payment must be equal to the price of the service");
        }

        if (!isset($this->arrayPaymentMonth[$year]))
        {
            $this->arrayPaymentMonth[$year] = [];
        }

        $this->arrayPaymentMonth[$year][$month] = $paymentMonth;
    }

    public function addAnnualPayment(PaymentMonth $paymentMonth): void
    {
        $period = $paymentMonth->getPaymentPeriod();
        $year = $period->getYear();

        if ($paymentMonth->getAmount() != $this->price) {
            throw new \RuntimeException("Payment must be equal to the price of the service");
        }

        if ($this->yearHasPayments($year) && 0 < count($this->arrayPaymentMonth[$year])) {
            throw new \RuntimeException("Cannot add annual payment");
        }

        $this->arrayPaymentMonth[$year] = [];

        for ($month = 1; $month <= 12; $month++) {

            $period = PaymentPeriod::at($month, $year);

            $monthlyPayment = PaymentMonth::at(
                $this->price,
                $period,
                $paymentMonth->getPaymentMethod(),
                $paymentMonth->getPaymentState()
            );

            $this->arrayPaymentMonth[$year][$month] = $monthlyPayment;
        }
    }

    public function yearHasPayments(int $year): bool
    {
        return isset($this->arrayPaymentMonth[$year]);
    }

    public function verifiedMonthPayment(int $year, int $month): bool
    {
        return isset($this->arrayPaymentMonth[$year][$month]);
    }

    public function deletePaymentMonth(PaymentMonth $paymentMonth): void
    {
        if ($paymentMonth->getPaymentState()->getStateName() !== PaymentState::PAID) {
            throw new \RuntimeException("Invalid paid status.");
        }

        $period = $paymentMonth->getPaymentPeriod();
        $year = $period->getYear();
        $month = $period->getMonth();

        if (!isset($this->arrayPaymentMonth[$year][$month])) {
            throw new \RuntimeException("Payment month not found.");
        }

        unset($this->arrayPaymentMonth[$year][$month]);

        if (empty($this->arrayPaymentMonth[$year])) {
            unset($this->arrayPaymentMonth[$year]);
        }
    }

    public function deleteAnnualPayment(int $year): void
    {
        if (!isset($this->arrayPaymentMonth[$year])) {
            throw new \RuntimeException("No annual payment.");
        }

        $allPaid = true;

        foreach ($this->arrayPaymentMonth[$year] as $paymentMonth) {
            if ($paymentMonth->getPaymentState()->getStateName() !== PaymentState::PAID) {
                $allPaid = true;
                break;
            }
        }

        if ($allPaid) {
            unset($this->arrayPaymentMonth[$year]);
            return;
        }

        $hasRemovedMonths = false;

        foreach ($this->arrayPaymentMonth[$year] as $paymentMonth) {
            if ($paymentMonth === null) {
                $hasRemovedMonths = true;
            }
        }

        unset($this->arrayPaymentMonth[$year]);
        if ($hasRemovedMonths) {
            unset($this->arrayPaymentMonth[$year]);
        } else {
            throw new \RuntimeException("Cannot delete annual payment. Some months are unpaid.");
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function getCoin(): Coin
    {
        return $this->coin;
    }

    public function coin()
    {
        return $this->belongsTo(Coin::class);
    }

    public function companyCustomerServices()
    {
        return $this->hasMany(CompanyCustomerService::class);
    }

}
