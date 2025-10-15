<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
//class User extends Model
class User extends Authenticatable implements MustVerifyEmail, JWTSubject
{
    use Notifiable;

    protected $fillable = [
        'email',
        'password',
        'user_state_id'
    ];

    private UserState $stateTest;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    public static function at(string $email, string $password): User
    {
        if (empty($email)) {
            throw new \RuntimeException("Email cannot be empty");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException("Invalid email format");
        }

        if (empty($password)) {
            throw new \RuntimeException("Password cannot be empty");
        }

        if (strlen($password) < 6) {
            throw new \RuntimeException("Password must be at least 6 characters");
        }

        return new User([
            'email' => $email,
            'password' => $password
        ]);
    }

    public function register(array &$users): void
    {
        foreach ($users as $existingUser) {
            if ($existingUser->getEmail() === $this->email) {
                throw new \RuntimeException("Duplicate email user.");
            }
        }

        $this->stateTest = UserState::at(UserState::INACTIVE);
        $this->user_state_id = $this->stateTest->id;

        $users[] = $this;
    }

    public function verify(): void
    {
        $this->stateTest = UserState::at(UserState::ACTIVE);
        $this->user_state_id = $this->stateTest->id;
    }

    public function isActive(): bool
    {
        return $this->stateTest->isActive();
    }

    public function authenticate(string $email, string $password): void
    {
        if (!$this->isActive()) {
            throw new \RuntimeException("Only active users can login.");
        }

        if ($this->email !== $email || $this->password !== $password) {
            throw new \RuntimeException("Incorrect credentials");
        }
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getState(): string
    {
        return $this->stateTest->getName();
    }

    public function userState()
    {
        return $this->belongsTo(UserState::class);
    }


    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

}
