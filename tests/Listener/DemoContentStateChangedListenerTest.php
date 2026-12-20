<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\BrStunden\Service {
    if (!class_exists(BrStundenDemoPackService::class, false)) {
        class BrStundenDemoPackService {
            /** @var list<bool> */
            public array $setActiveCalls = [];
            public function setActive(bool $active): void { $this->setActiveCalls[] = $active; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\BrStunden\Listener\DemoContentStateChangedListener;
    use OCA\BrStunden\Service\BrStundenDemoPackService;
    use OCA\BrStunden\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    $pack = new BrStundenDemoPackService();
    $listener = new DemoContentStateChangedListener($pack);

    $listener->handle(new DemoContentStateChangedEvent(true));
    $listener->handle(new DemoContentStateChangedEvent(false));
    if ($pack->setActiveCalls !== [true, false]) {
        throw new RuntimeException('Der Listener muss den Event-Zustand 1:1 auf setActive() des app-eigenen Packs abbilden.');
    }

    $listener->handle(new Event());
    if (count($pack->setActiveCalls) !== 2) {
        throw new RuntimeException('Fremde Events duerfen den Demo-Content-Status nicht veraendern.');
    }

    echo 'BrStunden demo content state listener tests passed' . PHP_EOL;
}
