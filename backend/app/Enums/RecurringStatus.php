<?php

namespace App\Enums;

enum RecurringStatus: string
{
    /** Found by the app and waiting for the user's answer. It counts in no total. */
    case Suggested = 'suggested';

    case Active = 'active';

    /** The user said it does not repeat. It is kept, so that the app does not ask again. */
    case Dismissed = 'dismissed';

    /** It was real, and has stopped. */
    case Ended = 'ended';
}
