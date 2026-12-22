<?php

namespace Tests\Unit;

use App\Support\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeTest extends TestCase
{
    public static function urls(): array
    {
        return [
            'identifiant' => ['aqz-KE-bpKQ', 'aqz-KE-bpKQ'],
            'watch' => ['https://www.youtube.com/watch?v=aqz-KE-bpKQ&t=12s', 'aqz-KE-bpKQ'],
            'mobile' => ['https://m.youtube.com/watch?v=aqz-KE-bpKQ', 'aqz-KE-bpKQ'],
            'court' => ['https://youtu.be/aqz-KE-bpKQ?si=abc', 'aqz-KE-bpKQ'],
            'embed' => ['https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ', 'aqz-KE-bpKQ'],
            'shorts' => ['https://youtube.com/shorts/aqz-KE-bpKQ', 'aqz-KE-bpKQ'],
            'autre site' => ['https://vimeo.com/123456', null],
            'faux domaine' => ['https://youtube.com.evil.test/watch?v=aqz-KE-bpKQ', null],
            'trop court' => ['abc', null],
            'javascript' => ['javascript:alert(1)', null],
        ];
    }

    #[DataProvider('urls')]
    public function test_extract_id(string $input, ?string $expected): void
    {
        $this->assertSame($expected, YouTube::extractId($input));
    }
}
