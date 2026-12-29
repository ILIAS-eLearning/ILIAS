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

use ILIAS\Data;
use ILIAS\HTTP\Wrapper\ArrayBasedRequestWrapper;
use ILIAS\User\Profile\Profile;
use ILIAS\User\Profile\Data as ProfileData;
use ILIAS\UI\Component\Input\Container\Form\Standard as StandardForm;

/**
 * Class ilObjLearningSequenceGUI
 * @ilCtrl_isCalledBy ilObjLearningSequenceGUI: ilRepositoryGUI
 * @ilCtrl_isCalledBy ilObjLearningSequenceGUI: ilAdministrationGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilPermissionGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilInfoScreenGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilCommonActionDispatcherGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilColumnGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjectCopyGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilExportGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningSequenceSettingsGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningSequenceContentGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningSequenceConditionsGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningSequenceLearnerGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningSequenceLPPollingGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilLearningSequenceMembershipGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilLearningProgressGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjLearningModuleGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjFileBasedLMGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjSAHSLearningModuleGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjContentPageGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjExerciseGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjFileGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjIndividualAssessmentGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilIndividualAssessmentSettingsGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjTestGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjSurveyGUI
 * @ilCtrl_Calls      ilObjLearningSequenceGUI: ilObjFileUploadHandlerGUI
 * @ilCtrl_Calls ilObjLearningSequenceGUI: ilObjLearningSequenceEditIntroGUI, ilObjLearningSequenceEditExtroGUI
 * @ilCtrl_Calls ilObjLearningSequenceGUI: ilObjectMetaDataGUI
 * @ilCtrl_Calls ilObjLearningSequenceGUI: ilObjLearningSequencePageViewGUI
 */
class ilObjLearningSequenceGUI extends ilContainerGUI implements ilCtrlBaseClassInterface
{
    public const CMD_VIEW = "view";
    public const CMD_LEARNER_VIEW = "learnerView";
    public const CMD_CONTENT = "manageContent";

    public const CMD_MEMBERS = "members";
    public const CMD_MANAGE_MEMBERS = "participants";
    public const CMD_MEMBERS_GALLERY = "jump2UsersGallery";

    public const CMD_INFO = "showSummary";
    public const CMD_INFO_SCREEN = "infoScreen";
    public const CMD_SETTINGS = "settings";
    public const CMD_PERMISSIONS = "perm";
    public const CMD_EXPORT = "export";
    public const CMD_IMPORT = "routeImportCmd";
    public const CMD_CREATE = "create";
    public const CMD_SAVE = "save";
    public const CMD_CANCEL = "cancel";
    public const CMD_UNPARTICIPATE = "unparticipate";
    public const CMD_ADD_TO_DESK = "addToDesk";
    public const CMD_REMOVE_FROM_DESK = "removeFromDesk";
    public const CMD_LINK = "link";
    public const CMD_CANCEL_LINK = "cancelMoveLink";
    public const CMD_CUT = "cut";
    public const CMD_COPY = "copy";
    public const CMD_CANCEL_CUT = "cancelCut";
    public const CMD_CUT_SHOWTREE = "showPasteTree";
    public const CMD_CUT_CLIPBOARD = "keepObjectsInClipboard";
    public const CMD_DELETE = "delete";
    public const CMD_CANCEL_DELETE = "cancelDelete";
    public const CMD_DELETE_CONFIRMED = "confirmedDelete";
    public const CMD_PERFORM_PASTE = 'performPasteIntoMultipleObjects';
    public const CMD_SHOW_TRASH = 'trash';
    public const CMD_UNDELETE = 'undelete';
    public const CMD_REDRAW_HEADER = 'redrawHeaderAction';
    public const CMD_ENABLE_ADMINISTRATION_PANEL = "enableAdministrationPanel";

    public const TAB_VIEW_CONTENT = "view";
    public const TAB_MANAGE = "manage";
    public const TAB_CONTENT_MAIN = "manage_content_maintab";
    public const TAB_INFO = "show_summary";
    public const TAB_SETTINGS = "settings";
    public const TAB_PERMISSIONS = "perm_settings";
    public const TAB_MEMBERS = "members";
    public const TAB_LP = "learning_progress";
    public const TAB_EXPORT = "export";

    public const TAB_EDIT_INTRO = "edit_intropage";
    public const TAB_EDIT_EXTRO = "edit_extropage";


    public const MAIL_ALLOWED_ALL = 1;
    public const MAIL_ALLOWED_TUTORS = 2;

    public const ACCESS_READ = 'read';
    public const ACCESS_VISIBLE = 'visible';
    protected \ILIAS\Style\Content\Service $content_style;

