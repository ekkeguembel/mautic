<?php

declare(strict_types=1);

namespace Mautic\EmailBundle\Tests\Functional\Security\Permissions;

use Mautic\CoreBundle\Test\MauticMysqlTestCase;
use Mautic\UserBundle\Entity\Role;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

final class EmailPermissionsTest extends MauticMysqlTestCase
{
    public function testEmailSendToDncPermissionIsAvailable(): void
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/s/roles/new');
        self::assertResponseIsSuccessful();

        $this->assertStringContainsString('Send to unsubscribed contacts', (string) $this->client->getResponse()->getContent());

        $emailPermissionTab = $crawler->filter('#emailPermissionTab');
        $this->assertCount(1, $emailPermissionTab);

        $sendToDncRole = $crawler->filter('input[name="role[permissions][email:emails][]"]');
        $this->assertCount(11, $sendToDncRole);
    }

    public function testUserCanSaveSendToDncPermission(): void
    {
        $crawler = $this->client->request(Request::METHOD_GET, '/s/roles/new');
        self::assertResponseIsSuccessful();

        $emailChoices   = $crawler->filter('input[name="role[permissions][email:emails][]"]')->each(static fn (Crawler $input): ?string => $input->attr('value'));
        $sendToDncIndex = array_search('sendtodnc', $emailChoices, true);
        $this->assertIsInt($sendToDncIndex);

        $submit = $crawler->selectButton('Save & Close');
        $form   = $submit->form();
        $form['role[name]']->setValue('Send To DNC Permission');
        $form['role[isAdmin]']->setValue('0');
        $form['role[description]']->setValue('This is to send emails with "Send to DNC" permission');
        $form["role[permissions][email:emails][{$sendToDncIndex}]"]->setValue('sendtodnc');
        $this->client->submit($form);
        self::assertResponseIsSuccessful();

        $role               = $this->em->getRepository(Role::class)->findOneBy(['name' => 'Send To DNC Permission']);
        $this->assertInstanceOf(Role::class, $role);
        $readablePermission = $role->getRawPermissions();
        $this->assertSame(['email:emails' => [$sendToDncIndex => 'sendtodnc']], $readablePermission);
    }
}
