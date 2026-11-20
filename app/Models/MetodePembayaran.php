<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetodePembayaran extends Model
{
    use HasFactory;

    protected $table = 'tb_metode_pembayaran';
    protected $primaryKey = 'id_metode';
    protected $fillable = ['nama_metode', 'kode', 'status'];
}