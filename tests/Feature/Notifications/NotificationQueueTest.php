<?php

use App\Actions\Incidents\PublishIncident;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mailer\SentMessage;
use Tests\Fixtures\WhoNeedsToKnowExample;

beforeEach(function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);
    $this->example = WhoNeedsToKnowExample::create();
});

/**
 * @return Collection<int, SentMessage>
 */
function sentEmails(): Collection
{
    return app('mailer')->getSymfonyTransport()->messages();
}

/**
 * @return list<string>
 */
function recipientsOfSentEmails(): array
{
    return sentEmails()
        ->map(fn (SentMessage $sent) => $sent->getEnvelope()->getRecipients()[0]->getAddress())
        ->sort()->values()->all();
}

function runWorker(bool $once = false): void
{
    test()->artisan('queue:work', [$once ? '--once' : '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
}

test('the request only queues; the worker emails each user of the audience once', function () {
    $this->actingAs($this->example->pere)
        ->post(route('systems.incidents.store', $this->example->api), ['title' => 'API is down', 'description' => 'Requests fail.'])
        ->assertSessionHasNoErrors();

    expect(DB::table('jobs')->count())->toBe(1)
        ->and(sentEmails())->toHaveCount(0);

    runWorker();

    $expected = collect([$this->example->pere, $this->example->ana, $this->example->marta])->pluck('email')->sort()->values()->all();
    expect(recipientsOfSentEmails())->toBe($expected)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);

    $body = sentEmails()->first()->toString();
    expect($body)->toContain('API is down')->toContain('Requests fail.');
});

test('each user\'s email is its own job', function () {
    app(PublishIncident::class)->handle($this->example->api, $this->example->pere, ['title' => 'API is down', 'description' => 'Requests fail.']);

    runWorker(once: true);

    expect(DB::table('jobs')->count())->toBe(3)
        ->and(sentEmails())->toHaveCount(0);
});

test('a user removed after the event was queued is skipped', function () {
    app(PublishIncident::class)->handle($this->example->api, $this->example->pere, ['title' => 'API is down', 'description' => 'Requests fail.']);
    runWorker(once: true);

    $this->example->ana->delete();
    runWorker();

    expect(recipientsOfSentEmails())->toHaveCount(2)->not->toContain($this->example->ana->email)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

test('emails of an incident removed with its system before they go out are dropped', function (bool $listenerRan) {
    app(PublishIncident::class)->handle($this->example->api, $this->example->pere, ['title' => 'API is down', 'description' => 'Requests fail.']);
    if ($listenerRan) {
        runWorker(once: true);
    }

    $this->example->api->delete();
    runWorker();

    expect(sentEmails())->toHaveCount(0)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
})->with([
    'before the audience is calculated' => false,
    'after the emails are queued' => true,
]);
