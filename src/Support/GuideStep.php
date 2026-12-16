<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use InvalidArgumentException;

final readonly class GuideStep
{
    /** @param  (Closure(Authenticatable): bool)|null  $when */
    public function __construct(
        public string $target,
        public string $title,
        public string $description,
        public ?Closure $when = null,
        public ?string $advanceOn = null,
        public bool $deferred = false,
        public ?string $nextRoute = null,
    ) {
        if (! preg_match('/^(field|action|column|entry|tab|element):[a-zA-Z0-9_.-]+$/D', $target) || blank($title) || blank($description)) {
            throw new InvalidArgumentException('A guide step needs a named target, a title and a description.');
        }
        if (! in_array($advanceOn, [null, 'click', 'change', 'valid'], true)) {
            throw new InvalidArgumentException('A step can advance on click, change or valid input.');
        }
        if ($advanceOn === 'valid' && ! str_starts_with($target, 'field:')) {
            throw new InvalidArgumentException('Only a field can require valid input.');
        }
        if ($nextRoute !== null && ($advanceOn !== null || ! preg_match('/^[a-zA-Z0-9_.-]+$/D', $nextRoute))) {
            throw new InvalidArgumentException('A page transition needs an exact route name and no advance event.');
        }
    }
}
