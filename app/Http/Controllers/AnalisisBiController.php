<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\FechaStock;
use App\Models\IngresoProducto;
use App\Models\KardexProducto;
use App\Models\Producto;
use App\Models\Proveedor;
use DateTimeImmutable;
use Exception;
use Illuminate\Http\Request;

class AnalisisBiController extends Controller
{
    public function stock_productos1()
    {
        $productos = Producto::all();
        $datos = [];
        foreach ($productos as $producto) {
            $datos[] = [$producto->nombre, (float)$producto->stock_actual];
        }

        return response()->JSON(["datos" => $datos]);
    }
    public function stock_productos2(Request $request)
    {
        $fecha_ini = date("Y-m-d", strtotime($request->fecha_ini));
        $fecha_fin = date("Y-m-d", strtotime($request->fecha_fin));
        $filtro = $request->filtro;
        $producto = $request->producto;

        $productos = Producto::all();
        if ($filtro != 'TODOS' && $producto && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }

        $datos = [];
        foreach ($productos as $o_prod) {
            $aux_ini = $fecha_ini;
            $data = [];
            while ($aux_ini <= $fecha_fin) {
                // si no existe registros con la fecha inicial
                // verificar si existen registros en el kardex y obtener el ultimo registro
                $fecha_stock = FechaStock::where("fecha", $aux_ini)->where("producto_id", $o_prod->id)->get()->first();
                $stock = 0;
                if ($fecha_stock) {
                    $stock = $fecha_stock->stock;
                } else {
                    $ultimo_registro_kardex = KardexProducto::where("producto_id", $o_prod->id)
                        ->where("fecha", "<", $aux_ini)
                        ->get()->last();
                    if ($ultimo_registro_kardex) {
                        $stock = $ultimo_registro_kardex->cantidad_saldo;
                    }
                }
                // $data[] = [date("d-m-y",strtotime($aux_ini)), (float)$stock];
                $data[] = (float)$stock;
                $aux_ini = date("Y-m-d", strtotime($aux_ini . "+1 days"));
            }
            $datos[] = [
                "data" => $data,
                "name" => $o_prod->nombre
            ];
        }
        return response()->JSON([
            "datos" => $datos,
            "inicio" => $fecha_ini
        ]);
    }
    public function stock_productos3(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $producto = $request->producto;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        // verificar si existen registros en ese anio y mes en el kardex
        // si no existe asignar el stock de uno de los que si encuentra si no encuentra mostrar 0

        $productos = Producto::all();
        if ($filtro != "TODOS" && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }

        $datos = [];
        foreach ($productos as $o_prod) {
            $promedio = 0;
            $kardex1 = KardexProducto::where("producto_id", $o_prod->id)->where("fecha", "LIKE", "$mes_anterior1%")->get()->last();
            if ($kardex1) {
                $promedio += $kardex1->cantidad_saldo;
            }
            $kardex2 = KardexProducto::where("producto_id", $o_prod->id)->where("fecha", "LIKE", "$mes_anterior2%")->get()->last();
            if ($kardex2) {
                $promedio += $kardex2->cantidad_saldo;
            }
            $kardex3 = KardexProducto::where("producto_id", $o_prod->id)->where("fecha", "LIKE", "$mes_anterior3%")->get()->last();
            if ($kardex3) {
                $promedio += $kardex3->cantidad_saldo;
            }
            $promedio = $promedio / 3;
            $datos[] = [$o_prod->nombre, (int)$promedio];
        }

        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos
        ]);
    }

    public function proveedors1(Request $request)
    {
        $proveedors = Proveedor::all();
        $datos = [];
        foreach ($proveedors as $o_prov) {
            $total = IngresoProducto::where("proveedor_id", $o_prov->id)->sum("cantidad");
            $datos[] = [$o_prov->razon_social, (float)$total];
        }

        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function proveedors2(Request $request)
    {
        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $filtro = $request->filtro;
        $proveedor = $request->proveedor;

        $proveedors = Proveedor::all();
        if ($filtro != "TODOS" && $proveedor != "TODOS") {
            $proveedors = Proveedor::where("id", $proveedor)->get();
        }
        foreach ($proveedors as $o_prov) {
            $total = IngresoProducto::where("proveedor_id", $o_prov->id)
                ->whereBetween("fecha_registro", [$fecha_ini, $fecha_fin])->sum("cantidad");
            $datos[] = [$o_prov->razon_social, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function proveedors3(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $proveedor = $request->proveedor;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        $proveedors = Proveedor::all();
        if ($filtro != "TODOS" && $proveedor != "TODOS") {
            $proveedors = Proveedor::where("id", $proveedor)->get();
        }
        foreach ($proveedors as $o_prov) {
            $promedio = 0;
            $total1 = IngresoProducto::where("proveedor_id", $o_prov->id)
                ->where("fecha_registro", "LIKE", "$mes_anterior1%")->sum("cantidad");

            $total2 = IngresoProducto::where("proveedor_id", $o_prov->id)
                ->where("fecha_registro", "LIKE", "$mes_anterior2%")->sum("cantidad");

            $total3 = IngresoProducto::where("proveedor_id", $o_prov->id)
                ->where("fecha_registro", "LIKE", "$mes_anterior3%")->sum("cantidad");
            $promedio = ($total1 + $total2 + $total3) / 3;
            $datos[] = [$o_prov->razon_social, (float)$promedio];
        }
        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos
        ]);
    }

    public function ventas1(Request $request)
    {
        $productos = Producto::all();
        $datos = [];
        foreach ($productos as $o_prod) {
            $total = DetalleVenta::where("producto_id", $o_prod->id)->sum("cantidad");
            $datos[] = [$o_prod->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function ventas2(Request $request)
    {
        $productos = Producto::all();
        $datos = [];
        foreach ($productos as $o_prod) {
            $total = DetalleVenta::where("producto_id", $o_prod->id)->sum("subtotal");
            $datos[] = [$o_prod->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function ventas3(Request $request)
    {
        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $filtro = $request->filtro;
        $producto = $request->producto;

        $productos = Producto::all();
        if ($filtro != "TODOS" && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }
        $datos = [];
        foreach ($productos as $o_prod) {
            $total = DetalleVenta::where("producto_id", $o_prod->id)->whereBetween("created_at", [$fecha_ini, $fecha_fin])->sum("cantidad");
            $datos[] = [$o_prod->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos,
            "xd" => ""
        ]);
    }
    public function ventas4(Request $request)
    {
        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $filtro = $request->filtro;
        $producto = $request->producto;

        $productos = Producto::all();
        if ($filtro != "TODOS" && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }
        $datos = [];
        foreach ($productos as $o_prod) {
            $total = DetalleVenta::where("producto_id", $o_prod->id)->whereBetween("created_at", [$fecha_ini, $fecha_fin])->sum("subtotal");
            $datos[] = [$o_prod->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function ventas5(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $producto = $request->producto;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        // verificar si existen registros en ese anio y mes en el kardex
        // si no existe asignar el stock de uno de los que si encuentra si no encuentra mostrar 0

        $productos = Producto::all();
        if ($filtro != "TODOS" && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }

        $datos = [];
        foreach ($productos as $o_prod) {
            $promedio = 0;
            $total1 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior1%")->sum("cantidad");
            if ($total1) {
                $promedio += $total1;
            }
            $total2 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior2%")->sum("cantidad");
            if ($total2) {
                $promedio += $total2;
            }
            $total3 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior3%")->sum("cantidad");
            if ($total3) {
                $promedio += $total3;
            }
            $promedio = $promedio / 3;
            $datos[] = [$o_prod->nombre, (int)$promedio];
        }

        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos
        ]);
    }
    public function ventas6(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $producto = $request->producto;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        // verificar si existen registros en ese anio y mes en el kardex
        // si no existe asignar el stock de uno de los que si encuentra si no encuentra mostrar 0

        $productos = Producto::all();
        if ($filtro != "TODOS" && $producto != "TODOS") {
            $productos = Producto::where("id", $producto)->get();
        }

        $datos = [];
        foreach ($productos as $o_prod) {
            $promedio = 0;
            $total1 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior1%")->sum("subtotal");
            if ($total1) {
                $promedio += $total1;
            }
            $total2 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior2%")->sum("subtotal");
            if ($total2) {
                $promedio += $total2;
            }
            $total3 = DetalleVenta::where("producto_id", $o_prod->id)->where("created_at", "LIKE", "$mes_anterior3%")->sum("subtotal");
            if ($total3) {
                $promedio += $total3;
            }
            $promedio = $promedio / 3;
            $datos[] = [$o_prod->nombre, (int)$promedio];
        }

        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos
        ]);
    }

    public function clientes1(Request $request)
    {
        $datos = [];

        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $total = DetalleVenta::select("detalle_ventas.cantidad")
                ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                ->where("cliente_id", $o_cli->id)
                ->sum("detalle_ventas.cantidad");
            $datos[] = [$o_cli->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function clientes2(Request $request)
    {
        $datos = [];

        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $total = DetalleVenta::select("detalle_ventas.subtotal")
                ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                ->where("cliente_id", $o_cli->id)
                ->sum("detalle_ventas.subtotal");
            $datos[] = [$o_cli->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function clientes3(Request $request)
    {
        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $filtro = $request->filtro;
        $producto = $request->producto;

        $datos = [];
        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $total = DetalleVenta::select("detalle_ventas.cantidad")
                ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                ->where("cliente_id", $o_cli->id)
                ->whereBetween("ventas.fecha_registro", [$fecha_ini, $fecha_fin])
                ->sum("detalle_ventas.cantidad");

            if ($filtro != "TODOS" && $producto != "TODOS") {
                $total = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->whereBetween("ventas.fecha_registro", [$fecha_ini, $fecha_fin])
                    ->sum("detalle_ventas.cantidad");
            }
            $datos[] = [$o_cli->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function clientes4(Request $request)
    {
        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $filtro = $request->filtro;
        $producto = $request->producto;

        $datos = [];
        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $total = DetalleVenta::select("detalle_ventas.subtotal")
                ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                ->where("cliente_id", $o_cli->id)
                ->whereBetween("ventas.fecha_registro", [$fecha_ini, $fecha_fin])
                ->sum("detalle_ventas.subtotal");

            if ($filtro != "TODOS" && $producto != "TODOS") {
                $total = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->whereBetween("ventas.fecha_registro", [$fecha_ini, $fecha_fin])
                    ->sum("detalle_ventas.subtotal");
            }
            $datos[] = [$o_cli->nombre, (float)$total];
        }
        return response()->JSON([
            "datos" => $datos
        ]);
    }
    public function clientes5(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $producto = $request->producto;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        $datos = [];
        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $promedio = 0;
            if ($filtro != "TODOS" && $producto != "TODOS") {
                $total1 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior1%")
                    ->sum("detalle_ventas.cantidad");
                $total2 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior2%")
                    ->sum("detalle_ventas.cantidad");
                $total3 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior3%")
                    ->sum("detalle_ventas.cantidad");
            } else {
                $total1 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior1%")
                    ->sum("detalle_ventas.cantidad");

                $total2 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior2%")
                    ->sum("detalle_ventas.cantidad");

                $total3 = DetalleVenta::select("detalle_ventas.cantidad")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior3%")
                    ->sum("detalle_ventas.cantidad");
            }

            $promedio = ($total1 + $total2 + $total3) / 3;

            $datos[] = [$o_cli->nombre, (float)$promedio];
        }
        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos,
        ]);
    }
    public function clientes6(Request $request)
    {
        $anio = $request->anio;
        $mes = $request->mes;
        $filtro = $request->filtro;
        $producto = $request->producto;
        $meses = ["01" => "Enero", "02" => "Febrero", "03" => "Marzo", "04" => "Abril", "05" => "Mayo", "06" => "Junio", "07" => "Julio", "08" => "Agosto", "09" => "Septiembre", "10" => "Octubre", "11" => "Noviembre", "12" => "Diciembre"];

        $fecha_armada = $anio . '-' . $mes . '-01';
        $mes_anterior1 = date("Y-m", strtotime($fecha_armada . '-1 month'));
        $mes_anterior2 = date("Y-m", strtotime($fecha_armada . '-2 month'));
        $mes_anterior3 = date("Y-m", strtotime($fecha_armada . '-3 month'));

        $datos = [];
        $clientes = Cliente::all();
        foreach ($clientes as $o_cli) {
            $promedio = 0;
            if ($filtro != "TODOS" && $producto != "TODOS") {
                $total1 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior1%")
                    ->sum("detalle_ventas.subtotal");
                $total2 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior2%")
                    ->sum("detalle_ventas.subtotal");
                $total3 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("producto_id", $producto)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior3%")
                    ->sum("detalle_ventas.subtotal");
            } else {
                $total1 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior1%")
                    ->sum("detalle_ventas.subtotal");

                $total2 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior2%")
                    ->sum("detalle_ventas.subtotal");

                $total3 = DetalleVenta::select("detalle_ventas.subtotal")
                    ->join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                    ->where("cliente_id", $o_cli->id)
                    ->where("ventas.fecha_registro", "LIKE", "$mes_anterior3%")
                    ->sum("detalle_ventas.subtotal");
            }

            $promedio = ($total1 + $total2 + $total3) / 3;

            $datos[] = [$o_cli->nombre, (float)$promedio];
        }
        return response()->JSON([
            "mes_anio" => mb_strtoupper($meses[$mes]) . " DE " . $anio,
            "datos" => $datos,
        ]);
    }


    /**
     * Entrenar el modelo de filtrado colaborativo Item-Based basado en las ventas de productos.
     */
    public function entrenarConsumo()
    {
        // Paso 1: Obtener todas las ventas
        $ventas = DetalleVenta::all();

        // Paso 2: Agrupar productos por transacción (venta)
        $transacciones = [];
        foreach ($ventas as $venta) {
            $transacciones[$venta->venta_id][] = $venta->producto_id;
        }

        // Paso 3: Construir vectores de ítems (cada ítem con las transacciones en las que aparece)
        $itemVector = [];
        foreach ($transacciones as $transaccion) {
            foreach ($transaccion as $productoId) {
                if (!isset($itemVector[$productoId])) {
                    $itemVector[$productoId] = [];
                }
                $itemVector[$productoId][] = $transaccion;
            }
        }

        // Paso 4: Calcular la similitud de coseno entre ítems
        $similaridadItems = [];
        $productos = array_keys($itemVector);
        $totalProductos = count($productos);

        for ($i = 0; $i < $totalProductos; $i++) {
            for ($j = $i + 1; $j < $totalProductos; $j++) {
                $productoA = $productos[$i];
                $productoB = $productos[$j];
                $similarity = $this->cosineSimilarity($itemVector[$productoA], $itemVector[$productoB]);

                if ($similarity > 0) {
                    $similaridadItems[$productoA][$productoB] = $similarity;
                    $similaridadItems[$productoB][$productoA] = $similarity;
                }
            }
        }

        // Paso 5: Guardar la matriz de similitud en almacenamiento
        Storage::put('models/consumo_similarity_matrix.json', json_encode($similaridadItems));

        return true;
    }

    /**
     * Predecir el consumo de un producto específico usando el modelo Item-Based.
     */
    public function predecirConsumo($productoId = null, $topN = 5)
    {
        // Verificar si el modelo existe
        if (!Storage::exists('models/consumo_similarity_matrix.json')) {
            throw new Exception("El modelo de consumo no ha sido entrenado aún", 400);
        }

        // Cargar la matriz de similitud
        $similaridadItems = json_decode(Storage::get('models/consumo_similarity_matrix.json'), true);

        if (!isset($similaridadItems[$productoId])) {
            throw new Exception("roducto consultado no encontrado en el modelo", 404);
        }

        // Obtener los productos similares y ordenarlos por similitud descendente
        $productosSimilares = $similaridadItems[$productoId];
        arsort($productosSimilares);

        // Seleccionar los top N productos
        $productosRecomendadosIds = array_slice(array_keys($productosSimilares), 0, $topN);
        $productosRecomendados = Producto::whereIn('id', $productosRecomendadosIds)->get();

        return $productosRecomendados;
    }

    /**
     * Entrenar el modelo de filtrado colaborativo Item-Based basado en los ingresos de productos.
     */
    public function entrenarSuministro()
    {
        // Paso 1: Obtener todos los ingresos de productos
        $ingresos = IngresoProducto::all();

        // Paso 2: Agrupar productos por transacción (ingreso)
        $transacciones = [];
        foreach ($ingresos as $ingreso) {
            $transacciones[$ingreso->ingreso_id][] = $ingreso->producto_id;
        }

        // Paso 3: Construir vectores de ítems
        $itemVector = [];
        foreach ($transacciones as $transaccion) {
            foreach ($transaccion as $productoId) {
                if (!isset($itemVector[$productoId])) {
                    $itemVector[$productoId] = [];
                }
                $itemVector[$productoId][] = $transaccion;
            }
        }

        // Paso 4: Calcular la similitud de coseno entre ítems
        $similaridadItems = [];
        $productos = array_keys($itemVector);
        $totalProductos = count($productos);

        for ($i = 0; $i < $totalProductos; $i++) {
            for ($j = $i + 1; $j < $totalProductos; $j++) {
                $productoA = $productos[$i];
                $productoB = $productos[$j];
                $similarity = $this->cosineSimilarity($itemVector[$productoA], $itemVector[$productoB]);

                if ($similarity > 0) {
                    $similaridadItems[$productoA][$productoB] = $similarity;
                    $similaridadItems[$productoB][$productoA] = $similarity;
                }
            }
        }

        // Paso 5: Guardar la matriz de similitud en almacenamiento
        Storage::put('models/suministro_similarity_matrix.json', json_encode($similaridadItems));

        return true;
    }

    /**
     * Predecir el suministro de un producto específico usando el modelo Item-Based.
     */
    public function predecirSuministro($productoId = null, $topN = 5)
    {
        // Verificar si el modelo existe
        if (!Storage::exists('models/suministro_similarity_matrix.json')) {
            throw new Exception("El modelo de consumo no ha sido entrenado aún", 400);
        }

        // Cargar la matriz de similitud
        $similaridadItems = json_decode(Storage::get('models/suministro_similarity_matrix.json'), true);

        if (!isset($similaridadItems[$productoId])) {
            throw new Exception("roducto consultado no encontrado en el modelo", 404);
        }

        // Obtener los productos similares y ordenarlos por similitud descendente
        $productosSimilares = $similaridadItems[$productoId];
        arsort($productosSimilares);

        // Seleccionar los top N productos
        $productosRecomendadosIds = array_slice(array_keys($productosSimilares), 0, $topN);
        $productosRecomendados = Producto::whereIn('id', $productosRecomendadosIds)->get();

        return $productosRecomendados;
    }

    /**
     * Función auxiliar para calcular la similitud de coseno entre dos vectores.
     * @param array $itemsA Transacciones en las que aparece el ítem A
     * @param array $itemsB Transacciones en las que aparece el ítem B
     * @return float Similitud de coseno
     */
    private function cosineSimilarity($itemsA, $itemsB)
    {
        // Convertir listas de transacciones a conjuntos para la intersección
        $setA = array_map('serialize', $itemsA);
        $setB = array_map('serialize', $itemsB);

        $common = count(array_intersect($setA, $setB));
        $countA = count($setA);
        $countB = count($setB);

        if ($countA == 0 || $countB == 0) {
            return 0;
        }

        // Calcular la similitud de coseno
        return $common / sqrt($countA * $countB);
    }

    public function analisis_suministro(Request $request)
    {
        // entrenar el modelo de suministro
        $this->entrenarSuministro();

        $c_meses = $request->c_meses;
        $filtro = $request->filtro;
        $meses_txt = [
            "01" => "ENERO",
            "02" => "FEBRERO",
            "03" => "MARZO",
            "04" => "ABRIL",
            "05" => "MAYO",
            "06" => "JUNIO",
            "07" => "JULIO",
            "08" => "AGOSTO",
            "09" => "SEPTIEMBRE",
            "10" => "OCTUBRE",
            "11" => "NOVIEMBRE",
            "12" => "DICIEMBRE",
        ];
        $fmd = [];
        if ($c_meses > 0) {
            $fecha = date("Y-m");
            $factual = date("Y-m-d", strtotime($fecha . "-01"));
            $actual = date("m");
            $fmd = [];

            $m1 = date("Y-m", strtotime($factual . '-1 month'));
            $m2 = date("Y-m", strtotime($factual . '-2 month'));
            $m3 = date("Y-m", strtotime($factual . '-3 month'));

            // preparar los meses de predicción
            $faumento = $factual;
            for ($i = 0; $i < $c_meses; $i++) {
                $faumento = date("Y-m-d", strtotime($faumento . "+1 month"));
                $sum_d = $faumento;
                $mes_index = date("m", strtotime($sum_d));
                $fmd[] = [
                    "id" => "c" . $i,
                    "title" => "SUMINISTROS PARA " . $meses_txt[$mes_index] . " - " . date("Y", strtotime($sum_d)),
                    "fecha" => $sum_d,
                    "datos" => [],
                ];
                $productos = Producto::all();

                if ($filtro == 'prediccion') {
                    // entrenar el modelo para el suministro
                    // obtener el producto con mayor ingresos para la predicción
                    $producto_id = DB::select("SELECT sum(cantidad) as tc, producto_id FROM ingreso_productos ORDER BY tc desc")[0];
                    // asignar el ID del producto
                    $producto_id = $producto_id->producto_id;
                    // obtener los productos
                    $contProdVendidos = DetalleVenta::select("detalle_ventas.producto_id")->distinct("producto_id")->count();
                    $productos = $this->predecirSuministro($producto_id, $contProdVendidos);

                    $datos = [];
                    foreach ($productos as $item) {
                        // obtener el producto
                        $producto = Producto::find($item);
                        // generar un promedio segun el ingreso de productos para mostrarlo en gráfica
                        // segun la cantidad de meses a predecir
                        $res = (float)self::getValueProd($producto->id);
                        if ($res > 0) {
                            $datos[] = [$item->nombre, $res];
                        } else {
                            // no se encontró ningun registro
                            $datos[] = [$item->nombre, 0];
                        }
                    }
                } else {
                    $datos = [];
                    foreach ($productos as $item) {
                        $total = 0;
                        $reg1 = IngresoProducto::where("fecha_registro", "LIKE", "%$m1")
                            ->where("producto_id", $item->id)
                            ->sum("cantidad");
                        if ($reg1) {
                            $total += (float)$reg1;
                        }
                        $reg2 = IngresoProducto::where("fecha_registro", "LIKE", "%$m2")
                            ->where("producto_id", $item->id)
                            ->sum("cantidad");
                        if ($reg2) {
                            $total += (float)$reg2;
                        }
                        $reg3 = IngresoProducto::where("fecha_registro", "LIKE", "%$m3")
                            ->where("producto_id", $item->id)
                            ->sum("cantidad");
                        if ($reg3) {
                            $total += (float)$reg3;
                        }

                        $total = round(($total / 3), 2);
                        if ($total == 0) {
                            $res = (float)self::getValueProd($item->id);
                            if ($res > 0)
                                $datos[] = [$item->nombre, $res];
                        } else {
                            if ($total > 0)
                                $datos[] = [$item->nombre, (float)$total];
                        }
                    }
                    $fmd[$i]["datos"] = $datos;
                }
            }
        }

        return response()->JSON([
            "fmd" => $fmd
        ]);
    }

    public function analisis_consumo(Request $request)
    {
        // entrenar el modelo de consumo
        $this->entrenarConsumo();
        $c_meses = $request->c_meses;
        $filtro = $request->filtro;
        $meses_txt = [
            "01" => "ENERO",
            "02" => "FEBRERO",
            "03" => "MARZO",
            "04" => "ABRIL",
            "05" => "MAYO",
            "06" => "JUNIO",
            "07" => "JULIO",
            "08" => "AGOSTO",
            "09" => "SEPTIEMBRE",
            "10" => "OCTUBRE",
            "11" => "NOVIEMBRE",
            "12" => "DICIEMBRE",
        ];
        $fmd = [];
        if ($c_meses > 0) {
            $fecha = date("Y-m");
            $factual = date("Y-m-d", strtotime($fecha . "-01"));
            $actual = date("m");
            $fmd = [];
            $m1 = date("Y-m", strtotime($factual . '-1 month'));
            $m2 = date("Y-m", strtotime($factual . '-2 month'));
            $m3 = date("Y-m", strtotime($factual . '-3 month'));

            // preparar los meses de predicción
            $faumento = $factual;
            for ($i = 0; $i < $c_meses; $i++) {
                $faumento = date("Y-m-d", strtotime($faumento . "+1 month"));
                $sum_d = $faumento;
                $mes_index = date("m", strtotime($sum_d));
                $fmd[] = [
                    "id" => "c" . $i,
                    "title" => "TENDENCIAS DE CONSUMO PARA " . $meses_txt[$mes_index] . " - " . date("Y", strtotime($sum_d)),
                    "fecha" => $sum_d,
                    "datos" => [],
                ];
                $productos = Producto::all();

                if ($filtro == 'prediccion') {
                    // entrenar el modelo para el suministro
                    // obtener el producto mas vendido para realizar la predicción
                    $producto_id = DetalleVenta::orderBy("cantidad", "desc")->get()->last();
                    $producto_id = $producto_id->id;
                    $contProdVendidos = DetalleVenta::select("detalle_ventas.producto_id")->distinct("producto_id")->count();
                    $productos = $this->predecirConsumo($producto_id, $contProdVendidos);

                    $datos = [];
                    foreach ($productos as $item) {
                        // obtener el producto
                        $producto = Producto::find($item);
                        // generar un promedio segun la cantidad total de ventas por producto para mostrarlo en gráfica
                        // segun la cantidad de meses a predecir
                        $res = (float)self::getValueProd($producto->id);
                        if ($res > 0) {
                            $datos[] = [$item->nombre, $res];
                        } else {
                            // no se encontró ningun registro
                            $datos[] = [$item->nombre, 0];
                        }
                    }
                } else {
                    $datos = [];
                    foreach ($productos as $item) {
                        $total = 0;
                        $reg1 = DetalleVenta::join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                            ->where("ventas.fecha_registro", "LIKE", "%$m1")
                            ->where("producto_id", $item->id)
                            ->sum("detalle_ventas.cantidad");
                        if ($reg1) {
                            $total += (float)$reg1;
                        }
                        $reg2 = DetalleVenta::join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                            ->where("ventas.fecha_registro", "LIKE", "%$m2")
                            ->where("producto_id", $item->id)
                            ->sum("detalle_ventas.cantidad");
                        if ($reg2) {
                            $total += (float)$reg2;
                        }
                        $reg3 = DetalleVenta::join("ventas", "ventas.id", "=", "detalle_ventas.venta_id")
                            ->where("ventas.fecha_registro", "LIKE", "%$m3")
                            ->where("producto_id", $item->id)
                            ->sum("detalle_ventas.cantidad");
                        if ($reg3) {
                            $total += (float)$reg3;
                        }
                        $total = round(($total / 3), 2);

                        if ($total == 0) {
                            $res = (float)self::getValueProd2($item->id);
                            if ($res > 0)
                                $datos[] = [$item->nombre, $res];
                        } else {
                            if ($total > 0)
                                $datos[] = [$item->nombre, (float)$total];
                        }
                    }
                    $fmd[$i]["datos"] = $datos;
                }
            }
        }

        return response()->JSON([
            "fmd" => $fmd
        ]);
    }

    // funcion para obtener promedio
    public static function getValueProd($id)
    {
        $var = mt_rand(50, 250) / 1000;
        $sum_v = IngresoProducto::where("producto_id", $id)->sum("cantidad");

        return round(($sum_v / 3) * (1 - $var), 2);
    }
    public static function getValueProd2($id)
    {
        $var = mt_rand(50, 250) / 1000;
        $sum_v = DetalleVenta::where("producto_id", $id)->sum("cantidad");
        return round(($sum_v / 3) * (1 - $var), 2);
    }
}
