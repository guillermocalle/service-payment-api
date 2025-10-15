<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Company",
 *     type="object",
 *     title="Company",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="MyCompany"),
 *     @OA\Property(property="phone", type="string", example=65789987),
 *     @OA\Property(property="address", type="string", example="Av. Panamericana #123"),
 *     @OA\Property(
 *            property="customer",
 *            ref="#/components/schemas/Customer"
 *        ),
 * )
 */

class Company extends Model
{
    protected $fillable = ['name', 'phone', 'address'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $companyName, string $phone, string $address) : Company
    {
        if (empty($companyName)) {
            throw new \RuntimeException("Company name cannot be empty");
        }

        if (empty($phone)) {
            throw new \RuntimeException("Company phone cannot be empty");
        }

        if (!preg_match('/^(\+?\d{1,4})?[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{6,14}$/', $phone)) {
            throw new \RuntimeException("Invalid phone number");
        }

        if (empty($address)) {
            throw new \RuntimeException("Company address cannot be empty");
        }

        return new Company([
            'name' => $companyName,
            'phone' => $phone,
            'address' => $address,
        ]);
    }

    public function getCompanyById(int $id)
    {
        $company = self::find($id);
        if (!$company) {
            throw new \RuntimeException("Company not found");
        }

        return $company;
    }

    public function createCompany(string $name, string $phone, string $address)
    {
        $company = self::at($name, $phone, $address);
        $company->save();
        return $company;
    }

    public function updateCompany(string $name, string $phone, string $address)
    {
        $aux = self::at($name, $phone, $address);

        $existing = self::where('name', $aux->name)
            ->where('id', '!=', $this->id)
            ->first();

        if ($existing) {
            throw new \RuntimeException("A company with the same name already exists.");
        }

        $this->name = $aux->name;
        $this->phone = $aux->phone;
        $this->address = $aux->address;

        $this->save();
        return $this;
    }

    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'company_customer')->withTimestamps();
    }

}
