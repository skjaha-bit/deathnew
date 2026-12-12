<?php

namespace Modules\AfterMyDay\Http\Requests\Concerns;

/**
 * clear=1 (or true) wipes the whole page instead of saving it. The other fields are then
 * ignored, so validation is skipped; the controller must check isClear() before validated().
 */
trait SupportsClear
{
    public function isClear(): bool
    {
        return $this->boolean('clear');
    }

    public function validateResolved()
    {
        if ($this->isClear()) {
            return;
        }

        parent::validateResolved();
    }
}
