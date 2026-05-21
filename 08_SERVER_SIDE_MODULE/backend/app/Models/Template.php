<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    /** @use HasFactory<\Database\Factories\TemplateFactory> */
    use HasFactory;

    protected $table = "templates";

    protected $fillable = [
        "name",
        "slug"
    ];

    protected $hidden = [
        "created_at",
        "updated_at"
    ];

    public function fields() {
        return $this->hasManyThrough(SectionFieldValue::class, TemplateField::class);
    }
}
