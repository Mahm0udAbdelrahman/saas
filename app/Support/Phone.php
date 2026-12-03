<?php

namespace App\Support;

final class Phone
{
    /** Egyptian mobile number: 010 / 011 / 012 / 015 followed by 8 digits. */
    public const RULE = 'regex:/^01[0125][0-9]{8}$/';
}
