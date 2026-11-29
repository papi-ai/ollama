<?php

/*
 * This file is part of PapiAI,
 * A simple but powerful PHP library for building AI agents.
 *
 * (c) Marcello Duarte <marcello.duarte@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

use PapiAI\Core\Exception\TimeoutException;
use PapiAI\Core\Http\Timeouts;
use PapiAI\Core\Message;
use PapiAI\Ollama\OllamaProvider;
use PapiAI\Ollama\Tests\Fixtures\UnresponsiveServer;

function ollamaAt(string $address, Timeouts $timeouts): OllamaProvider
{
    return new OllamaProvider(baseUrl: $address, defaultModel: 'llama3', timeouts: $timeouts);
}

describe('OllamaProvider timeouts', function () {
    it('gives up on a server that never answers', function () {
        $server = new UnresponsiveServer('silent');
        $provider = ollamaAt($server->url, new Timeouts(connect: 1, total: 1, idle: 1));

        expect(fn () => $provider->chat([Message::user('Hi')]))
            ->toThrow(TimeoutException::class, 'The request to provider "ollama" timed out');
    });

    it('gives up on a stream that stalls midway', function () {
        $server = new UnresponsiveServer('stalls');
        $provider = ollamaAt($server->url, new Timeouts(connect: 1, total: 1, idle: 1));

        expect(fn () => iterator_to_array($provider->stream([Message::user('Hi')]), false))
            ->toThrow(TimeoutException::class, 'The request to provider "ollama" timed out');
    });

    it('lets a stream outlast the total for as long as it keeps talking', function () {
        $server = new UnresponsiveServer('drips');
        $provider = ollamaAt($server->url, new Timeouts(connect: 1, total: 1, idle: 3));
        $started = microtime(true);

        iterator_to_array($provider->stream([Message::user('Hi')]), false);

        expect(microtime(true) - $started)->toBeGreaterThan(2.0);
    });
});
