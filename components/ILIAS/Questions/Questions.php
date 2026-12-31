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

namespace ILIAS;

use ILIAS\Language\ComponentTranslation\ComponentLanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Questions\AnswerForm\Capabilities\TextFeedback\Migration as TextFeedbackMigration;
use ILIAS\Questions\AnswerForm\Capabilities\TextFeedback\TableDefinitions as TextFeedbackTableDefinitions;
use ILIAS\Questions\AnswerForm\Capabilities\Definitions\Migration as CapabilityMigration;
use ILIAS\Questions\AnswerForm\Capabilities\SuggestedLearningContent\Migration as SuggestedLearningContentMigration;
use ILIAS\Questions\AnswerForm\Capabilities\SuggestedLearningContent\TableDefinitions as SuggestedLearningContentTableDefinitions;
use ILIAS\Questions\AnswerForm\Migration\Migration as AnswerFormMigration;
use ILIAS\Questions\AnswerFormTypes\Cloze\Migration\MigrationCloze;
use ILIAS\Questions\AnswerFormTypes\Cloze\Migration\MigrationLongMenu;
use ILIAS\Questions\AnswerFormTypes\Cloze\Migration\MigrationNumeric;
use ILIAS\Questions\AnswerFormTypes\Cloze\Migration\MigrationTextSubset;
use ILIAS\Questions\AnswerFormTypes\Cloze\TableDefinitions as ClozeTableDefinitions;
use ILIAS\Questions\Persistence\Factory as PersistenceFactory;
use ILIAS\Questions\Persistence\TableNameBuilder;
use ILIAS\Questions\Persistence\TableSubNameSpace;
use ILIAS\Questions\Question\Persistence\Repository as QuestionRepository;
use ILIAS\Questions\Setup\Agent;
use ILIAS\Setup\Agent as AgentInterface;

class Questions implements Component\Component
{
    public function init(
        array | \ArrayAccess &$define,
        array | \ArrayAccess &$implement,
        array | \ArrayAccess &$use,
        array | \ArrayAccess &$contribute,
        array | \ArrayAccess &$seek,
        array | \ArrayAccess &$provide,
        array | \ArrayAccess &$pull,
        array | \ArrayAccess &$internal,
    ): void {
        $define[] = Questions\PublicInterface::class;

        $internal[PersistenceFactory::class] = static fn(): PersistenceFactory
            => new PersistenceFactory();
        $internal[\EvalMath::class] = static fn(): \EvalMath => new \EvalMath();

        $contribute[AgentInterface::class] = static fn(): Agent =>
            new Agent(
                $internal[PersistenceFactory::class],
                new TableNameBuilder(
                    QuestionRepository::COMPONENT_NAMESPACE,
                    null
                ),
                $seek[AnswerFormMigration::class],
                $seek[CapabilityMigration::class]
            );
        $contribute[AnswerFormMigration::class] = static fn(): MigrationCloze
            => new MigrationCloze(
                new ClozeTableDefinitions(
                    $internal[PersistenceFactory::class],
                    new TableSubNameSpace(
                        'ILIAS',
                        'cloze'
                    )
                ),
                $internal[\EvalMath::class]
            );
        $contribute[AnswerFormMigration::class] = static fn(): MigrationLongMenu
            => new MigrationLongMenu(
                new ClozeTableDefinitions(
                    $internal[PersistenceFactory::class],
                    new TableSubNameSpace(
                        'ILIAS',
                        'cloze'
                    )
                )
            );
        $contribute[AnswerFormMigration::class] = static fn(): MigrationNumeric
            => new MigrationNumeric(
                new ClozeTableDefinitions(
                    $internal[PersistenceFactory::class],
                    new TableSubNameSpace(
                        'ILIAS',
                        'cloze'
                    )
                ),
                $internal[\EvalMath::class]
            );
        $contribute[AnswerFormMigration::class] = static fn(): MigrationTextSubset
            => new MigrationTextSubset(
                new ClozeTableDefinitions(
                    $internal[PersistenceFactory::class],
                    new TableSubNameSpace(
                        'ILIAS',
                        'cloze'
                    )
                )
            );

        $contribute[CapabilityMigration::class] = static fn(): TextFeedbackMigration
            => new TextFeedbackMigration(
                new TextFeedbackTableDefinitions(
                    $internal[PersistenceFactory::class]
                )
            );
        $contribute[CapabilityMigration::class] = static fn(): SuggestedLearningContentMigration
            => new SuggestedLearningContentMigration(
                new SuggestedLearningContentTableDefinitions(
                    $internal[PersistenceFactory::class]
                )
            );

        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS
            => new Component\Resource\ComponentJS(
                $this,
                'js/dist/questions.js'
            );
        $contribute[User\Settings\UserSettings::class] = fn(): Questions\UserSettings\Settings
            => new Questions\UserSettings\Settings();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'qsts'
        );
    }
}
