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

use ILIAS\Authentication\Password\LocalUserPasswordManager;
use ILIAS\News\Data\NewsCriteria;

/**
 * BlockGUI class for block NewsForContext
 *
 * @author Alexander Killing <killing@leifos.de>
 * @ilCtrl_IsCalledBy ilPDNewsBlockGUI: ilColumnGUI, ilDashboardGUI
 */
class ilPDNewsBlockGUI extends ilNewsForContextBlockGUI
{
    public static string $block_type = "pdnews";

    /** @var class-string[] */
    private const SETTINGS_GUI_PATH = [ilDashboardGUI::class, self::class];

    /** @var string[] */
    private const SETTINGS_PAGE_COMMANDS = [
        'editSettings',
        'saveSettings',
        'changeFeedSettings',
        'cancelSettings',
        'showFeedUrl',
    ];

    public function __construct()
    {
        $this->prevent_initial_loading = true; // prevents loading in the parent constructor!
        parent::__construct();

        $this->dynamic = false;
        $this->setLimit(5);
        $this->setTitle($this->lng->txt("news_internal_news"));
        $this->setRowTemplate("tpl.block_row_news_for_context.html", "components/ILIAS/News");

        $this->loadNewsData();
        $this->handleView();
        $this->setPresentation(self::PRES_SEC_LIST);
    }

    private function loadNewsData(): void
    {
        $news_period = ilNewsItem::_lookupUserPDPeriod($this->user->getId());
        $collection = $this->domain->collection()->getNewsForUser(
            $this->user,
            new NewsCriteria(period: $news_period, only_public: false),
            true
        );
        $this->initData($collection->groupFiles()->groupForums(false));
    }

    public function getBlockType(): string
    {
        return self::$block_type;
    }

    public static function getScreenMode(): string
    {
        global $DIC;

        return $DIC->ctrl()->getCmd() === 'showNews' ? IL_SCREEN_CENTER : IL_SCREEN_SIDE;
    }

    public function executeCommand()
    {
        if (strcasecmp($this->ctrl->getNextClass(), ilNewsItemGUI::class) === 0) {
            $news_item_gui = new ilNewsItemGUI();
            $news_item_gui->setEnableEdit($this->getEnableEdit());
            return $this->ctrl->forwardCommand($news_item_gui);
        }

        $cmd = $this->ctrl->getCmd('getHTML');

        if (in_array($cmd, self::SETTINGS_PAGE_COMMANDS, true)) {
            if (!$this->isDirectDashboardRequest()) {
                $this->ctrl->redirectByClass(self::SETTINGS_GUI_PATH, $cmd);
            }

            $this->executeSettingsPageCommand($cmd);
            return '';
        }

        return $this->$cmd();
    }

    private function isDirectDashboardRequest(): bool
    {
        foreach ($this->ctrl->getCallHistory() as $call) {
            if (!is_array($call)) {
                continue;
            }
            $cmd_class = (string) ($call[ilCtrlInterface::PARAM_CMD_CLASS] ?? '');
            if (strtolower($cmd_class) === strtolower(ilColumnGUI::class)) {
                return false;
            }
        }

        return true;
    }

    private function executeSettingsPageCommand(string $cmd): void
    {
        if (!$this->isSettingsCommandAllowed($cmd)) {
            $this->main_tpl->setOnScreenMessage(
                ilGlobalTemplateInterface::MESSAGE_TYPE_FAILURE,
                $this->lng->txt('permission_denied'),
                true
            );
            $this->ctrl->redirectByClass(ilDashboardGUI::class, 'show');
        }

        $this->displaySettingsHeader();

        $content = match ($cmd) {
            'editSettings' => $this->editSettings(),
            'saveSettings' => $this->saveSettings(),
            'changeFeedSettings' => $this->changeFeedSettings(),
            'cancelSettings' => $this->runCancelSettings(),
            'showFeedUrl' => $this->showFeedUrl(),
            default => '',
        };

        if ($content !== '') {
            $this->main_tpl->setContent($content);
        }

        $this->main_tpl->printToStdout();
    }

    private function isSettingsCommandAllowed(string $cmd): bool
    {
        $news_set = new ilSetting('news');

        if ($cmd === 'showFeedUrl') {
            return (bool) $news_set->get('enable_rss_for_internal');
        }

        return (bool) ($news_set->get('allow_shorter_periods')
            || $news_set->get('allow_longer_periods')
            || $news_set->get('enable_private_feed'));
    }

    private function displaySettingsHeader(): void
    {
        $this->main_tpl->setTitle($this->lng->txt('news_internal_news'));
        $this->main_tpl->setTitleIcon(ilUtil::getImagePath('standard/icon_nwss.svg'));
    }

