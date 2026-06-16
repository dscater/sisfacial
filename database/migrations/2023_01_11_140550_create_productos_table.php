<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string("codigo_almacen", 255);
            $table->string("codigo_producto", 255);
            $table->string("nombre", 255);
            $table->text("descripcion")->nullable();
            $table->unsignedBigInteger("categoria_id");
            $table->decimal("precio", 24, 2);
            $table->double("stock_min");
            $table->double("stock_actual");
            $table->string("imagen", 255)->nullable();
            $table->date("fecha_registro");
            $table->timestamps();

            $table->foreign("categoria_id")->on("categorias")->references("id");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('productos');
    }
}
