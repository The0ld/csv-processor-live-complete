<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsvProcessed extends Model
{
    protected $table = 'csv_processed';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'brand',
        'score',
        'probability'
    ];
}
