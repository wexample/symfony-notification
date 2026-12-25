<?php

namespace Wexample\SymfonyNotification\Tests\Unit;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;
use Wexample\SymfonyNotification\Entity\Notification;
use Wexample\SymfonyNotification\Repository\NotificationPreferenceRepository;
use Wexample\SymfonyNotification\Repository\NotificationRepository;
use Wexample\SymfonyNotification\Routing\NotificationRoute;
use Wexample\SymfonyNotification\Service\NotificationPreferenceService;
use Wexample\SymfonyNotification\Service\NotificationRecipientService;

/**
 * The link a mail carries to turn itself off, asked of the router as any
 * address is: the routes are not all loaded again to learn that one exists.
 */
class UnsubscribeUrlTest extends TestCase
{
    public function testTheLinkIsSignedWithoutLoadingEveryRoute(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->never())->method('getRouteCollection');
        $router->expects($this->once())
            ->method('generate')
            ->with(NotificationRoute::UNSUBSCRIBE)
            ->willReturn('https://app.test/notifications/unsubscribe?notification=1&channel=mail');

        $url = $this->preferences($router)->getUnsubscribeUrl($this->notification(), 'mail');

        $this->assertNotNull($url);
        $this->assertTrue((new UriSigner('secret'))->check($url));
    }

    public function testThereIsNoLinkWhereNoPageAnswersIt(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->never())->method('getRouteCollection');
        $router->expects($this->once())
            ->method('generate')
            ->willThrowException(new RouteNotFoundException());

        $this->assertNull($this->preferences($router)->getUnsubscribeUrl($this->notification(), 'mail'));
    }

    private function notification(): Notification
    {
        return new Notification('invoice.due', 'info', 'Member', '1');
    }

    private function preferences(RouterInterface $router): NotificationPreferenceService
    {
        return new NotificationPreferenceService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(NotificationPreferenceRepository::class),
            $this->createStub(NotificationRepository::class),
            $this->createStub(NotificationRecipientService::class),
            $router,
            new UriSigner('secret'),
        );
    }
}
