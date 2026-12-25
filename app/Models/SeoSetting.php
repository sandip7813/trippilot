<?php

namespace App\Models;

use Database\Factories\SeoSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Search title and description of a public page, set by a super admin. A
 * null field means the page uses its own default text.
 *
 * @property int $id
 * @property string $page key from PageSeo: a SeoPage value, content_page:{id} or trip:{id}
 * @property string|null $title
 * @property string|null $description
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SeoSetting extends Model
{
    /** @use HasFactory<SeoSettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'page',
        'title',
        'description',
        'updated_by',
    ];
}
