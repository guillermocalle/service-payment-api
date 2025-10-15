<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Customer",
 *     type="object",
 *     title="Customer",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="full_name", type="string", example="Juan Perez"),
 *     @OA\Property(property="phone", type="string", example=65123321),
 *     @OA\Property(property="monthly_due_date", type="string", format="date", example="2025-01-01"),
 *     @OA\Property(
 *            property="service",
 *            ref="#/components/schemas/Service"
 *        ),
 * )
 */

class Customer extends Model
{
    protected $fillable = ['full_name', 'phone', 'monthly_due_date'];
    protected $casts = ['monthly_due_date' => 'date:Y-m-d'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $fullName, string $phone, string $monthlyDueDate) : Customer
    {
        if (empty($fullName)) {
            throw new \RuntimeException("Customer name cannot be empty");
        }

        if (empty($phone)) {
            throw new \RuntimeException("Customer phone cannot be empty");
        }

        if (!preg_match('/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/', $phone)) {
            throw new \RuntimeException("Invalid phone number");
        }

        if (empty($monthlyDueDate)) {
            throw new \RuntimeException("Customer monthlyDueDate cannot be empty");
        }

        return new Customer([
            'full_name' => $fullName,
            'phone' => $phone,
            'monthly_due_date' => $monthlyDueDate,
        ]);
    }

    public function getAllCustomers()
    {
        return self::all();
    }

    public function getCustomerById(int $id)
    {
        $customer = self::find($id);
        if (!$customer) {
            throw new \RuntimeException("Customer not found");
        }

        return $customer;
    }

    public function createCustomer(string $fullName, string $phone, string $monthlyDueDate)
    {
        $customer = self::at($fullName, $phone, $monthlyDueDate);
        $customer->save();
        return $customer;
    }

    public function updateCustomer(string $fullName, float $phone, Coin $coin)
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

    public function hasService(Service $service) : bool
    {
        return $this->services()->where('id', $service->id)->exists();
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_customer')->withTimestamps();
    }

    public function companyCustomers()
    {
        return $this->hasMany(CompanyCustomer::class);
    }

}
