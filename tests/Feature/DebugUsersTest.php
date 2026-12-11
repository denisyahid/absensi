<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

test('users page has livewire', function () {
    $count = User::count();
    echo "USER COUNT: $count\n";
    $user = User::first();
    $this->actingAs($user);
    $response = $this->get('/users');
    $response->assertStatus(200);
    $content = $response->getContent();
    file_put_contents('/tmp/users_page.html', $content);
    echo "HAS wire:id: " . (str_contains($content, 'wire:id') ? 'yes' : 'no') . "\n";
    echo "HAS livewire script: " . (str_contains($content, 'livewire.js') || str_contains($content, '@livewireScripts') ? 'yes' : 'no') . "\n";
});
