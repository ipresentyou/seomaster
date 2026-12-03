<?php

namespace App\Exceptions;

/**
 * Das tägliche KI-Kontingent des Tarifs ist ausgeschöpft.
 */
class AiDailyLimitReached extends \RuntimeException
{
    public function __construct(public readonly int $limit)
    {
        parent::__construct(sprintf(
            'Das Tageskontingent Ihres Tarifs von %s KI-Calls ist erreicht. Ab morgen stehen wieder neue Calls zur Verfügung, ein höherer Tarif bietet mehr Calls pro Tag.',
            number_format($limit, 0, ',', '.')
        ));
    }
}
