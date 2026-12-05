<?php

declare(strict_types=1);

namespace Curentis\CloudFrontSigner;

use Aws\CloudFront\CloudFrontClient;
use Curentis\CloudFrontSigner\Contracts\Signer;
use DateTimeInterface;
use InvalidArgumentException;
use RuntimeException;

readonly class CloudFrontSigner implements Signer
{
    /** An integer expiry this large is a Unix timestamp, not a lifetime (about 31 years). */
    private const TIMESTAMP_THRESHOLD = 1_000_000_000;

    private CloudFrontClient $client;

    private ?string $privateKeyPath;

    private ?string $privateKeyContent;

    public function __construct(
        private string $keyPairId,
        private string $region,
        ?string $privateKeyPath = null,
        ?string $privateKeyContent = null,
    ) {
        if (empty($privateKeyPath) && empty($privateKeyContent)) {
            throw new RuntimeException('Either privateKeyPath or privateKeyContent must be provided.');
        }

        $this->privateKeyPath    = $privateKeyPath;
        $this->privateKeyContent = $privateKeyContent;

        $this->client = new CloudFrontClient([
            'region'  => $this->region,
            'version' => 'latest',
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function sign(string $url, int|DateTimeInterface|null $expires = null): string
    {
        $signParams = [
            'url'         => $url,
            'expires'     => $this->resolveExpiry($expires),
            'key_pair_id' => $this->keyPairId,
        ];

        // Use private key content if available, otherwise use file path
        if ($this->privateKeyContent) {
            // Normalize escaped newlines from environment variables
            $signParams['private_key'] = $this->normalizeKeyContent($this->privateKeyContent);
        } else {
            $signParams['private_key'] = file_get_contents((string) $this->privateKeyPath);
        }

        return $this->client->getSignedUrl($signParams);
    }

    /**
     * Resolve the Unix timestamp at which the signed URL expires.
     * A date is used as given; an integer is a number of seconds from now.
     */
    private function resolveExpiry(int|DateTimeInterface|null $expires): int
    {
        if ($expires instanceof DateTimeInterface) {
            return $expires->getTimestamp();
        }

        if ($expires === null) {
            $default = config('cloudfront-signer.default_expiration');
            $expires = is_numeric($default) ? (int) $default : 3600; // Provide a safe default
        }

        // A timestamp passed by mistake would keep the URL valid for decades
        // once added to the current time, so refuse it.
        if ($expires >= self::TIMESTAMP_THRESHOLD) {
            throw new InvalidArgumentException(
                'An integer expiry is a number of seconds from now. Pass a DateTimeInterface to set an exact time.'
            );
        }

        return time() + $expires;
    }

    /**
     * Normalize key content by handling escaped newlines from environment variables.
     * Environment variables may contain escaped newlines (\n) that need to be converted
     * to actual newlines for proper PEM format parsing.
     */
    private function normalizeKeyContent(string $keyContent): string
    {
        // Replace escaped newlines with actual newlines
        return str_replace('\n', "\n", $keyContent);
    }
}
