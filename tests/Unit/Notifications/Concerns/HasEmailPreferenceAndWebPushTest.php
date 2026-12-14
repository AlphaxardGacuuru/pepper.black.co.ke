<?php

namespace Tests\Unit\Notifications\Concerns;

use App\Notifications\Concerns\HasEmailPreferenceAndWebPush;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HasEmailPreferenceAndWebPushTest extends TestCase
{
    #[Test]
    public function it_sends_pushes_as_high_urgency(): void
    {
        $notification = new class
        {
            use HasEmailPreferenceAndWebPush;

            public function push(): array
            {
                return $this->pushMessage('Title', 'Body', '/url')
                    ->getOptions();
            }
        };

        $this->assertSame(['urgency' => 'high'], $notification->push());
    }
}
