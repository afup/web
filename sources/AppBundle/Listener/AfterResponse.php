<?php

declare(strict_types=1);

namespace AppBundle\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Diffère des tâches (emails, notifications…) après l'envoi de la réponse HTTP.
 */
final class AfterResponse implements ResetInterface
{
    /** @var list<\Closure(): void> */
    private array $tasks = [];

    /**
     * @param \Closure(): void $task
     */
    public function defer(\Closure $task): void
    {
        $this->tasks[] = $task;
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function run(): void
    {
        $tasks = $this->tasks;
        $this->tasks = [];

        foreach ($tasks as $task) {
            $task();
        }
    }

    public function reset(): void
    {
        $this->tasks = [];
    }
}
