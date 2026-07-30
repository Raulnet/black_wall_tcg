<?php

declare(strict_types=1);

namespace App\User\Fixtures;

use App\User\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Exposes <hashedPassword('...')> to the Alice fixture files so credentials stay
 * readable in YAML while being stored with the hasher configured in security.yaml
 * (bcrypt/argon in dev, the cheap test settings in the test environment).
 */
final class PasswordFakerProvider
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function hashedPassword(string $plainPassword): string
    {
        return $this->passwordHasher->hashPassword(new User(), $plainPassword);
    }
}
