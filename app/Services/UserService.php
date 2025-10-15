<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserState;
use App\Repositories\UserRepository;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class UserService
{
    public function __construct(
        protected UserRepository $userRepository
    ) {}

    public function register(array $data)
    {
        $user = new User([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'user_state_id' => UserState::where('name', UserState::INACTIVE)->first()->id,
        ]);

        $this->userRepository->save($user);

        $user->sendEmailVerificationNotification();

        return $user;
    }

    public function login(array $data)
    {
        $email = $data['email'];
        $password = $data['password'];

        $user = $this->userRepository->findByEmail($email);

        if (!$user || !Hash::check($password, $user->password) ) {
            throw new \RuntimeException('Invalid credentials.');
        }

        if ($user->userState->name !== 'active') {
            throw new \RuntimeException('You are not verified.');
        }

        return auth()->login($user);
    }

    public function verifyEmail(int $id, string $hash): void
    {
        $user = $this->userRepository->findById($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            throw new \RuntimeException('The verification URL is invalid.');
        }

        $this->userRepository->updateStateToActive($user);
    }


    public function generateResetUrl(string $email): string
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user) {
            throw new \RuntimeException('This email is not registered.');
        }

        $resetUrl = "http://localhost:3000/password-reset?email={$email}";

        Mail::raw("You requested to reset your password. Click this link to reset: {$resetUrl}", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Reset your password');
        });

        return $resetUrl;
        //return "http://localhost:3000/password-reset?email={$email}";
    }

    public function resetPassword(array $data): void
    {
        $user = $this->userRepository->findByEmail($data['email']);

        if (!$user) {
            throw new \RuntimeException('This email is not registered.');
        }

        $user->password = Hash::make($data['password']);
        $user->save();
    }

}
