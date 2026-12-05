<?php

declare(strict_types=1);

use Curentis\CloudFrontSigner\CloudFrontSigner;
use Curentis\CloudFrontSigner\Facades\CloudFrontSigner as CloudFrontSignerFacade;

it('generates a valid signed url string', function () {
    // We use a dummy key for testing
    $url = 'https://cdn.curentis.com/video.mp4';

    $signedUrl = CloudFrontSignerFacade::sign($url);

    expect($signedUrl)
        ->toBeString()
        ->toContain('Signature=')
        ->toContain('Key-Pair-Id=K2JC3X6EXAMPLE');
});

function expiresOf(string $signedUrl): int
{
    parse_str((string) parse_url($signedUrl, PHP_URL_QUERY), $query);

    return (int) $query['Expires'];
}

it('uses a DateTimeInterface as the exact expiry time', function (DateTimeInterface $expires) {
    $signedUrl = CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4', $expires);

    expect(expiresOf($signedUrl))->toBe($expires->getTimestamp());
})->with([
    'Carbon'            => fn () => now()->addMinutes(10),
    'DateTimeImmutable' => fn () => new DateTimeImmutable('+7 days'),
    'other timezone'    => fn () => new DateTimeImmutable('+1 hour', new DateTimeZone('Asia/Kolkata')),
]);

it('treats an integer expiry as seconds from now', function () {
    $before    = time();
    $signedUrl = CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4', 600);

    expect(expiresOf($signedUrl))->toBeGreaterThanOrEqual($before + 600)->toBeLessThanOrEqual(time() + 600);
});

it('uses the configured default expiry as seconds from now', function () {
    config()->set('cloudfront-signer.default_expiration', 120);

    $before    = time();
    $signedUrl = CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4');

    expect(expiresOf($signedUrl))->toBeGreaterThanOrEqual($before + 120)->toBeLessThanOrEqual(time() + 120);
});

it('rejects a Unix timestamp passed as an integer', function () {
    CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4', time() + 600);
})->throws(InvalidArgumentException::class);

it('rejects a Unix timestamp configured as the default expiry', function () {
    config()->set('cloudfront-signer.default_expiration', time() + 600);

    CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4');
})->throws(InvalidArgumentException::class);

it('draws the line between an offset and a timestamp at one billion', function () {
    $before    = time();
    $signedUrl = CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4', 999_999_999);

    expect(expiresOf($signedUrl))->toBeGreaterThanOrEqual($before + 999_999_999);

    expect(fn () => CloudFrontSignerFacade::sign('https://cdn.curentis.com/video.mp4', 1_000_000_000))
        ->toThrow(InvalidArgumentException::class);
});

it('signs url using private key file path', function () {
    $keyPath = __DIR__.'/../fixtures/dummy.pem';
    $signer  = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyPath: $keyPath,
    );

    $url       = 'https://cdn.curentis.com/video.mp4';
    $signedUrl = $signer->sign($url);

    expect($signedUrl)
        ->toBeString()
        ->toContain('Signature=')
        ->toContain('Key-Pair-Id=K2JC3X6EXAMPLE')
        ->toContain('https://cdn.curentis.com/video.mp4');
});

it('signs url using private key content from environment', function () {
    // Read the key content from the fixture file
    $keyContent = file_get_contents(__DIR__.'/../fixtures/dummy.pem');

    $signer = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyContent: $keyContent,
    );

    $url       = 'https://cdn.curentis.com/video.mp4';
    $signedUrl = $signer->sign($url);

    expect($signedUrl)
        ->toBeString()
        ->toContain('Signature=')
        ->toContain('Key-Pair-Id=K2JC3X6EXAMPLE')
        ->toContain('https://cdn.curentis.com/video.mp4');
});

it('produces identical signatures for both key file and key content', function () {
    $keyPath    = __DIR__.'/../fixtures/dummy.pem';
    $keyContent = file_get_contents($keyPath);
    $url        = 'https://cdn.curentis.com/video.mp4';
    $expiresAt  = now()->addHours(1);

    // Sign using file path
    $signerFromFile = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyPath: $keyPath,
    );
    $signedUrlFromFile = $signerFromFile->sign($url, $expiresAt);

    // Sign using content
    $signerFromContent = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyContent: $keyContent,
    );
    $signedUrlFromContent = $signerFromContent->sign($url, $expiresAt);

    // Both should produce identical signatures
    expect($signedUrlFromFile)->toEqual($signedUrlFromContent);
});

it('prefers private key content over file path when both provided', function () {
    $keyPath    = __DIR__.'/../fixtures/dummy.pem';
    $keyContent = file_get_contents($keyPath);
    $url        = 'https://cdn.curentis.com/video.mp4';
    $expiresAt  = now()->addHours(1);

    // Create signer with both path and content
    $signer = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyPath: $keyPath,
        privateKeyContent: $keyContent,
    );

    $signedUrl = $signer->sign($url, $expiresAt);

    expect($signedUrl)
        ->toBeString()
        ->toContain('Signature=')
        ->toContain('Key-Pair-Id=K2JC3X6EXAMPLE');
});

it('handles key content with escaped newlines', function () {
    // Read the original key
    $keyPath            = __DIR__.'/../fixtures/dummy.pem';
    $originalKeyContent = file_get_contents($keyPath);

    // Simulate how the key comes from an environment variable with escaped newlines
    // Replace actual newlines with the escaped sequence \n
    $escapedKeyContent = str_replace("\n", '\n', $originalKeyContent);

    $signer = new CloudFrontSigner(
        keyPairId: 'K2JC3X6EXAMPLE',
        region: 'us-east-1',
        privateKeyContent: $escapedKeyContent,
    );

    $url       = 'https://cdn.curentis.com/video.mp4';
    $signedUrl = $signer->sign($url);

    expect($signedUrl)
        ->toBeString()
        ->toContain('Signature=');
});
