<?php

declare(strict_types=1);

namespace OCA\BrStunden\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<RegisterPermissionChangeHandlersEvent> */
final class BrStundenPermissionChangeHandlerListener implements IEventListener
{
    public function __construct(
        private BrStundenPermissionChangeHandler $handler,
    )
    {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof RegisterPermissionChangeHandlersEvent)
        {
            $event->register($this->handler);
        }
    }
}
