<?php

namespace Tests\Unit;

use App\Support\EdlId;
use PHPUnit\Framework\TestCase;

class EdlIdTest extends TestCase
{
    public function test_generated_id_matches_the_official_format(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $id = EdlId::generate();

            $this->assertMatchesRegularExpression('/^EDL-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $id);
            $this->assertTrue(EdlId::isValid($id));
        }
    }

    public function test_generated_id_never_contains_ambiguous_characters(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $body = substr(EdlId::generate(), 4);

            $this->assertDoesNotMatchRegularExpression('/[01OILU]/', $body);
        }
    }

    public function test_invalid_ids_are_rejected(): void
    {
        $this->assertFalse(EdlId::isValid('EDL-0000-0000'));
        $this->assertFalse(EdlId::isValid('edl-ABCD-EFGH'));
        $this->assertFalse(EdlId::isValid('EDL-ABCDEFGH'));
        $this->assertFalse(EdlId::isValid(''));
    }
}
