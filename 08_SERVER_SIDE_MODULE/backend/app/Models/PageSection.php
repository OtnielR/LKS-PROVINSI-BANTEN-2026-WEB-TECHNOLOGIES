<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    /** @use HasFactory<\Database\Factories\PageSectionFactory> */
    use HasFactory;

    protected $table = "page_sections";

    protected $fillable = [
        "name",
        "page_id",
        "template_id",
        'position'
    ];


    public function template() {
        return $this->belongsTo(Template::class);
    }
}