    protected ilNavigationHistory $navigation_history;
    protected ilObjectService $obj_service;
    protected ilRbacReview $rbac_review;
    protected ilHelpGUI $help;
    protected ILIAS\UI\Factory $ui_factory;
    protected ILIAS\UI\Renderer $ui_renderer;
    protected Data\Factory $data_factory;
    protected ILIAS\HTTP\Wrapper\RequestWrapper $request_wrapper;
    protected ArrayBasedRequestWrapper $query_wrapper;
    protected ArrayBasedRequestWrapper $post_wrapper;
    protected ILIAS\Refinery\Factory $refinery;
    protected Psr\Http\Message\ServerRequestInterface $request;
    protected Profile $profile;

    public static function _goto(string $target): void
    {
        global $DIC;
        $main_tpl = $DIC->ui()->mainTemplate();

        $request = $DIC->http()->request();
        $lng = $DIC->language();
        $err = $DIC['ilErr'];

        $targetParameters = explode('_', $target);
        $id = (int) $targetParameters[0];

        if (!self::isAccessible($id)) {
            $err->raiseError($lng->txt('msg_no_perm_read'), $err->FATAL);
        }

        if (self::hasAccess(self::ACCESS_READ, $id)) {
            $params = ['ref_id' => $id];

            if (isset($request->getQueryParams()['gotolp'])) {
                $params['gotolp'] = 1;
            }

            self::forwardByClass(
                ilRepositoryGUI::class,
                [ilObjLearningSequenceGUI::class],
                $params
            );
        }

        if (self::hasAccess(self::ACCESS_VISIBLE, $id)) {
            ilObjectGUI::_gotoRepositoryNode($id, 'infoScreen');
        }

        if (self::hasAccess(self::ACCESS_READ, ROOT_FOLDER_ID)) {
            $main_tpl->setOnScreenMessage('info', sprintf(
                $lng->txt('msg_no_perm_read_item'),
                ilObject::_lookupTitle(ilObject::_lookupObjId($id))
            ), true);

            self::forwardByClass(ilRepositoryGUI::class, [ilRepositoryGUI::class], ['ref_id' => ROOT_FOLDER_ID]);
        }
    }

    protected static function isAccessible(int $id): bool
    {
        return $id > 0 && (
            self::hasAccess(self::ACCESS_READ, $id) ||
                self::hasAccess(self::ACCESS_VISIBLE, $id) ||
                self::hasAccess(self::ACCESS_READ, ROOT_FOLDER_ID)
        );
    }

    protected static function hasAccess(string $mode, int $id): bool
    {
        global $DIC;
        return $DIC->access()->checkAccess($mode, '', $id);
    }

    protected static function forwardByClass(string $base_class, array $classes, array $params, string $cmd = ''): void
    {
        global $DIC;
        $ctrl = $DIC->ctrl();
        $target_class = end($classes);

        $ctrl->setTargetScript('ilias.php');
        foreach ($params as $key => $value) {
            $ctrl->setParameterByClass($target_class, $key, $value);
        }

        // insert the baseclass to the first position.
        array_splice($classes, 0, 0, $base_class);
        $ctrl->redirectByClass($classes, $cmd);
    }

    public function __construct()
    {
        $this->type = ilObjLearningSequence::OBJ_TYPE;

        global $DIC;
        $this->ctrl = $DIC['ilCtrl'];
        $this->lng = $DIC['lng'];
        $this->user = $DIC['ilUser'];
        $this->profile = $DIC['user']->getProfile();
        $this->tabs = $DIC['ilTabs'];
        $this->toolbar = $DIC['ilToolbar'];
        $this->help = $DIC['ilHelp'];
        $this->settings = $DIC['ilSetting'];
        $this->access = $DIC['ilAccess'];
        $this->rbac_review = $DIC['rbacreview'];
        $this->ui_factory = $DIC['ui.factory'];
        $this->ui_renderer = $DIC['ui.renderer'];
        $this->request = $DIC->http()->request();

        $this->log = $DIC["ilLoggerFactory"]->getComponentLogger('lso');
        $this->app_event_handler = $DIC['ilAppEventHandler'];
        $this->navigation_history = $DIC['ilNavigationHistory'];
        $this->obj_definition = $DIC['objDefinition'];
        $this->tpl = $DIC["tpl"];
        $this->obj_service = $DIC->object();
        $this->toolbar = $DIC['ilToolbar'];
        $this->request_wrapper = $DIC->http()->wrapper()->query();
        $this->post_wrapper = $DIC->http()->wrapper()->post();
        $this->refinery = $DIC->refinery();
        $this->content_style = $DIC->contentStyle();

        $this->help->setScreenIdComponent($this->type);
        $this->lng->loadLanguageModule($this->type);

        $this->data_factory = new Data\Factory();

        $this->ref_id = $this->request_wrapper->retrieve("ref_id", $this->refinery->kindlyTo()->int());
        parent::__construct([], $this->ref_id, true, false);
    }

    protected function recordLearningSequenceRead(): void
    {
        ilChangeEvent::_recordReadEvent(
            $this->object->getType(),
            $this->object->getRefId(),
            $this->object->getId(),
            $this->user->getId()
        );
    }

