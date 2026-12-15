<?php

arch('no debugging calls left in the code')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

test('Services only: there is no Actions layer', function () {
    expect(dirname(__DIR__).'/app/Actions')->not->toBeDirectory();
});

arch('Services are classes named ...Service')
    ->expect('App\Services')
    ->toBeClasses()
    ->toHaveSuffix('Service');
