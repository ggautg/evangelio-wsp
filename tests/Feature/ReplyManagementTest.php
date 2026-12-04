<?php

namespace Tests\Feature;

use App\Models\Reply;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_a_reply(): void
    {
        $reply = Reply::factory()->create();

        $this->deleteJson("/api/replies/{$reply->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('replies', ['id' => $reply->id]);
    }
}