    public function executeCommand(): void
    {
        $next_class = $this->ctrl->getNextClass($this);
        $cmd = $this->ctrl->getCmd();
        $tpl = $this->tpl;

        $this->redirectForeignItemToRepository($next_class, $cmd);

        parent::prepareOutput();
        $this->addToNavigationHistory();
        //showRepTree is from containerGUI;
        //LSO will attach allowed subitems to ok-list
        //see: $this::getAdditionalOKTypes

        $in_player = (
            $next_class === 'ilobjlearningsequencelearnergui'
            && $cmd === 'view'
        );

        $tpl->setPermanentLink("lso", $this->ref_id);
        $this->guardForwardAccess($next_class);

        switch ($next_class) {
            case "ilcommonactiondispatchergui":
                $gui = ilCommonActionDispatcherGUI::getInstanceFromAjaxCall();
                $this->ctrl->forwardCommand($gui);
                break;
            case "ilinfoscreengui":
                $this->tabs->setTabActive(self::TAB_INFO);
                $this->ctrl->forwardCommand($this->getGUIInfo());
                break;
            case "ilpermissiongui":
                $this->tabs->setTabActive(self::TAB_PERMISSIONS);
                $this->ctrl->forwardCommand($this->getGUIPermissions());
                break;
            case "ilobjlearningsequencesettingsgui":
                $this->tabs->activateTab(self::TAB_SETTINGS);
                $this->setEditTabs();
                $this->ctrl->forwardCommand($this->getGUISettings());
                break;
            case "ilobjlearningsequencecontentgui":
                $this->tabs->activateTab(self::TAB_CONTENT_MAIN);
                $this->addSubTabsForContent(self::TAB_MANAGE);
                $this->ctrl->forwardCommand($this->getGUIManageContent());
                break;
            case "ilobjlearningsequenceconditionsgui":
                $this->tabs->activateTab(self::TAB_CONTENT_MAIN);
                $this->addSubTabsForContent(self::TAB_MANAGE);
                $this->ctrl->forwardCommand($this->getGUIConditions());
                break;
            case "ilobjlearningsequencelearnergui":
                $this->addContentStyleCss();
                $this->tabs->activateTab(self::TAB_CONTENT_MAIN);
                $this->addSubTabsForContent(self::TAB_VIEW_CONTENT);
                $this->ctrl->forwardCommand($this->getGUILearnerView());
                break;
            case "illearningsequencemembershipgui":
                $this->tabs->setTabActive(self::TAB_MEMBERS);
                $this->ctrl->forwardCommand($this->getGUIMembers());
                break;
            case 'illearningprogressgui':
                $this->tabs->setTabActive(self::TAB_LP);
                $this->ctrl->forwardCommand($this->getGUILearningProgress());
                break;
            case 'ilexportgui':
                $gui = new ilExportGUI($this);
                $gui->addFormat("xml");
                $this->tabs->setTabActive(self::TAB_EXPORT);
                $this->ctrl->forwardCommand($gui);
                break;
            case 'ilobjectcopygui':
                $gui = new ilObjectCopyGUI($this);
                $gui->setType('lso');
                $this->ctrl->forwardCommand($gui);
                break;
            case 'ilobjlearningsequencelppollinggui':
                $gui = $this->object->getLocalDI()["gui.learner.lp"];
                $this->ctrl->forwardCommand($gui);
                break;
            case "ilobjectmetadatagui":
                $this->tabs->activateTab("meta_data");
                $mdgui = new ilObjectMetaDataGUI($this->object);
                $this->ctrl->forwardCommand($mdgui);
                break;
            case 'ilobjlearningsequencepageviewgui':
                $out = $this->ctrl->forwardCommand(
                    $this->object->getContentPageViewGUI($this->getRequestedPageType())
                );
                if (!is_null($out)) {
                    $tpl->setContent($out);
                }
                break;
            case "ilobjlearningsequenceeditintrogui":
                $which_page = LSOPageType::INTRO;
                $which_tab = self::TAB_EDIT_INTRO;
                $gui_class = 'ilObjLearningSequenceEditIntroGUI';
                // no break
            case "ilobjlearningsequenceeditextrogui":
                if (!isset($which_page)) {
                    $which_page = LSOPageType::EXTRO;
                    $which_tab = self::TAB_EDIT_EXTRO;
                    $gui_class = 'ilObjLearningSequenceEditExtroGUI';
                }

                $this->addContentStyleCss();
                $this->addSubTabsForContent($which_tab);

                if (!$this->object->hasContentPage($which_page)) {
                    $this->object->createContentPage($which_page);
                }

                $gui = new $gui_class(
                    $which_page->value,
                    $this->object->getContentPageId()
                );
                $out = $this->ctrl->forwardCommand($gui);

                //editor's guis will write to template, but not return
                //e.g. see ilPCTabsGUI::insert
                if (!is_null($out)) {
                    $tpl->setContent($out);
                }
                break;

            case false:
                if ($cmd === '') {
                    if ($this->checkAccess("write")) {
                        $cmd = self::CMD_CONTENT;
                    } else {
                        $cmd = self::CMD_VIEW;
                    }
                }

                switch ($cmd) {
                    case self::CMD_IMPORT:
                        $this->routeImportCmdObject();
                        break;
                    case self::CMD_VIEW:
                    case self::CMD_LEARNER_VIEW:
                        $this->view();
                        // no break
                    case self::CMD_INFO:
                    case self::CMD_INFO_SCREEN:
                        $this->ctrl->redirectByClass(ilInfoScreenGUI::class, 'showSummary');
                        // no break
                    case self::CMD_SETTINGS:
                        $this->ctrl->redirectByClass(ilObjLearningSequenceSettingsGUI::class, $cmd);
                        // no break
                    case self::CMD_CONTENT:
                        $this->ctrl->redirectByClass(ilObjLearningSequenceContentGUI::class, $cmd);
                        // no break
                    case self::CMD_MEMBERS:
                    case self::CMD_MEMBERS_GALLERY:
                        $this->ctrl->redirectByClass(ilLearningSequenceMembershipGUI::class, $cmd);
                        // no break
                    case self::CMD_UNPARTICIPATE:
                        $this->unparticipate();
                        // no break
                    case self::CMD_CANCEL:
                        if ($this->getCreationMode()) {
                            $this->cancelCreation();
                        }
                        break;
                    case self::CMD_REMOVE_FROM_DESK:
                        $this->removeFromDeskObject();
                        $this->view();
                        break;
                    case self::CMD_ADD_TO_DESK:
                        $this->addToDeskObject();
                        $this->view();
                        break;
                    case self::CMD_CUT:
                        $this->cutObject();
                        break;
                    case self::CMD_COPY:
                        $this->copyObject();
                        break;
                    case self::CMD_CUT_SHOWTREE:
                        $this->showPasteTreeObject();
                        break;
                    case self::CMD_CUT_CLIPBOARD:
                        $this->keepObjectsInClipboardObject();
                        break;
                    case self::CMD_LINK:
                        $this->linkObject();
                        break;
                    case self::CMD_DELETE:
                        $this->deleteObject();
                        break;
                    case self::CMD_DELETE_CONFIRMED:
                        $this->confirmedDeleteObject();
                        break;
                    case self::CMD_PERFORM_PASTE:
                        $this->performPasteIntoMultipleObjectsObject();
                        break;
                    case self::CMD_SHOW_TRASH:
                        $this->trashObject();
                        break;
                    case self::CMD_UNDELETE:
                        $this->undeleteObject();
                        break;

                    case self::CMD_CANCEL_CUT:
                    case self::CMD_CANCEL_DELETE:
                    case self::CMD_CANCEL_LINK:
                        $this->view();
                        break;

                    case self::CMD_SAVE:
                    case self::CMD_CREATE:
                        $this->$cmd();
                        break;

                    case self::CMD_REDRAW_HEADER:
                        $this->redrawHeaderActionObject();
                        break;

                        // This is a temporary implementation (Mantis Ticket 36631)
                    case self::CMD_ENABLE_ADMINISTRATION_PANEL:
                        $tpl->setOnScreenMessage("failure", $this->lng->txt('lso_multidownload_not_available'), false);
                        $this->manageContent();
                        break;

                    default:
                        throw new ilException("ilObjLearningSequenceGUI: Invalid command '$cmd'");
                }
                break;
            default:
                throw new ilException("ilObjLearningSequenceGUI: Can't forward to next class $next_class");
        }

        if (!$in_player) {
            $this->addHeaderAction();
        }

        // This is the base class for the call, so we ought to print.
        // TODO: This is super fishy and most probably hints on the fact, that
        // something regarding that base class usage needs to change.
        if (strtolower($this->request_wrapper->retrieve("baseClass", $this->refinery->kindlyTo()->string())) === strtolower(self::class)) {
            $tpl->printToStdOut();
        }
    }

