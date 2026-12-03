<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function congoleseNumbers(): array
    {
        return [
            'format local' => ['0812345678', '+243812345678'],
            'sans zéro' => ['812345678', '+243812345678'],
            'indicatif sans +' => ['243812345678', '+243812345678'],
            'international avec espaces' => ['+243 81 234 56 78', '+243812345678'],
            'préfixe 00' => ['00243 97 123 45 67', '+243971234567'],
            'avec tirets' => ['099-123-4567', '+243991234567'],
        ];
    }

    #[DataProvider('congoleseNumbers')]
    public function test_congolese_numbers_are_normalized_to_e164(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    public function test_foreign_international_numbers_are_kept(): void
    {
        $this->assertSame('+33612345678', PhoneNumber::normalize('+33 6 12 34 56 78'));
    }

    public function test_invalid_numbers_return_null(): void
    {
        $this->assertNull(PhoneNumber::normalize('12345'));
        $this->assertNull(PhoneNumber::normalize('+243112345678')); // ne commence pas par 8 ou 9
        $this->assertNull(PhoneNumber::normalize('abc'));
        $this->assertNull(PhoneNumber::normalize(''));
        $this->assertNull(PhoneNumber::normalize(null));
    }
}
