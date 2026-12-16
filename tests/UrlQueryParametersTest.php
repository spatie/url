<?php

use Spatie\Url\Url;

it('can get a query parameter', function () {
    $url = Url::create()->withQuery('offset=10');

    expect($url)->getQueryParameter('offset')->toEqual('10');
});


it('returns null if a query parameter doesnt exist', function () {
    $url = Url::create()->withQuery('offset=10');

    expect($url)->getQueryParameter('limit')->toBeNull();
});


it('can return a default if a query parameter doesnt exist', function () {
    $url = Url::create()->withQuery('offset=10');

    expect($url)->getQueryParameter('limit', 20)->toEqual(20);
    expect($url)->getQueryParameter('limit', function () {
        return 100;
    })->toEqual(100);
});


it('can return all parameters', function () {
    $url = Url::create()->withQuery('offset=10');

    expect($url)->getAllQueryParameters()->toEqual(['offset' => 10]);
});


it('can set a query parameter', function () {
    $url = Url::create()->withQueryParameter('offset', 10);

    expect($url)->getQueryParameter('offset')->toEqual('10');
});


it('can set multiple query parameters', function () {
    $url = Url::create()->withQueryParameters(['offset' => 10, 'limit' => 5]);

    expect($url)->getQueryParameter('offset')->toEqual('10');
    expect($url)->getQueryParameter('limit')->toEqual('5');
});


it('merges multiple query parameters', function () {
    $url = Url::create()->withQuery('offset=10')->withQueryParameters(['limit' => 5]);

    expect($url)->hasQueryParameter('offset')->toBeTrue();
    expect($url)->hasQueryParameter('limit')->toBeTrue();
});


it('preserves numeric query parameter names during an empty update', function () {
    $url = Url::fromString('https://example.com/search?42=old&topic=books');

    expect($url->withQueryParameters([])->getQuery())->toBe('42=old&topic=books');
});


it('replaces and adds numeric query parameters by name', function () {
    $url = Url::fromString('https://example.com/search?42=old&topic=books');

    expect($url->withQueryParameters([42 => 'new', 73 => 'extra'])->getQuery())
        ->toBe('42=new&topic=books&73=extra');
});


it('can check if it has a query parameter', function () {
    $url = Url::create()->withQuery('offset=10');

    expect($url)->hasQueryParameter('offset')->toBeTrue();
    expect($url)->hasQueryParameter('limit')->toBeFalse();
});


it('can unset a query parameter', function () {
    $url = Url::create()
              ->withQuery('offset=10')
              ->withoutQueryParameter('offset');

    expect($url)->hasQueryParameter('offset')->toBeFalse();
});

it('can unset all query parameters', function () {
    $url = Url::create()
        ->withQuery('offset=10')
        ->withoutQueryParameters();

    expect($url)->getAllQueryParameters()->toEqual([]);

    $url = Url::fromString('https://example.com?foo=bar')
        ->withoutQueryParameters();

    expect((string) $url)->toEqual('https://example.com');
});


it('can handle empty query parameters', function () {
    $url = Url::create()->withQuery('offset');

    expect($url)->hasQueryParameter('offset')->toBeTrue();
});


test('empty query parameters default to null', function () {
    $url = Url::create()->withQuery('offset');

    expect($url)->getQueryParameter('offset')->toBeNull();
});

it('round trips and manipulates query names containing dots and spaces', function () {
    $original = Url::fromString('https://example.com/path?user.name=moksh&first%20name=Jane');
    $updated = $original->withQueryParameter('user.name', 'Freek')->withoutQueryParameter('first name');

    expect($original->getQueryParameter('user.name'))->toBe('moksh')
        ->and($original->hasQueryParameter('first name'))->toBeTrue()
        ->and((string) $original)->toBe('https://example.com/path?user.name=moksh&first%20name=Jane')
        ->and((string) $updated)->toBe('https://example.com/path?user.name=Freek');
});
