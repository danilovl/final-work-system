<?php declare(strict_types=1);

/**
 *
 * This file is part of the FinalWorkSystem project.
 * (c) Vladimir Danilov
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */

namespace App\Tests\Unit\Domain\SystemEventRecipient\EventListener\Entity;

use App\Application\Constant\CacheKeyConstant;
use App\Infrastructure\Event\EventDispatcher\CacheEventDispatcher;
use App\Domain\SystemEventRecipient\Entity\SystemEventRecipient;
use App\Domain\SystemEventRecipient\EventListener\Entity\SystemEventRecipientListener;
use App\Domain\User\Entity\User;
use App\Domain\User\EventDispatcher\UserCacheEventDispatcher;
use PHPUnit\Framework\TestCase;

class SystemEventRecipientListenerTest extends TestCase
{
    public function testClearCache(): void
    {
        $user = new User;
        $user->setId(1);

        $recipient = new SystemEventRecipient;
        $recipient->setRecipient($user);

        $recipientId = $recipient->getRecipient()->getId();
        $cacheKey = sprintf(CacheKeyConstant::HOME_PAGE_USER_PAGINATOR->value, $recipientId);

        $cacheEventDispatcherService = $this->createMock(CacheEventDispatcher::class);
        $cacheEventDispatcherService
            ->expects($this->once())
            ->method('onClearCacheKey')
            ->with($cacheKey);

        $userCacheEventDispatcher = $this->createMock(UserCacheEventDispatcher::class);
        $userCacheEventDispatcher
            ->expects($this->once())
            ->method('onCreateHomepageCache')
            ->with($recipient->getRecipient());

        $listener = new SystemEventRecipientListener($cacheEventDispatcherService, $userCacheEventDispatcher);
        $listener->clearCache($recipient);
    }
}
