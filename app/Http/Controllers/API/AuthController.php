<?php

namespace App\Http\Controllers\API;

use App\DTOs\Auth\AuthResponseDto;
use App\DTOs\Auth\LoginRequestDto;
use App\DTOs\Auth\RegisterRequestDto;
use App\DTOs\Auth\UserDto;
use App\Http\Controllers\Controller;
use App\Models\RefreshToken;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(Request $request): JsonResponse
    {
        $validatedData = $this->validateRegistration($request);
        $dto = RegisterRequestDto::fromRequest($validatedData);

        $user = $this->createUser($dto);
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        $response = AuthResponseDto::fromUser($user, $accessToken);

        return $this->successResponse(
            $response->toArray(),
            'User registered successfully',
            201
        )->cookie('refresh_token', $refreshToken, 60 * 24 * 7, null, null, false, true);
    }

    public function login(Request $request): JsonResponse
    {
        $validatedData = $this->validateLogin($request);
        $dto = LoginRequestDto::fromRequest($validatedData);

        $user = $this->findUserByEmail($dto->email);

        if (!$this->verifyPassword($user, $dto->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        $response = AuthResponseDto::fromUser($user, $accessToken);

        return $this->successResponse(
            $response->toArray(),
            'Login successful'
        )->cookie('refresh_token', $refreshToken, 60 * 24 * 7, null, null, false, true);
    }

    public function refreshToken(Request $request): JsonResponse
    {
        $refreshTokenValue = $request->cookie('refresh_token');

        if (!$refreshTokenValue) {
            return $this->errorResponse(
                'Refresh token not provided',
                null,
                401
            );
        }

        $refreshToken = RefreshToken::where('token', $refreshTokenValue)->first();

        if (!$refreshToken || $refreshToken->isExpired()) {
            return $this->errorResponse(
                'Invalid or expired refresh token',
                null,
                401
            );
        }

        $user = $refreshToken->user;
        $newAccessToken = $this->generateAccessToken($user);
        $newRefreshToken = $this->generateRefreshToken($user);

        // Delete old refresh token
        $refreshToken->delete();

        $response = AuthResponseDto::fromUser($user, $newAccessToken);

        return $this->successResponse(
            $response->toArray(),
            'Token refreshed successfully'
        )->cookie('refresh_token', $newRefreshToken, 60 * 24 * 7, null, null, false, true);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->revokeCurrentToken($request);

        // Delete refresh token if exists
        $refreshTokenValue = $request->cookie('refresh_token');
        if ($refreshTokenValue) {
            RefreshToken::where('token', $refreshTokenValue)->delete();
        }

        return $this->successResponse(
            null,
            'Logged out successfully'
        )->cookie('refresh_token', '', -1);
    }

    public function me(Request $request): JsonResponse
    {
        $userDto = UserDto::fromModel($request->user());

        return $this->successResponse(
            $userDto->toArray(),
            'User retrieved successfully'
        );
    }

    private function validateRegistration(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,organizer,customer'],
        ]);
    }

    private function validateLogin(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
    }

    private function createUser(RegisterRequestDto $dto): User
    {
        return User::create([
            'name' => $dto->name,
            'email' => $dto->email,
            'password' => Hash::make($dto->password),
            'phone' => $dto->phone,
            'role' => $dto->role,
        ]);
    }

    private function findUserByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    private function verifyPassword(?User $user, string $password): bool
    {
        if (!$user) {
            return false;
        }

        return Hash::check($password, $user->password);
    }

    private function generateAccessToken(User $user): string
    {
        return $user->createToken('auth-token')->plainTextToken;
    }

    private function generateRefreshToken(User $user): string
    {
        $token = Str::random(64);

        RefreshToken::create([
            'user_id' => $user->id,
            'token' => $token,
            'expires_at' => now()->addDays(7),
        ]);

        return $token;
    }

    private function revokeCurrentToken(Request $request): void
    {
        $request->user()->currentAccessToken()->delete();
    }
}
