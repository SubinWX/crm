<?php

namespace App\Models;

use App\Casts\RichTextCast;
use App\Models\Concerns\HasOfficeAttachments;
use Illuminate\Database\Eloquent\Model;

/** One of the company's rules or policies. Everyone reads them on their profile; Super Admins write them. */
class Policy extends Model
{
    use HasOfficeAttachments;

    protected $guarded = [];

    protected $casts = ['body' => RichTextCast::class, 'visible_to_all' => 'boolean', 'sort_order' => 'integer'];
}