    public function addContentStyleCss(): void
    {
        $this->content_style->gui()->addCss(
            $this->tpl,
            $this->object->getRefId()
        );
    }

    public function addToNavigationHistory(): void
    {
        if (
            !$this->getCreationMode() &&
            $this->access->checkAccess('read', '', $this->ref_id)
        ) {
            $link = ilLink::_getLink($this->ref_id, $this->type);
            $this->navigation_history->addItem($this->ref_id, $link, $this->type);
        }
    }

    protected function getGUIInfo(): ilInfoScreenGUI
    {
        $info = new ilInfoScreenGUI($this);
        $info->addMetaDataSections($this->object->getId(), 0, 'lso');
        $this->addAdvancedMetaDataToInfo($info);

        return $info;
    }

    protected function addAdvancedMetaDataToInfo(ilInfoScreenGUI $info): void
    {
        $record_gui = new ilAdvancedMDRecordGUI(
            ilAdvancedMDRecordGUI::MODE_INFO,
            'lso',
            $this->object->getId(),
            '',
            0,
            $this->call_by_reference
        );
        $record_gui->setInfoObject($info);
        $record_gui->parse();
    }

    protected function getGUIPermissions(): ilPermissionGUI
    {
        return new ilPermissionGUI($this);
    }

    protected function getGUISettings(): ilObjLearningSequenceSettingsGUI
    {
        return  new ilObjLearningSequenceSettingsGUI(
            $this->getObject(),
            $this->ctrl,
            $this->lng,
            $this->tpl,
            $this->refinery,
            $this->ui_factory,
            $this->ui_renderer,
            $this->request,
            $this->user,
            $this->data_factory
        );
    }

