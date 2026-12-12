<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mailer\SentMessage;
use Tests\Fixtures\QueuedMailNotification;

test('a queued mail notification goes through the database queue and is sent', function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);
    $user = User::factory()->create(['email' => 'subscriber@example.com']);

    $user->notify(new QueuedMailNotification);

    // Queued, not sent yet.
    expect(DB::table('jobs')->count())->toBe(1);
    $transport = app('mailer')->getSymfonyTransport();
    expect($transport->messages())->toHaveCount(0);

    $this->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0);
    expect($transport->messages())->toHaveCount(1);

    /** @var SentMessage $sent */
    $sent = $transport->messages()->first();
    expect($sent->getEnvelope()->getRecipients()[0]->getAddress())->toBe('subscriber@example.com');
});
