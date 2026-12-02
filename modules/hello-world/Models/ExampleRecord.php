<?php

namespace Insite\Modules\HelloWorld\Models;

use Illuminate\Database\Eloquent\Model;

/** Example of module-owned persistence; not required by the landing page. */
final class ExampleRecord extends Model
{
    protected $table = 'insite_hello_world_records';
    protected $fillable = ['label'];
}
