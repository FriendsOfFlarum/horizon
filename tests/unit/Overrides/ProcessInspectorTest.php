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

namespace FoF\Horizon\Tests\unit\Overrides;

use FoF\Horizon\Overrides\ProcessInspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * horizon:purge sends SIGTERM to what this selects, so it may only ever select
 * Horizon's own processes.
 */
class ProcessInspectorTest extends TestCase
{
    #[Test]
    #[DataProvider('commandLines')]
    public function only_horizon_processes_are_selected(string $commandLine, bool $selected)
    {
        $this->assertSame($selected, preg_match('#'.ProcessInspector::PATTERN.'#', $commandLine) === 1);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function commandLines(): array
    {
        return [
            'master'                        => ['php /var/www/flarum/flarum horizon', true],
            'master with an option'         => ['php flarum horizon --environment=production', true],
            'supervisor'                    => ['/usr/bin/php8.5 flarum horizon:supervisor host:supervisor-long redis --queue=gdpr', true],
            'worker'                        => ['/usr/bin/php8.5 flarum horizon:work redis --name=default', true],
            'php with options'              => ['php -d memory_limit=-1 /var/www/flarum/flarum horizon', true],
            'the shell that started it'     => ['sh -c php /app/flarum horizon', false],
            'a restart loop'                => ['bash -c while true; do php flarum horizon --environment=production; done', false],
            'a container\'s init'           => ['/sbin/docker-init -- php flarum horizon', false],
            'sudo'                          => ['sudo -u www-data php flarum horizon', false],
            'init in a php folder'          => ['/opt/php/bin/tini -- php flarum horizon', false],
            'the purge itself'              => ['php flarum horizon:purge', false],
            'another horizon command'       => ['php flarum horizon:snapshot', false],
            'the shell running pgrep'       => ["sh -c pgrep -f '".ProcessInspector::PATTERN."'", false],
            'a process in a horizon folder' => ['node /srv/horizon/server.js', false],
            'the forum\'s own daemon'       => ['php /srv/horizon/flarum realtime:serve', false],
        ];
    }
}