    protected function view(): void
    {
        $this->recordLearningSequenceRead();
        $this->tabs->clearSubTabs();

        $cmd = self::CMD_INFO;
        if ($this->checkAccess("write")) {
            $cmd = self::CMD_CONTENT;
            $this->ctrl->redirectByClass(ilObjLearningSequenceContentGUI::class, $cmd);
        } elseif ($this->checkAccess("read")) {
            $cmd = self::CMD_LEARNER_VIEW;
            $this->ctrl->redirectByClass(ilObjLearningSequenceLearnerGUI::class, $cmd);
        }
    }

    protected function getGUIManageContent(): ilObjLearningSequenceContentGUI
    {
        return new ilObjLearningSequenceContentGUI(
            $this,
            $this->ctrl,
            $this->tpl,
            $this->lng,
            $this->access,
            new ilConfirmationGUI(),
            new LSItemOnlineStatus(),
            $this->request_wrapper,
            $this->post_wrapper,
            $this->refinery,
            $this->ui_factory,
            $this->ui_renderer,
            $this->request,
            $this->refinery,
        );
    }

    protected function getGUIConditions(): ilObjLearningSequenceConditionsGUI
    {
        return new ilObjLearningSequenceConditionsGUI(
            $this,
            $this->ctrl,
            $this->tpl,
            $this->lng,
            $this->access,
            $this->request_wrapper,
            $this->post_wrapper,
            $this->ui_factory,
            $this->ui_renderer,
            $this->request,
            $this->refinery,
            $this->object->getDI()["conditions.factory"],
            $this->object->getDI()["conditions.handler"],
        );
    }

    protected function getGUILearnerView(): ilObjLearningSequenceLearnerGUI
    {
        return $this->object->getLocalDI()["gui.learner"];
    }

    protected function getGUIMembers(): ilLearningSequenceMembershipGUI
    {
        return new ilLearningSequenceMembershipGUI(
            $this,
            $this->getObject(),
            $this->getTrackingObject(),
            ilPrivacySettings::getInstance(),
            $this->rbac_review,
            $this->settings,
            $this->toolbar,
            $this->request_wrapper,
            $this->post_wrapper,
            $this->refinery,
            $this->ui_factory
        );
    }

    protected function getGUILearningProgress(): ilLearningProgressGUI
    {
        $for_user = $this->user->getId();
        if ($this->request_wrapper->has("user_id")) {
            $for_user = $this->request_wrapper->retrieve("user_id", $this->refinery->kindlyTo()->int());
        }
        return new ilLearningProgressGUI(
            ilLearningProgressBaseGUI::LP_CONTEXT_REPOSITORY,
            $this->getObject()->getRefId(),
            $for_user
        );
    }

    protected function initDidacticTemplate(ilPropertyFormGUI $form): ilPropertyFormGUI
    {
        return $form;
    }

    protected function initCreateForm(string $new_type): StandardForm|ilPropertyFormGUI|array
    {
        $form = parent::initCreateForm($new_type);

        if ($form instanceof StandardForm) {
            global $DIC;
            $if = $DIC->ui()->factory()->input();
            $lso_mode = $if->field()->radio($this->lng->txt('lso_mode'), $this->lng->txt('lso_mode_info'))
                ->withOption(
                    (string) ilLearningSequenceSettings::MODE_LINEAR,
                    $this->lng->txt('lso_mode_linear'),
                    $this->lng->txt('lso_mode_linear_info')
                )
                ->withOption(
                    (string) ilLearningSequenceSettings::MODE_ADAPTIVE,
                    $this->lng->txt('lso_mode_adaptive'),
                    $this->lng->txt('lso_mode_adaptive_info')
                )
                ->withByline($this->lng->txt('lso_mode_byline'))
                ->withValue((string) ilLearningSequenceSettings::MODE_LINEAR);

            $inputs = $form->getInputs();
            $inputs[ilObjLearningSequenceSettingsGUI::PROP_LSO_MODE] = $lso_mode;

            return $DIC->ui()->factory()->input()->container()->form()->standard(
                $form->getPostURL(),
                $inputs
            );
        }

        return $form;
    }

    protected function create(): void
    {
        parent::createObject();
    }

    protected function save(): void
    {
        parent::saveObject();
    }

