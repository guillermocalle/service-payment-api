<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\StoreLoginRequest;
use App\Http\Requests\StoreUserRequest;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function register(StoreUserRequest $request)
    {
        $user = $this->userService->register($request->validated());

        return response()->json(['message' => 'You have successfully registered.', $user], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/login",
     *     summary="Login",
     *     description="Logs in a user and returns a JWT token.",
     *     tags={"User"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", example="secret123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Successful login."),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJh...")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function login(StoreLoginRequest $request)
    {
        try {
            $token = $this->userService->login($request->validated());

            return response()->json([
                'message' => 'Successful login.',
                'token' => $token
            ],200);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/verify-email/{id}/{hash}",
     *     summary="Verify email",
     *     description="Verifies a user's email address using the verification link.",
     *     tags={"User"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User ID",
     *         @OA\Schema(type="integer", example=5)
     *     ),
     *     @OA\Parameter(
     *         name="hash",
     *         in="path",
     *         required=true,
     *         description="Email verification hash",
     *         @OA\Schema(type="string", example="adf45a8b...")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successfully verified",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Successfully verified.")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Invalid verification link")
     * )
     */
    public function verify(int $id, string $hash)
    {
        try {
            $this->userService->verifyEmail($id, $hash);
            return response()->json(['message' => 'Successfully verified.']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/forgot-password",
     *     summary="Forgot password",
     *     description="Sends a password reset link to the user's email address.",
     *     tags={"User"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reset link sent",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="We have generated your password reset link.")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Email not found or invalid")
     * )
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        try {
            $this->userService->generateResetUrl($request->email);

            return response()->json([
                'message' => 'We have generated your password reset link.',
                //'reset_url' => $url
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/reset-password",
     *     summary="Reset password",
     *     description="Resets the password for a given user.",
     *     tags={"User"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="password", type="string", minLength=6, example="newpassword123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password reset successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Your password has been reset")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Invalid data or user not found")
     * )
     */
    public function newPassword(ResetPasswordRequest $request)
    {
        try {
            $this->userService->resetPassword($request->only('email', 'password'));

            return response()->json([
                'message' => 'Your password has been reset'
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

}
