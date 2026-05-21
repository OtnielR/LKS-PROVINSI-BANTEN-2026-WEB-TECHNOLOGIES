<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    /** @use HasFactory<\Database\Factories\PageFactory> */
    use HasFactory;

    protected $table = "pages";

    protected $fillable = [
        "title",
        "summary",
        "slug",
        'user_id'
    ];

    public function sections() {
        return $this->hasMany(PageSection::class);
    }
    }
