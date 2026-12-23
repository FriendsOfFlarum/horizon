<?php

/*
 * This file is part of fof/horizon.
 *
 * Copyright (c) Bokt.
 * Copyright (c) Blomstra Ltd.
 * Copyright (c) FriendsOfFlarum
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace FoF\Horizon\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use FoF\Redis\Extend\Redis;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Contracts\MetricsRepository;
use Laravel\Horizon\Contracts\TagRepository;
use Laravel\Horizon\JobPayload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * The dashboard is Horizon's own compiled frontend, so these requests are made
 * the way it makes them.
 */
class DashboardActionsTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-horizon');

        $this->extend(
            (new Redis([
                'host'     => getenv('REDIS_HOST') ?: '127.0.0.1',
                'port'     => (int) (getenv('REDIS_PORT') ?: 6379),
                'database' => 13,
            ]))->useDatabaseWith('queue', 13)
        );
    }

    protected function tearDown(): void
    {
        $this->redis()->flushdb();

        parent::tearDown();
    }

    private function redis(): Connection
    {
        return $this->app()->getContainer()->make(Factory::class)->connection('horizon');
    }

    private function dashboard(string $method, string $path, array $options = []): ResponseInterface
    {
        $request = $this->request($method, '/admin/horizon'.$path, $options + ['authenticatedAs' => 1]);

        // The test helper leaves the query string on the URI only.
        parse_str($request->getUri()->getQuery(), $query);

        return $this->send($request->withQueryParams($query));
    }

    private function json(ResponseInterface $response): array
    {
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    private function failJob(string $id, string $tag): void
    {
        $container = $this->app()->getContainer();
        $payload = new JobPayload((string) json_encode(['id' => $id, 'displayName' => 'Acme\\Job', 'tags' => [$tag], 'attempts' => 1]));

        $container->make(JobRepository::class)->failed(new \RuntimeException('Failed'), 'redis', 'mail', $payload);
        $container->make(TagRepository::class)->addTemporary(60, $id, ["failed:$tag"]);
    }

    #[Test]
    public function a_failed_job_is_put_back_on_its_own_queue()
    {
        $this->failJob('abc-123', 'acme');

        $response = $this->dashboard('POST', '/api/jobs/retry/abc-123');

        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());

        $payload = json_decode((string) $this->redis()->lindex('queues:mail', 0), true);
        $this->assertSame('abc-123', $payload['retry_of'] ?? null);
        $this->assertSame(0, (int) $this->redis()->llen('queues:default'));
    }

    #[Test]
    public function a_tag_can_be_monitored_and_unmonitored()
    {
        $tags = $this->app()->getContainer()->make(TagRepository::class);

        $response = $this->dashboard('POST', '/api/monitoring', ['json' => ['tag' => 'Acme\\User:1']]);
        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(['Acme\\User:1'], $tags->monitoring());

        $response = $this->dashboard('DELETE', '/api/monitoring/'.rawurlencode('Acme\\User:1'));
        $this->assertSame(204, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame([], $tags->monitoring());
    }

    #[Test]
    #[DataProvider('actions')]
    public function members_cannot_reach_the_dashboard(string $method, string $path)
    {
        $this->prepareDatabase([User::class => [$this->normalUser()]]);

        $response = $this->dashboard($method, $path, ['authenticatedAs' => 2]);

        $this->assertSame(403, $response->getStatusCode());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function actions(): array
    {
        return [
            'page'    => ['GET', ''],
            'retry'   => ['POST', '/api/jobs/retry/abc-123'],
            'monitor' => ['POST', '/api/monitoring'],
        ];
    }

    #[Test]
    public function a_monitored_tags_jobs_are_found_by_its_encoded_name()
    {
        $this->app()->getContainer()->make(TagRepository::class)->add('job-1', ['Acme\\User:1']);

        $tag = rawurlencode('Acme\\User:1');

        $this->assertSame(1, $this->json($this->dashboard('GET', "/api/monitoring/$tag?starting_at=0&limit=25&tag=$tag"))['total']);
    }

    #[Test]
    public function a_jobs_metrics_are_found_by_its_encoded_class_name()
    {
        $metrics = $this->app()->getContainer()->make(MetricsRepository::class);
        $metrics->incrementJob('Acme\\Job', 1500.0);
        $metrics->incrementQueue('high/low', 1500.0);
        $metrics->snapshot();

        $this->assertEquals(1.5, $this->json($this->dashboard('GET', '/api/metrics/jobs/'.rawurlencode('Acme\\Job')))[0]['runtime'] ?? null);
        $this->assertEquals(1.5, $this->json($this->dashboard('GET', '/api/metrics/queues/'.rawurlencode('high/low')))[0]['runtime'] ?? null);
    }

    #[Test]
    public function batches_are_empty_rather_than_an_error_without_a_batches_table()
    {
        $this->assertSame(['batches' => []], $this->json($this->dashboard('GET', '/api/batches')));
        $this->assertSame(['batch' => null, 'failedJobs' => null], $this->json($this->dashboard('GET', '/api/batches/abc')));
        $this->assertSame(204, $this->dashboard('POST', '/api/batches/retry/abc')->getStatusCode());
    }

    /**
     * The dashboard asks for the first page with an offset of 0.
     */
    #[Test]
    #[DataProvider('firstPages')]
    public function the_first_page_of_failed_jobs_starts_with_the_newest(string $query)
    {
        $this->failJob('abc-123', 'acme');

        $body = $this->json($this->dashboard('GET', '/api/jobs/failed'.$query));

        $this->assertSame([['abc-123'], 1], [array_column($body['jobs'], 'id'), $body['total']]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function firstPages(): array
    {
        return [
            'no offset'           => [''],
            'zero offset'         => ['?starting_at=0'],
            'empty offset'        => ['?starting_at='],
            'zero offset by tag'  => ['?tag=acme&starting_at=0'],
            'empty offset by tag' => ['?tag=acme&starting_at='],
        ];
    }

    #[Test]
    public function the_page_points_the_dashboard_at_its_own_api()
    {
        $response = $this->dashboard('GET', '');
        $body = (string) $response->getBody();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, substr_count($body, 'window.Horizon = '));
        $this->assertMatchesRegularExpression('#window\.Horizon = JSON\.parse\(.*admin.*horizon#', $body);
    }
}
