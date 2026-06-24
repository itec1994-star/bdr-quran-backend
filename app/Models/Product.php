<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    public function category()
    {
        return ProductCategory::where('id', $this->product_category_id)->first()->name;
    }
}
