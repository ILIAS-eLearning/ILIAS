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

use ILIAS\DI\ServiceContainer as Container;

class ilStudyProgrammeDIC
{
    public static ?Container $dic = null;

    public static function dic(): Container
    {
        if (!self::$dic) {
            self::$dic = self::buildDIC();
        }
        return self::$dic;
    }

    public static function specificDicFor(ilObjStudyProgramme $prg): Container
    {
        global $DIC;
        $dic = new Container();

        $dic['permissionhelper'] = static function ($dic) use ($prg, $DIC) {
            return new ilPRGPermissionsHelper(
                $DIC['ilAccess'],
                ilOrgUnitGlobalSettings::getInstance(),
                $DIC['ilObjDataCache'],
                new ilOrgUnitPositionAccess($DIC['ilAccess']),
                (int) $prg->getRefid()
            );
        };

        $dic['ilStudyProgrammeUserTable'] = function ($dic) use ($DIC) {
            return new ilStudyProgrammeUserTable(
                $DIC['ilDB'],
                ilExportFieldsInfo::_getInstanceByType('prg'),
                $dic['repo.assignment'],
                $DIC['lng'],
                $dic['permissionhelper'],
                new ilCertificateDownloadValidator()
            );
        };

        $dic['model.Settings.ilStudyProgrammeSettingsRepository'] = function ($dic) use ($DIC) {
            return new ilStudyProgrammeSettingsDBRepository(
                $DIC['ilDB']
            );
        };
        $dic['repo.assignment'] = function ($dic) use ($DIC) {
            return new ilPRGAssignmentDBRepository(
                $DIC['ilDB'],
                $DIC['tree'],
                $DIC['user']->getProfile(),
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['ilStudyProgrammeDelayedEvents'],
                ilExportFieldsInfo::_getInstanceByType('prg')
            );
        };
        $dic['filter.assignment'] = function ($dic) use ($DIC): ilPRGAssignmentFilter {
            return new ilPRGAssignmentFilter(
                $DIC['lng']
            );
        };

        $dic['Log'] = static fn($dic): ilLogger =>
            ilLoggerFactory::getLogger('prg');

        $dic['mail'] = static fn($dic): ilPRGMail =>
            new ilPRGMail(
                $dic['Log'],
                $DIC['user']->getSettings(),
                $DIC['lng']
            );
        $dic['ilAppEventHandler'] = static fn($dic) =>
            $DIC->offsetExists('ilAppEventHandler') ? $DIC['ilAppEventHandler'] : new \ilAppEventHandler();

        $dic['prgEventHandler'] = static fn($dic): PRGEventHandler => new PRGEventHandler($dic['mail']);

        $dic['ilStudyProgrammeEvents'] = static fn($dic): ilStudyProgrammeEvents =>
            new ilStudyProgrammeEvents(
                $dic['Log'],
                $dic['ilAppEventHandler'],
                $dic['prgEventHandler']
            );
        $dic['ilStudyProgrammeDelayedEvents'] = static fn($dic): PRGEventsDelayed =>
            new PRGEventsDelayed($dic['ilStudyProgrammeEvents']);

        $dic['ui.factory'] = static fn($dic) => $DIC['ui.factory'];
        $dic['ui.renderer'] = static fn($dic) => $DIC['ui.renderer'];

        $dic['ilStudyProgrammeMailMemberSearchGUI'] = static fn($dic): ilStudyProgrammeMailMemberSearchGUI =>
             new ilStudyProgrammeMailMemberSearchGUI(
                 $DIC['ilCtrl'],
                 $DIC['tpl'],
                 $DIC['lng'],
                 $DIC['ilAccess'],
                 $DIC->http()->wrapper(),
                 $DIC->refinery(),
                 $dic['permissionhelper'],
                 $prg->getId(),
                 $dic['PRGMessages']
             );

        $dic['PRGMessages'] = static fn($dic): ilPRGMessagePrinter =>
            new ilPRGMessagePrinter(
                new ilPRGMessageCollection(),
                $DIC['lng'],
                $DIC['tpl']
            );

        $dic['DataFactory'] = static fn($dic): \ILIAS\Data\Factory => new \ILIAS\Data\Factory();

        return $dic;
    }


