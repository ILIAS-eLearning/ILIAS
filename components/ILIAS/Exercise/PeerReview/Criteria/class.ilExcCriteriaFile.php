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

use ILIAS\Exercise\PeerReview\Criteria\CriteriaFileManager;
use ILIAS\Exercise\PeerReview\Criteria\CriteriaFile;

/**
 * Class ilExcCriteriaFile
 *
 * @author Jörg Lützenkirchen <luetzenkirchen@leifos.com>
 * @author Alexander Killing <killing@leifos.de>
 */
class ilExcCriteriaFile extends ilExcCriteria
{
    protected \ILIAS\Exercise\PeerReview\DomainService $peer_review;
    protected string $requested_file_hash = "";
    protected ?string $pending_file_deletion = null;

    public function __construct()
    {
        /** @var \ILIAS\DI\Container $DIC */
        global $DIC;

        parent::__construct();

        $request = $DIC->exercise()->internal()->gui()->request();
        $this->requested_file_hash = $request->getFileHash();
        $this->peer_review = $DIC->exercise()->internal()->domain()->peerReview();
    }

    public function getType(): string
    {
        return "file";
    }

    /**
     * @return CriteriaFile[]
     */
    public function getFiles(): array
    {
        $file_manager = $this->peer_review->criteriaFile($this->ass->getId());
        $file = $file_manager->getFile($this->giver_id, $this->peer_id, (int) $this->getId());
        $files = $file ? [$file]
            : [];
        return $files;
    }

    public function resetReview(): void
    {
        $this->peer_review->criteriaFile($this->ass->getId())
            ->delete($this->giver_id, $this->peer_id, $this->getId());
    }

    // PEER REVIEW

    public function addToPeerReviewForm($a_value = null): void
    {
        $existing = array();
        foreach ($this->getFiles() as $file) {
            $existing[] = $file->getTitle();
        }
        $files = new ilFileInputGUI($this->getTitle(), "prccc_file_" . $this->getId());
        $files->setInfo($this->getDescription());
        $files->setRequired($this->isRequired());
        $files->setValue(implode("<br />", $existing));
        $files->setAllowDeletion(true);
        $this->form->addItem($files);
    }

    public function addToPeerReviewFormNew(\ILIAS\Repository\Form\FormAdapterGUI $form): void
    {
        $existing_file = $this->getFiles()[0] ?? null;
        $existing_files = [];
        if ($existing_file !== null) {
            $existing_files[] = new \ILIAS\FileUpload\Handler\BasicFileInfoResult(
                "file_id",
                $existing_file->getRid(),
                $existing_file->getTitle(),
                $existing_file->getSize(),
                $existing_file->getMimeType()
            );
            $form->hidden("prccc_file_original_rid_" . $this->getId(), $existing_file->getRid());
        }

        $form->file(
            "prccc_file_" . $this->getId(),
            $this->getTitle(),
            function (\ILIAS\FileUpload\FileUpload $upload, \ILIAS\FileUpload\DTO\UploadResult $result): \ILIAS\FileUpload\Handler\BasicHandlerResult {
                if ($result->isOK()) {
                    $rid = $this->peer_review->criteriaFile($this->ass->getId())->addFromUploadResult(
                        $result,
                        $this->giver_id,
                        $this->peer_id,
                        (int) $this->getId()
                    );
                } else {
                    $rid = "";
                }
                $upload_succeeded = $result->isOK() && $rid !== "";
                return new \ILIAS\FileUpload\Handler\BasicHandlerResult(
                    "file_id",
                    $upload_succeeded
                        ? \ILIAS\FileUpload\Handler\HandlerResult::STATUS_OK
                        : \ILIAS\FileUpload\Handler\HandlerResult::STATUS_FAILED,
                    $upload_succeeded ? $rid : "",
                    $upload_succeeded ? "" : ($result->isOK()
                        ? "The uploaded file could not be stored."
                        : $result->getStatus()->getMessage())
                );
            },
            "file_id",
            $this->getDescription(),
            1,
            existing_files: $existing_files
        );
        if ($this->isRequired()) {
            $form->required();
        }
    }

