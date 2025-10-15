<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserState extends Model
{
    protected $fillable = ['name'];
    public const INACTIVE = 'inactive';
    public const ACTIVE = 'active';
    public const SUSPENDED = 'suspended';

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $name): UserState
    {
        if (empty($name)) {
            throw new \RuntimeException("UserState name cannot be empty");
        }

        $validStates = [self::INACTIVE, self::ACTIVE, self::SUSPENDED];

        if (!in_array($name, $validStates)) {
            throw new \RuntimeException("Invalid userState name");
        }

        return new UserState(['name' => $name]);
    }

    public function isActive(): bool
    {
        return $this->name === self::ACTIVE;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

}
