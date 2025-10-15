<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="Coin",
 *     type="object",
 *     title="Coin",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="BS"),
 * )
 */

class Coin extends Model
{
    protected $fillable = ['name'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $nameCoin): Coin
    {
        $nameCoin = strtoupper(trim($nameCoin));

        if (empty($nameCoin)) {
            throw new \RuntimeException("Coin name cannot be empty");
        }

        if (!preg_match('/^[A-Z]{2,5}$/', $nameCoin)) {
            throw new \RuntimeException("Coin name must contain only letters (2–5 characters).");
        }

        if (self::whereRaw('UPPER(name) = ?', [$nameCoin])->exists()) {
            throw new \RuntimeException("Coin already exists.");
        }

        return new Coin(['name' => strtoupper($nameCoin)]);
    }

    public function getAllCoins()
    {
        return self::all();
    }

    public function getCoinById(int $id)
    {
        $coin = self::find($id);
        if (!$coin) {
            throw new \RuntimeException("Coin not found");
        }

        return $coin;
    }

    public function createCoin(string $name)
    {
        $coin = self::at($name);
        $coin->save();
        return $coin;
    }

    public function updateCoin(string $name)
    {
        $name = strtoupper(trim($name));

        if (empty($name)) {
            throw new \RuntimeException("Coin name cannot be empty");
        }

        if (!preg_match('/^[A-Z]{2,5}$/', $name)) {
            throw new \RuntimeException("Coin name must contain only letters (2–5 characters).");
        }

        if (self::whereRaw('UPPER(name) = ?', [$name])
            ->where('id', '<>', $this->id)
            ->exists()) {
            throw new \RuntimeException("Coin name already exists.");
        }

        $this->name = $name;
        $this->save();

        return $this;
    }

    public function getNameCoin(): string
    {
        return $this->name;
    }

    public function setNameCoin(string $value): void
    {
        if (empty($value)) {
            throw new \RuntimeException("New coin name cannot be empty");
        }
        $this->name = strtoupper($value);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

}