    public function importFromPeerReviewFormNew(\ILIAS\Repository\Form\FormAdapterGUI $form): ?int
    {
        $this->pending_file_deletion = null;
        $existing_file = $this->getFiles()[0] ?? null;
        $original_rid = $form->getData("prccc_file_original_rid_" . $this->getId());
        $submitted_file_id = $form->getData("prccc_file_" . $this->getId());
        if (
            $existing_file !== null
            && is_string($original_rid)
            && $existing_file->isMarkedForDeletion(
                $original_rid,
                !is_string($submitted_file_id) || $submitted_file_id !== $existing_file->getRid()
            )
        ) {
            $this->pending_file_deletion = $original_rid;
        }

        return null;
    }

    public function commitPendingFileDeletion(): void
    {
        if ($this->pending_file_deletion === null) {
            return;
        }

        $existing_file = $this->getFiles()[0] ?? null;
        if ($existing_file !== null && $existing_file->isMarkedForDeletion($this->pending_file_deletion, true)) {
            $this->peer_review->criteriaFile($this->ass->getId())
                ->delete($this->giver_id, $this->peer_id, (int) $this->getId());
        }
        $this->pending_file_deletion = null;
    }

    /**
     * @throws ilException
     */
    public function importFromPeerReviewForm(): void
    {
        $file_manager = $this->peer_review->criteriaFile($this->ass->getId());
        if ($this->form->getItemByPostVar("prccc_file_" . $this->getId())->getDeletionFlag()) {
            $file_manager->delete($this->giver_id, $this->peer_id, $this->getId());
            $this->form->getItemByPostVar("prccc_file_" . $this->getId())->setValue("");
        }

        $incoming = $_FILES["prccc_file_" . $this->getId()];
        if ($incoming["tmp_name"]) {
            $org_name = basename($incoming["name"]);
            $file_manager->addFromLegacyUpload(
                $incoming,
                $this->giver_id,
                $this->peer_id,
                (int) $this->getId()
            );
        }
    }

    public function hasValue($a_value): bool
    {
        return count($this->getFiles()) > 0;
    }

    public function validate($a_value): bool
    {
        $lng = $this->lng;

        // because of deletion flag we have to also check ourselves
        if ($this->isRequired()) {
            $existing_file = $this->getFiles()[0] ?? null;
            $will_have_file = $existing_file !== null
                && !($this->pending_file_deletion !== null
                    && $existing_file->isMarkedForDeletion($this->pending_file_deletion, true));
            if (!$will_have_file) {
                if ($this->form instanceof ilPropertyFormGUI) {
                    $this->form->getItemByPostVar("prccc_file_" . $this->getId())->setAlert($lng->txt("msg_input_is_required"));
                }
                return false;
            }
        }
        return true;
    }

    public function getFileByHash(): ?CriteriaFile
    {
        $hash = trim($this->requested_file_hash);
        if ($hash != "") {
            foreach ($this->getFiles() as $file) {
                if (md5($file->getTitle()) == $hash) {
                    return $file;
                }
            }
        }
        return null;
    }

    public function getHTML($a_value): string
    {
        $ilCtrl = $this->ctrl;

        $crit_id = $this->getId()
            ?: "file";
        $ilCtrl->setParameterByClass(
            "ilExPeerReviewGUI",
            "fu",
            $this->giver_id . "__" . $this->peer_id . "__" . $crit_id
        );

        $files = array();
        foreach ($this->getFiles() as $file) {
            $ilCtrl->setParameterByClass("ilExPeerReviewGUI", "fuf", md5($file->getTitle()));
            $dl = $ilCtrl->getLinkTargetByClass("ilExPeerReviewGUI", "downloadPeerReview");
            $ilCtrl->setParameterByClass("ilExPeerReviewGUI", "fuf", "");

            $files[] = '<a href="' . $dl . '">' . $file->getTitle() . '</a>';
        }

        $ilCtrl->setParameterByClass("ilExPeerReviewGUI", "fu", "");

        return implode("<br />", $files);
    }
}
