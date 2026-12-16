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

use PHPUnit\Framework\TestCase;

/**
 * Test peer reviews
 *
 * @author Alexander Killing <killing@leifos.de>
 */
class ExcPeerReviewTest extends TestCase
{
    protected function tearDown(): void
    {
    }

    protected function getDistribution($user_ids, $num_assignments): \ILIAS\Exercise\PeerReview\ExcPeerReviewDistribution
    {
        return new \ILIAS\Exercise\PeerReview\ExcPeerReviewDistribution($user_ids, $num_assignments);
    }

    /**
     * Test if each rater has $num_assignments peers
     */
    public function testDistributionNumberOfPeers(): void
    {
        $user_ids = [100,200,300,400,500];
        $num_assignments = 3;

        $distribution = $this->getDistribution($user_ids, $num_assignments);

        foreach ($user_ids as $user_id) {
            $this->assertEquals(count($distribution->getPeersOfRater($user_id)), $num_assignments);
        }
    }

    /**
     * Test if each peer is assigned to $num_assignments raters
     */
    public function testDistributionNumberOfRaters(): void
    {
        $user_ids = [10,20,30,40,50];
        $num_assignments = 4;

        $distribution = $this->getDistribution($user_ids, $num_assignments);

        $peer_raters = [];
        foreach ($user_ids as $user_id) {
            foreach ($distribution->getPeersOfRater($user_id) as $peer) {
                $peer_raters[$peer][$user_id] = $user_id;
            }
        }

        $this->assertSameSize($peer_raters, $user_ids);

        foreach ($peer_raters as $raters) {
            $this->assertEquals(count($raters), $num_assignments);
        }
    }

    /**
     * Test if raters are not assigned as peers to themselves
     */
    public function testDistributionNoSelfAssignment(): void
    {
        $user_ids = [10,20,30,40,50];
        $num_assignments = 4;

        $distribution = $this->getDistribution($user_ids, $num_assignments);

        foreach ($user_ids as $user_id) {
            foreach ($distribution->getPeersOfRater($user_id) as $peer) {
                $this->assertNotEquals($user_id, $peer);
            }
        }
    }

    public function testGetPeerReviewValuesReturnsEmptyForInvalidSerializedComment(): void
    {
        $peer_review = new class () extends ilExPeerReview {
            public function __construct()
            {
            }

            public function getPeerReviewsByGiver(int $a_user_id): array
            {
                return [[
                    "peer_id" => 200,
                    "pcomment" => 'a:1:{s:4:"text";s:10:"short";}'
                ]];
            }
        };

        $this->assertSame([], $peer_review->getPeerReviewValues(100, 200));
    }

    public function testRemoveFourByteCharactersFromPeerReviewValues(): void
    {
        $peer_review = new class () extends ilExPeerReview {
            public function __construct()
            {
            }

            public function removeFourByteCharactersFromValues(array $values): array
            {
                return $this->removeFourByteCharacters($values);
            }
        };

        $values = [
            "text" => "Before 😀 after café",
            "details" => [
                "comment" => "Nested 🚀 text",
                "count" => 3
            ]
        ];

        $this->assertSame([
            "text" => "Before  after café",
            "details" => [
                "comment" => "Nested  text",
                "count" => 3
            ]
        ], $peer_review->removeFourByteCharactersFromValues($values));
    }

    public function testFileDeletionRequestOnlyAppliesToTheOriginalResource(): void
    {
        $file = new \ILIAS\Exercise\PeerReview\Criteria\CriteriaFile(
            1,
            2,
            3,
            4,
            "original-rid",
            "submission.pdf"
        );

        $this->assertFalse($file->isMarkedForDeletion("original-rid", false));
        $this->assertTrue($file->isMarkedForDeletion("original-rid", true));
        $this->assertFalse($file->isMarkedForDeletion("replacement-rid", true));
        $this->assertFalse($file->isMarkedForDeletion("", true));
    }

    public function testPeerReviewCriteriaFileProvidesUploadMetadata(): void
    {
        $file = new \ILIAS\Exercise\PeerReview\Criteria\CriteriaFile(
            1,
            2,
            3,
            4,
            "existing-rid",
            "submission.pdf",
            1234,
            "application/pdf"
        );

        $this->assertSame(1234, $file->getSize());
        $this->assertSame("application/pdf", $file->getMimeType());
    }

    public function testUploadHandlerOnlyProvidesMetadataForConfiguredFiles(): void
    {
        $handler = (new ReflectionClass(ilRepoStandardUploadHandlerGUI::class))
            ->newInstanceWithoutConstructor();
        $metadata = new \ILIAS\FileUpload\Handler\BasicFileInfoResult(
            "file_id",
            "existing-rid",
            "submission.pdf",
            1234,
            "application/pdf"
        );
        $existing_file_info = new ReflectionProperty(ilRepoStandardUploadHandlerGUI::class, "existing_file_info");
        $existing_file_info->setValue($handler, ["existing-rid" => $metadata]);

        $this->assertSame($metadata, $handler->getInfoResult("existing-rid"));
        $this->assertNull($handler->getInfoResult("unknown-rid"));
        $this->assertSame(
            [$metadata, null],
            $handler->getInfoForExistingFiles(["existing-rid", "unknown-rid"])
        );
    }

    public function testPeerReviewRatingValuesAreSavedIncludingClearedRatings(): void
    {
        $form = $this->createMock(\ILIAS\Repository\Form\FormAdapterGUI::class);
        $make_criterion = static function (?int $value): object {
            return new class ($value) {
                private ?int $value;
                public array $saved_values = [];

                public function __construct(?int $value)
                {
                    $this->value = $value;
                }

                public function importFromPeerReviewFormNew(\ILIAS\Repository\Form\FormAdapterGUI $form): ?int
                {
                    return $this->value;
                }

                public function savePeerReviewFormValue(?int $value): void
                {
                    $this->saved_values[] = $value;
                }
            };
        };
        $rated_criterion = $make_criterion(5);
        $cleared_criterion = $make_criterion(null);
        $gui = new class () extends ilExPeerReviewGUI {
            public function __construct()
            {
            }

            public function saveRatingValues(
                array $criteria_items,
                \ILIAS\Repository\Form\FormAdapterGUI $form
            ): void {
                $this->savePeerReviewRatingValues($criteria_items, $form);
            }
        };

        $gui->saveRatingValues([$rated_criterion, $cleared_criterion], $form);

        $this->assertSame([5], $rated_criterion->saved_values);
        $this->assertSame([null], $cleared_criterion->saved_values);
    }

    public function testPeerReviewFieldTitlesFallBackToTranslatedCriterionTypes(): void
    {
        $language = $this->createMock(ilLanguage::class);
        $language->method("txt")->willReturnMap([
            ["exc_criteria_type_rating", "Rating"],
            ["exc_criteria_type_text", "Text"],
        ]);
        $rating = new class ($language) extends ilExcCriteriaRating {
            public function __construct(ilLanguage $language)
            {
                $this->lng = $language;
            }

            public function getPeerReviewTitle(): string
            {
                return $this->getPeerReviewFormTitle();
            }
        };
        $text = new class ($language) extends ilExcCriteriaText {
            public function __construct(ilLanguage $language)
            {
                $this->lng = $language;
            }

            public function getPeerReviewTitle(): string
            {
                return $this->getPeerReviewFormTitle();
            }
        };

        $this->assertSame("Rating", $rating->getPeerReviewTitle());
        $this->assertSame("Text", $text->getPeerReviewTitle());

        $rating->setTitle("Peer rating");
        $this->assertSame("Peer rating", $rating->getPeerReviewTitle());
    }
}
