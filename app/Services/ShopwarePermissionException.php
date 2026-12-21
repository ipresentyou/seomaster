<?php

namespace App\Services;

/** Die Shopware-Integration hat für eine Aktion nicht die nötigen Rechte (HTTP 403). */
class ShopwarePermissionException extends \RuntimeException
{
    public function __construct(public readonly array $missingPrivileges = [])
    {
        parent::__construct('Fehlende Shopware-Rechte: ' . (implode(', ', $missingPrivileges) ?: 'unbekannt'));
    }
}
