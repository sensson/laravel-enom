<?php

declare(strict_types=1);

namespace Sensson\Enom;

use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use SensitiveParameter;
use Sensson\Enom\Exceptions\ApiException;
use Sensson\Enom\Exceptions\ConnectionException;
use Sensson\Enom\Exceptions\EnomException;
use Sensson\Enom\Resources\AccountResource;
use Sensson\Enom\Resources\DomainsResource;
use SimpleXMLElement;
use Throwable;

class Enom extends Connector
{
    use AlwaysThrowOnErrors;

    public function __construct(
        protected string $username,
        #[SensitiveParameter] protected string $token,
        protected bool $sandbox = true,
    ) {
        //
    }

    public function resolveBaseUrl(): string
    {
        return $this->sandbox
            ? 'https://resellertest.enom.com'
            : 'https://reseller.enom.com';
    }

    /**
     * The request URL holds the token, so the original exception is left out
     * on purpose: its message contains that URL.
     */
    public function send(Request $request, ?MockClient $mockClient = null, ?callable $handleRetry = null): Response
    {
        try {
            return parent::send($request, $mockClient, $handleRetry);
        } catch (FatalRequestException) {
            throw new ConnectionException('Could not reach Enom.');
        }
    }

    public function hasRequestFailed(Response $response): bool
    {
        return $response->status() >= 400 || $this->errorMessage($response) !== null;
    }

    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        $message = $this->errorMessage($response);

        if ($message === null) {
            return new ApiException("Enom returned HTTP status {$response->status()}.");
        }

        return EnomException::fromMessage($message);
    }

    protected function defaultQuery(): array
    {
        return [
            'UID' => $this->username,
            'PW' => $this->token,
            'ResponseType' => 'xml',
        ];
    }

    public function domains(): DomainsResource
    {
        return new DomainsResource($this);
    }

    public function account(): AccountResource
    {
        return new AccountResource($this);
    }

    public function test(): void
    {
        $this->account()->balance();
    }

    /**
     * Enom returns HTTP 200 even on failure, with the error inside the XML body.
     */
    protected function errorMessage(Response $response): ?string
    {
        $xml = $response->xml();

        if (isset($xml->errors)) {
            $message = collect($xml->errors->children())
                ->map(fn (SimpleXMLElement $error): string => trim((string) $error))
                ->filter()
                ->implode('; ');

            if ($message !== '') {
                return $message;
            }
        }

        if (isset($xml->Success) && strtolower((string) $xml->Success) === 'false') {
            return trim((string) $xml->DnsSecData->Result->ResponseMessage) ?: 'The request failed.';
        }

        return null;
    }
}
