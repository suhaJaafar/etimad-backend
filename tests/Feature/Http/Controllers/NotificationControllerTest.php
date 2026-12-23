<?php

use App\Models\ApplicationDocument;
use App\Models\User;
use App\Notifications\DocumentRejected;

it('lists the applicant\'s notifications newest first with the unread count, and marks one or all read', function () {
    $user = User::factory()->create();
    $documents = ApplicationDocument::factory()->count(3)->rejected()->create();

    foreach ($documents as $document) {
        $this->travel(1)->seconds();
        $user->notifyNow(new DocumentRejected($document->load('documentType')));
    }

    $response = $this->actingAs($user, 'user')->getJson('/api/user/my/notifications')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.unread_count', 3)
        ->assertJsonPath('data.0.type', 'document_rejected')
        ->assertJsonPath('data.0.title', 'A document needs to be uploaded again')
        ->assertJsonPath('data.0.data.document_id', $documents->last()->id)
        ->assertJsonPath('data.0.read_at', null);

    $id = $response->json('data.0.id');
    $this->actingAs($user, 'user')->postJson("/api/user/my/notifications/{$id}/read")->assertOk();
    $this->actingAs($user, 'user')->getJson('/api/user/my/notifications/unread-count')->assertJsonPath('data.unread_count', 2);

    $this->actingAs($user, 'user')->postJson('/api/user/my/notifications/read-all')->assertOk()->assertJsonPath('data.marked', 2);
    $this->actingAs($user, 'user')->getJson('/api/user/my/notifications/unread-count')->assertJsonPath('data.unread_count', 0);

    $this->actingAs(User::factory()->create(), 'user')->postJson("/api/user/my/notifications/{$id}/read")->assertNotFound();
    $this->actingAs(User::factory()->create(), 'user')->getJson('/api/user/my/notifications')->assertJsonCount(0, 'data');
});