    protected static function buildDIC(): Container
    {
        global $DIC;
        $dic = new Container();

        $dic['mail'] = static fn($dic): ilPRGMail =>
            new ilPRGMail(
                $dic['Log'],
                $DIC['user']->getSettings(),
                $DIC['lng']
            );

        $dic['ilAppEventHandler'] = static fn($dic) =>
            $DIC->offsetExists('ilAppEventHandler') ? $DIC['ilAppEventHandler'] : new \ilAppEventHandler();

        $dic['prgEventHandler'] = static fn($dic): PRGEventHandler => new PRGEventHandler($dic['mail']);

        $dic['ilStudyProgrammeEvents'] = static fn($dic): ilStudyProgrammeEvents =>
            new ilStudyProgrammeEvents(
                $dic['Log'],
                $dic['ilAppEventHandler'],
                $dic['prgEventHandler']
            );
        $dic['ilStudyProgrammeDelayedEvents'] = static fn($dic): PRGEventsDelayed =>
            new PRGEventsDelayed($dic['ilStudyProgrammeEvents']);

        $dic['repo.assignment'] = static fn($dic): ilPRGAssignmentDBRepository =>
            new ilPRGAssignmentDBRepository(
                $DIC['ilDB'],
                $DIC['tree'],
                $DIC['user']->getProfile(),
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['ilStudyProgrammeDelayedEvents'],
                ilExportFieldsInfo::_getInstanceByType('prg')
            );


        $dic['model.Settings.ilStudyProgrammeSettingsRepository'] = static fn($dic): ilStudyProgrammeSettingsDBRepository =>
            new ilStudyProgrammeSettingsDBRepository(
                $DIC['ilDB']
            );
        $dic['model.AutoMemberships.ilStudyProgrammeAutoMembershipsRepository'] = static fn($dic): ilStudyProgrammeAutoMembershipsDBRepository =>
            new ilStudyProgrammeAutoMembershipsDBRepository(
                $DIC['ilDB'],
                (int) $DIC['ilUser']->getId()
            );
        $dic['model.AutoMemberships.ilStudyProgrammeMembershipSourceReaderFactory'] = static fn($dic): ilStudyProgrammeMembershipSourceReaderFactory =>
            new ilStudyProgrammeMembershipSourceReaderFactory($DIC);
        $dic['model.Type.ilStudyProgrammeTypeRepository'] = static fn($dic): ilStudyProgrammeTypeDBRepository =>
            new ilStudyProgrammeTypeDBRepository(
                $DIC['ilDB'],
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $DIC['ilUser'],
                $DIC['lng'],
                $DIC['component.factory'],
                $DIC['ui.factory'],
                $DIC['ui.renderer'],
                $DIC['resource_storage'],
            );
        $dic['model.AutoCategories.ilStudyProgrammeAutoCategoriesRepository'] = static fn($dic): ilStudyProgrammeAutoCategoryDBRepository =>
            new ilStudyProgrammeAutoCategoryDBRepository(
                $DIC['ilDB'],
                (int) $DIC['ilUser']->getId()
            );
        $dic['ilObjStudyProgrammeSettingsGUI'] = static fn($dic): ilObjStudyProgrammeSettingsGUI =>
            new ilObjStudyProgrammeSettingsGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['lng'],
                $DIC->ui()->factory()->input(),
                $DIC->ui()->renderer(),
                $DIC->http()->request(),
                $DIC->refinery(),
                $dic['DataFactory'],
                $dic['model.Type.ilStudyProgrammeTypeRepository'],
                $dic['ilStudyProgrammeCommonSettingsGUI'],
                $DIC['ilTabs'],
                $DIC->http()->wrapper()->query(),
                $DIC['learning_object_metadata']
            );
        $dic['PRGMessages'] = static fn($dic): ilPRGMessagePrinter =>
            new ilPRGMessagePrinter(
                new ilPRGMessageCollection(),
                $DIC['lng'],
                $DIC['tpl']
            );
        $dic['ilObjStudyProgrammeMembersGUI'] = static fn($dic): ilObjStudyProgrammeMembersGUI =>
            new ilObjStudyProgrammeMembersGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['ilToolbar'],
                $DIC['lng'],
                $DIC['ilUser'],
                $DIC['ilTabs'],
                $dic['repo.assignment'],
                $dic['ilStudyProgrammeRepositorySearchGUI'],
                $dic['ilObjStudyProgrammeIndividualPlanGUI'],
                $dic['PRGMessages'],
                $dic['DataFactory'],
                new ilConfirmationGUI(),
                $DIC->http()->wrapper(),
                $DIC->refinery(),
                $DIC['ui.factory'],
                $DIC['ui.renderer'],
                $DIC->http()->request(),
            );
        $dic['ilObjStudyProgrammeAutoMembershipsGUI'] = static fn($dic): ilObjStudyProgrammeAutoMembershipsGUI =>
            new ilObjStudyProgrammeAutoMembershipsGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['ilToolbar'],
                $DIC['lng'],
                $DIC->ui()->factory(),
                $DIC['ui.factory']->messageBox(),
                $DIC['ui.factory']->button(),
                $DIC->ui()->renderer(),
                $DIC->http()->request(),
                $DIC['tree'],
                $DIC->http()->wrapper()->query(),
                $DIC->refinery(),
                $DIC['rbacreview']
            );
        $dic['ilStudyProgrammeTypeGUI'] = static fn($dic): ilStudyProgrammeTypeGUI =>
            new ilStudyProgrammeTypeGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['ilAccess'],
                $DIC['ilToolbar'],
                $DIC['lng'],
                $DIC['ilias'],
                $DIC['ilTabs'],
                $DIC['ilUser'],
                $dic['model.Type.ilStudyProgrammeTypeRepository'],
                $DIC->ui()->factory(),
                $DIC->ui()->renderer(),
                $dic['DataFactory'],
                $DIC->http()->request(),
                $DIC->refinery(),
                $DIC->http()->wrapper()->query()
            );

        $dic['ilStudyProgrammeRepositorySearchGUI'] = static fn($dic): ilStudyProgrammeRepositorySearchGUI =>
            new ilStudyProgrammeRepositorySearchGUI();
        $dic['ilObjStudyProgrammeIndividualPlanGUI'] = static fn($dic): ilObjStudyProgrammeIndividualPlanGUI =>
            new ilObjStudyProgrammeIndividualPlanGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['lng'],
                $DIC['ilUser'],
                $dic['repo.assignment'],
                $dic['PRGMessages'],
                $DIC->http()->wrapper(),
                $DIC->refinery()
            );
        $dic['ilObjStudyProgrammeAutoCategoriesGUI'] = static fn($dic): ilObjStudyProgrammeAutoCategoriesGUI =>
            new ilObjStudyProgrammeAutoCategoriesGUI(
                $DIC['tpl'],
                $DIC['ilCtrl'],
                $DIC['ilToolbar'],
                $DIC['lng'],
                $DIC->ui()->factory(),
                $DIC['ui.factory']->messageBox(),
                $DIC['ui.factory']->button(),
                $DIC->ui()->renderer(),
                $DIC->http()->request(),
                $DIC['tree'],
                $DIC->http()->wrapper()->query(),
                $DIC->refinery()
            );
        $dic['DataFactory'] = static fn($dic): \ILIAS\Data\Factory =>
            new \ILIAS\Data\Factory();
        $dic['ilOrgUnitObjectTypePositionSetting'] = static fn($dic): ilOrgUnitObjectTypePositionSetting =>
            new ilOrgUnitObjectTypePositionSetting('prg');

        $dic['ilStudyProgrammeChangeExpireDateGUI'] = static fn($dic): ilStudyProgrammeChangeExpireDateGUI =>
            new ilStudyProgrammeChangeExpireDateGUI(
                $DIC['ilCtrl'],
                $DIC['tpl'],
                $DIC['lng'],
                $DIC['ilAccess'],
                $DIC['ilUser'],
                $DIC->ui()->factory()->input(),
                $DIC->ui()->renderer(),
                $DIC->http()->request(),
                $DIC->refinery(),
                $dic['DataFactory'],
                $dic['PRGMessages']
            );
        $dic['ilStudyProgrammeChangeDeadlineGUI'] = static fn($dic): ilStudyProgrammeChangeDeadlineGUI =>
            new ilStudyProgrammeChangeDeadlineGUI(
                $DIC['ilCtrl'],
                $DIC['tpl'],
                $DIC['lng'],
                $DIC['ilAccess'],
                $DIC['ilUser'],
                $DIC->ui()->factory()->input(),
                $DIC->ui()->renderer(),
                $DIC->http()->request(),
                $DIC->refinery(),
                $dic['DataFactory'],
                $dic['PRGMessages']
            );

        $dic['permissionhelper'] = static function ($dic) use ($DIC) {
            return new ilPRGPermissionsHelper(
                $DIC['ilAccess'],
                ilOrgUnitGlobalSettings::getInstance(),
                $DIC['ilObjDataCache'],
                new ilOrgUnitPositionAccess($DIC['ilAccess']),
                -1
            );
        };

        $dic['ilStudyProgrammeUserTable'] = function ($dic) use ($DIC) {
            return new ilStudyProgrammeUserTable(
                $DIC['ilDB'],
                ilExportFieldsInfo::_getInstanceByType('prg'),
                $dic['repo.assignment'],
                $DIC['lng'],
                $dic['permissionhelper'],
                new ilCertificateDownloadValidator()
            );
        };

        $dic['ilStudyProgrammeCommonSettingsGUI'] = static fn($dic): ilStudyProgrammeCommonSettingsGUI =>
            new ilStudyProgrammeCommonSettingsGUI(
                $DIC['ilCtrl'],
                $DIC['tpl'],
                $DIC['lng'],
                $DIC->object()
            );
        $dic['Log'] = static fn($dic): ilLogger =>
            ilLoggerFactory::getLogger('prg');

        $dic['current_user'] = static fn($dic) =>
            $DIC['ilUser'];

        $dic['cron.riskyToFail'] = static fn($dic): ilPrgRiskyToFail =>
            new ilPrgRiskyToFail(
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['ilStudyProgrammeEvents']
            );
        $dic['cron.notRestarted'] = static fn($dic): ilPrgNotRestarted =>
            new ilPrgNotRestarted(
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['ilStudyProgrammeEvents']
            );
        $dic['cron.restart'] = static fn($dic): ilPrgRestart =>
            new ilPrgRestart(
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['ilStudyProgrammeEvents']
            );
        $dic['ui.factory'] = static fn($dic) => $DIC['ui.factory'];

        $dic['pc.statusinfo'] = static fn($dic): ilPRGStatusInfoBuilder =>
            new ilPRGStatusInfoBuilder(
                $DIC['ui.factory'],
                $DIC['ui.renderer'],
                $DIC['lng'],
                $DIC['ilCtrl'],
                new ilTemplate("tpl.statusinformation.html", true, true, 'components/ILIAS/StudyProgramme'),
                $dic['repo.assignment'],
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                new ilCertificateDownloadValidator(),
                $dic['current_user']->getId()
            );

        $dic['pc.actionnote'] = static fn($dic): ilPRGActionNoteBuilder =>
            new ilPRGActionNoteBuilder(
                $DIC['ui.factory'],
                $DIC['ui.renderer'],
                $DIC['lng'],
                $DIC['ilCtrl'],
                new ilTemplate("tpl.action_note.html", true, true, 'components/ILIAS/StudyProgramme'),
                $dic['repo.assignment'],
                $dic['model.Settings.ilStudyProgrammeSettingsRepository'],
                $dic['current_user']->getId()
            );

        return $dic;
    }
}
