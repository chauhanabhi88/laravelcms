<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Blog\Models\Folder4;

class CreateFolder4Table extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Left over from a generator test: the model is not part of the project.
        if (! class_exists(Folder4::class)) {
            return;
        }

        $module = new Folder4;
        Schema::create($module->getTable(), function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! class_exists(Folder4::class)) {
            return;
        }

        $module = new Folder4;

        Schema::dropIfExists($module->getTable());

    }
}
