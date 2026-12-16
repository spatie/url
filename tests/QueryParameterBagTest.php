<?php

use Spatie\Url\QueryParameterBag;

it('can get a parameter', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    expect($queryParameterBag)->get('offset')->toEqual(10);
});


it('returns null if a parameter doesnt exist', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    expect($queryParameterBag)->get('limit')->toBeNull();
});


it('can return a default if a parameter doesnt exist', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    expect($queryParameterBag)->get('limit', 20)->toEqual(20);
    expect($queryParameterBag)->get('limit', function () {
        return 100;
    })->toEqual(100);
});


it('can_return_all_parameters', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    expect($queryParameterBag)->all()->toEqual(['offset' => 10]);
});


it('can set a string parameter', function () {
    $queryParameterBag = new QueryParameterBag([]);

    $queryParameterBag->set('offset', 10);

    expect($queryParameterBag)->get('offset')->toEqual(10);
});

it('can set an array parameter', function () {
    $queryParameterBag = new QueryParameterBag([]);

    $queryParameterBag->set('range', [10, 20]);

    expect($queryParameterBag)->get('range')->toEqual([10, 20]);
});


it('can check if it has a parameter', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    expect($queryParameterBag)->has('offset')->toBeTrue();
    expect($queryParameterBag)->has('limit')->toBeFalse();
});


it('can unset a parameter', function () {
    $queryParameterBag = new QueryParameterBag(['offset' => 10]);

    $queryParameterBag->unset('offset');

    expect($queryParameterBag)->has('offset')->toBeFalse();
});


it('can be created from a string', function () {
    $queryParameterBag = QueryParameterBag::fromString('offset=10&limit=20');

    expect($queryParameterBag)->get('offset')->toEqual('10');
    expect($queryParameterBag)->get('limit')->toEqual('20');
});


it('can be created from an empty string', function () {
    $queryParameterBag = QueryParameterBag::fromString('');

    expect($queryParameterBag)->all()->toEqual([]);
});


it('can be casted to a string', function () {
    $queryParameterBag = QueryParameterBag::fromString('offset=10&limit=20');

    expect($queryParameterBag)->__toString()->toEqual('offset=10&limit=20');
});


it('can be created from a string with url encoded values', function () {
    $queryParameterBag = QueryParameterBag::fromString(
        'category=storage%20furniture&discount=%3E40%25%20off&range%5B0%5D=10&range%5B1%5D=20'
    );

    expect($queryParameterBag)->get('category')->toEqual('storage furniture');
    expect($queryParameterBag)->get('discount')->toEqual('>40% off');
    expect($queryParameterBag)->get('range')->toEqual([10, 20]);
});


it('url encodes values when being casted to a string', function () {
    $queryParameterBag = new QueryParameterBag([]);

    $queryParameterBag->set('category', 'storage furniture');
    $queryParameterBag->set('discount', '>40% off');
    $queryParameterBag->set('range', [10, 20]);

    expect($queryParameterBag)->__toString()->toEqual('category=storage%20furniture&discount=%3E40%25%20off&range%5B0%5D=10&range%5B1%5D=20');
});

it('unsets all query parameters', function () {
    $queryParameterBag = QueryParameterBag::fromString(
        'category=storage%20furniture&discount=%3E40%25%20off&range%5B0%5D=10&range%5B1%5D=20'
    )->unsetAll();

    expect($queryParameterBag)->all()->toEqual([]);
});

it('keeps dots and spaces in parameter names', function () {
    $queryParameterBag = QueryParameterBag::fromString('user.name=moksh&first%20name=a&tags.list[]=x&a_b=1');

    expect($queryParameterBag->all())->toBe([
        'user.name' => 'moksh',
        'first name' => 'a',
        'tags.list' => ['x'],
        'a_b' => '1',
    ])
        ->and($queryParameterBag->get('user.name'))->toBe('moksh')
        ->and((string) $queryParameterBag)->toBe('user.name=moksh&first%20name=a&tags.list%5B0%5D=x&a_b=1');
});

it('preserves query names without changing parsing rules', function (string $query, array $expected) {
    $queryParameterBag = QueryParameterBag::fromString($query);

    expect($queryParameterBag->all())->toBe($expected)
        ->and(QueryParameterBag::fromString((string) $queryParameterBag)->all())->toBe($expected);
})->with([
    'distinct names' => ['a=1&a.b=2&a_b=3&a+b=4', ['a' => '1', 'a.b' => '2', 'a_b' => '3', 'a b' => '4']],
    'placeholder-like names' => ['a.b=1&spatie_url_612e62=2', ['a.b' => '1', 'spatie_url_612e62' => '2']],
    'reversed placeholder-like names' => ['spatie_url_612e62=2&a.b=1', ['spatie_url_612e62' => '2', 'a.b' => '1']],
    'encoded names' => ['user%2Ename=a%2Bb&first+name=one&first%20name=two', ['user.name' => 'a+b', 'first name' => 'two']],
    'mixed bracket encoding' => ['a.b%5Bc][d]=one&a.b[c%5D[e]=two', ['a.b' => ['c' => ['d' => 'one', 'e' => 'two']]]],
    'nested names' => ['a.b[c.d]=one&a.b[c+d]=two', ['a.b' => ['c.d' => 'one', 'c d' => 'two']]],
    'repeated array names' => ['a.b[]=one&a.b[]=two', ['a.b' => ['one', 'two']]],
    'scalar replaces array' => ['a.b[]=one&a.b=two', ['a.b' => 'two']],
    'array replaces scalar' => ['a.b=one&a.b[]=two', ['a.b' => ['two']]],
    'malformed brackets' => ['a.b[broken=one&plain[broken=two', ['a.b_broken' => 'one', 'plain_broken' => 'two']],
    'placeholder-like malformed suffix' => ['a[spatie_url_62=one&b=two', ['a_spatie_url_62' => 'one', 'b' => 'two']],
    'null bytes' => ['a%00b=one&a.b%00c=two', ['a' => 'one', 'a.b' => 'two']],
    'numeric names' => ['0=one&01=two&-1=three', [0 => 'one', '01' => 'two', -1 => 'three']],
    'ignored empty names' => ['=one&[]=two&[name]=three&valid=four', ['valid' => 'four']],
]);
