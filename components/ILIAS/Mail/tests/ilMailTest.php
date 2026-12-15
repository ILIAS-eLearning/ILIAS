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

use ILIAS\Refinery\Factory;
use ILIAS\Mail\Autoresponder\AutoresponderService;
use ILIAS\Mail\Attachments\MailAttachments;
use ILIAS\LegalDocuments\Conductor;
use ILIAS\Refinery\Transformation;
use ILIAS\Data\Result\Ok;
use ILIAS\Mail\Service\MailSignatureService;
use PHPUnit\Framework\Attributes\DataProvider;
use ILIAS\Mail\TemplateEngine\TemplateEngineFactoryInterface;
use ILIAS\ResourceStorage\Identification\ResourceCollectionIdentification;
use PHPUnit\Framework\MockObject\Stub;
use ILIAS\Mail\TemplateEngine\TemplateEngineInterface;

class ilMailTest extends ilMailBaseTestCase
{
    private (Stub&ilDBInterface)|null $mock_database = null;
    private (Stub&ilMailAddressTypeFactory)|null $mock_address_type_factory = null;
    private (Stub&ilLogger)|null $mock_log = null;
    private (Stub&ilMailRfc822AddressParserFactory)|null $mock_parser_factory = null;
    private (Stub&ilLanguage)|null $mock_language = null;
    private (Stub&ilFileDataMail)|null $mock_mail_file_data = null;