    protected function afterSave(ilObject $new_object): void
    {
        global $DIC;
        $form = $this->initCreateForm('lso')->withRequest($DIC->http()->request());
        $data = $form->getData();

        if (isset($data[ilObjLearningSequenceSettingsGUI::PROP_LSO_MODE])) {
            $lso = ilObjLearningSequence::getInstanceByRefId($new_object->getRefId());
            $settings = $lso->getLSSettings();
            $settings = $settings->withLSOMod((int) $data[ilObjLearningSequenceSettingsGUI::PROP_LSO_MODE]);
            $lso->updateSettings($settings);
        }

        $participant = new ilLearningSequenceParticipants(
            $new_object->getId(),
            $this->log,
            $this->app_event_handler,
            $this->settings
        );

        $participant->add($this->user->getId(), ilParticipants::IL_LSO_ADMIN);
        $participant->updateNotification(
            $this->user->getId(),
            (bool) $this->settings->get('mail_lso_admin_notification', "1")
        );

        $settings = new ilContainerSortingSettings($new_object->getId());
        $settings->setSortMode(ilContainer::SORT_MANUAL);
        $settings->setSortDirection(ilContainer::SORT_DIRECTION_ASC);
        $settings->setSortNewItemsOrder(ilContainer::SORT_NEW_ITEMS_ORDER_CREATION);
        $settings->setSortNewItemsPosition(ilContainer::SORT_NEW_ITEMS_POSITION_BOTTOM);
        $settings->save();

        $this->tpl->setOnScreenMessage('success', $this->lng->txt('object_added'), true);
        $this->ctrl->setParameter($this, "ref_id", $new_object->getRefId());
        ilUtil::redirect(
            $this->getReturnLocation(
                "save",
                $this->ctrl->getLinkTarget($this, self::CMD_SETTINGS, "", false, false)
            )
        );
    }

    public function unparticipate(): void
    {
        if ($this->checkAccess('read')) {
            $usr_id = $this->user->getId();
            if ($this->getObject()->getLSRoles()->isMember($usr_id)) {
                $this->getObject()->getLSRoles()->leave($usr_id);
            }
        }
        $this->ctrl->redirectByClass('ilObjLearningSequenceLearnerGUI', self::CMD_LEARNER_VIEW);
    }

    protected function getSubServices(): array
    {
        $subs = [
            ilObjectServiceSettingsGUI::CUSTOM_METADATA,
            ilObjectServiceSettingsGUI::CALENDAR_CONFIGURATION,
            ilObjectServiceSettingsGUI::TAG_CLOUD,
            ilObjectServiceSettingsGUI::BADGES,
            ilObjectServiceSettingsGUI::SKILLS
        ];

        return $subs;
    }

    /**
     * Initializes the header action for the object list GUI with optional subtype and sub-ID.
     * Disables multi-download functionality for the object list GUI if initialized.
     *
     * @param string|null $sub_type Optional subtype identifier.
     * @param int|null    $sub_id   Optional sub-ID.
     * @return ilObjectListGUI|null Returns the initialized object list GUI instance or null.
     */
    protected function initHeaderAction(?string $sub_type = null, ?int $sub_id = null): ?ilObjectListGUI
    {
        $lg = parent::initHeaderAction($sub_type, $sub_id);
        if (is_object($lg)) {
            $lg->enableMultiDownload(false);
        }
        return $lg;
    }


    protected function setEditTabs(string $active_tab = "settings_misc"): void
    {
        $this->tabs->addSubTab(
            "settings_misc",
            $this->lng->txt("general"),
            $this->ctrl->getLinkTargetByClass("ilobjlearningsequencesettingsgui", "settings")
        );

        $this->tabs->activateTab(self::TAB_SETTINGS);
        $this->tabs->activateSubTab($active_tab);
    }

    protected function getTabs(): void
    {
        if ($this->checkAccess("read")) {
            $cmd = $this->checkAccess("write") ? self::CMD_CONTENT : self::CMD_VIEW;
            $this->tabs->addTab(
                self::TAB_CONTENT_MAIN,
                $this->lng->txt(self::TAB_CONTENT_MAIN),
                $this->ctrl->getLinkTarget($this, $cmd, "", false, false)
            );
        }

        if ($this->checkAccess("read") || $this->checkAccess("visible")) {
            $this->tabs->addTab(
                self::TAB_INFO,
                $this->lng->txt(self::TAB_INFO),
                $this->getLinkTarget(self::CMD_INFO)
            );
        }

        if ($this->checkAccess("write")) {
            $this->tabs->addTab(
                self::TAB_SETTINGS,
                $this->lng->txt(self::TAB_SETTINGS),
                $this->getLinkTarget(self::CMD_SETTINGS)
            );

            // metadata
            $mdgui = new ilObjectMetaDataGUI($this->object);
            $mdtab = $mdgui->getTab();
            if ($mdtab) {
                $this->tabs->addTab(
                    "meta_data",
                    $this->lng->txt("meta_data"),
                    $mdtab
                );
            }
        }

        if ($this->checkAccess("read")) {
            $cmd = null;
            if ($this->checkAccess("manage_members")) {
                $cmd = self::CMD_MEMBERS;
            } elseif (
                $this->getObject()->getLSSettings()->getMembersGallery()
                && $this->getObject()->getLSRoles()->isMember($this->user->getId())
            ) {
                $cmd = self::CMD_MEMBERS_GALLERY;
            }

            if ($cmd) {
                $this->tabs->addTab(
                    self::TAB_MEMBERS,
                    $this->lng->txt(self::TAB_MEMBERS),
                    $this->ctrl->getLinkTarget($this, $cmd, "", false, false)
                );
            }
        }

        if (ilObjUserTracking::_enabledLearningProgress() && $this->checkLPAccess()) {
            $this->tabs->addTab(
                self::TAB_LP,
                $this->lng->txt(self::TAB_LP),
                $this->ctrl->getLinkTargetByClass(ilLearningProgressGUI::class, '')
            );
        }

        if ($this->checkAccess("write")) {
            $this->tabs->addTab(
                self::TAB_EXPORT,
                $this->lng->txt(self::TAB_EXPORT),
                $this->ctrl->getLinkTargetByClass("ilexportgui", "")
            );
        }

        if ($this->checkAccess("edit_permission")) {
            $this->tabs->addTab(
                self::TAB_PERMISSIONS,
                $this->lng->txt(self::TAB_PERMISSIONS),
                $this->getLinkTarget(self::CMD_PERMISSIONS)
            );
        }
    }

