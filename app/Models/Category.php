<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public $timestamps = false;

    protected $guarded = ['id', 'parent_scope'];

    public function parent()
    {
        return $this->belongsTo(self::class);
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function adverts()
    {
        return $this->hasMany(Advert::class);
    }

    public function path(): string
    {
        return $this->parent ? $this->parent->name.' / '.$this->name : $this->name;
    }
}
