<?php

declare(strict_types=1);

namespace OpenStatSpec\Tests\Frontend\Spss\Binding;

use OpenStatSpec\Frontend\Spss\Binding\SchemaState;
use OpenStatSpec\Frontend\Spss\Request\InputSchema;
use OpenStatSpec\Frontend\Spss\Request\InputVariable;
use OpenStatSpec\Transformation\Diagnostic\SourceSpan;
use OpenStatSpec\Transformation\Diagnostic\TransformationFailure;
use PHPUnit\Framework\TestCase;

final class SchemaStateTest extends TestCase
{
    public function testUnicodeVariableNamesResolveCaseInsensitively(): void
    {
        $variable = new InputVariable('Ärger', 'numeric');
        $schema = new SchemaState(new InputSchema([$variable]));

        self::assertSame($variable, $schema->resolve('ärger', new SourceSpan(0, 5)));
        self::assertTrue($schema->contains('ÄRGER'));
    }

    public function testNameMatchingUsesUnconditionalLowercaseWithoutFinalSigma(): void
    {
        $variable = new InputVariable('σασ', 'numeric');
        $schema = new SchemaState(new InputSchema([$variable]));

        self::assertSame($variable, $schema->resolve('ΣΑΣ', new SourceSpan(0, 6)));
        self::assertSame("i\u{307}", InputSchema::matchKey('İ'));
        self::assertFalse($schema->contains('ΣΑς'));
    }

    public function testCaseInsensitiveDuplicateNamesAreRequestSchemaInvalid(): void
    {
        try {
            new InputSchema([new InputVariable('σασ', 'numeric'), new InputVariable('ΣΑΣ', 'numeric')]);
            self::fail('Duplicate names were accepted.');
        } catch (TransformationFailure $failure) {
            self::assertSame('request_schema_invalid', $failure->diagnosticCode());
        }
    }
}
