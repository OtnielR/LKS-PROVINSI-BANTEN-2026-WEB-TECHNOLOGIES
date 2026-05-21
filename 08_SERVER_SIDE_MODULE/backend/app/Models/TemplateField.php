<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateField extends Model
{
    /** @use HasFactory<\Database\Factories\TemplateFieldFactory> */
    use HasFactory;

    protected $table = "template_fields";

    protected $fillable = [
        "name",
        "type",
        "template_id",
    ];

    protected $hidden = [
        "created_at",
        "updated_at"
    ];

    public function fields() {
        return $this->hasMany(SectionFieldValue::class, "template_field_id");
    }
}
