<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class ilSamlMappedUserAttributeValueParserTest extends TestCase
{
    protected function getMappingRuleMock(string $external_attribute_reference): ilExternalAuthUserAttributeMappingRule
    {
        $rule = $this->createStub(ilExternalAuthUserAttributeMappingRule::class);
        $rule
            ->method('getExternalAttribute')
            ->willReturn($external_attribute_reference);
        $rule
            ->method('getAttribute')
            ->willReturn($external_attribute_reference);

        return $rule;
    }

    public function testValueGivenAsStringCanBeRetrievedForExternalAttribute(): void
    {
        $expected_value = 'ILIAS';

        $attribute_key = 'firstname';
        $attribute_value = $expected_value;

        $user_data = [$attribute_key => $attribute_value];

        $parser = new ilSamlMappedUserAttributeValueParser($this->getMappingRuleMock($attribute_key), $user_data);
        $this->assertSame($expected_value, $parser->parse());
    }

    public function testValueGivenAsArrayCanBeRetrievedForExternalAttribute(): void
    {
        $expected_value = 'ILIAS';

        $attribute_key = 'firstname';
        $attribute_value = [$expected_value];

        $user_data = [$attribute_key => $attribute_value];

        $parser = new ilSamlMappedUserAttributeValueParser($this->getMappingRuleMock($attribute_key), $user_data);
        $this->assertSame($expected_value, $parser->parse());
    }

    public function testValueGivenAsArrayCanBeRetrievedForExternalAttributeWithSpecificIndex(): void
    {
        $expected_value = 'ILIAS';
        $expected_value_index = 5;

        $attribute_key = 'firstname';
        $attribute_value = [$expected_value_index => $expected_value];

        $user_data = [$attribute_key => $attribute_value];

        $parser = new ilSamlMappedUserAttributeValueParser(
            $this->getMappingRuleMock($attribute_key . '|' . $expected_value_index),
            $user_data
        );
        $this->assertSame($expected_value, $parser->parse());
    }

    public function testExceptionIsRaisedIfAnExpectedAttributeIsMissing(): void
    {
        $this->expectException(ilSamlException::class);

        $attribute_key = 'firstname';
        $user_data = [];

        $parser = new ilSamlMappedUserAttributeValueParser($this->getMappingRuleMock($attribute_key), $user_data);
        $parser->parse();
    }

    public function testExceptionIsRaisedIfAnExpectedValueCouldNotBeFoundForAnExpectedValueIndex(): void
    {
        $this->expectException(ilSamlException::class);

        $expected_value = 'ILIAS';
        $expected_value_index = 5;

        $attribute_key = 'firstname';
        $attribute_value = [($expected_value_index + 1) => $expected_value];

        $user_data = [$attribute_key => $attribute_value];

        $parser = new ilSamlMappedUserAttributeValueParser(
            $this->getMappingRuleMock($attribute_key . '|' . $expected_value_index),
            $user_data
        );
        $parser->parse();
    }

    public function testExceptionIsRaisedForNonScalarValues(): void
    {
        $this->expectException(ilSamlException::class);

        $expected_value = ['ILIAS'];
        $expected_value_index = 5;

        $attribute_key = 'firstname';
        $attribute_value = [$expected_value_index => $expected_value];

        $user_data = [$attribute_key => $attribute_value];

        $parser = new ilSamlMappedUserAttributeValueParser(
            $this->getMappingRuleMock($attribute_key . '|' . $expected_value_index),
            $user_data
        );
        $parser->parse();
    }
}
