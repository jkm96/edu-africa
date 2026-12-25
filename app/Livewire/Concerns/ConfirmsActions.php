<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Asks in a modal before an action runs. The view needs <x-ui.confirm :question="$this->question" />.
 */
trait ConfirmsActions
{
    public bool $asking = false;

    #[Locked]
    public string $askedAction = '';

    /** @var array<string, mixed> */
    #[Locked]
    public array $askedArguments = [];

    /**
     * The actions that can be asked about. No other method can run through the modal.
     *
     * @return array<string, array{title: string, message: string}>
     */
    abstract protected function confirmations(): array;

    /**
     * @param  array<string, mixed>  $arguments  By the names of the action's parameters.
     */
    public function ask(string $action, array $arguments = []): void
    {
        abort_unless(isset($this->confirmations()[$action]), 404);

        $this->askedAction = $action;
        $this->askedArguments = $arguments;
        $this->asking = true;
    }

    public function proceed(): mixed
    {
        // A second click must not run the action again.
        if (! $this->asking) {
            return null;
        }

        abort_unless(isset($this->confirmations()[$this->askedAction]), 404);
        $this->asking = false;

        // The action checks permissions itself, as it can also be called directly.
        return app()->call([$this, $this->askedAction], $this->askedArguments);
    }

    /**
     * @return array{title: string, message: string}
     */
    #[Computed]
    public function question(): array
    {
        return $this->confirmations()[$this->askedAction] ?? ['title' => '', 'message' => ''];
    }
}
