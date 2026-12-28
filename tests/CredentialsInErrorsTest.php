<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Sensson\Enom\Enom;
use Sensson\Enom\Exceptions\ApiException;
use Sensson\Enom\Exceptions\ConnectionException;

it('keeps the request url with the token out of the error', function (Closure $failure, string $expected, string $message): void {
    $enom = new Enom('user', 'secret-token');

    $enom->sender()->getHandlerStack()->setHandler(new MockHandler([$failure]));

    $exception = rescue(fn () => $enom->domains()->all(), fn (Throwable $exception): Throwable => $exception, report: false);

    expect($exception)->toBeInstanceOf($expected)
        ->and($exception->getMessage())->toBe($message)
        ->and((string) $exception)->not->toContain('secret-token')
        ->and((string) $exception)->not->toContain('interface.asp');
})->with([
    'no connection' => [
        fn (RequestInterface $request): ConnectException => new ConnectException('Timeout for '.$request->getUri(), $request),
        ConnectionException::class,
        'Could not reach Enom.',
    ],
    'server error' => [
        fn (): Response => new Response(502, [], '<html>Bad gateway</html>'),
        ApiException::class,
        'Enom returned HTTP status 502.',
    ],
]);
