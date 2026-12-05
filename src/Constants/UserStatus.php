<?php

namespace App\Constants;

final class UserStatus
{
    public const ACTIVE   = 1;
    public const INACTIVE = 2;
    public const BLOCKED  = 3;
    public const DELETED  = 4;

    public const LABELS = [
        self::ACTIVE   => 'Active',
        self::INACTIVE => 'Inactive',
        self::BLOCKED  => 'Blocked',
        self::DELETED  => 'Deleted',
    ];

    public const OPTIONS = [
        ['value' => self::ACTIVE, 'label' => 'Active'],
        ['value' => self::INACTIVE, 'label' => 'Inactive'],
        ['value' => self::BLOCKED, 'label' => 'Blocked'],
        ['value' => self::DELETED, 'label' => 'Deleted'],
    ];
}

/*
|--------------------------------------------------------------------------
| Usage Examples
|--------------------------------------------------------------------------
|
| use App\Constants\UserStatus;
|
| // Get a constant value
| $status = UserStatus::ACTIVE;
|
| // Get label from status ID
| $label = UserStatus::LABELS[$status] ?? 'Unknown';
|
| // Get status ID from label
| $statusId = array_search('Active', UserStatus::LABELS, true);
|
| // Validate status
| if (isset(UserStatus::LABELS[$status])) {
|     // Valid status
| }
|
| // Get all labels
| $labels = UserStatus::LABELS;
|
| // Get dropdown options
| $options = UserStatus::OPTIONS;
|
*/
