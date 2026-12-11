<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Ticket extends Model {
    protected $fillable = ['subject', 'description', 'priority', 'status'];
    protected $hidden = ['user_id'];
}
