<?php

namespace App\DTOs\Auth;

use App\Models\User;

class AuthResponseDto
{
    public function __construct(
        public readonly UserDto $user,
        public readonly string $accessToken,
        public readonly string $tokenType = 'Bearer',
    ) {
    }

    public static function fromUser(User $user, string $token): self
    {
        return new self(
            user: UserDto::fromModel($user),
            accessToken: $token,
        );
    }

    public function toArray(): array
    {
        return [
            'user' => $this->user->toArray(),
            'access_token' => $this->accessToken,
            'token_type' => $this->tokenType,
        ];
    }
}