    protected function addSubTabsForContent(string $active): void
    {
        $this->tabs->addSubTab(
            self::TAB_VIEW_CONTENT,
            $this->lng->txt(self::TAB_VIEW_CONTENT),
            $this->getLinkTarget(self::CMD_LEARNER_VIEW)
        );

        if ($this->checkAccess("write")) {
            $this->tabs->addSubTab(
                self::TAB_MANAGE,
                $this->lng->txt(self::TAB_MANAGE),
                $this->getLinkTarget(self::CMD_CONTENT)
            );

            $this->tabs->addSubTab(
                self::TAB_EDIT_INTRO,
                $this->lng->txt("lso_settings_intro"),
                $this->ctrl->getLinkTargetByClass(
                    strtolower('ilObjLearningSequenceEditIntroGUI'),
                    'preview'
                )
            );
            $this->tabs->addSubTab(
                self::TAB_EDIT_EXTRO,
                $this->lng->txt("lso_settings_extro"),
                $this->ctrl->getLinkTargetByClass(
                    strtolower('ilObjLearningSequenceEditExtroGUI'),
                    'preview'
                )
            );
        }
        $this->tabs->activateSubTab($active);
    }

    protected function checkAccess(string $which): bool
    {
        return $this->access->checkAccess($which, "", $this->ref_id);
    }

    /**
     * Links to items of the sequence may be routed through this class, while ref_id
     * already points to the item. Redirect before any output is prepared, since
     * $this->object is not a learning sequence then.
     * Handles the @ilCtrl_Calls targets ilObjIndividualAssessmentGUI and ilObjTestGUI,
     * which therefore have no case in executeCommand().
     */
    protected function redirectForeignItemToRepository(?string $next_class, ?string $cmd): void
    {
        $struct = match ($next_class) {
            'ilobjindividualassessmentgui' => $cmd === 'edit'
                ? ['ilrepositorygui', 'ilobjindividualassessmentgui', 'ilindividualassessmentsettingsgui']
                : ['ilrepositorygui', 'ilobjindividualassessmentgui'],
            'ilobjtestgui' => ['ilrepositorygui', 'ilobjtestgui'],
            default => null,
        };
        if ($struct !== null) {
            $this->ctrl->redirectByClass($struct, $cmd);
        }
    }

    protected function guardForwardAccess(string|false $next_class): void
    {
        if ($next_class === false) {
            return;
        }

        switch ($next_class) {
            case 'ilpermissiongui':
                $this->assertAccessOrRedirect('edit_permission');
                break;

            case 'ilobjlearningsequencesettingsgui':
            case 'ilobjlearningsequencecontentgui':
            case 'ilobjlearningsequenceconditionsgui':
            case 'ilexportgui':
            case 'ilobjectmetadatagui':
            case 'iltaxonomysettingsgui':
            case 'ilobjtaxonomygui':
            case 'ilobjlearningsequenceeditintrogui':
            case 'ilobjlearningsequenceeditextrogui':
                $this->assertAccessOrRedirect('write');
                break;

            case 'ilobjlearningsequencepageviewgui':
                $this->assertAccessOrRedirect('read');
                break;
        }
    }

    protected function assertAccessOrRedirect(string $permission): void
    {
        if ($this->checkAccess($permission)) {
            return;
        }

        $this->tpl->setOnScreenMessage('failure', $this->getNoPermissionMessage($permission), true);
        $this->ctrl->redirect($this, self::CMD_VIEW);
    }

