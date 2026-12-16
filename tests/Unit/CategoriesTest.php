<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class CategoriesTest extends Unit
{
    protected UnitTester $tester;

    public function testParse(): void
    {
        $categories = iterator_to_array(new Categories()->parse($this->dataFile('categories.json')));
        $this->tester->assertSame(
            [
                11 => 'Elektronika | Mobilní telefony',
                121 => 'Elektronika | Příslušenství | Nabíječky',
                2 => 'Dům a zahrada',
            ],
            $categories,
        );
    }

    public function testParseLimitsNestingDepth(): void
    {
        $file = (string)tempnam(sys_get_temp_dir(), 'zbozi');
        try {
            file_put_contents($file, str_repeat('[', 63) . str_repeat(']', 63));
            $this->tester->assertSame([], iterator_to_array(new Categories()->parse($file)));

            file_put_contents($file, str_repeat('[', 64) . str_repeat(']', 64));
            $this->assertInvalidJson($file, 'Maximum stack depth exceeded');
        } finally {
            unlink($file);
        }
    }

    public function testParseRejectsInvalidJson(): void
    {
        $this->assertInvalidJson($this->dataFile('categories-invalid.json'), 'Syntax error');
    }

    public function testParseRejectsMissingFile(): void
    {
        $file = $this->dataFile('missing.json');
        $this->tester->expectThrowable(
            new \RuntimeException('cannot open ' . $file),
            static function () use ($file): void {
                iterator_to_array(new Categories()->parse($file));
            },
        );
    }

    public function testParseRejectsScalarJson(): void
    {
        $file = $this->dataFile('categories-scalar.json');
        $this->tester->expectThrowable(
            new \RuntimeException('invalid JSON in ' . $file . ': list of categories expected'),
            static function () use ($file): void {
                iterator_to_array(new Categories()->parse($file));
            },
        );
    }

    // PHP 8.6 appends the error location to the JsonException message, e.g. "Syntax error near location 1:13"
    private function assertInvalidJson(string $file, string $jsonError): void
    {
        try {
            iterator_to_array(new Categories()->parse($file));
            $this->tester->fail('RuntimeException expected');
        } catch (\RuntimeException $runtimeException) {
            $this->tester->assertStringStartsWith(
                'invalid JSON in ' . $file . ': ' . $jsonError,
                $runtimeException->getMessage(),
            );
            $this->tester->assertSame(0, $runtimeException->getCode());
            $this->tester->assertInstanceOf(\JsonException::class, $runtimeException->getPrevious());
        }
    }

    private function dataFile(string $name): string
    {
        return __DIR__ . '/../Support/Data/' . $name;
    }
}
