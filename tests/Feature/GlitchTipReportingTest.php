<?php

namespace Tests\Feature;

use Exception;
use Mockery;
use Sentry\EventHint;
use Sentry\EventId;
use Sentry\SentrySdk;
use Sentry\Severity;
use Sentry\State\Hub;
use Sentry\State\HubInterface;
use Tests\TestCase;

class GlitchTipReportingTest extends TestCase
{
    public function test_the_log_route_captures_an_info_message_without_an_exception(): void
    {
        $previousHub = SentrySdk::getCurrentHub();
        $hub = Mockery::mock(Hub::class, [null])->makePartial();
        $hub->shouldReceive('captureMessage')
            ->once()
            ->withArgs(function (string $message, Severity $level, ?EventHint $hint): bool {
                return $message === 'Test GlitchTip info!'
                    && (string) $level === 'info'
                    && $hint === null;
            })
            ->andReturn(new EventId('0123456789abcdef0123456789abcdef'));
        $hub->shouldNotReceive('captureException');

        $this->app->instance(HubInterface::class, $hub);
        SentrySdk::setCurrentHub($hub);

        try {
            $this->get('/debug-glitchtip-log')
                ->assertOk()
                ->assertExactJson([
                    'message' => 'GlitchTip info message captured.',
                    'event_id' => '0123456789abcdef0123456789abcdef',
                ]);
        } finally {
            SentrySdk::setCurrentHub($previousHub);
        }
    }

    public function test_the_log_route_reports_when_the_info_message_is_not_captured(): void
    {
        $previousHub = SentrySdk::getCurrentHub();
        $hub = Mockery::mock(Hub::class, [null])->makePartial();
        $hub->shouldReceive('captureMessage')->once()->andReturnNull();
        $hub->shouldNotReceive('captureException');

        $this->app->instance(HubInterface::class, $hub);
        SentrySdk::setCurrentHub($hub);

        try {
            $this->get('/debug-glitchtip-log')
                ->assertStatus(503)
                ->assertExactJson([
                    'message' => 'GlitchTip did not capture the info message. Check the Sentry DSN and sampling configuration.',
                ]);
        } finally {
            SentrySdk::setCurrentHub($previousHub);
        }
    }

    public function test_the_debug_route_reports_its_exception_to_sentry(): void
    {
        $previousHub = SentrySdk::getCurrentHub();
        $hub = Mockery::mock(Hub::class, [null])->makePartial();
        $hub->shouldReceive('captureException')
            ->once()
            ->withArgs(function (Exception $exception, EventHint $hint): bool {
                return $exception->getMessage() === 'Test GlitchTip error!'
                    && $hint->mechanism !== null;
            })
            ->andReturn(new EventId('0123456789abcdef0123456789abcdef'));

        $this->app->instance(HubInterface::class, $hub);
        SentrySdk::setCurrentHub($hub);

        try {
            $this->get('/debug-glitchtip')->assertStatus(500);
        } finally {
            SentrySdk::setCurrentHub($previousHub);
        }
    }
}