    public function getHTML(): string
    {
        $ilCtrl = $this->ctrl;
        $lng = $this->lng;
        $ilUser = $this->user;

        // @todo: find another solution for this
        //$this->setFooterInfo($lng->txt("news_block_information"), true);

        $news_set = new ilSetting("news");
        $enable_internal_rss = $news_set->get("enable_rss_for_internal");
        $allow_shorter_periods = $news_set->get("allow_shorter_periods");
        $allow_longer_periods = $news_set->get("allow_longer_periods");
        $enable_private_feed = $news_set->get("enable_private_feed");
        // show feed url
        if ($enable_internal_rss) {
            // @todo: rss icon html ilRSSButtonGUI::get(ilRSSButtonGUI::ICON_RSS)
            $this->addBlockCommand(
                $ilCtrl->getLinkTargetByClass(self::SETTINGS_GUI_PATH, 'showFeedUrl'),
                $lng->txt("news_get_feed_url")
            );
        }

        if ($allow_shorter_periods || $allow_longer_periods || $enable_private_feed) {
            $this->addBlockCommand(
                $ilCtrl->getLinkTargetByClass(self::SETTINGS_GUI_PATH, 'editSettings'),
                $lng->txt("settings")
            );
        }

        $en = "";
        if ($ilUser->getPref("il_feed_js") === "n") {
            $en = $this->getJSEnabler();
        }

        return ilBlockGUI::getHTML() . $en;
    }

    public function showFeedUrl(): string
    {
        $news_set = new ilSetting("news");

        if ($news_set->get("enable_private_feed")) {
            $tpl = new ilTemplate("tpl.show_priv_feed_url.html", true, true, "components/ILIAS/News");

            $tpl->setVariable("TXT_PRIV_TITLE", $this->lng->txt("news_get_priv_feed_title"));

            if (ilObjUser::_getFeedPass($this->user->getId())) {
                $tpl->setVariable("TXT_PRIV_INFO", $this->lng->txt("news_get_priv_feed_info"));
                $tpl->setVariable("TXT_PRIV_FEED_URL", $this->lng->txt("news_feed_url"));
                $tpl->setVariable(
                    "VAL_PRIV_FEED_URL",
                    str_replace("://", "://" . $this->user->getLogin() . ":-password-@", ILIAS_HTTP_PATH) . "/privfeed.php?client_id=" . rawurlencode(CLIENT_ID) . "&user_id=" . $this->user->getId() .
                        "&hash=" . ilObjUser::_lookupFeedHash($this->user->getId(), true)
                );
                $tpl->setVariable(
                    "VAL_PRIV_FEED_URL_TXT",
                    str_replace("://", "://" . $this->user->getLogin() . ":-password-@", ILIAS_HTTP_PATH) . "/privfeed.php?client_id=" . rawurlencode(CLIENT_ID) . "&<br />user_id=" . $this->user->getId() .
                        "&hash=" . ilObjUser::_lookupFeedHash($this->user->getId(), true)
                );
            } else {
                $tpl->setVariable("TXT_PRIV_INFO", $this->lng->txt("news_inactive_private_feed_info"));
                $tpl->setVariable(
                    "EDIT_SETTINGS_URL",
                    $this->ctrl->getLinkTargetByClass(self::SETTINGS_GUI_PATH, 'editSettings')
                );
                $tpl->setVariable("EDIT_SETTINGS_TXT", $this->lng->txt("news_edit_news_settings"));
            }
        } else {
            $tpl = new ilTemplate("tpl.show_feed_url.html", true, true, "components/ILIAS/News");
        }
        $tpl->setVariable("TXT_TITLE", $this->lng->txt("news_get_feed_title"));
        $tpl->setVariable("TXT_INFO", $this->lng->txt("news_get_feed_info"));
        $tpl->setVariable("TXT_FEED_URL", $this->lng->txt("news_feed_url"));
        $tpl->setVariable(
            "VAL_FEED_URL",
            ILIAS_HTTP_PATH . "/feed.php?client_id=" . rawurlencode(CLIENT_ID) . "&user_id=" . $this->user->getId() .
                "&hash=" . ilObjUser::_lookupFeedHash($this->user->getId(), true)
        );
        $tpl->setVariable(
            "VAL_FEED_URL_TXT",
            ILIAS_HTTP_PATH . "/feed.php?client_id=" . rawurlencode(CLIENT_ID) . "&<br />user_id=" . $this->user->getId() .
                "&hash=" . ilObjUser::_lookupFeedHash($this->user->getId(), true)
        );

        $panel = $this->ui->factory()->panel()->standard(
            $this->lng->txt("news_internal_news"),
            $this->ui->factory()->legacy($tpl->get())
        );

        return $this->ui->renderer()->render($panel);
    }

