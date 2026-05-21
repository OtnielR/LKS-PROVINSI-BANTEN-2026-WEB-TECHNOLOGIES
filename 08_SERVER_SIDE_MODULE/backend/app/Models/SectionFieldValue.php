<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SectionFieldValue extends Model
{
    /** @use HasFactory<\Database\Factories\SectionFieldValueFactory> */
    use HasFactory;

    protected $table = "section_field_values";

    protected $fillable = [
        "page_section_id",
        "template_field_id",
        "value"
    ];
}
