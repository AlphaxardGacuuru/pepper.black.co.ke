<?php

namespace App\Enums;

enum SupportTicketCategory: string
{
    case ORDERS = 'orders';
    case MENU = 'menu';
    case ACCOUNT = 'account';
    case BUG = 'bug';
    case FEATURE_REQUEST = 'feature_request';
    case OTHER = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