    public function editSettings(?ilPropertyFormGUI $a_private_form = null): string
    {
        $returnForm = "";

        $news_set = new ilSetting("news");
        $allow_shorter_periods = $news_set->get("allow_shorter_periods");
        $allow_longer_periods = $news_set->get("allow_longer_periods");
        $enable_private_feed = $news_set->get("enable_private_feed");

        if (!$a_private_form && ($allow_shorter_periods || $allow_longer_periods)) {
            $form = new ilPropertyFormGUI();
            $form->setFormAction($this->ctrl->getFormActionByClass(self::SETTINGS_GUI_PATH));
            $form->setTitle($this->lng->txt("news_settings"));

            $default_per = ilNewsItem::_lookupDefaultPDPeriod();
            $per = ilNewsItem::_lookupUserPDPeriod($this->user->getId());

            $form->setTableWidth("100%");

            $per_opts = [
                2 => "2 " . $this->lng->txt("days"),
                3 => "3 " . $this->lng->txt("days"),
                5 => "5 " . $this->lng->txt("days"),
                7 => "1 " . $this->lng->txt("week"),
                14 => "2 " . $this->lng->txt("weeks"),
                30 => "1 " . $this->lng->txt("month"),
                60 => "2 " . $this->lng->txt("months"),
                120 => "4 " . $this->lng->txt("months"),
                180 => "6 " . $this->lng->txt("months"),
                366 => "1 " . $this->lng->txt("year")
            ];

            $unset = [];
            foreach ($per_opts as $k => $opt) {
                if (!$allow_shorter_periods && ($k < $default_per)) {
                    $unset[$k] = $k;
                }
                if (!$allow_longer_periods && ($k > $default_per)) {
                    $unset[$k] = $k;
                }
            }
            foreach ($unset as $k) {
                unset($per_opts[$k]);
            }

            $per_sel = new ilSelectInputGUI(
                $this->lng->txt("news_pd_period"),
                "news_pd_period"
            );
            $per_sel->setOptions($per_opts);
            $per_sel->setValue((string) $per);
            $form->addItem($per_sel);

            $form->addCommandButton("saveSettings", $this->lng->txt("save"));
            $form->addCommandButton("cancelSettings", $this->lng->txt("cancel"));

            $returnForm = $form->getHTML();
        }

        if ($enable_private_feed) {
            if (!$a_private_form) {
                $a_private_form = $this->initPrivateSettingsForm();
            }
            $returnForm .= ($returnForm === "")
                ? $a_private_form->getHTML()
                : "<br>" . $a_private_form->getHTML();
        }

        return $returnForm;
    }

    protected function initPrivateSettingsForm(): ilPropertyFormGUI
    {
        $feed_form = new ilPropertyFormGUI();
        $feed_form->setFormAction($this->ctrl->getFormActionByClass(self::SETTINGS_GUI_PATH));
        $feed_form->setTitle($this->lng->txt("priv_feed_settings"));

        $feed_form->setTableWidth("100%");

        $enable_private_feed = new ilCheckboxInputGUI($this->lng->txt("news_enable_private_feed"), "enable_private_feed");
        $enable_private_feed->setChecked((bool) ilObjUser::_getFeedPass($this->user->getId()));
        $feed_form->addItem($enable_private_feed);

        $passwd = new ilPasswordInputGUI($this->lng->txt("password"), "desired_password");
        $passwd->setRequired(true);
        $passwd->setInfo(ilSecuritySettingsChecker::getPasswordRequirementsInfo());
        $enable_private_feed->addSubItem($passwd);

        $feed_form->addCommandButton("changeFeedSettings", $this->lng->txt("save"));
        $feed_form->addCommandButton("cancelSettings", $this->lng->txt("cancel"));

        return $feed_form;
    }

    public function saveSettings(): string
    {
        ilBlockSetting::_write(
            $this->getBlockType(),
            "news_pd_period",
            $this->std_request->getDashboardPeriod(),
            $this->user->getId(),
            0
        );

        $this->domain->collection()->invalidateCache($this->user->getId());

        $this->ctrl->redirectByClass(ilDashboardGUI::class, 'show');
        return "";
    }

    public function changeFeedSettings(): string
    {
        $form = $this->initPrivateSettingsForm();
        if ($form->checkInput()) {
            if (!$form->getInput("enable_private_feed")) {
                ilObjUser::_setFeedPass($this->user->getId(), "");
                $this->main_tpl->setOnScreenMessage('success', $this->lng->txt("priv_feed_disabled"), true);
                $this->ctrl->redirectByClass(self::SETTINGS_GUI_PATH, 'showFeedUrl');
            } else {
                $passwd = $form->getInput("desired_password");
                if (LocalUserPasswordManager::getInstance()->verifyPassword($this->user, $passwd)) {
                    $form->getItemByPostVar("desired_password")->setAlert($this->lng->txt("passwd_equals_ilpasswd"));
                    $this->main_tpl->setOnScreenMessage('failure', $this->lng->txt("form_input_not_valid"));
                } else {
                    ilObjUser::_setFeedPass($this->user->getId(), $passwd);
                    $this->main_tpl->setOnScreenMessage('success', $this->lng->txt("saved_successfully"), true);
                    $this->ctrl->redirectByClass(self::SETTINGS_GUI_PATH, 'showFeedUrl');
                }
            }
        }

        $form->setValuesByPost();
        return $this->editSettings($form);
    }

    public function cancelSettings(): void
    {
        $this->ctrl->redirectByClass(ilDashboardGUI::class, 'show');
    }

    private function runCancelSettings(): string
    {
        $this->cancelSettings();
        return '';
    }
}
