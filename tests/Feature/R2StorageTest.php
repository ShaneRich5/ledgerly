<?php

use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;

/**
 * Configure the r2 disk with a handler standing in for R2's network layer.
 * Every request the S3 client would send is recorded instead.
 *
 * @return ArrayObject<int, RequestInterface>
 */
function recordR2Requests(): ArrayObject
{
    $requests = new ArrayObject;

    config([
        'filesystems.disks.r2.key' => 'r2-key',
        'filesystems.disks.r2.secret' => 'r2-secret',
        'filesystems.disks.r2.bucket' => 'ledgerly-media',
        'filesystems.disks.r2.endpoint' => 'https://account-id.r2.cloudflarestorage.com',
        'filesystems.disks.r2.handler' => function (CommandInterface $command, RequestInterface $request) use ($requests): mixed {
            $requests[] = $request;

            return Create::promiseFor(new Result);
        },
    ]);

    return $requests;
}

test('files are written to the bucket on the account endpoint, path style', function (): void {
    $requests = recordR2Requests();

    Storage::disk('r2')->put('logos/acme.png', 'image-bytes');

    $put = collect($requests)->sole(fn (RequestInterface $request): bool => $request->getMethod() === 'PUT');

    expect($put->getUri()->getHost())->toBe('account-id.r2.cloudflarestorage.com')
        ->and($put->getUri()->getPath())->toBe('/ledgerly-media/logos/acme.png');
});

test('writes carry no checksum headers r2 would reject', function (): void {
    $requests = recordR2Requests();

    Storage::disk('r2')->put('logos/acme.png', 'image-bytes');

    $checksumHeaders = collect($requests)
        ->flatMap(fn (RequestInterface $request): array => array_keys($request->getHeaders()))
        ->filter(fn (string $header): bool => str_starts_with(strtolower($header), 'x-amz-checksum-')
            || strtolower($header) === 'x-amz-sdk-checksum-algorithm');

    expect($requests)->not->toBeEmpty()
        ->and($checksumHeaders)->toBeEmpty();
});
