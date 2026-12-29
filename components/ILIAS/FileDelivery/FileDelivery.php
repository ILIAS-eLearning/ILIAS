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

use ILIAS\Component\Component;
use ILIAS\Setup\Agent;
use ILIAS\Refinery\Factory;
use ILIAS\Component\Resource\PublicAsset;
use ILIAS\Component\Resource\Endpoint;
use ILIAS\Component\EntryPoint;
use ILIAS\HTTP\GlobalHttpState;
use ILIAS\HTTP\Path\HttpPathProvider;
use ILIAS\FileDelivery\Services;
use ILIAS\FileDelivery\Delivery\ResponseBuilder\ResponseBuilder;
use ILIAS\FileDelivery\Delivery\ResponseBuilder\ResponseBuilderFactory;
use ILIAS\FileDelivery\Delivery\ResponseBuilder\PHPResponseBuilder;
use ILIAS\FileDelivery\Token\DataSigner;
use ILIAS\FileDelivery\Setup\KeyRotationObjective;
use ILIAS\FileDelivery\Token\Signer\Key\Secret\SecretKeyRotation;
use ILIAS\FileDelivery\Delivery\StreamDelivery;
use ILIAS\FileDelivery\Delivery\LegacyDelivery;
use ILIAS\FileDelivery\FileDeliveryServices;
use ILIAS\FileDelivery\Token\DataSigning;
use ILIAS\FileDelivery\Isolation\IsolationConfig;
use ILIAS\FileDelivery\Activities\FilePayloadFactory;

class FileDelivery implements Component
{
    public function init(
        array|\ArrayAccess &$define,
        array|\ArrayAccess &$implement,
        array|\ArrayAccess &$use,
        array|\ArrayAccess &$contribute,
        array|\ArrayAccess &$seek,
        array|\ArrayAccess &$provide,
        array|\ArrayAccess &$pull,
        array|\ArrayAccess &$internal,
    ): void {
        $define[] = DataSigning::class;
        $define[] = FileDeliveryServices::class;

        $contribute[Agent::class] = static fn(): \ILIAS\FileDelivery\Setup\Agent => new \ILIAS\FileDelivery\Setup\Agent(
            $pull[Factory::class]
        );

        $contribute[PublicAsset::class] = fn(): Endpoint => new Endpoint($this, "deliver.php");

        // INITIALIZATION OF SERVICES
        // The delivery method is baked into an artefact at setup time, so the
        // builder is picked without a DB or ini read.
        $internal[ResponseBuilder::class] = static fn(): ResponseBuilder => ResponseBuilderFactory::fromArtefact();

        // Both the content domain and the ILIAS domain (derived from http_path)
        // are baked into the artefact at setup time, so no ini read is needed.
        $internal[IsolationConfig::class] = static fn(): IsolationConfig => IsolationConfig::fromArtefact();

        $internal[PHPResponseBuilder::class] = (static fn(): PHPResponseBuilder => new PHPResponseBuilder());

        $internal[DataSigning::class] = static fn(): DataSigner => new DataSigner(
            SecretKeyRotation::fromArtefact(KeyRotationObjective::PATH())
        );

        $implement[DataSigning::class] = static fn() => $internal[DataSigning::class];

        $internal[StreamDelivery::class] = (static fn(): StreamDelivery => new StreamDelivery(
            $use[DataSigning::class],
            $use[GlobalHttpState::class],
            $internal[ResponseBuilder::class],
            $internal[PHPResponseBuilder::class],
            $internal[IsolationConfig::class],
        ));

        $internal[LegacyDelivery::class] = (static fn(): LegacyDelivery => new LegacyDelivery(
            $use[GlobalHttpState::class],
            $internal[ResponseBuilder::class],
            $internal[PHPResponseBuilder::class],
            $internal[IsolationConfig::class],
        ));

        $internal[FileDeliveryServices::class] = (static fn(): Services => new Services(
            $internal[StreamDelivery::class],
            $internal[LegacyDelivery::class],
            $use[DataSigning::class],
            $use[GlobalHttpState::class],
            $internal[IsolationConfig::class],
            $use[HttpPathProvider::class],
        ));

        $implement[FileDeliveryServices::class] = static fn() => $internal[FileDeliveryServices::class];

        $contribute[EntryPoint::class] = static fn(): \ILIAS\FileDelivery\EntryPoint => new \ILIAS\FileDelivery\EntryPoint(
            $internal[FileDeliveryServices::class],
            $use[GlobalHttpState::class],
        );

        /**
         * Every activity that delivers a file builds its result with this, so
         * all of them look alike to their consumers - see the activities of the
         * ResourceStorage.
         */
        $internal[FilePayloadFactory::class] = static fn(): FilePayloadFactory => new FilePayloadFactory();
        $provide[FilePayloadFactory::class] = static fn() => $internal[FilePayloadFactory::class];
    }
}
