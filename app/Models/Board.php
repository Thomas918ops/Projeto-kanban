<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Board extends Model
{
    protected $fillable = ['title', 'description', 'owner_id'];

    public function columns()
    {
        return $this->hasMany(Column::class)->orderBy('order');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