    protected function getRequestedPageType(): LSOPageType
    {
        $value = $this->request_wrapper->retrieve(
            ilObjLearningSequencePageViewGUI::PARAM_PAGE_TYPE,
            $this->refinery->byTrying([$this->refinery->kindlyTo()->string(), $this->refinery->always('')])
        );
        $page_type = LSOPageType::tryFrom($value);
        if ($page_type === null) {
            $this->tpl->setOnScreenMessage('failure', $this->lng->txt('permission_denied'), true);
            $this->ctrl->redirect($this, self::CMD_VIEW);
        }
        return $page_type;
    }

    protected function getNoPermissionMessage(string $permission): string
    {
        return match ($permission) {
            'edit_permission' => $this->lng->txt('no_permission'),
            'read' => $this->lng->txt('msg_no_perm_read'),
            default => $this->lng->txt('msg_no_perm_write'),
        };
    }

    protected function checkLPAccess(): bool
    {
        if (ilObject::_lookupType($this->ref_id, true) !== "lso") {
            return false;
        }

        $ref_id = $this->getObject()->getRefId();
        $is_participant = ilLearningSequenceParticipants::_isParticipant($ref_id, $this->user->getId());

        return ilLearningProgressAccess::checkAccess($ref_id, $is_participant);
    }

    /**
     * Build the link target relative to the current ilCtrl context. An absolute
     * class path starting with ilObjLearningSequenceGUI would make it the
     * baseClass and thus drop the repository context (e.g. the member view
     * mode info is only provided in the repository context).
     */
    protected function getLinkTarget(string $cmd): string
    {
        return $this->ctrl->getLinkTargetByClass($this->getClassForTabs($cmd), $cmd);
    }

    protected function getClassForTabs(string $cmd): string
    {
        switch ($cmd) {
            case self::CMD_CONTENT:
                return 'ilObjLearningSequenceContentGUI';
            case self::CMD_LEARNER_VIEW:
                return 'ilObjLearningSequenceLearnerGUI';
            case self::CMD_SETTINGS:
                return 'ilObjLearningSequenceSettingsGUI';
            case self::CMD_INFO:
                return 'ilInfoScreenGUI';
            case self::CMD_PERMISSIONS:
                return 'ilPermissionGUI';
        }

        throw new InvalidArgumentException('cannot resolve class for command: ' . $cmd);
    }

    public function createMailSignature(): string
    {
        $link = chr(13) . chr(10) . chr(13) . chr(10);
        $link .= $this->lng->txt('lso_mail_permanent_link');
        $link .= chr(13) . chr(10) . chr(13) . chr(10);
        $link .= ilLink::_getLink($this->object->getRefId());

        return rawurlencode(base64_encode($link));
    }

    protected function getTrackingObject(): ilObjUserTracking
    {
        return new ilObjUserTracking();
    }

    /**
     * @return array [role_id => title]
     */
    public function getLocalRoles(): array
    {
        $local_roles = $this->object->getLocalLearningSequenceRoles();
        $lso_member = $this->object->getDefaultMemberRole();
        $lso_roles = array();

        if (in_array($lso_member, $local_roles)) {
            $lso_roles[$lso_member] = ilObjRole::_getTranslation(array_search($lso_member, $local_roles));
            unset($local_roles[$lso_roles[$lso_member]]);
        }

        foreach ($local_roles as $title => $role_id) {
            $lso_roles[$role_id] = ilObjRole::_getTranslation($title);
        }

        return $lso_roles;
    }

    /**
     * append additional types to ilRepositoryExplorerGUI's positive list
     * @return int[]|string[]
     */
    protected function getAdditionalOKTypes(): array
    {
        return array_filter(
            array_keys($this->obj_definition->getSubObjects('lso', false)),
            fn($type): bool => $type !== 'rolf'
        );
    }

    /**
     * @return array<int|string, mixed>
     */
    public function addCustomData(array $a_data): array
    {
        $udfs = $this->profile->getAllUserDefinedFields();
        return array_reduce(
            iterator_to_array(
                $this->profile->getDataForMultiple(
                    array_keys($a_data)
                )
            ),
            function (array $c, ProfileData $v) use ($a_data, $udfs): array {
                $c[$v->getId()] = $a_data[$v->getId()];
                foreach ($udfs as $field) {
                    $field_id = $field->getIdentifier();
                    $c[$v->getId()]['udf_' . $field_id] = implode(
                        ', ',
                        $v->getAdditionalFieldByIdentifier($field_id) ?? []
                    );
                }
                return $c;
            },
            []
        );
    }

    public function showPossibleSubObjects(): void
    {
        $this->ctrl->setParameterByClass(ilRepositoryGUI::class, 'ref_id', $this->ref_id);
        $gui = new ILIAS\ILIASObject\Creation\AddNewItemGUI(
            $this->buildAddNewItemElements(
                $this->getCreatableObjectTypes(),
                ilRepositoryGUI::class,
                $this->ref_id
            )
        );
        $gui->renderToolbarAction();
        $this->ctrl->clearParametersByClass(ilRepositoryGUI::class);
    }

    public function afterSaveCallback(): void
    {
    }

    protected function enableDragDropFileUpload(): void
    {
    }

}
