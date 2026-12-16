<?php

namespace Tests\Unit;

use App\Libraries\PasswordPolicy;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The server rule, the browser check and the hints share one list of special
 * characters. These tests pin the list and the rule built from it.
 *
 * @internal
 */
final class PasswordPolicyTest extends CIUnitTestCase
{
    public function testThePatternAcceptsExactlyTheListedSpecialCharacters(): void
    {
        $accepted = '';
        for ($code = 0x21; $code <= 0x7E; $code++) {
            $c = chr($code);
            if (ctype_alnum($c)) {
                continue;
            }
            if (preg_match(PasswordPolicy::pattern(), 'Abcdefg1' . $c) === 1) {
                $accepted .= $c;
            }
        }

        $expected = str_split(PasswordPolicy::SPECIAL_CHARS);
        sort($expected);
        $actual = str_split($accepted);
        sort($actual);
        $this->assertSame($expected, $actual);
    }

    public function testTheListHasNoDuplicates(): void
    {
        $chars = str_split(PasswordPolicy::SPECIAL_CHARS);

        $this->assertSame($chars, array_values(array_unique($chars)));
    }

    /**
     * @return iterable<string, array{0: string, 1: bool}>
     */
    public static function passwords(): iterable
    {
        yield 'all criteria' => ['Rahasia#123', true];
        yield 'underscore counts as special' => ['Rahasia_123', true];
        yield 'square bracket counts as special' => ['Rahasia[123', true];
        yield 'pipe is not accepted' => ['Rahasia|123', false];
        yield 'double quote is not accepted' => ['Rahasia"123', false];
        yield 'no capital letter' => ['rahasia#123', false];
        yield 'no digit' => ['Rahasia#abc', false];
        yield 'too short' => ['Rah#12', false];
    }

    #[DataProvider('passwords')]
    public function testTheValidationRule(string $password, bool $valid): void
    {
        $validation = service('validation');
        $validation->setRules(['password' => PasswordPolicy::rules()]);

        $this->assertSame($valid, $validation->run(['password' => $password]), implode(' ', $validation->getErrors()));
    }

    public function testDisplayListsEveryCharacterOnce(): void
    {
        $this->assertSame('@ . , ! # $ % ^ & * ( ) - _ + = ? : ; < > { } [ ]', PasswordPolicy::specialCharsForDisplay());
    }
}
