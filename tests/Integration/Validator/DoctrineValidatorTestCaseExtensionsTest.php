<?php

declare(strict_types=1);

namespace PhproTest\DbalTools\Integration\Validator;

use Phpro\DbalTools\Test\Validator\DoctrineValidatorTestCase;
use Phpro\DbalTools\Validator\TableKeyExistsValidator;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Validator\ConstraintValidatorInterface;

/**
 * @template-extends DoctrineValidatorTestCase<TableKeyExistsValidator>
 */
final class DoctrineValidatorTestCaseExtensionsTest extends DoctrineValidatorTestCase
{
    protected static function schemaExtensions(): array
    {
        return ['unaccent'];
    }

    protected static function schemaTables(): array
    {
        return [];
    }

    protected function createFixtures(): void
    {
    }

    protected function createValidator(): ConstraintValidatorInterface
    {
        return new TableKeyExistsValidator(self::connection());
    }

    #[Test]
    public function it_creates_the_listed_extensions(): void
    {
        self::assertSame('Francois', self::connection()->fetchOne("SELECT unaccent('François')"));
    }
}
