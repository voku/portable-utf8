<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Runs a test with the native extensions, or with mbstring, iconv and intl switched off in "UTF8::$SUPPORT" (so the
 * polyfill code paths of "UTF8" are used), and restores "UTF8::$SUPPORT" after each test.
 *
 * @internal
 */
trait NativeSupportSwitchTrait
{
    /**
     * @var array<string, mixed>|null
     */
    private $oldSupport;

    /**
     * Restores "UTF8::$SUPPORT", also when an assertion failed.
     */
    protected function tearDown(): void
    {
        if ($this->oldSupport !== null) {
            $this->supportProperty()->setValue(null, $this->oldSupport);
            $this->oldSupport = null;
        }
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public function supportProvider(): array
    {
        return [
            'native extensions'           => [true],
            'without mbstring/iconv/intl' => [false],
        ];
    }

    private function setNativeSupport(bool $native)
    {
        if ($native) {
            return;
        }

        $property = $this->supportProperty();
        $this->oldSupport = $property->getValue(null);

        $property->setValue(
            null,
            \array_merge(
                $this->oldSupport,
                [
                    'mbstring'                      => false,
                    'mbstring_func_overload'        => false,
                    'mbstring_regex'                => false,
                    'iconv'                         => false,
                    'intl'                          => false,
                    'intl__transliterator_list_ids' => [],
                    'intlChar'                      => false,
                ]
            )
        );
    }

    private function supportProperty(): \ReflectionProperty
    {
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        return $property;
    }
}