    public function testExternalMailDeliveryWorksAsExpected(): void
    {
        /** @var Factory&Stub $refinery */
        $refinery = $this->getStubBuilder(Factory::class)->disableOriginalConstructor()->getStub();
        $this->setGlobalVariable('refinery', $refinery);

        $legal_documents = $this->createMock(Conductor::class);
        $this->setGlobalVariable('legalDocuments', $legal_documents);

        $this->setGlobalVariable('ilIliasIniFile', $this->createStub(ilIniFile::class));
        $this->setGlobalVariable('ilDB', $this->createStub(ilDBInterface::class));
        $this->setGlobalVariable('ilClientIniFile', $this->createStub(ilIniFile::class));
        $this->setGlobalVariable('lng', $this->createStub(ilLanguage::class));
        $this->setGlobalVariable('ilCtrl', $this->createStub(ilCtrl::class));

        $web_dir = 'public/data';
        define('ILIAS_WEB_DIR', $web_dir);

        $sender_usr_id = 666;
        $active_users_login_to_id_map = [
            'phpunit1' => 1,
            'phpunit2' => 2,
            'phpunit3' => 3,
            'phpunit4' => 4,
            'phpunit5' => 5,
            'phpunit6' => 6,
            'phpunit7' => 7,
        ];
        $expired_users_login_to_id_map = [
            'phpunit8' => 8,
        ];
        $inactive_users_login_to_id_map = [
            'phpunit9' => 9,
        ];
        $inactive_and_expired_users_login_to_id_map = [
            'phpunit10' => 10,
        ];
        $all_users_login_to_id_map = array_merge(
            $active_users_login_to_id_map,
            $expired_users_login_to_id_map,
            $inactive_users_login_to_id_map,
            $inactive_and_expired_users_login_to_id_map
        );

        /** @var Transformation&Stub $transformation */
        $transformation = $this->createStub(Transformation::class);
        $transformation->method('applyTo')->willReturn(
            new Ok(null)
        );
        $legal_documents->expects($this->exactly(count($active_users_login_to_id_map)))->method(
            'userCanReadInternalMail'
        )->willReturn($transformation);

        $usr_instances_by_id = [];
        $mail_options_by_id = [];

        $user_groups = [
            'Active And Not Expired' => [
                $active_users_login_to_id_map,
                true,
                true
            ],
            'Active But Expired' => [
                $expired_users_login_to_id_map,
                true,
                false
            ],
            'Inactive And Not Expired' => [
                $inactive_users_login_to_id_map,
                false,
                true
            ],
            'Inactive And Expired' => [
                $inactive_and_expired_users_login_to_id_map,
                false,
                false
            ],
        ];

        foreach ($user_groups as $user_group) {
            foreach ($user_group[0] as $usr_id) {
                /** @var ilObjUser&Stub $user */
                $user = $this
                    ->getStubBuilder(ilObjUser::class)
                    ->disableOriginalConstructor()
                    ->onlyMethods(['getId', 'checkTimeLimit', 'getActive'])
                    ->getStub();
                $user->method('getId')->willReturn($usr_id);
                $user->method('getActive')->willReturn($user_group[1]);
                $user->method('checkTimeLimit')->willReturn($user_group[2]);
                $usr_instances_by_id[$usr_id] = $user;

                /** @var ilMailOptions&Stub $mail_options */
                $mail_options = $this
                    ->getStubBuilder(ilMailOptions::class)
                    ->disableOriginalConstructor()
                    ->onlyMethods(['getExternalEmailAddresses', 'getIncomingType'])
                    ->getStub();
                $mail_options->method('getExternalEmailAddresses')->willReturn([
                    'phpunit' . $usr_id . '@ilias.de',
                ]);
                $mail_options->method('getIncomingType')->willReturn(ilMailOptions::INCOMING_EMAIL);
                $mail_options_by_id[$usr_id] = $mail_options;
            }
        }

        /** @var ilObjUser&Stub $user */
        $user = $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->getStub();
        ilMailMimeSenderUserById::addUserToCache($sender_usr_id, $user);

        /** @var ilMailAddressTypeFactory&Stub $address_type_factory */
        $address_type_factory = $this
            ->getStubBuilder(ilMailAddressTypeFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getByPrefix'])
            ->getStub();
        $address_type_factory
            ->method('getByPrefix')
            ->willReturnCallback(function ($arg) use ($all_users_login_to_id_map): object {
                return new class ($arg, $all_users_login_to_id_map) implements ilMailAddressType {
                    protected array $login_to_id_map = [];

                    public function __construct(protected ilMailAddress $address, $login_to_id_map)
                    {
                        $this->login_to_id_map = array_map(static function (int $usr_id): array {
                            return [$usr_id];
                        }, $login_to_id_map);
                    }

                    public function resolve(): array
                    {
                        return $this->login_to_id_map[$this->address->getMailbox()] ?? [];
                    }

                    public function validate(int $sender_id): bool
                    {
                        return true;
                    }

                    public function getErrors(): array
                    {
                        return [];
                    }

                    public function getAddress(): ilMailAddress
                    {
                        return $this->address;
                    }
                };
            });

        /** @var ilDBInterface&Stub $db */
        $db = $this->createStub(ilDBInterface::class);
        $next_id = 0;
        $db->method('nextId')->willReturnCallback(function () use (&$next_id): int {
            ++$next_id;

            return $next_id;
        });

        /** @var ilAppEventHandler&Stub $event_handler */
        $event_handler = $this->getStubBuilder(ilAppEventHandler::class)->disableOriginalConstructor()->getStub();
        /** @var ilLogger&Stub $logger */
        $logger = $this->getStubBuilder(ilLogger::class)->disableOriginalConstructor()->getStub();
        /** @var ilLanguage&Stub $lng */
        $lng = $this->getStubBuilder(ilLanguage::class)->disableOriginalConstructor()->getStub();
        /** @var ilSetting&Stub $settings */
        $settings = $this->getStubBuilder(ilSetting::class)->disableOriginalConstructor()->getStub();
        $settings->method('get')->willReturn('');
        $this->setGlobalVariable('ilSetting', $settings);

        /** @var ilFileDataMail&Stub $mail_file_data */
        $mail_file_data = $this->getStubBuilder(ilFileDataMail::class)->disableOriginalConstructor()->getStub();
        /** @var ilMailOptions&Stub $mail_options */
        $mail_options = $this->getStubBuilder(ilMailOptions::class)->disableOriginalConstructor()->getStub();
        /** @var ilMailbox&Stub $mail_box */
        $mail_box = $this->getStubBuilder(ilMailbox::class)->disableOriginalConstructor()->getStub();
        /** @var ilObjUser&Stub $actor */
        $actor = $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->getStub();
        /** @var TemplateEngineFactoryInterface&Stub $template_engine_factory */
        $template_engine_factory = $this->createStub(TemplateEngineFactoryInterface::class);

        $mail_service = new ilMail(
            $sender_usr_id,
            $address_type_factory,
            new ilMailRfc822AddressParserFactory(),
            $event_handler,
            $logger,
            $db,
            $lng,
            $mail_file_data,
            $mail_options,
            $mail_box,
            new ilMailMimeSenderFactory($settings, $template_engine_factory),
            static fn(string $login): int => $all_users_login_to_id_map[$login] ?? 0,
            $this->createStub(AutoresponderService::class),
            0,
            4711,
            $actor,
            new ilMailTemplatePlaceholderResolver(
                new class () implements TemplateEngineInterface {
                    public function render(string $template, object|array $context): string
                    {
                        return 'phpunit';
                    }
                }
            )
        );

        $old_transport = ilMimeMail::getDefaultTransport();

        $mail_transport = $this
            ->getMockBuilder(ilMailMimeTransport::class)
            ->getMock();
        $mail_transport->expects($this->once())->method('send')->with($this->callback(function (
            ilMimeMail $mailer
        ) use ($active_users_login_to_id_map): bool {
            $total_bcc = [];
            foreach ($mailer->getBcc() as $bcc) {
                $total_bcc = array_filter(array_map('trim', explode(',', $bcc))) + $total_bcc;
            }

            return count($total_bcc) === count($active_users_login_to_id_map);
        }))->willReturn(true);
        ilMimeMail::setDefaultTransport($mail_transport);

        $mail_service->setUserInstanceById($usr_instances_by_id);
        $mail_service->setMailOptionsByUserIdMap($mail_options_by_id);

        $mail_data = new MailDeliveryData(
            implode(
                ',',
                array_merge(
                    array_slice(array_keys($active_users_login_to_id_map), 0, 3),
                    $expired_users_login_to_id_map,
                    $inactive_users_login_to_id_map,
                    $inactive_and_expired_users_login_to_id_map
                )
            ),
            implode(',', array_slice(array_keys($active_users_login_to_id_map), 3, 2)),
            implode(',', array_slice(array_keys($active_users_login_to_id_map), 5, 2)),
            'Subject',
            'Message',
            MailAttachments::empty(),
            false
        );
        $mail_service->sendMail($mail_data);

        ilMimeMail::setDefaultTransport($old_transport);
    }

    public function testGetMailObjectReferenceId(): void
    {
        $ref_id = 364;
        $instance = $this->create($ref_id);

        $this->assertSame($ref_id, $instance->getMailObjectReferenceId());
    }

    public function testFormatNamesForOutput(): void
    {
        $this->mock_language = $this->createMock(ilLanguage::class);
        $instance = $this->create();

        $this->mock_language->expects($this->once())->method('txt')->with('not_available')->willReturn('not_available');

        $this->assertSame('not_available', $instance->formatNamesForOutput(''));
        $this->assertSame('', $instance->formatNamesForOutput(','));
    }

    #[DataProvider('provideGetPreviousMail')]
    public function testGetPreviousMail(array $row_data): void
    {
        $mail_id = 3454;
        $instance = $this->createAndExpectDatabaseCall($mail_id, $row_data);
        $this->mock_database->expects($this->once())->method('setLimit')->with(1, 0);
        $instance->getPreviousMail($mail_id);
    }

    public static function provideGetPreviousMail(): array
    {
        return [
            [[]],
            [[
                'attachments' => '',
                'folder_id' => '',
                'mail_id' => '',
                'sender_id' => '',
                'tpl_ctx_params' => '[]',
                'use_placeholders' => '',
                'user_id' => 0
            ]],
            [[
                'folder_id' => '',
                'mail_id' => '',
                'sender_id' => '',
                'use_placeholders' => '',
                'user_id' => 0
             ]],
        ];
    }

    public function testGetNextMail(): void
    {
        $mail_id = 8484;
        $instance = $this->createAndExpectDatabaseCall($mail_id, []);
        $this->mock_database->expects($this->once())->method('setLimit')->with(1, 0);
        $instance->getNextMail($mail_id);
    }

    public function testGetMailsOfFolder(): void
    {
        $filter = ['status' => 'yes'];
        $row_data = ['mail_id' => 8908];
        $one = $row_data + [
            'attachments' => null,
            'tpl_ctx_params' => [],
            'm_subject' => '',
            'm_message' => '',
            'rcp_to' => '',
            'rcp_cc' => '',
            'rcp_bcc' => '',
        ];
        $expected = [$one, $one];
        $folder_id = 89;
        $usr_id = 901;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(234, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->expects($this->never())->method('setLimit');
        $this->mock_database->expects($this->exactly(3))->method('fetchAssoc')->with($statement)->willReturnOnConsecutiveCalls($row_data, $row_data, null);
        $this->mock_database->expects($this->once())->method('queryF')->willReturnCallback($this->queryCallback($statement, ['integer', 'integer'], [$usr_id, $folder_id]));

        $this->mock_database->expects($this->once())->method('quote')->with($filter['status'], 'text')->willReturn($filter['status']);

        $this->assertEquals($expected, $instance->getMailsOfFolder($folder_id, $filter));
    }

    public function testCountMailsOfFolder(): void
    {
        $usr_id = 46;
        $folder_id = 68;
        $num_rows = 89;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(345, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->expects($this->once())->method('queryF')->willReturnCallback($this->queryCallback($statement, ['integer', 'integer'], [$usr_id, $folder_id]));
        $this->mock_database->expects($this->once())->method('numRows')->with($statement)->willReturn($num_rows);

        $this->assertSame($num_rows, $instance->countMailsOfFolder($folder_id));
    }

    public function testGetMail(): void
    {
        $mail_id = 7890;
        $instance = $this->createAndExpectDatabaseCall($mail_id, []);
        $instance->getMail($mail_id);
    }

    public function testMarkRead(): void
    {
        $mail_ids = [1, 2, 3, 4, 5, 6];
        $usr_id = 987;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(567, $usr_id);

        $this->mock_database->expects($this->once())->method('in')->with('mail_id', $mail_ids, false, 'integer')->willReturn('');
        $this->mock_database->expects($this->once())->method('manipulateF')->willReturnCallback($this->queryCallback(0, ['text', 'integer'], ['read', $usr_id]));

        $instance->markRead($mail_ids);
    }

    public function testMarkUnread(): void
    {
        $mail_ids = [1, 2, 3, 4, 5, 6];
        $usr_id = 987;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(567, $usr_id);

        $this->mock_database->expects($this->once())->method('in')->with('mail_id', $mail_ids, false, 'integer')->willReturn('');
        $this->mock_database->expects($this->once())->method('manipulateF')->willReturnCallback($this->queryCallback(0, ['text', 'integer'], ['unread', $usr_id]));

        $instance->markUnread($mail_ids);
    }

    public function testMoveMailsToFolder(): void
    {
        $mail_ids = [1, 2, 3, 4, 5, 6];
        $folder_id = 890;
        $usr_id = 987;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(567, $usr_id);
        $this->mock_database->expects($this->once())->method('in')->with('mail_id', $mail_ids, false, 'integer')->willReturn('');
        $this->mock_database->expects($this->once())->method('manipulateF')->willReturnCallback($this->queryCallback(1, ['integer', 'integer', 'integer'], [$folder_id, $usr_id, $usr_id]));

        $this->assertTrue($instance->moveMailsToFolder($mail_ids, $folder_id));
    }

    public function testMoveMailsToFolderFalse(): void
    {
        $mail_ids = [];
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create();
        $this->mock_database->expects($this->never())->method('in');
        $this->mock_database->expects($this->never())->method('manipulateF');

        $this->assertFalse($instance->moveMailsToFolder($mail_ids, 892));
    }

    public function testGetNewDraftId(): void
    {
        $next_id = 789;
        $usr_id = 5678;
        $folder_id = 47;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(4749, $usr_id);

        $this->mock_database->expects($this->once())->method('nextId')->with('mail')->willReturn($next_id);
        $this->mock_database->expects($this->once())->method('insert')->with('mail', [
            'mail_id' => ['integer', $next_id],
            'user_id' => ['integer', $usr_id],
            'folder_id' => ['integer', $folder_id],
            'sender_id' => ['integer', $usr_id],
        ]);

        $this->assertSame($next_id, $instance->getNewDraftId($folder_id));
    }

    public function testUpdateDraft(): void
    {
        $send_time = '2022-01-01 00:00:00';
        $tz = new DateTimeZone('Europe/Berlin');
        $date_time = new DateTimeImmutable($send_time, $tz);

        $folder_id = 7890;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create();
        $to = 'abc';
        $cc = 'bcde';
        $bcc = 'jkl';
        $subject = 'jlh';
        $message = 'some message';
        $use_placeholders = true;
        $context_id = '87';
        $params = [];
        $draft_id = 78;

        $this->mock_database->method('queryF')->willReturn($this->createStub(ilDBStatement::class));
        $this->mock_database->method('numRows')->willReturn(1);
        $this->mock_database->expects($this->once())->method('update')->with('mail', [
            'folder_id' => ['integer', $folder_id],
            'attachments' => [ilDBConstants::T_CLOB, serialize([])],
            'send_time' => ['timestamp', date('Y-m-d H:i:s')],
            'rcp_to' => ['clob', $to],
            'rcp_cc' => ['clob', $cc],
            'rcp_bcc' => ['clob', $bcc],
            'm_status' => ['text', 'read'],
            'm_subject' => ['text', $subject],
            'm_message' => ['clob', $message],
            'use_placeholders' => ['integer', (int) $use_placeholders],
            'tpl_ctx_id' => ['text', $context_id],
            'tpl_ctx_params' => ['blob', json_encode($params, JSON_THROW_ON_ERROR)],
            'schedule_datetime' => ['timestamp', $date_time->format('Y-m-d H:i:s')],
            'schedule_timezone' => ['text', $tz->getName()],
        ], [
            'mail_id' => ['integer', $draft_id],
        ]);

        $this->assertSame(
            $draft_id,
            $instance->updateDraft(
                $folder_id,
                MailAttachments::empty(),
                $to,
                $cc,
                $bcc,
                $subject,
                $message,
                $draft_id,
                $date_time,
                $use_placeholders,
                $context_id,
                $params,
            )
        );
    }

    public function testUpdateDraftLeavesMailsOfOtherUsersUntouched(): void
    {
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $this->mock_mail_file_data = $this->createMock(ilFileDataMail::class);
        $instance = $this->create();
        $this->mock_database->method('queryF')->willReturn($this->createStub(ilDBStatement::class));
        $this->mock_database->method('numRows')->willReturn(0);
        $this->mock_database->expects($this->never())->method('update');
        $this->mock_mail_file_data->expects($this->never())->method('replaceMailAttachmentCollection');

        $this->assertSame(
            4711,
            $instance->updateDraft(7890, MailAttachments::empty(), 'abc', '', '', 'subject', 'message', 4711)
        );
    }

    public function testPersistingToStage(): void
    {
        $usr_id = 897;
        $attachments = null;
        $rcp_to = 'jlh';
        $rcp_cc = 'jhkjh';
        $rcp_bcc = 'ououi';
        $subject = 'hbansn';
        $message = 'message';
        $use_placeholders = false;
        $context_id = '9080';
        $params = [];

        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(789, $usr_id);

        $this->mock_database->expects($this->once())->method('replace')->with('mail_saved', [
            'user_id' => ['integer', $usr_id],
        ], [
            'attachments' => ['text', $attachments],
            'rcp_to' => ['clob', $rcp_to],
            'rcp_cc' => ['clob', $rcp_cc],
            'rcp_bcc' => ['clob', $rcp_bcc],
            'm_subject' => ['text', $subject],
            'm_message' => ['clob', $message],
            'use_placeholders' => ['integer', (int) $use_placeholders],
            'tpl_ctx_id' => ['text', $context_id],
            'tpl_ctx_params' => ['blob', json_encode($params, JSON_THROW_ON_ERROR)],
        ]);

        /** @var ilDBStatement&Stub $mock_statement */
        $mock_statement = $this->createStub(ilDBStatement::class);
        // Previous stage lookup (to release its collection) and re-reading the stage
        $this->mock_database->expects($this->exactly(2))->method('queryF')->willReturnCallback($this->queryCallback($mock_statement, ['integer'], [$usr_id]));
        $this->mock_database->expects($this->exactly(2))->method('fetchAssoc')->with($mock_statement)->willReturn([
            'rcp_to' => 'phpunit'
        ]);

        $instance->persistToStage(
            $usr_id,
            $rcp_to,
            $rcp_cc,
            $rcp_bcc,
            $subject,
            $message,
            $attachments,
            $use_placeholders,
            $context_id,
            $params,
        );
    }

    public function testRetrievalFromStage(): void
    {
        $usr_id = 789;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(67, $usr_id);
        /** @var ilDBStatement&Stub $mock_statement */
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->expects($this->once())->method('queryF')->willReturnCallback($this->queryCallback($mock_statement, ['integer'], [$usr_id]));
        $this->mock_database->expects($this->once())->method('fetchAssoc')->with($mock_statement)->willReturn([
            'rcp_to' => 'phpunit'
        ]);

        $mail_data = $instance->retrieveFromStage();

        $this->assertIsArray($mail_data);
        $this->assertEquals('phpunit', $mail_data['rcp_to']);
    }

    public function testValidateRecipients($errors = []): void
    {
        $to = 'jkhk';
        $cc = 'hjhjkl';
        $bcc = 'jklhjk';

        $this->mock_log = $this->createMock(ilLogger::class);
        $this->mock_parser_factory = $this->createMock(ilMailRfc822AddressParserFactory::class);
        $this->mock_address_type_factory = $this->createMock(ilMailAddressTypeFactory::class);
        $instance = $this->create();
        $consecutive_debug = [
            'Started parsing of recipient string: ' . $to,
            'Parsed addresses: hello',
            'Started parsing of recipient string: ' . $cc,
            'Parsed addresses: hello',
            'Started parsing of recipient string: ' . $bcc,
            'Parsed addresses: hello'
        ];
        $this->mock_log->expects($this->exactly(6))->method('debug')->with(
            $this->callback(function ($value) use (&$consecutive_debug) {
                $this->assertSame(array_shift($consecutive_debug), $value);
                return true;
            }),
        );

        $mock_address = $this->getMockBuilder(ilMailAddress::class)->disableOriginalConstructor()->getMock();
        $mock_address->expects($this->exactly(3))->method('__toString')->willReturn('hello');
        $mock_parser = $this->getMockBuilder(ilMailRecipientParser::class)->disableOriginalConstructor()->getMock();
        $mock_parser->expects($this->exactly(3))->method('parse')->willReturn([$mock_address]);
        $consecutive_get = [$to, $cc, $bcc];
        $this->mock_parser_factory->expects($this->exactly(3))->method('getParser')->with(
            $this->callback(function ($value) use (&$consecutive_get) {
                $this->assertSame(array_shift($consecutive_get), $value);
                return true;
            }),
        )->willReturn($mock_parser);

        $address_type = $this->getMockBuilder(ilMailAddressType::class)->disableOriginalConstructor()->getMock();
        $address_type->expects($this->exactly(3))->method('validate')->willReturn(empty($errors));
        $address_type->expects($this->exactly(empty($errors) ? 0 : 3))->method('getErrors')->willReturn($errors);
        $this->mock_address_type_factory->expects($this->exactly(3))->method('getByPrefix')->with($mock_address)->willReturn($address_type);

        $this->assertSame([], $instance->validateRecipients($to, $cc, $bcc));
    }

    public function provideValidateRecipients(): array
    {
        return [
            [[]],
            [['some error']]
        ];
    }

    public function testGetIliasMailerName(): void
    {
        $expected = 'Phasellus lacus';
        $settings = $this->getMockBuilder(ilSetting::class)->disableOriginalConstructor()->getMock();
        $settings
            ->expects($this->once())
            ->method('get')
            ->with('mail_system_sys_from_name')
            ->willReturn($expected);
        $this->setGlobalVariable('ilSetting', $settings);


        $this->assertSame($expected, ilMail::_getIliasMailerName());
    }

    public function testPersistingToStageReleasesReplacedStageCollection(): void
    {
        $usr_id = 897;
        $this->mock_mail_file_data = $this->createMock(ilFileDataMail::class);
        $instance = $this->create(789, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->method('queryF')->willReturn($statement);
        $this->mock_database->method('fetchAssoc')->willReturnOnConsecutiveCalls(
            ['attachments' => '11111111-1111-4111-8111-111111111111'],
            ['attachments' => '22222222-2222-4222-8222-222222222222', 'rcp_to' => '']
        );

        $this->mock_mail_file_data
            ->expects($this->once())
            ->method('releaseCollectionIfUnreferenced')
            ->with($this->callback(
                static fn(ResourceCollectionIdentification $rcid): bool => $rcid->serialize() === '11111111-1111-4111-8111-111111111111'
            ));

        $instance->persistToStage(
            $usr_id,
            '',
            '',
            '',
            '',
            '',
            MailAttachments::fromIrss(new ResourceCollectionIdentification('22222222-2222-4222-8222-222222222222'))
        );
    }

    public function testPersistingSameStageCollectionKeepsIt(): void
    {
        $usr_id = 897;
        $this->mock_mail_file_data = $this->createMock(ilFileDataMail::class);
        $instance = $this->create(789, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->method('queryF')->willReturn($statement);
        $this->mock_database->method('fetchAssoc')->willReturn(['attachments' => '33333333-3333-4333-8333-333333333333', 'rcp_to' => '']);

        $this->mock_mail_file_data->expects($this->never())->method('releaseCollectionIfUnreferenced');

        $instance->persistToStage(
            $usr_id,
            '',
            '',
            '',
            '',
            '',
            MailAttachments::fromIrss(new ResourceCollectionIdentification('33333333-3333-4333-8333-333333333333'))
        );
    }

    public function testSaveAttachments(): void
    {
        $usr_id = 89;
        $attachments = MailAttachments::fromIrss(
            new ResourceCollectionIdentification('657497dc-5079-4f95-b19d-aecdaf81ff1a')
        );
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(789, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);

        $this->mock_database->expects($this->exactly(3))->method('queryF')->willReturnCallback(
            $this->queryCallback($statement, ['integer'], [$usr_id])
        );
        $this->mock_database->expects($this->exactly(3))->method('fetchAssoc')->with($statement)->willReturn([
            'attachments' => null,
            'rcp_to' => '',
            'rcp_cc' => '',
            'rcp_bcc' => '',
            'm_subject' => '',
            'm_message' => '',
            'use_placeholders' => 0,
            'tpl_ctx_id' => null,
            'tpl_ctx_params' => '[]',
        ]);
        $this->mock_database->expects($this->once())->method('replace')->with(
            'mail_saved',
            [
                'user_id' => ['integer', $usr_id],
            ],
            $this->callback(static function (array $fields) use ($attachments): bool {
                return ($fields['attachments'][1] ?? null) === $attachments->rcid()->serialize();
            })
        );

        $instance->saveAttachments($attachments);
    }

    private function queryCallback($return_value, array $expected_types, array $expected_values): Closure
    {
        return function (string $query, array $types, array $values) use ($expected_types, $expected_values, $return_value) {
            $this->assertEquals($expected_types, $types);
            $this->assertEquals($expected_values, $values);

            return $return_value;
        };
    }

    private function createAndExpectDatabaseCall(int $some_mail_id, array $row_data): ilMail
    {
        $usr_id = 900;
        $this->mock_database = $this->createMock(ilDBInterface::class);
        $instance = $this->create(234, $usr_id);
        /** @var ilDBStatement&Stub $statement */
        $statement = $this->createStub(ilDBStatement::class);
        $this->mock_database->expects($this->once())->method('fetchAssoc')->with($statement)->willReturn($row_data);
        $this->mock_database->expects($this->once())->method('queryF')->willReturnCallback($this->queryCallback($statement, ['integer', 'integer'], [$usr_id, $some_mail_id]));

        return $instance;
    }

    private function create(int $ref_id = 234, int $usr_id = 123): ilMail
    {
        /** @var Factory&Stub $refinery */
        $refinery = $this->getStubBuilder(Factory::class)->disableOriginalConstructor()->getStub();
        $this->setGlobalVariable('refinery', $refinery);

        $this->mock_address_type_factory ??= $this->createStub(ilMailAddressTypeFactory::class);
        $this->mock_parser_factory ??= $this->createStub(ilMailRfc822AddressParserFactory::class);
        $this->mock_log ??= $this->createStub(ilLogger::class);
        $this->mock_database ??= $this->createStub(ilDBInterface::class);
        $this->mock_language ??= $this->createStub(ilLanguage::class);
        $this->mock_mail_file_data ??= $this->createStub(ilFileDataMail::class);

        $instance = new ilMail(
            $usr_id,
            $this->mock_address_type_factory,
            $this->mock_parser_factory,
            $this->getStubBuilder(ilAppEventHandler::class)->disableOriginalConstructor()->getStub(),
            $this->mock_log,
            $this->mock_database,
            $this->mock_language,
            $this->mock_mail_file_data,
            $this->getStubBuilder(ilMailOptions::class)->disableOriginalConstructor()->getStub(),
            $this->getStubBuilder(ilMailbox::class)->disableOriginalConstructor()->getStub(),
            $this->getStubBuilder(ilMailMimeSenderFactory::class)->disableOriginalConstructor()->getStub(),
            static fn(string $login): int => 780,
            $this->createStub(AutoresponderService::class),
            0,
            $ref_id,
            $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->getStub(),
            $this->getStubBuilder(ilMailTemplatePlaceholderResolver::class)->disableOriginalConstructor()->getStub(),
            null,
            $this->getStubBuilder(MailSignatureService::class)->disableOriginalConstructor()->getStub(),
        );

        return $instance;
    }
}
