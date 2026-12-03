<?php
namespace App\Models;

use App\Core\Model;

class Testimonial extends Model
{
    protected static string $table = 'testimonials';
    protected static bool $softDeletes = false;
}
