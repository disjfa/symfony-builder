<?php

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class LoginCodeRequest
{
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{6}$/D', message: 'Enter the six-digit code from your email.')]
    private string $code = '';

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }
}
