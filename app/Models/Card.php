<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    protected $fillable = ['board_id', 'column_id', 'title', 'description', 'position', 'created_by'];

    public function column()
    {
        return $this->belongsTo(Column::class);
    }

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
